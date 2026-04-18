<?php
declare(strict_types=1);

require __DIR__ . '/_bootstrap.php';

require_method('GET');

$pdo = db();
$fid = trim((string) ($_GET['filialId'] ?? ''));

if ($fid === '') {
    $rows = $pdo->query(
        'SELECT p.id, p.filial_id, p.nome, p.whatsapp, p.instagram, f.nome AS filial_nome
         FROM patrocinadores p
         JOIN filiais f ON f.id = p.filial_id
         ORDER BY f.nome COLLATE NOCASE, p.nome COLLATE NOCASE'
    )->fetchAll();
    $list = [];
    foreach ($rows as $r) {
        $o = row_patrocinador($r);
        $o['filialNome'] = $r['filial_nome'];
        $list[] = $o;
    }
    json_out(['ok' => true, 'patrocinadores' => $list]);
}

$st = $pdo->prepare('SELECT id, filial_id, nome, whatsapp, instagram FROM patrocinadores WHERE filial_id = ?');
$st->execute([$fid]);
$rows = $st->fetchAll();
json_out(['ok' => true, 'patrocinadores' => array_map('row_patrocinador', $rows)]);
