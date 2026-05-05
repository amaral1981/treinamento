<?php
declare(strict_types=1);

require __DIR__ . '/_bootstrap.php';

$s = session_professor();
if ($s === null) {
    json_out(['ok' => false, 'error' => 'Não autenticado.'], 401);
}

$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $id = (string) ($_GET['id'] ?? '');
    if ($id === '') {
        json_out(['ok' => false, 'error' => 'id obrigatório.'], 400);
    }
    $st = $pdo->prepare(
        'SELECT id, filial_id, professor_id, nome, email, telefone, data_nascimento, faixa,
                peso_sexo, peso_divisao, categoria_peso, peso_kg, whatsapp, instagram, observacoes, status, criado_em,
                foto_aluno, cpf, rg, doc_cpf_frente, doc_cpf_verso, doc_rg_frente, doc_rg_verso
         FROM atletas WHERE id = ?'
    );
    $st->execute([$id]);
    $r = $st->fetch();
    if (!$r || $r['filial_id'] !== $s['filialId']) {
        json_out(['ok' => false, 'error' => 'Não encontrado.'], 404);
    }
    json_out(['ok' => true, 'atleta' => row_atleta($r)]);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $in = json_input();
    $id = (string) ($in['id'] ?? '');
    $status = (string) ($in['status'] ?? '');
    if ($id === '' || !in_array($status, ['aprovado', 'rejeitado', 'pendente'], true)) {
        json_out(['ok' => false, 'error' => 'Dados inválidos.'], 400);
    }
    $st = $pdo->prepare('SELECT filial_id FROM atletas WHERE id = ?');
    $st->execute([$id]);
    $r = $st->fetch();
    if (!$r || $r['filial_id'] !== $s['filialId']) {
        json_out(['ok' => false, 'error' => 'Não encontrado.'], 404);
    }
    $up = $pdo->prepare('UPDATE atletas SET status = ? WHERE id = ?');
    $up->execute([$status, $id]);
    $st2 = $pdo->prepare(
        'SELECT id, filial_id, professor_id, nome, email, telefone, data_nascimento, faixa,
                peso_sexo, peso_divisao, categoria_peso, peso_kg, whatsapp, instagram, observacoes, status, criado_em,
                foto_aluno, cpf, rg, doc_cpf_frente, doc_cpf_verso, doc_rg_frente, doc_rg_verso
         FROM atletas WHERE id = ?'
    );
    $st2->execute([$id]);
    $row = $st2->fetch();
    json_out(['ok' => true, 'atleta' => row_atleta($row)]);
}

json_out(['ok' => false, 'error' => 'Método não permitido.'], 405);
