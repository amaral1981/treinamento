<?php
declare(strict_types=1);

require __DIR__ . '/_bootstrap.php';

$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $rows = $pdo->query('SELECT id, nome, cidade FROM filiais ORDER BY nome COLLATE NOCASE')->fetchAll();
    json_out(['ok' => true, 'filiais' => array_map('row_filial', $rows)]);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $in = json_input();
    $nome = trim((string) ($in['nome'] ?? ''));
    $cidade = trim((string) ($in['cidade'] ?? ''));
    if ($nome === '' || $cidade === '') {
        json_out(['ok' => false, 'error' => 'Nome e cidade são obrigatórios.'], 400);
    }
    $id = new_id();
    $st = $pdo->prepare('INSERT INTO filiais (id, nome, cidade) VALUES (?,?,?)');
    $st->execute([$id, $nome, $cidade]);
    json_out(['ok' => true, 'filial' => row_filial(['id' => $id, 'nome' => $nome, 'cidade' => $cidade])]);
}

json_out(['ok' => false, 'error' => 'Método não permitido.'], 405);
