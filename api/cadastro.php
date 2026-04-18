<?php
declare(strict_types=1);

require __DIR__ . '/_bootstrap.php';

require_method('POST');

$in = json_input();
$filialId = (string) ($in['filialId'] ?? '');
$nome = trim((string) ($in['nome'] ?? ''));

if ($filialId === '' || $nome === '') {
    json_out(['ok' => false, 'error' => 'Filial e nome são obrigatórios.'], 400);
}

$pdo = db();

$chk = $pdo->prepare('SELECT id FROM filiais WHERE id = ?');
$chk->execute([$filialId]);
if (!$chk->fetch()) {
    json_out(['ok' => false, 'error' => 'Filial inválida.'], 400);
}

$stProf = $pdo->prepare('SELECT id FROM professores WHERE filial_id = ? ORDER BY nome COLLATE NOCASE LIMIT 1');
$stProf->execute([$filialId]);
$profRow = $stProf->fetch();
$professorId = $profRow ? (string) $profRow['id'] : null;

$pesoKg = $in['pesoKg'] ?? null;
if ($pesoKg === '' || $pesoKg === null) {
    $pesoKgSql = null;
} else {
    $pesoKgSql = is_numeric($pesoKg) ? (float) $pesoKg : null;
}

$id = new_id();
$now = (new DateTimeImmutable('now'))->format(DateTimeInterface::ATOM);

$st = $pdo->prepare(
    'INSERT INTO atletas (
        id, filial_id, professor_id, nome, email, telefone, data_nascimento, faixa,
        peso_sexo, peso_divisao, categoria_peso, peso_kg, whatsapp, instagram, observacoes, status, criado_em
    ) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,\'pendente\',?)'
);

$st->execute([
    $id,
    $filialId,
    $professorId,
    $nome,
    trim((string) ($in['email'] ?? '')),
    trim((string) ($in['telefone'] ?? '')),
    (string) ($in['dataNascimento'] ?? ''),
    (string) ($in['faixa'] ?? ''),
    (isset($in['pesoSexo']) && $in['pesoSexo'] !== '' && $in['pesoSexo'] !== null)
        ? (string) $in['pesoSexo']
        : null,
    (isset($in['pesoDivisao']) && $in['pesoDivisao'] !== '' && $in['pesoDivisao'] !== null)
        ? (string) $in['pesoDivisao']
        : null,
    (string) ($in['categoriaPeso'] ?? ''),
    $pesoKgSql,
    (string) ($in['whatsapp'] ?? ''),
    (string) ($in['instagram'] ?? ''),
    trim((string) ($in['observacoes'] ?? '')),
    $now,
]);

$st2 = $pdo->prepare(
    'SELECT id, filial_id, professor_id, nome, email, telefone, data_nascimento, faixa,
            peso_sexo, peso_divisao, categoria_peso, peso_kg, whatsapp, instagram, observacoes, status, criado_em
     FROM atletas WHERE id = ?'
);
$st2->execute([$id]);
json_out(['ok' => true, 'atleta' => row_atleta($st2->fetch())]);
