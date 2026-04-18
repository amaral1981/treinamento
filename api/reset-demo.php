<?php
declare(strict_types=1);

require __DIR__ . '/_bootstrap.php';

require_method('POST');

reset_demo_data(db());
$_SESSION = [];
json_out(['ok' => true]);
