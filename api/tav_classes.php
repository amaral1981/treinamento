<?php
declare(strict_types=1);

require __DIR__ . '/tav_bootstrap.php';

$pdo = db();
$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
$isAdmin = session_admin_master();
$teacher = tav_teacher_for_professor_session($pdo);
if (!$isAdmin && $teacher === null) {
    json_out(['ok' => false, 'error' => 'Acesso negado. Entre como administrador da matriz ou como professor vinculado ao Tavares.'], 401);
}

if ($method === 'GET') {
    $id = trim((string) ($_GET['id'] ?? ''));
    if ($id !== '') {
        $st = $pdo->prepare('SELECT * FROM tav_classes WHERE id = ?');
        $st->execute([$id]);
        $c = $st->fetch();
        if (!$c) {
            json_out(['ok' => false, 'error' => 'Aula não encontrada.'], 404);
        }
        if (!$isAdmin) {
            if ((string) $c['teacher_id'] !== (string) $teacher['id']) {
                json_out(['ok' => false, 'error' => 'Acesso negado.'], 403);
            }
        }
        $a = tav_fetch_attendance($pdo, $id);
        json_out(['ok' => true, 'class' => tav_row_class_api($pdo, $c, $a, true)]);
    }

    $sql = 'SELECT * FROM tav_classes WHERE 1=1';
    $params = [];
    if (!$isAdmin) {
        $sql .= ' AND teacher_id = ?';
        $params[] = $teacher['id'];
    } else {
        $tf = trim((string) ($_GET['teacherId'] ?? ''));
        if ($tf !== '') {
            $sql .= ' AND teacher_id = ?';
            $params[] = $tf;
        }
    }
    $d0 = trim((string) ($_GET['dateFrom'] ?? ''));
    $d1 = trim((string) ($_GET['dateTo'] ?? ''));
    if ($d0 !== '') {
        $sql .= ' AND class_date >= ?';
        $params[] = $d0;
    }
    if ($d1 !== '') {
        $sql .= ' AND class_date <= ?';
        $params[] = $d1;
    }
    $mod = trim((string) ($_GET['modality'] ?? ''));
    if ($mod !== '') {
        $sql .= ' AND modality LIKE ?';
        $params[] = '%' . $mod . '%';
    }
    $sql .= ' ORDER BY class_date DESC, scheduled_start_time DESC';
    $st = $params ? $pdo->prepare($sql) : $pdo->query($sql);
    if ($params) {
        $st->execute($params);
    }
    $rows = $st->fetchAll() ?: [];
    $list = [];
    $stF = trim((string) ($_GET['status'] ?? ''));
    foreach ($rows as $c) {
        $a = tav_fetch_attendance($pdo, (string) $c['id']);
        $row = tav_row_class_api($pdo, $c, $a, true);
        if ($stF !== '' && $row['status'] !== $stF) {
            continue;
        }
        $list[] = $row;
    }
    json_out(['ok' => true, 'classes' => $list]);
}

if ($method === 'POST' && $isAdmin) {
    $in = json_input();
    $modality = trim((string) ($in['modality'] ?? ''));
    $tid = trim((string) ($in['teacherId'] ?? ''));
    $classDate = trim((string) ($in['classDate'] ?? ''));
    $t0 = trim((string) ($in['scheduledStart'] ?? ''));
    $t1 = trim((string) ($in['scheduledEnd'] ?? ''));
    if ($modality === '' || $tid === '' || $classDate === '' || $t0 === '' || $t1 === '') {
        json_out(['ok' => false, 'error' => 'Preencha modalidade, professor, data e horários.'], 400);
    }
    $chk = $pdo->prepare('SELECT 1 FROM tav_teachers WHERE id = ? AND active = 1');
    $chk->execute([$tid]);
    if (!$chk->fetch()) {
        json_out(['ok' => false, 'error' => 'Professor inválido.'], 400);
    }
    $cid = new_id();
    $now = (new DateTimeImmutable('now'))->format(DateTimeInterface::ATOM);
    $st = $pdo->prepare(
        'INSERT INTO tav_classes (id, modality, teacher_id, class_date, scheduled_start_time, scheduled_end_time, group_name, notes, created_at) VALUES (?,?,?,?,?,?,?,?,?)'
    );
    $st->execute([
        $cid,
        $modality,
        $tid,
        $classDate,
        $t0,
        $t1,
        trim((string) ($in['groupName'] ?? '')),
        trim((string) ($in['notes'] ?? '')),
        $now,
    ]);
    $st2 = $pdo->prepare('SELECT * FROM tav_classes WHERE id = ?');
    $st2->execute([$cid]);
    $c = $st2->fetch();
    json_out(['ok' => true, 'class' => tav_row_class_api($pdo, $c, null, true)]);
}

if ($method === 'DELETE' && $isAdmin) {
    $in = json_input();
    $id = trim((string) ($in['id'] ?? ($_GET['id'] ?? '')));
    if ($id === '') {
        json_out(['ok' => false, 'error' => 'id obrigatório.'], 400);
    }
    $a = tav_fetch_attendance($pdo, $id);
    if ($a && !empty($a['checkin_time'])) {
        json_out(['ok' => false, 'error' => 'Não é possível excluir: já existe check-in.'], 400);
    }
    if ($a) {
        $pdo->prepare('DELETE FROM tav_class_attendance WHERE class_id = ?')->execute([$id]);
    }
    $pdo->prepare('DELETE FROM tav_classes WHERE id = ?')->execute([$id]);
    $dir = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'tav-aulas' . DIRECTORY_SEPARATOR . preg_replace('/[^a-z0-9_\-]/i', '_', $id);
    if (is_dir($dir)) {
        foreach (scandir($dir) ?: [] as $f) {
            if ($f === '.' || $f === '..') {
                continue;
            }
            @unlink($dir . DIRECTORY_SEPARATOR . $f);
        }
        @rmdir($dir);
    }
    json_out(['ok' => true]);
}

json_out(['ok' => false, 'error' => 'Método não permitido.'], 405);
