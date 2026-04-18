<?php
declare(strict_types=1);

require __DIR__ . '/_bootstrap.php';

require_method('POST');

$in = json_input();
$email = trim((string) ($in['email'] ?? ''));
$filialId = trim((string) ($in['filialId'] ?? ''));

if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    json_out(['ok' => false, 'error' => 'Informe um e-mail válido.'], 400);
}

$emailNorm = strtolower($email);

$pdo = db();

$sql = 'SELECT a.nome, a.status, a.criado_em, f.nome AS filial_nome
        FROM atletas a
        JOIN filiais f ON f.id = a.filial_id
        WHERE a.email IS NOT NULL AND trim(a.email) != \'\' AND lower(trim(a.email)) = ?';
$params = [$emailNorm];

if ($filialId !== '') {
    $sql .= ' AND a.filial_id = ?';
    $params[] = $filialId;
}

$sql .= ' ORDER BY datetime(a.criado_em) DESC';

$st = $pdo->prepare($sql);
$st->execute($params);
$rows = $st->fetchAll();

$out = [];
foreach ($rows as $r) {
    $out[] = [
        'nome' => $r['nome'],
        'status' => $r['status'],
        'criadoEm' => $r['criado_em'],
        'filialNome' => $r['filial_nome'],
    ];
}

json_out(['ok' => true, 'inscricoes' => $out]);
