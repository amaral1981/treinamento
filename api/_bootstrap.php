<?php
declare(strict_types=1);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

header('Content-Type: application/json; charset=utf-8');

require_once dirname(__DIR__) . DIRECTORY_SEPARATOR . 'db.php';

function json_input(): array
{
    $raw = file_get_contents('php://input');
    if ($raw === false || $raw === '') {
        return [];
    }
    $d = json_decode($raw, true);
    return is_array($d) ? $d : [];
}

function json_out(mixed $data, int $code = 200): void
{
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function require_method(string $method): void
{
    if (strtoupper($_SERVER['REQUEST_METHOD'] ?? '') !== strtoupper($method)) {
        json_out(['ok' => false, 'error' => 'Método não permitido.'], 405);
    }
}

function row_filial(array $r): array
{
    return [
        'id' => $r['id'],
        'nome' => $r['nome'],
        'cidade' => $r['cidade'],
    ];
}

function row_professor(array $r, bool $withSecrets = false): array
{
    $o = [
        'id' => $r['id'],
        'filialId' => $r['filial_id'],
        'nome' => $r['nome'],
        'email' => $r['email'],
    ];
    if ($withSecrets && isset($r['senha_hash'])) {
        $o['senha_hash'] = $r['senha_hash'];
    }
    return $o;
}

function row_auxiliar(array $r, bool $withSecrets = false): array
{
    $o = [
        'id' => $r['id'],
        'filialId' => $r['filial_id'],
        'professorId' => $r['professor_id'],
        'nome' => $r['nome'],
        'email' => $r['email'],
    ];
    if ($withSecrets && isset($r['senha_hash'])) {
        $o['senha_hash'] = $r['senha_hash'];
    }
    return $o;
}

function row_patrocinador(array $r): array
{
    return [
        'id' => $r['id'],
        'filialId' => $r['filial_id'],
        'nome' => $r['nome'],
        'whatsapp' => $r['whatsapp'] ?? '',
        'instagram' => $r['instagram'] ?? '',
    ];
}

function row_atleta(array $r): array
{
    return [
        'id' => $r['id'],
        'filialId' => $r['filial_id'],
        'professorId' => $r['professor_id'] ?? null,
        'nome' => $r['nome'],
        'email' => $r['email'] ?? '',
        'telefone' => $r['telefone'] ?? '',
        'dataNascimento' => $r['data_nascimento'] ?? '',
        'faixa' => $r['faixa'] ?? '',
        'pesoSexo' => $r['peso_sexo'],
        'pesoDivisao' => $r['peso_divisao'],
        'categoriaPeso' => $r['categoria_peso'] ?? '',
        'pesoKg' => $r['peso_kg'] !== null ? (float) $r['peso_kg'] : null,
        'whatsapp' => $r['whatsapp'] ?? '',
        'instagram' => $r['instagram'] ?? '',
        'observacoes' => $r['observacoes'] ?? '',
        'status' => $r['status'],
        'criadoEm' => $r['criado_em'],
    ];
}

/** Professor ou auxiliar logado na mesma filial (APIs usam filialId). */
function session_filial_staff(): ?array
{
    if (empty($_SESSION['filial_id'])) {
        return null;
    }
    $fid = (string) $_SESSION['filial_id'];
    if (!empty($_SESSION['professor_id'])) {
        return [
            'filialId' => $fid,
            'professorId' => (string) $_SESSION['professor_id'],
            'auxiliarId' => null,
        ];
    }
    if (!empty($_SESSION['auxiliar_id'])) {
        return [
            'filialId' => $fid,
            'professorId' => null,
            'auxiliarId' => (string) $_SESSION['auxiliar_id'],
        ];
    }

    return null;
}

function session_professor(): ?array
{
    return session_filial_staff();
}
