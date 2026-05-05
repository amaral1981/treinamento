<?php
declare(strict_types=1);

require __DIR__ . '/_bootstrap.php';

require_method('GET');

$s = session_filial_staff();
if ($s === null) {
    json_out(['ok' => false, 'error' => 'Não autenticado.'], 401);
}

$pdo = db();
json_out([
    'ok' => true,
    'professores' => professores_filial_com_whatsapp($pdo, $s['filialId']),
]);
