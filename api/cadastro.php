<?php
declare(strict_types=1);

require __DIR__ . '/_bootstrap.php';
require_once dirname(__DIR__) . DIRECTORY_SEPARATOR . 'lib' . DIRECTORY_SEPARATOR . 'cadastro_upload.php';

require_method('POST');

$ct = strtolower((string) ($_SERVER['CONTENT_TYPE'] ?? ''));
$multipart = str_contains($ct, 'multipart/form-data');

if ($multipart) {
    $filialId = trim((string) ($_POST['filialId'] ?? ''));
    $nome = trim((string) ($_POST['nome'] ?? ''));
    $email = trim((string) ($_POST['email'] ?? ''));
    $telefone = trim((string) ($_POST['telefone'] ?? ''));
    $dataNascimento = (string) ($_POST['dataNascimento'] ?? '');
    $faixa = (string) ($_POST['faixa'] ?? '');
    $pesoSexo = isset($_POST['pesoSexo']) && $_POST['pesoSexo'] !== '' ? (string) $_POST['pesoSexo'] : null;
    $pesoDivisao = isset($_POST['pesoDivisao']) && $_POST['pesoDivisao'] !== '' ? (string) $_POST['pesoDivisao'] : null;
    $categoriaPeso = (string) ($_POST['categoriaPeso'] ?? '');
    $pesoKgRaw = $_POST['pesoKg'] ?? null;
    $whatsapp = (string) ($_POST['whatsapp'] ?? '');
    $instagram = (string) ($_POST['instagram'] ?? '');
    $observacoes = trim((string) ($_POST['observacoes'] ?? ''));
    $cpf = preg_replace('/\D+/', '', (string) ($_POST['cpf'] ?? ''));
    if (strlen($cpf) > 14) {
        $cpf = substr($cpf, 0, 14);
    }
    $rg = trim((string) ($_POST['rg'] ?? ''));
    if (strlen($rg) > 32) {
        $rg = substr($rg, 0, 32);
    }
} else {
    $in = json_input();
    $filialId = trim((string) ($in['filialId'] ?? ''));
    $nome = trim((string) ($in['nome'] ?? ''));
    $email = trim((string) ($in['email'] ?? ''));
    $telefone = trim((string) ($in['telefone'] ?? ''));
    $dataNascimento = (string) ($in['dataNascimento'] ?? '');
    $faixa = (string) ($in['faixa'] ?? '');
    $pesoSexo = isset($in['pesoSexo']) && $in['pesoSexo'] !== '' && $in['pesoSexo'] !== null
        ? (string) $in['pesoSexo']
        : null;
    $pesoDivisao = isset($in['pesoDivisao']) && $in['pesoDivisao'] !== '' && $in['pesoDivisao'] !== null
        ? (string) $in['pesoDivisao']
        : null;
    $categoriaPeso = (string) ($in['categoriaPeso'] ?? '');
    $pesoKgRaw = $in['pesoKg'] ?? null;
    $whatsapp = (string) ($in['whatsapp'] ?? '');
    $instagram = (string) ($in['instagram'] ?? '');
    $observacoes = trim((string) ($in['observacoes'] ?? ''));
    $cpf = preg_replace('/\D+/', '', (string) ($in['cpf'] ?? ''));
    if (strlen($cpf) > 14) {
        $cpf = substr($cpf, 0, 14);
    }
    $rg = trim((string) ($in['rg'] ?? ''));
    if (strlen($rg) > 32) {
        $rg = substr($rg, 0, 32);
    }
}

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

$pesoKgSql = null;
if ($pesoKgRaw !== '' && $pesoKgRaw !== null) {
    $pesoKgSql = is_numeric($pesoKgRaw) ? (float) $pesoKgRaw : null;
}

$id = new_id();
$now = (new DateTimeImmutable('now'))->format(DateTimeInterface::ATOM);

$fotoAluno = null;
$docCpfF = null;
$docCpfV = null;
$docRgF = null;
$docRgV = null;

if ($multipart) {
    $fileOrEmpty = static function (string $key): array {
        return isset($_FILES[$key]) && is_array($_FILES[$key]) ? $_FILES[$key] : ['error' => UPLOAD_ERR_NO_FILE];
    };
    try {
        $fotoAluno = cadastro_salvar_imagem($id, 'foto_aluno', $fileOrEmpty('foto_aluno'));
        $docCpfF = cadastro_salvar_imagem($id, 'doc_cpf_frente', $fileOrEmpty('doc_cpf_frente'));
        $docCpfV = cadastro_salvar_imagem($id, 'doc_cpf_verso', $fileOrEmpty('doc_cpf_verso'));
        $docRgF = cadastro_salvar_imagem($id, 'doc_rg_frente', $fileOrEmpty('doc_rg_frente'));
        $docRgV = cadastro_salvar_imagem($id, 'doc_rg_verso', $fileOrEmpty('doc_rg_verso'));
    } catch (Throwable $e) {
        cadastro_remover_pasta_atleta($id);
        json_out(['ok' => false, 'error' => $e->getMessage()], 400);
    }
}

$cpfDb = $cpf !== '' ? $cpf : null;
$rgDb = $rg !== '' ? $rg : null;

try {
    $pdo->beginTransaction();
    $st = $pdo->prepare(
        'INSERT INTO atletas (
            id, filial_id, professor_id, nome, email, telefone, data_nascimento, faixa,
            peso_sexo, peso_divisao, categoria_peso, peso_kg, whatsapp, instagram, observacoes, status, criado_em,
            foto_aluno, cpf, rg, doc_cpf_frente, doc_cpf_verso, doc_rg_frente, doc_rg_verso
        ) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,\'pendente\',?,?,?,?,?,?,?,?)'
    );

    $st->execute([
        $id,
        $filialId,
        $professorId,
        $nome,
        $email,
        $telefone,
        $dataNascimento,
        $faixa,
        $pesoSexo,
        $pesoDivisao,
        $categoriaPeso,
        $pesoKgSql,
        $whatsapp,
        $instagram,
        $observacoes,
        $now,
        $fotoAluno,
        $cpfDb,
        $rgDb,
        $docCpfF,
        $docCpfV,
        $docRgF,
        $docRgV,
    ]);
    $pdo->commit();
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    cadastro_remover_pasta_atleta($id);
    json_out(['ok' => false, 'error' => 'Não foi possível salvar o cadastro.'], 500);
}

$st2 = $pdo->prepare(
    'SELECT id, filial_id, professor_id, nome, email, telefone, data_nascimento, faixa,
            peso_sexo, peso_divisao, categoria_peso, peso_kg, whatsapp, instagram, observacoes, status, criado_em,
            foto_aluno, cpf, rg, doc_cpf_frente, doc_cpf_verso, doc_rg_frente, doc_rg_verso
     FROM atletas WHERE id = ?'
);
$st2->execute([$id]);
json_out(['ok' => true, 'atleta' => row_atleta($st2->fetch())]);
