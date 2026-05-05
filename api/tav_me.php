<?php
declare(strict_types=1);

require __DIR__ . '/tav_bootstrap.php';

require_method('GET');

$pdo = db();
$out = [
    'isAdmin' => session_admin_master(),
    'isProfessor' => !empty($_SESSION['professor_id']),
    'professorId' => !empty($_SESSION['professor_id']) ? (string) $_SESSION['professor_id'] : null,
    'teacher' => null,
];
$t = tav_teacher_for_professor_session($pdo);
if ($t) {
    $out['teacher'] = [
        'id' => $t['id'],
        'name' => $t['name'],
        'email' => $t['email'],
        'phone' => $t['phone'],
        'hourlyRate' => (float) ($t['hourly_rate'] ?? 0),
    ];
}
json_out(['ok' => true, 'tav' => $out]);
