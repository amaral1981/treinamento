<?php
declare(strict_types=1);

/**
 * Fotos de check-in / check-out do módulo Tavares (JPEG/PNG/WebP, max 4 MB).
 */
function tav_salvar_foto_aula(string $classId, string $tipo, string $pontoId, array $file): string
{
    if (!isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        throw new RuntimeException('Foto obrigatória (use a câmera).');
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Erro no envio da imagem.');
    }
    if (empty($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
        throw new RuntimeException('Upload inválido.');
    }
    $max = 4 * 1024 * 1024;
    $size = (int) ($file['size'] ?? 0);
    if ($size <= 0 || $size > $max) {
        throw new RuntimeException('Imagem máxima 4 MB.');
    }
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']) ?: '';
    $map = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];
    if (!isset($map[$mime])) {
        throw new RuntimeException('Apenas JPG, PNG ou WebP.');
    }
    $ext = $map[$mime];

    $root = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'tav-aulas';
    if (!is_dir($root)) {
        mkdir($root, 0755, true);
    }
    $safeC = preg_replace('/[^a-z0-9_\-]/i', '_', $classId) ?: 'aula';
    $dir = $root . DIRECTORY_SEPARATOR . $safeC;
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }
    $tipoSafe = $tipo === 'checkout' ? 'checkout' : 'checkin';
    $rel = 'uploads/tav-aulas/' . $safeC . '/' . $tipoSafe . '-' . $pontoId . '.' . $ext;
    $dest = dirname(__DIR__) . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $rel);
    if (!move_uploaded_file($file['tmp_name'], $dest)) {
        throw new RuntimeException('Falha ao salvar a foto.');
    }
    return $rel;
}

function tav_aula_apagar_todos(): void
{
    $root = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'tav-aulas';
    if (!is_dir($root)) {
        return;
    }
    foreach (scandir($root) ?: [] as $f) {
        if ($f === '.' || $f === '..') {
            continue;
        }
        $p = $root . DIRECTORY_SEPARATOR . $f;
        if (is_file($p)) {
            @unlink($p);
            continue;
        }
        if (!is_dir($p)) {
            continue;
        }
        foreach (scandir($p) ?: [] as $g) {
            if ($g === '.' || $g === '..') {
                continue;
            }
            $q = $p . DIRECTORY_SEPARATOR . $g;
            if (is_file($q)) {
                @unlink($q);
            }
        }
        @rmdir($p);
    }
}
