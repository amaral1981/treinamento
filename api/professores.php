<?php
declare(strict_types=1);

require __DIR__ . '/_bootstrap.php';

$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $rows = $pdo->query(
        'SELECT id, filial_id, nome, email FROM professores ORDER BY nome COLLATE NOCASE'
    )->fetchAll();
    json_out(['ok' => true, 'professores' => array_map('row_professor', $rows)]);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $in = json_input();
    $filialId = trim((string) ($in['filialId'] ?? ''));
    $nome = trim((string) ($in['nome'] ?? ''));
    $email = trim((string) ($in['email'] ?? ''));
    $senha = (string) ($in['senha'] ?? '');

    if ($filialId === '' || $nome === '' || $email === '' || $senha === '') {
        json_out(['ok' => false, 'error' => 'Filial, nome, e-mail e senha são obrigatórios.'], 400);
    }

    $chkF = $pdo->prepare('SELECT 1 FROM filiais WHERE id = ?');
    $chkF->execute([$filialId]);
    if (!$chkF->fetch()) {
        json_out(['ok' => false, 'error' => 'Filial inválida.'], 400);
    }

    $id = new_id();
    $hash = password_hash($senha, PASSWORD_DEFAULT);
    $st = $pdo->prepare(
        'INSERT INTO professores (id, filial_id, nome, email, senha_hash) VALUES (?,?,?,?,?)'
    );
    try {
        $st->execute([$id, $filialId, $nome, $email, $hash]);
    } catch (PDOException $e) {
        if ($e->getCode() === '23000' || str_contains($e->getMessage(), 'UNIQUE')) {
            json_out(['ok' => false, 'error' => 'Já existe um professor com este e-mail.'], 409);
        }
        throw $e;
    }

    $row = [
        'id' => $id,
        'filial_id' => $filialId,
        'nome' => $nome,
        'email' => $email,
    ];
    json_out(['ok' => true, 'professor' => row_professor($row)]);
}

json_out(['ok' => false, 'error' => 'Método não permitido.'], 405);
