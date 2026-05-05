<?php
declare(strict_types=1);

/**
 * Salva imagens do cadastro de atleta (JPEG/PNG/WebP, até 5 MB).
 *
 * @return string|null Caminho relativo à raiz do site (ex.: uploads/atletas/{id}/foto_aluno.jpg)
 */
function cadastro_salvar_imagem(string $atletaId, string $nomeBase, array $file): ?string
{
    if (!isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Erro ao enviar arquivo. Tente outra imagem.');
    }
    if (empty($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
        throw new RuntimeException('Upload inválido.');
    }
    $max = 5 * 1024 * 1024;
    $size = (int) ($file['size'] ?? 0);
    if ($size <= 0 || $size > $max) {
        throw new RuntimeException('Cada imagem deve ter no máximo 5 MB.');
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = strtolower(trim($finfo->file($file['tmp_name']) ?: ''));
    if ($mime === 'image/jpg') {
        $mime = 'image/jpeg';
    }
    $map = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];
    if (!isset($map[$mime])) {
        $imgInfo = @getimagesize($file['tmp_name']);
        if ($imgInfo !== false) {
            switch ($imgInfo[2]) {
                case IMAGETYPE_JPEG:
                    $mime = 'image/jpeg';
                    break;
                case IMAGETYPE_PNG:
                    $mime = 'image/png';
                    break;
                case IMAGETYPE_WEBP:
                    $mime = 'image/webp';
                    break;
                default:
                    break;
            }
        }
    }
    if (!isset($map[$mime])) {
        throw new RuntimeException('Use apenas imagem JPG, PNG ou WebP.');
    }
    $ext = $map[$mime];

    $root = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'atletas';
    if (!is_dir($root)) {
        mkdir($root, 0755, true);
    }
    $dir = $root . DIRECTORY_SEPARATOR . $atletaId;
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }

    $safeBase = preg_replace('/[^a-z0-9_\-]/i', '_', $nomeBase) ?: 'img';
    $rel = 'uploads/atletas/' . $atletaId . '/' . $safeBase . '.' . $ext;
    $dest = dirname(__DIR__) . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $rel);

    if (!move_uploaded_file($file['tmp_name'], $dest)) {
        throw new RuntimeException('Não foi possível salvar a imagem.');
    }

    return $rel;
}

function cadastro_remover_pasta_atleta(string $atletaId): void
{
    $dir = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'atletas' . DIRECTORY_SEPARATOR . $atletaId;
    if (!is_dir($dir)) {
        return;
    }
    foreach (scandir($dir) ?: [] as $f) {
        if ($f === '.' || $f === '..') {
            continue;
        }
        $p = $dir . DIRECTORY_SEPARATOR . $f;
        if (is_file($p)) {
            unlink($p);
        }
    }
    @rmdir($dir);
}
