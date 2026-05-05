<?php
declare(strict_types=1);

require __DIR__ . '/_bootstrap.php';

$s = session_filial_staff();
if ($s === null) {
    json_out(['ok' => false, 'error' => 'Não autenticado.'], 401);
}

$pdo = db();
$fid = $s['filialId'];

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $st = $pdo->prepare(
        'SELECT id, filial_id, titulo, link_url, inicio_em, lembrete_minutos, criado_em
         FROM reunioes_online WHERE filial_id = ?
         ORDER BY datetime(inicio_em) ASC'
    );
    $st->execute([$fid]);
    $rows = $st->fetchAll();
    json_out(['ok' => true, 'reunioes' => array_map('row_reuniao', $rows)]);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $in = json_input();
    $action = (string) ($in['action'] ?? '');

    if ($action === 'delete') {
        $id = (string) ($in['id'] ?? '');
        if ($id === '') {
            json_out(['ok' => false, 'error' => 'id obrigatório.'], 400);
        }
        $chk = $pdo->prepare('SELECT 1 FROM reunioes_online WHERE id = ? AND filial_id = ?');
        $chk->execute([$id, $fid]);
        if (!$chk->fetch()) {
            json_out(['ok' => false, 'error' => 'Não encontrado.'], 404);
        }
        $pdo->prepare('DELETE FROM reunioes_online WHERE id = ?')->execute([$id]);
        json_out(['ok' => true]);
    }

    $titulo = trim((string) ($in['titulo'] ?? ''));
    $linkUrl = trim((string) ($in['linkUrl'] ?? ''));
    $inicioEm = trim((string) ($in['inicioEm'] ?? ''));
    $lembrete = isset($in['lembreteMinutos']) ? (int) $in['lembreteMinutos'] : 15;
    if ($titulo === '' || $linkUrl === '' || $inicioEm === '') {
        json_out(['ok' => false, 'error' => 'Título, link e data/hora são obrigatórios.'], 400);
    }
    if (!filter_var($linkUrl, FILTER_VALIDATE_URL)) {
        json_out(['ok' => false, 'error' => 'Informe um link válido (http/https).'], 400);
    }
    if ($lembrete < 0 || $lembrete > 7 * 24 * 60) {
        $lembrete = 15;
    }

    $dt = DateTimeImmutable::createFromFormat(DateTimeInterface::ATOM, $inicioEm);
    if ($dt === false) {
        try {
            $dt = new DateTimeImmutable($inicioEm);
        } catch (Throwable $e) {
            json_out(['ok' => false, 'error' => 'Data/hora inválida.'], 400);
        }
    }
    $inicioIso = $dt->format(DateTimeInterface::ATOM);
    $now = (new DateTimeImmutable('now'))->format(DateTimeInterface::ATOM);
    $id = new_id();

    $st = $pdo->prepare(
        'INSERT INTO reunioes_online (id, filial_id, titulo, link_url, inicio_em, lembrete_minutos, criado_em)
         VALUES (?,?,?,?,?,?,?)'
    );
    $st->execute([$id, $fid, $titulo, $linkUrl, $inicioIso, $lembrete, $now]);
    $st2 = $pdo->prepare('SELECT * FROM reunioes_online WHERE id = ?');
    $st2->execute([$id]);
    $avisos = professores_filial_com_whatsapp($pdo, $fid);
    json_out([
        'ok' => true,
        'reuniao' => row_reuniao($st2->fetch()),
        'professoresAviso' => $avisos,
    ]);
}

json_out(['ok' => false, 'error' => 'Método não permitido.'], 405);
