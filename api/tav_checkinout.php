<?php
declare(strict_types=1);

require __DIR__ . '/tav_bootstrap.php';
require_once dirname(__DIR__) . DIRECTORY_SEPARATOR . 'lib' . DIRECTORY_SEPARATOR . 'tav_aula_upload.php';

require_method('POST');

$pdo = db();
$teacher = tav_teacher_for_professor_session($pdo);
if ($teacher === null) {
    json_out(['ok' => false, 'error' => 'Check-in/out disponível apenas para professores vinculados ao Controle de Aulas.'], 403);
}

$action = trim((string) ($_POST['action'] ?? ''));
$classId = trim((string) ($_POST['classId'] ?? ''));

if ($classId === '') {
    json_out(['ok' => false, 'error' => 'Aula inválida.'], 400);
}

$stc = $pdo->prepare('SELECT * FROM tav_classes WHERE id = ?');
$stc->execute([$classId]);
$class = $stc->fetch();
if (!$class) {
    json_out(['ok' => false, 'error' => 'Aula não encontrada.'], 404);
}
if ((string) $class['teacher_id'] !== (string) $teacher['id']) {
    json_out(['ok' => false, 'error' => 'Esta aula não está atribuída a você.'], 403);
}

$now = (new DateTimeImmutable('now'))->format(DateTimeInterface::ATOM);

$latIn = isset($_POST['latitude']) && $_POST['latitude'] !== '' ? (float) $_POST['latitude'] : null;
$lngIn = isset($_POST['longitude']) && $_POST['longitude'] !== '' ? (float) $_POST['longitude'] : null;

if ($action === 'checkin') {
    $existing = tav_fetch_attendance($pdo, $classId);
    if ($existing) {
        json_out(['ok' => false, 'error' => 'Check-in já registrado.'], 400);
    }
    $foto = isset($_FILES['foto']) && is_array($_FILES['foto']) ? $_FILES['foto'] : null;
    if ($foto === null) {
        json_out(['ok' => false, 'error' => 'Selfie obrigatória (campo foto).'], 400);
    }
    $aid = new_id();
    try {
        $rel = tav_salvar_foto_aula($classId, 'checkin', $aid, $foto);
    } catch (Throwable $e) {
        json_out(['ok' => false, 'error' => $e->getMessage()], 400);
    }
    $pdo->prepare(
        'INSERT INTO tav_class_attendance (id, class_id, teacher_id, checkin_time, checkout_time, checkin_photo_url, checkout_photo_url, checkin_latitude, checkin_longitude, checkout_latitude, checkout_longitude, total_hours, status, created_at, updated_at) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)'
    )->execute([
        $aid,
        $classId,
        $teacher['id'],
        $now,
        null,
        $rel,
        null,
        $latIn,
        $lngIn,
        null,
        null,
        null,
        'em_andamento',
        $now,
        $now,
    ]);
    $c = $class;
    $a = tav_fetch_attendance($pdo, $classId);
    json_out(['ok' => true, 'class' => tav_row_class_api($pdo, $c, $a, true)]);
}

if ($action === 'checkout') {
    $existing = tav_fetch_attendance($pdo, $classId);
    if (!$existing || empty($existing['checkin_time'])) {
        json_out(['ok' => false, 'error' => 'Faça o check-in antes do check-out.'], 400);
    }
    if (!empty($existing['checkout_time'])) {
        json_out(['ok' => false, 'error' => 'Check-out já registrado.'], 400);
    }
    $foto = isset($_FILES['foto']) && is_array($_FILES['foto']) ? $_FILES['foto'] : null;
    if ($foto === null) {
        json_out(['ok' => false, 'error' => 'Selfie de saída obrigatória.'], 400);
    }
    $xid = new_id();
    try {
        $rel = tav_salvar_foto_aula($classId, 'checkout', $xid, $foto);
    } catch (Throwable $e) {
        json_out(['ok' => false, 'error' => $e->getMessage()], 400);
    }
    $latOut = isset($_POST['latitude']) && $_POST['latitude'] !== '' ? (float) $_POST['latitude'] : null;
    $lngOut = isset($_POST['longitude']) && $_POST['longitude'] !== '' ? (float) $_POST['longitude'] : null;
    $th = tav_hours_between((string) $existing['checkin_time'], $now);
    $pdo->prepare(
        'UPDATE tav_class_attendance SET checkout_time=?, checkout_photo_url=?, checkout_latitude=?, checkout_longitude=?, total_hours=?, status=?, updated_at=? WHERE class_id=?'
    )->execute([$now, $rel, $latOut, $lngOut, $th, 'finalizada', $now, $classId]);
    $c = $class;
    $a = tav_fetch_attendance($pdo, $classId);
    json_out(['ok' => true, 'class' => tav_row_class_api($pdo, $c, $a, true)]);
}

json_out(['ok' => false, 'error' => 'Ação inválida.'], 400);
