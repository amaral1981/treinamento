<?php
declare(strict_types=1);

require __DIR__ . '/_bootstrap.php';

require_method('GET');

$s = session_professor();
if ($s === null) {
    json_out(['ok' => false, 'error' => 'Não autenticado.'], 401);
}

$pdo = db();
$st = $pdo->prepare(
    'SELECT id, filial_id, professor_id, nome, email, telefone, data_nascimento, faixa,
            peso_sexo, peso_divisao, categoria_peso, peso_kg, whatsapp, instagram, observacoes, status, criado_em,
            foto_aluno, cpf, rg, doc_cpf_frente, doc_cpf_verso, doc_rg_frente, doc_rg_verso
     FROM atletas WHERE filial_id = ? ORDER BY datetime(criado_em) DESC'
);
$st->execute([$s['filialId']]);
$rows = $st->fetchAll();
json_out(['ok' => true, 'atletas' => array_map('row_atleta', $rows)]);
