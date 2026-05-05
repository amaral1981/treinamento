<?php
declare(strict_types=1);

require __DIR__ . '/_bootstrap.php';

function tav_require_admin(): void
{
    if (!session_admin_master()) {
        json_out(['ok' => false, 'error' => 'Acesso restrito ao administrador da matriz.'], 403);
    }
}

/** @return array<string,mixed>|null professor row from tav_teachers */
function tav_teacher_for_professor_session(PDO $pdo): ?array
{
    if (empty($_SESSION['professor_id'])) {
        return null;
    }
    $pid = (string) $_SESSION['professor_id'];
    $st = $pdo->prepare('SELECT * FROM tav_teachers WHERE professor_link_id = ? AND active = 1');
    $st->execute([$pid]);
    $r = $st->fetch();
    return $r ?: null;
}

function tav_require_teacher(PDO $pdo): array
{
    $t = tav_teacher_for_professor_session($pdo);
    if ($t === null) {
        json_out([
            'ok' => false,
            'error' => 'Vínculo de professor não encontrado no Controle de Aulas. Peça à matriz para cadastrar seu e-mail (vínculo) em Professores Tavares.',
        ], 403);
    }
    return $t;
}

/**
 * Efeito no painel: aguardando_checkin|em_andamento|finalizada|incompleta|ausente
 *
 * @param array<string,mixed> $c row tav_classes
 * @param array<string,mixed>|null $a row tav_class_attendance or null
 */
function tav_effective_class_status(array $c, ?array $a): string
{
    if ($a) {
        if (!empty($a['checkout_time'])) {
            return 'finalizada';
        }
        if (!empty($a['checkin_time'])) {
            if (tav_should_incompleto($c, $a)) {
                return 'incompleta';
            }
            return 'em_andamento';
        }
    }
    $cd = (string) $c['class_date'];
    $today = (new DateTimeImmutable('now'))->format('Y-m-d');
    if ($cd < $today) {
        return 'ausente';
    }
    return 'aguardando_checkin';
}

function tav_should_incompleto(array $c, array $a): bool
{
    if (!empty($a['checkout_time']) || empty($a['checkin_time'])) {
        return false;
    }
    $cd = (string) $c['class_date'];
    $endT = (string) $c['scheduled_end_time'];
    try {
        $end = new DateTimeImmutable($cd . 'T' . $endT);
    } catch (Exception $e) {
        return false;
    }
    $now = new DateTimeImmutable('now');
    if ($end->modify('+3 hours') < $now) {
        return true;
    }
    return false;
}

/**
 * @param array<string,mixed> $c
 * @param array<string,mixed>|null $a
 * @return array<string,mixed>
 */
function tav_row_class_api(PDO $pdo, array $c, ?array $a, bool $withPhotos = true): array
{
    $stT = $pdo->prepare('SELECT id, name, email, phone, hourly_rate FROM tav_teachers WHERE id = ?');
    $stT->execute([(string) $c['teacher_id']]);
    $te = $stT->fetch() ?: ['id' => $c['teacher_id'], 'name' => '', 'email' => '', 'phone' => '', 'hourly_rate' => 0];

    $status = tav_effective_class_status($c, $a);
    $o = [
        'id' => $c['id'],
        'modality' => $c['modality'],
        'teacherId' => $c['teacher_id'],
        'teacherName' => $te['name'],
        'classDate' => $c['class_date'],
        'scheduledStart' => $c['scheduled_start_time'],
        'scheduledEnd' => $c['scheduled_end_time'],
        'groupName' => $c['group_name'] ?? '',
        'notes' => $c['notes'] ?? '',
        'createdAt' => $c['created_at'],
        'status' => $status,
        'checkinTime' => $a !== null ? ($a['checkin_time'] ?? null) : null,
        'checkoutTime' => $a !== null ? ($a['checkout_time'] ?? null) : null,
        'totalHours' => ($a !== null && $a['total_hours'] !== null) ? (float) $a['total_hours'] : null,
        'checkinLatitude' => $a !== null ? ($a['checkin_latitude'] ?? null) : null,
        'checkinLongitude' => $a !== null ? ($a['checkin_longitude'] ?? null) : null,
        'checkoutLatitude' => $a !== null ? ($a['checkout_latitude'] ?? null) : null,
        'checkoutLongitude' => $a !== null ? ($a['checkout_longitude'] ?? null) : null,
    ];
    if ($withPhotos) {
        $o['checkinPhotoUrl'] = $a !== null ? ($a['checkin_photo_url'] ?? null) : null;
        $o['checkoutPhotoUrl'] = $a !== null ? ($a['checkout_photo_url'] ?? null) : null;
    } else {
        $o['checkinPhotoUrl'] = null;
        $o['checkoutPhotoUrl'] = null;
    }
    return $o;
}

function tav_fetch_attendance(PDO $pdo, string $classId): ?array
{
    $st = $pdo->prepare('SELECT * FROM tav_class_attendance WHERE class_id = ?');
    $st->execute([$classId]);
    $r = $st->fetch();
    return $r ?: null;
}

function tav_hours_between(string $a, string $b): float
{
    $ta = new DateTimeImmutable($a);
    $tb = new DateTimeImmutable($b);
    $s = $tb->getTimestamp() - $ta->getTimestamp();
    if ($s <= 0) {
        return 0.0;
    }
    return round($s / 3600, 2);
}
