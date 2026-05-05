<?php
declare(strict_types=1);

require __DIR__ . '/tav_bootstrap.php';

$pdo = db();
$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');

if ($method === 'GET') {
    tav_require_admin();
    $rows = $pdo->query('SELECT id, name, phone, email, active, hourly_rate, professor_link_id FROM tav_teachers ORDER BY name COLLATE NOCASE')->fetchAll();
    $list = array_map(static function (array $r) {
        return [
            'id' => $r['id'],
            'name' => $r['name'],
            'phone' => $r['phone'] ?? '',
            'email' => $r['email'] ?? '',
            'active' => (int) ($r['active'] ?? 1) === 1,
            'hourlyRate' => (float) ($r['hourly_rate'] ?? 0),
            'professorLinkId' => $r['professor_link_id'],
        ];
    }, $rows);
    json_out(['ok' => true, 'teachers' => $list]);
}

if ($method === 'POST') {
    tav_require_admin();
    $in = json_input();
    $id = trim((string) ($in['id'] ?? ''));
    if ($id !== '') {
        $nome = trim((string) ($in['name'] ?? ''));
        if ($nome === '') {
            json_out(['ok' => false, 'error' => 'Nome é obrigatório.'], 400);
        }
        $st = $pdo->prepare(
            'UPDATE tav_teachers SET name=?, phone=?, email=?, active=?, hourly_rate=?, professor_link_id=? WHERE id=?'
        );
        $st->execute([
            $nome,
            trim((string) ($in['phone'] ?? '')),
            trim((string) ($in['email'] ?? '')),
            !empty($in['active']) ? 1 : 0,
            (float) ($in['hourlyRate'] ?? 0),
            isset($in['professorLinkId']) && $in['professorLinkId'] !== '' ? (string) $in['professorLinkId'] : null,
            $id,
        ]);
        json_out(['ok' => true]);
    }

    $nome = trim((string) ($in['name'] ?? ''));
    if ($nome === '') {
        json_out(['ok' => false, 'error' => 'Nome é obrigatório.'], 400);
    }
    $tid = new_id();
    $st = $pdo->prepare(
        'INSERT INTO tav_teachers (id, name, phone, email, active, hourly_rate, professor_link_id) VALUES (?,?,?,?,?,?,?)'
    );
    $st->execute([
        $tid,
        $nome,
        trim((string) ($in['phone'] ?? '')),
        trim((string) ($in['email'] ?? '')),
        array_key_exists('active', $in) ? (!empty($in['active']) ? 1 : 0) : 1,
        (float) ($in['hourlyRate'] ?? 0),
        isset($in['professorLinkId']) && $in['professorLinkId'] !== '' ? (string) $in['professorLinkId'] : null,
    ]);
    json_out(['ok' => true, 'id' => $tid]);
}

if ($method === 'DELETE') {
    tav_require_admin();
    $in = json_input();
    $id = trim((string) ($in['id'] ?? ''));
    if ($id === '') {
        json_out(['ok' => false, 'error' => 'id obrigatório.'], 400);
    }
    $chk = $pdo->prepare('SELECT 1 FROM tav_classes WHERE teacher_id = ?');
    $chk->execute([$id]);
    if ($chk->fetch()) {
        json_out(['ok' => false, 'error' => 'Professor possui aulas cadastradas.'], 400);
    }
    $pdo->prepare('DELETE FROM tav_teachers WHERE id = ?')->execute([$id]);
    json_out(['ok' => true]);
}

json_out(['ok' => false, 'error' => 'Método não permitido.'], 405);
