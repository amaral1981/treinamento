<?php
declare(strict_types=1);

/** Pasta fixa dentro de uploads/video-aulas (“Posição do dia”). */
const VIDEO_AULA_POSICAO_DIA_SEGMENT = 'posicao-do-dia';

/**
 * Salva vídeo-aula (MP4/WebM/QuickTime) até 250 MB.
 *
 * @return string Caminho relativo (ex.: uploads/video-aulas/posicao-do-dia/{filialId}/{id}.mp4)
 */
function video_aula_salvar_arquivo(string $filialId, string $videoAulaId, array $file): string
{
    if (!isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        throw new RuntimeException('Envie um arquivo de vídeo.');
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Erro ao enviar o vídeo.');
    }
    if (empty($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
        throw new RuntimeException('Upload inválido.');
    }

    $max = 250 * 1024 * 1024;
    $size = (int) ($file['size'] ?? 0);
    if ($size <= 0 || $size > $max) {
        throw new RuntimeException('O vídeo deve ter no máximo 250 MB.');
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = strtolower(trim((string) $finfo->file($file['tmp_name'])));
    $map = [
        'video/mp4' => 'mp4',
        'video/webm' => 'webm',
        'video/quicktime' => 'mov',
    ];
    if (!isset($map[$mime])) {
        $name = strtolower((string) ($file['name'] ?? ''));
        if (preg_match('/\.(mp4|webm|mov)$/', $name, $m)) {
            $ext = $m[1];
            if ($ext === 'mov') {
                $mime = 'video/quicktime';
            } elseif ($ext === 'webm') {
                $mime = 'video/webm';
            } else {
                $mime = 'video/mp4';
            }
        }
    }
    if (!isset($map[$mime])) {
        throw new RuntimeException('Use apenas vídeo MP4, WebM ou MOV.');
    }
    $ext = $map[$mime];

    $root = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'video-aulas';
    $posicao = str_replace('\\', '/', VIDEO_AULA_POSICAO_DIA_SEGMENT);
    if (!is_dir($root)) {
        mkdir($root, 0755, true);
    }

    $base = $root . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $posicao);
    if (!is_dir($base)) {
        mkdir($base, 0755, true);
    }

    $safeFilial = preg_replace('/[^a-z0-9_\-]/i', '_', $filialId) ?: 'filial';
    $dir = $base . DIRECTORY_SEPARATOR . $safeFilial;
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }

    $safeId = preg_replace('/[^a-z0-9_\-]/i', '_', $videoAulaId) ?: 'video';
    $rel = 'uploads/video-aulas/' . $posicao . '/' . $safeFilial . '/' . $safeId . '.' . $ext;
    $dest = dirname(__DIR__) . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $rel);

    if (!move_uploaded_file($file['tmp_name'], $dest)) {
        throw new RuntimeException('Não foi possível salvar o vídeo.');
    }

    return $rel;
}

function video_aula_apagar_dir_recursivo(string $path): void
{
    if (!is_dir($path)) {
        return;
    }
    foreach (scandir($path) ?: [] as $f) {
        if ($f === '.' || $f === '..') {
            continue;
        }
        if ($f === '.gitkeep') {
            continue;
        }
        $p = $path . DIRECTORY_SEPARATOR . $f;
        if (is_dir($p)) {
            video_aula_apagar_dir_recursivo($p);
            @rmdir($p);
        } else {
            @unlink($p);
        }
    }
}

function video_aula_apagar_todos(): void
{
    $root = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'video-aulas';
    if (!is_dir($root)) {
        return;
    }
    foreach (scandir($root) ?: [] as $f) {
        if ($f === '.' || $f === '..') {
            continue;
        }
        $p = $root . DIRECTORY_SEPARATOR . $f;
        if ($f === '.gitkeep') {
            continue;
        }
        if (is_dir($p)) {
            video_aula_apagar_dir_recursivo($p);
            @rmdir($p);
        } else {
            @unlink($p);
        }
    }
}

function video_aula_apagar_arquivo(?string $relPath): void
{
    if (!$relPath) {
        return;
    }
    $full = dirname(__DIR__) . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relPath);
    if (is_file($full)) {
        @unlink($full);
    }
}
