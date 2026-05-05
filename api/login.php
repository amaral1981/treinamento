<?php
declare(strict_types=1);

require __DIR__ . '/_bootstrap.php';

require_method('POST');

$in = json_input();
$email = trim((string) ($in['email'] ?? ''));
$senha = (string) ($in['senha'] ?? '');
$professorIdEscolhido = isset($in['professorId']) ? (string) $in['professorId'] : '';

if ($email === '' || $senha === '') {
    json_out(['ok' => false, 'error' => 'E-mail e senha são obrigatórios.'], 400);
}

$pdo = db();
$modo = (string) ($in['modo'] ?? '');

if ($modo === 'admin_master') {
    $st = $pdo->prepare('SELECT id, nome, email, senha_hash FROM adm_master WHERE lower(email) = lower(?)');
    $st->execute([$email]);
    $adm = $st->fetch();
    if (!$adm || !password_verify($senha, $adm['senha_hash'])) {
        json_out(['ok' => false, 'error' => 'invalid'], 401);
    }
    unset($_SESSION['professor_id'], $_SESSION['auxiliar_id'], $_SESSION['filial_id']);
    $_SESSION['admin_master_id'] = (string) $adm['id'];
    json_out([
        'ok' => true,
        'papel' => 'admin_master',
        'adminMaster' => row_admin_master_public($adm),
    ]);
}

$st = $pdo->prepare(
    'SELECT p.id, p.filial_id, p.nome, p.email, p.senha_hash, p.whatsapp, f.nome AS filial_nome, f.cidade AS filial_cidade
     FROM professores p
     JOIN filiais f ON f.id = p.filial_id
     WHERE lower(p.email) = lower(?)'
);
$st->execute([$email]);
$matches = $st->fetchAll();

$valid = [];
foreach ($matches as $m) {
    if (password_verify($senha, $m['senha_hash'])) {
        $valid[] = $m;
    }
}

if (count($valid) > 0) {
    if ($professorIdEscolhido !== '') {
        $chosen = null;
        foreach ($valid as $m) {
            if ($m['id'] === $professorIdEscolhido) {
                $chosen = $m;
                break;
            }
        }
        if ($chosen === null) {
            json_out(['ok' => false, 'error' => 'Professor inválido para este login.'], 400);
        }
        unset($_SESSION['auxiliar_id'], $_SESSION['admin_master_id']);
        $_SESSION['professor_id'] = $chosen['id'];
        $_SESSION['filial_id'] = $chosen['filial_id'];
        json_out([
            'ok' => true,
            'papel' => 'professor',
            'professor' => row_professor($chosen),
            'filial' => row_filial([
                'id' => $chosen['filial_id'],
                'nome' => $chosen['filial_nome'],
                'cidade' => $chosen['filial_cidade'],
            ]),
        ]);
    }

    if (count($valid) > 1) {
        $options = [];
        foreach ($valid as $m) {
            $options[] = [
                'professorId' => $m['id'],
                'filialNome' => $m['filial_nome'],
                'filialCidade' => $m['filial_cidade'],
            ];
        }
        json_out(['ok' => false, 'choose' => true, 'options' => $options]);
    }

    $m = $valid[0];
    unset($_SESSION['auxiliar_id'], $_SESSION['admin_master_id']);
    $_SESSION['professor_id'] = $m['id'];
    $_SESSION['filial_id'] = $m['filial_id'];
    json_out([
        'ok' => true,
        'papel' => 'professor',
        'professor' => row_professor($m),
        'filial' => row_filial([
            'id' => $m['filial_id'],
            'nome' => $m['filial_nome'],
            'cidade' => $m['filial_cidade'],
        ]),
    ]);
}

$stA = $pdo->prepare(
    'SELECT a.id, a.filial_id, a.professor_id, a.nome, a.email, a.senha_hash, a.whatsapp, f.nome AS filial_nome, f.cidade AS filial_cidade
     FROM auxiliares a
     JOIN filiais f ON f.id = a.filial_id
     WHERE lower(a.email) = lower(?)'
);
$stA->execute([$email]);
$auxRows = $stA->fetchAll();

foreach ($auxRows as $a) {
    if (!password_verify($senha, $a['senha_hash'])) {
        continue;
    }
    unset($_SESSION['professor_id'], $_SESSION['admin_master_id']);
    $_SESSION['auxiliar_id'] = $a['id'];
    $_SESSION['filial_id'] = $a['filial_id'];
    json_out([
        'ok' => true,
        'papel' => 'auxiliar',
        'auxiliar' => row_auxiliar($a),
        'filial' => row_filial([
            'id' => $a['filial_id'],
            'nome' => $a['filial_nome'],
            'cidade' => $a['filial_cidade'],
        ]),
    ]);
}

json_out(['ok' => false, 'error' => 'invalid'], 401);
