<?php
declare(strict_types=1);

require __DIR__ . '/_bootstrap.php';
require_once dirname(__DIR__) . DIRECTORY_SEPARATOR . 'lib' . DIRECTORY_SEPARATOR . 'video_aula_upload.php';

$pdo = db();
$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? '');
$staff = session_filial_staff();
$isAdmin = session_admin_master();

if ($method === 'GET') {
    $filialId = trim((string) ($_GET['filialId'] ?? ''));

    if ($staff !== null) {
        if ($filialId === '') {
            $filialId = (string) $staff['filialId'];
        } elseif ($filialId !== (string) $staff['filialId']) {
            json_out(['ok' => false, 'error' => 'Acesso negado para outra filial.'], 403);
        }
    }

    if ($filialId === '' && !$isAdmin) {
        json_out(['ok' => true, 'videos' => []]);
    }

    if ($filialId !== '') {
        $st = $pdo->prepare(
            'SELECT v.*, f.nome AS filial_nome
             FROM video_aulas v
             JOIN filiais f ON f.id = v.filial_id
             WHERE v.filial_id = ?
             ORDER BY datetime(v.criado_em) DESC
             LIMIT 200'
        );
        $st->execute([$filialId]);
        $rows = $st->fetchAll() ?: [];
        json_out(['ok' => true, 'videos' => array_map('row_video_aula', $rows)]);
    }

    $rows = $pdo->query(
        'SELECT v.*, f.nome AS filial_nome
         FROM video_aulas v
         JOIN filiais f ON f.id = v.filial_id
         ORDER BY datetime(v.criado_em) DESC
         LIMIT 400'
    )->fetchAll() ?: [];
    json_out(['ok' => true, 'videos' => array_map('row_video_aula', $rows)]);
}

if ($method === 'POST') {
    if (
        $staff === null
        || empty($staff['professorId'])
        || !empty($staff['auxiliarId'])
    ) {
        json_out(['ok' => false, 'error' => 'Apenas professores titulares podem anexar vídeos.'], 403);
    }

    $titulo = trim((string) ($_POST['titulo'] ?? ''));
    $descricao = trim((string) ($_POST['descricao'] ?? ''));
    $videoUrl = trim((string) ($_POST['videoUrl'] ?? ''));
    $file = isset($_FILES['videoFile']) && is_array($_FILES['videoFile']) ? $_FILES['videoFile'] : null;

    if ($titulo === '') {
        json_out(['ok' => false, 'error' => 'Título obrigatório.'], 400);
    }
    if ($videoUrl === '' && $file === null) {
        json_out(['ok' => false, 'error' => 'Informe um link de vídeo ou envie um arquivo.'], 400);
    }
    if ($videoUrl !== '' && !filter_var($videoUrl, FILTER_VALIDATE_URL)) {
        json_out(['ok' => false, 'error' => 'Link de vídeo inválido.'], 400);
    }

    $filialId = (string) $staff['filialId'];
    $id = new_id();
    $criadoEm = (new DateTimeImmutable('now'))->format(DateTimeInterface::ATOM);
    $tipo = 'professor';
    $criadoPorId = (string) $staff['professorId'];
    $arquivoPath = null;

    if ($file !== null && ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        try {
            $arquivoPath = video_aula_salvar_arquivo($filialId, $id, $file);
        } catch (Throwable $e) {
            json_out(['ok' => false, 'error' => $e->getMessage()], 400);
        }
    }

    try {
        $st = $pdo->prepare(
            'INSERT INTO video_aulas (
                id, filial_id, titulo, descricao, video_url, arquivo_path, criado_por_tipo, criado_por_id, criado_em
             ) VALUES (?,?,?,?,?,?,?,?,?)'
        );
        $st->execute([
            $id,
            $filialId,
            $titulo,
            $descricao !== '' ? $descricao : null,
            $videoUrl !== '' ? $videoUrl : null,
            $arquivoPath,
            $tipo,
            $criadoPorId,
            $criadoEm,
        ]);
    } catch (Throwable $e) {
        video_aula_apagar_arquivo($arquivoPath);
        json_out(['ok' => false, 'error' => 'Não foi possível salvar a vídeo-aula.'], 500);
    }

    $st2 = $pdo->prepare(
        'SELECT v.*, f.nome AS filial_nome
         FROM video_aulas v
         JOIN filiais f ON f.id = v.filial_id
         WHERE v.id = ?'
    );
    $st2->execute([$id]);
    $row = $st2->fetch();

    json_out(['ok' => true, 'video' => $row ? row_video_aula($row) : null]);
}

json_out(['ok' => false, 'error' => 'Método não permitido.'], 405);
