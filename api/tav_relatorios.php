<?php
declare(strict_types=1);

require __DIR__ . '/tav_bootstrap.php';

require_method('GET');

tav_require_admin();

$pdo = db();

$sql = 'SELECT c.*, a.id AS att_id, a.checkin_time, a.checkout_time, a.total_hours, a.status AS att_status
        FROM tav_classes c
        LEFT JOIN tav_class_attendance a ON a.class_id = c.id
        WHERE 1=1';
$params = [];
$tf = trim((string) ($_GET['teacherId'] ?? ''));
if ($tf !== '') {
    $sql .= ' AND c.teacher_id = ?';
    $params[] = $tf;
}
$d0 = trim((string) ($_GET['dateFrom'] ?? ''));
$d1 = trim((string) ($_GET['dateTo'] ?? ''));
if ($d0 !== '') {
    $sql .= ' AND c.class_date >= ?';
    $params[] = $d0;
}
if ($d1 !== '') {
    $sql .= ' AND c.class_date <= ?';
    $params[] = $d1;
}
$mod = trim((string) ($_GET['modality'] ?? ''));
if ($mod !== '') {
    $sql .= ' AND c.modality LIKE ?';
    $params[] = '%' . $mod . '%';
}
$sql .= ' ORDER BY c.class_date DESC, c.scheduled_start_time DESC';

$st = $pdo->prepare($sql);
$st->execute($params);
$raw = $st->fetchAll() ?: [];

$stF = trim((string) ($_GET['status'] ?? ''));

$classes = [];
foreach ($raw as $row) {
    $c = [
        'id' => $row['id'],
        'modality' => $row['modality'],
        'teacher_id' => $row['teacher_id'],
        'class_date' => $row['class_date'],
        'scheduled_start_time' => $row['scheduled_start_time'],
        'scheduled_end_time' => $row['scheduled_end_time'],
        'group_name' => $row['group_name'],
        'notes' => $row['notes'],
        'created_at' => $row['created_at'],
    ];
    $a = null;
    if (!empty($row['att_id'])) {
        $a = tav_fetch_attendance($pdo, (string) $row['id']);
    }
    $api = tav_row_class_api($pdo, $c, $a, true);
    if ($stF !== '' && $api['status'] !== $stF) {
        continue;
    }
    $classes[] = $api;
}

$totalAulas = count($classes);
$totalHoras = 0.0;
$incompletas = 0;
$faltas = 0;
$porProfessor = [];

foreach ($classes as $cl) {
    $stz = $cl['status'];
    if ($stz === 'incompleta') {
        $incompletas++;
    }
    if ($stz === 'ausente') {
        $faltas++;
    }
    if ($stz === 'finalizada' && $cl['totalHours'] !== null) {
        $totalHoras += (float) $cl['totalHours'];
    }
    $tid = (string) $cl['teacherId'];
    if (!isset($porProfessor[$tid])) {
        $stT = $pdo->prepare('SELECT id, name, hourly_rate FROM tav_teachers WHERE id = ?');
        $stT->execute([$tid]);
        $tr = $stT->fetch() ?: ['name' => '', 'hourly_rate' => 0];
        $porProfessor[$tid] = [
            'teacherId' => $tid,
            'teacherName' => $tr['name'],
            'hourlyRate' => (float) ($tr['hourly_rate'] ?? 0),
            'aulasFinalizadas' => 0,
            'horas' => 0.0,
            'valorPagar' => 0.0,
        ];
    }
    if ($stz === 'finalizada' && $cl['totalHours'] !== null) {
        $h = (float) $cl['totalHours'];
        $porProfessor[$tid]['aulasFinalizadas']++;
        $porProfessor[$tid]['horas'] += $h;
        $rate = $porProfessor[$tid]['hourlyRate'];
        $porProfessor[$tid]['valorPagar'] += $h * $rate;
    }
}

json_out([
    'ok' => true,
    'resumo' => [
        'totalAulas' => $totalAulas,
        'totalHorasTrabalhadas' => round($totalHoras, 2),
        'aulasIncompletas' => $incompletas,
        'faltas' => $faltas,
    ],
    'porProfessor' => array_values($porProfessor),
    'classes' => $classes,
]);
