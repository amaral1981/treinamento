<?php
declare(strict_types=1);

require __DIR__ . '/_bootstrap.php';

require_method('POST');

if (!session_admin_master()) {
    json_out(['ok' => false, 'error' => 'Apenas o administrador da matriz pode restaurar os dados de exemplo.'], 403);
}

reset_demo_data(db());
$_SESSION = [];
json_out(['ok' => true]);
