<?php
declare(strict_types=1);

/**
 * Salva selfie do registro de ponto (JPEG/PNG/WebP, até 4 MB).
 *
 * @return string Caminho relativo (ex.: uploads/pontos/{filialId}/{id}.jpg)
 */
function ponto_salvar_selfie(string $filialId, string $pontoId, array $file): string
{
    if (!isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        throw new RuntimeException('Envie a foto do registro (câmera).');
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Erro ao enviar a imagem. Tente novamente.');
    }
    if (empty($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
        throw new RuntimeException('Upload inválido.');
    }
    $max = 4 * 1024 * 1024;
    $size = (int) ($file['size'] ?? 0);
    if ($size <= 0 || $size > $max) {
        throw new RuntimeException('A imagem deve ter no máximo 4 MB.');
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']) ?: '';
    $map = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];
    if (!isset($map[$mime])) {
        throw new RuntimeException('Use apenas imagem JPG, PNG ou WebP.');
    }
    $ext = $map[$mime];

    $root = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'pontos';
    if (!is_dir($root)) {
        mkdir($root, 0755, true);
    }
    $safeF = preg_replace('/[^a-z0-9_\-]/i', '_', $filialId) ?: 'filial';
    $dir = $root . DIRECTORY_SEPARATOR . $safeF;
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }

    $safeId = preg_replace('/[^a-z0-9_\-]/i', '_', $pontoId) ?: 'ponto';
    $rel = 'uploads/pontos/' . $safeF . '/' . $safeId . '.' . $ext;
    $dest = dirname(__DIR__) . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $rel);

    if (!move_uploaded_file($file['tmp_name'], $dest)) {
        throw new RuntimeException('Não foi possível salvar a foto.');
    }

    return $rel;
}

function ponto_apagar_todos(): void
{
    $root = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'pontos';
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
