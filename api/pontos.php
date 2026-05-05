<?php
declare(strict_types=1);

require __DIR__ . '/_bootstrap.php';
require_once dirname(__DIR__) . DIRECTORY_SEPARATOR . 'lib' . DIRECTORY_SEPARATOR . 'ponto_upload.php';

$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? '');

if ($method === 'GET') {
    $pdo = db();

    if (session_admin_master()) {
        $st = $pdo->query(
            'SELECT p.id, p.filial_id, p.professor_id, p.auxiliar_id, p.registro_em, p.foto_path,
                    f.nome AS filial_nome,
                    CASE WHEN p.professor_id IS NOT NULL THEN \'professor\' ELSE \'auxiliar\' END AS staff_tipo,
                    COALESCE(pr.nome, ax.nome) AS staff_nome
             FROM pontos p
             JOIN filiais f ON f.id = p.filial_id
             LEFT JOIN professores pr ON pr.id = p.professor_id
             LEFT JOIN auxiliares ax ON ax.id = p.auxiliar_id
             ORDER BY datetime(p.registro_em) DESC
             LIMIT 500'
        );
        $rows = $st->fetchAll() ?: [];
        json_out(['ok' => true, 'pontos' => array_map('row_ponto', $rows)]);
    }

    $s = session_filial_staff();
    if ($s === null) {
        json_out(['ok' => false, 'error' => 'Não autenticado.'], 401);
    }

    if (!empty($s['professorId'])) {
        $st = $pdo->prepare(
            'SELECT p.id, p.filial_id, p.professor_id, p.auxiliar_id, p.registro_em, p.foto_path,
                    f.nome AS filial_nome,
                    \'professor\' AS staff_tipo,
                    pr.nome AS staff_nome
             FROM pontos p
             JOIN filiais f ON f.id = p.filial_id
             LEFT JOIN professores pr ON pr.id = p.professor_id
             WHERE p.filial_id = ? AND p.professor_id = ?
             ORDER BY datetime(p.registro_em) DESC
             LIMIT 200'
        );
        $st->execute([$s['filialId'], $s['professorId']]);
    } else {
        $st = $pdo->prepare(
            'SELECT p.id, p.filial_id, p.professor_id, p.auxiliar_id, p.registro_em, p.foto_path,
                    f.nome AS filial_nome,
                    \'auxiliar\' AS staff_tipo,
                    ax.nome AS staff_nome
             FROM pontos p
             JOIN filiais f ON f.id = p.filial_id
             LEFT JOIN auxiliares ax ON ax.id = p.auxiliar_id
             WHERE p.filial_id = ? AND p.auxiliar_id = ?
             ORDER BY datetime(p.registro_em) DESC
             LIMIT 200'
        );
        $st->execute([$s['filialId'], $s['auxiliarId']]);
    }
    $rows = $st->fetchAll() ?: [];
    json_out(['ok' => true, 'pontos' => array_map('row_ponto', $rows)]);
}

if ($method === 'POST') {
    $s = session_filial_staff();
    if ($s === null) {
        json_out(['ok' => false, 'error' => 'Apenas professor ou auxiliar logado pode registrar ponto.'], 403);
    }

    $f = isset($_FILES['foto']) && is_array($_FILES['foto']) ? $_FILES['foto'] : null;
    if ($f === null) {
        json_out(['ok' => false, 'error' => 'Foto obrigatória.'], 400);
    }

    $pdo = db();
    $id = new_id();
    $now = (new DateTimeImmutable('now'))->format(DateTimeInterface::ATOM);
    $prof = $s['professorId'];
    $aux = $s['auxiliarId'];

    try {
        $path = ponto_salvar_selfie($s['filialId'], $id, $f);
    } catch (Throwable $e) {
        json_out(['ok' => false, 'error' => $e->getMessage()], 400);
    }

    try {
        $st = $pdo->prepare(
            'INSERT INTO pontos (id, filial_id, professor_id, auxiliar_id, registro_em, foto_path) VALUES (?,?,?,?,?,?)'
        );
        $st->execute([$id, $s['filialId'], $prof, $aux, $now, $path]);
    } catch (Throwable $e) {
        $full = dirname(__DIR__) . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $path);
        if (is_file($full)) {
            @unlink($full);
        }
        json_out(['ok' => false, 'error' => 'Não foi possível salvar o registro.'], 500);
    }

    $st2 = $pdo->prepare(
        'SELECT p.id, p.filial_id, p.professor_id, p.auxiliar_id, p.registro_em, p.foto_path,
                f.nome AS filial_nome,
                CASE WHEN p.professor_id IS NOT NULL THEN \'professor\' ELSE \'auxiliar\' END AS staff_tipo,
                COALESCE(pr.nome, ax.nome) AS staff_nome
         FROM pontos p
         JOIN filiais f ON f.id = p.filial_id
         LEFT JOIN professores pr ON pr.id = p.professor_id
         LEFT JOIN auxiliares ax ON ax.id = p.auxiliar_id
         WHERE p.id = ?'
    );
    $st2->execute([$id]);
    $row = $st2->fetch();
    if (!$row) {
        json_out(['ok' => true, 'ponto' => null]);
    }
    json_out(['ok' => true, 'ponto' => row_ponto($row)]);
}

json_out(['ok' => false, 'error' => 'Método não permitido.'], 405);
