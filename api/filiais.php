<?php
declare(strict_types=1);

require __DIR__ . '/_bootstrap.php';

$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $rows = $pdo->query('SELECT id, nome, cidade FROM filiais ORDER BY nome COLLATE NOCASE')->fetchAll();
    json_out(['ok' => true, 'filiais' => array_map('row_filial', $rows)]);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!session_admin_master()) {
        json_out(['ok' => false, 'error' => 'Acesso restrito ao administrador da matriz.'], 403);
    }
    $in = json_input();
    $action = (string) ($in['action'] ?? '');

    if ($action === 'delete') {
        $id = trim((string) ($in['id'] ?? ''));
        if ($id === '') {
            json_out(['ok' => false, 'error' => 'id obrigatório.'], 400);
        }
        $chk = $pdo->prepare('SELECT 1 FROM filiais WHERE id = ?');
        $chk->execute([$id]);
        if (!$chk->fetch()) {
            json_out(['ok' => false, 'error' => 'Filial não encontrada.'], 404);
        }
        require_once dirname(__DIR__) . DIRECTORY_SEPARATOR . 'lib' . DIRECTORY_SEPARATOR . 'cadastro_upload.php';
        require_once dirname(__DIR__) . DIRECTORY_SEPARATOR . 'lib' . DIRECTORY_SEPARATOR . 'video_aula_upload.php';
        $pdo->beginTransaction();
        try {
            $stA = $pdo->prepare('SELECT id FROM atletas WHERE filial_id = ?');
            $stA->execute([$id]);
            foreach ($stA->fetchAll(PDO::FETCH_COLUMN) as $aid) {
                cadastro_remover_pasta_atleta((string) $aid);
            }
            $stV = $pdo->prepare('SELECT arquivo_path FROM video_aulas WHERE filial_id = ?');
            $stV->execute([$id]);
            foreach ($stV->fetchAll(PDO::FETCH_COLUMN) as $vp) {
                video_aula_apagar_arquivo((string) $vp);
            }
            $pdo->prepare('DELETE FROM atletas WHERE filial_id = ?')->execute([$id]);
            $pdo->prepare('DELETE FROM video_aulas WHERE filial_id = ?')->execute([$id]);
            $pdo->prepare('DELETE FROM reunioes_online WHERE filial_id = ?')->execute([$id]);
            $pdo->prepare('DELETE FROM patrocinadores WHERE filial_id = ?')->execute([$id]);
            $pdo->prepare('DELETE FROM auxiliares WHERE filial_id = ?')->execute([$id]);
            $pdo->prepare('DELETE FROM professores WHERE filial_id = ?')->execute([$id]);
            $pdo->prepare('DELETE FROM filiais WHERE id = ?')->execute([$id]);
            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
        json_out(['ok' => true]);
    }

    $nome = trim((string) ($in['nome'] ?? ''));
    $cidade = trim((string) ($in['cidade'] ?? ''));
    if ($nome === '' || $cidade === '') {
        json_out(['ok' => false, 'error' => 'Nome e cidade são obrigatórios.'], 400);
    }
    $id = new_id();
    $st = $pdo->prepare('INSERT INTO filiais (id, nome, cidade) VALUES (?,?,?)');
    $st->execute([$id, $nome, $cidade]);
    json_out(['ok' => true, 'filial' => row_filial(['id' => $id, 'nome' => $nome, 'cidade' => $cidade])]);
}

json_out(['ok' => false, 'error' => 'Método não permitido.'], 405);
