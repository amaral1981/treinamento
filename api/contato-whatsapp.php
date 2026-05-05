<?php
declare(strict_types=1);

require __DIR__ . '/_bootstrap.php';

require_method('POST');

$s = session_filial_staff();
if ($s === null) {
    json_out(['ok' => false, 'error' => 'Não autenticado.'], 401);
}

$in = json_input();
$raw = preg_replace('/\D+/', '', (string) ($in['whatsapp'] ?? ''));
if (strlen($raw) < 10 || strlen($raw) > 15) {
    json_out(['ok' => false, 'error' => 'WhatsApp com DDI e DDD (10 a 15 dígitos).'], 400);
}

$pdo = db();

if (!empty($_SESSION['professor_id'])) {
    $pdo->prepare('UPDATE professores SET whatsapp = ? WHERE id = ?')
        ->execute([$raw, (string) $_SESSION['professor_id']]);
    json_out(['ok' => true, 'whatsapp' => $raw]);
}

if (!empty($_SESSION['auxiliar_id'])) {
    $pdo->prepare('UPDATE auxiliares SET whatsapp = ? WHERE id = ?')
        ->execute([$raw, (string) $_SESSION['auxiliar_id']]);
    json_out(['ok' => true, 'whatsapp' => $raw]);
}

json_out(['ok' => false, 'error' => 'Sessão inválida.'], 400);
