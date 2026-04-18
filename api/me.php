<?php
declare(strict_types=1);

require __DIR__ . '/_bootstrap.php';

require_method('GET');

$pdo = db();

if (!empty($_SESSION['professor_id']) && !empty($_SESSION['filial_id'])) {
    $st = $pdo->prepare(
        'SELECT p.id, p.filial_id, p.nome, p.email, f.nome AS filial_nome, f.cidade AS filial_cidade
         FROM professores p
         JOIN filiais f ON f.id = p.filial_id
         WHERE p.id = ?'
    );
    $st->execute([(string) $_SESSION['professor_id']]);
    $m = $st->fetch();
    if (!$m) {
        $_SESSION = [];
        json_out(['ok' => true, 'sessao' => null]);
    }
    json_out([
        'ok' => true,
        'sessao' => [
            'papel' => 'professor',
            'professorId' => $m['id'],
            'auxiliarId' => null,
            'filialId' => $m['filial_id'],
            'nome' => $m['nome'],
            'filial' => row_filial([
                'id' => $m['filial_id'],
                'nome' => $m['filial_nome'],
                'cidade' => $m['filial_cidade'],
            ]),
        ],
    ]);
}

if (!empty($_SESSION['auxiliar_id']) && !empty($_SESSION['filial_id'])) {
    $st = $pdo->prepare(
        'SELECT a.id, a.filial_id, a.professor_id, a.nome, a.email, f.nome AS filial_nome, f.cidade AS filial_cidade
         FROM auxiliares a
         JOIN filiais f ON f.id = a.filial_id
         WHERE a.id = ?'
    );
    $st->execute([(string) $_SESSION['auxiliar_id']]);
    $m = $st->fetch();
    if (!$m) {
        $_SESSION = [];
        json_out(['ok' => true, 'sessao' => null]);
    }
    json_out([
        'ok' => true,
        'sessao' => [
            'papel' => 'auxiliar',
            'professorId' => null,
            'auxiliarId' => $m['id'],
            'filialId' => $m['filial_id'],
            'nome' => $m['nome'],
            'filial' => row_filial([
                'id' => $m['filial_id'],
                'nome' => $m['filial_nome'],
                'cidade' => $m['filial_cidade'],
            ]),
        ],
    ]);
}

json_out(['ok' => true, 'sessao' => null]);
