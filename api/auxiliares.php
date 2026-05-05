<?php
declare(strict_types=1);

require __DIR__ . '/_bootstrap.php';

$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $rows = $pdo->query(
        'SELECT a.id, a.filial_id, a.professor_id, a.nome, a.email, p.nome AS professor_nome
         FROM auxiliares a
         JOIN professores p ON p.id = a.professor_id
         ORDER BY a.nome COLLATE NOCASE'
    )->fetchAll();
    $list = [];
    foreach ($rows as $r) {
        $o = row_auxiliar($r);
        $o['professorNome'] = $r['professor_nome'];
        $list[] = $o;
    }
    json_out(['ok' => true, 'auxiliares' => $list]);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!session_admin_master()) {
        json_out(['ok' => false, 'error' => 'Acesso restrito ao administrador da matriz.'], 403);
    }
    $in = json_input();
    $action = (string) ($in['action'] ?? '');

    if ($action === 'delete') {
        $id = trim((string) ($in['id'] ?? ''));
        if ($id === '') {
            json_out(['ok' => false, 'error' => 'id obrigatório.'], 400);
        }
        $chk = $pdo->prepare('SELECT 1 FROM auxiliares WHERE id = ?');
        $chk->execute([$id]);
        if (!$chk->fetch()) {
            json_out(['ok' => false, 'error' => 'Auxiliar não encontrado.'], 404);
        }
        $pdo->prepare('DELETE FROM auxiliares WHERE id = ?')->execute([$id]);
        json_out(['ok' => true]);
    }

    $filialId = trim((string) ($in['filialId'] ?? ''));
    $professorId = trim((string) ($in['professorId'] ?? ''));
    $nome = trim((string) ($in['nome'] ?? ''));
    $email = trim((string) ($in['email'] ?? ''));
    $senha = (string) ($in['senha'] ?? '');

    if ($filialId === '' || $professorId === '' || $nome === '' || $email === '' || $senha === '') {
        json_out(['ok' => false, 'error' => 'Filial, professor, nome, e-mail e senha são obrigatórios.'], 400);
    }

    $chk = $pdo->prepare('SELECT id FROM professores WHERE id = ? AND filial_id = ?');
    $chk->execute([$professorId, $filialId]);
    if (!$chk->fetch()) {
        json_out(['ok' => false, 'error' => 'Professor inválido para esta filial.'], 400);
    }

    $id = new_id();
    $hash = password_hash($senha, PASSWORD_DEFAULT);
    $st = $pdo->prepare(
        'INSERT INTO auxiliares (id, filial_id, professor_id, nome, email, senha_hash) VALUES (?,?,?,?,?,?)'
    );
    try {
        $st->execute([$id, $filialId, $professorId, $nome, $email, $hash]);
    } catch (PDOException $e) {
        if ($e->getCode() === '23000' || str_contains($e->getMessage(), 'UNIQUE')) {
            json_out(['ok' => false, 'error' => 'Já existe um auxiliar com este e-mail.'], 409);
        }
        throw $e;
    }

    $row = [
        'id' => $id,
        'filial_id' => $filialId,
        'professor_id' => $professorId,
        'nome' => $nome,
        'email' => $email,
    ];
    json_out(['ok' => true, 'auxiliar' => row_auxiliar($row)]);
}

json_out(['ok' => false, 'error' => 'Método não permitido.'], 405);
