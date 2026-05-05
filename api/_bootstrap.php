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
        'whatsapp' => $r['whatsapp'] ?? '',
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
        'whatsapp' => $r['whatsapp'] ?? '',
    ];
    if ($withSecrets && isset($r['senha_hash'])) {
        $o['senha_hash'] = $r['senha_hash'];
    }
    return $o;
}

function row_reuniao(array $r): array
{
    return [
        'id' => $r['id'],
        'filialId' => $r['filial_id'],
        'titulo' => $r['titulo'],
        'linkUrl' => $r['link_url'],
        'inicioEm' => $r['inicio_em'],
        'lembreteMinutos' => (int) ($r['lembrete_minutos'] ?? 15),
        'criadoEm' => $r['criado_em'],
    ];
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
        'fotoAluno' => $r['foto_aluno'] ?? '',
        'cpf' => $r['cpf'] ?? '',
        'rg' => $r['rg'] ?? '',
        'docCpfFrente' => $r['doc_cpf_frente'] ?? '',
        'docCpfVerso' => $r['doc_cpf_verso'] ?? '',
        'docRgFrente' => $r['doc_rg_frente'] ?? '',
        'docRgVerso' => $r['doc_rg_verso'] ?? '',
    ];
}

function row_ponto(array $r): array
{
    $tipo = $r['staff_tipo'] ?? null;
    if ($tipo === null) {
        $tipo = !empty($r['professor_id']) ? 'professor' : 'auxiliar';
    }

    return [
        'id' => $r['id'],
        'filialId' => $r['filial_id'],
        'filialNome' => $r['filial_nome'] ?? '',
        'staffTipo' => $tipo,
        'staffNome' => $r['staff_nome'] ?? '',
        'registroEm' => $r['registro_em'],
        'fotoUrl' => $r['foto_path'],
    ];
}

function row_video_aula(array $r): array
{
    return [
        'id' => $r['id'],
        'filialId' => $r['filial_id'],
        'filialNome' => $r['filial_nome'] ?? '',
        'titulo' => $r['titulo'],
        'descricao' => $r['descricao'] ?? '',
        'videoUrl' => $r['video_url'] ?? '',
        'arquivoPath' => $r['arquivo_path'] ?? '',
        'criadoPorTipo' => $r['criado_por_tipo'],
        'criadoEm' => $r['criado_em'],
    ];
}

/**
 * Professores da filial com WhatsApp válido (para avisos de reunião).
 *
 * @return list<array{id: string, nome: string, whatsapp: string}>
 */
function professores_filial_com_whatsapp(PDO $pdo, string $filialId): array
{
    $st = $pdo->prepare(
        'SELECT id, nome, whatsapp FROM professores
         WHERE filial_id = ?
         AND whatsapp IS NOT NULL
         AND trim(whatsapp) != \'\'
         ORDER BY nome COLLATE NOCASE'
    );
    $st->execute([$filialId]);
    $out = [];
    foreach ($st->fetchAll() as $r) {
        $wa = preg_replace('/\D+/', '', (string) ($r['whatsapp'] ?? ''));
        if (strlen($wa) < 10 || strlen($wa) > 15) {
            continue;
        }
        $out[] = [
            'id' => $r['id'],
            'nome' => $r['nome'],
            'whatsapp' => $wa,
        ];
    }

    return $out;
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

function session_admin_master(): bool
{
    return !empty($_SESSION['admin_master_id']);
}

/** Dados públicos do ADM master (sem senha). */
function row_admin_master_public(array $r): array
{
    return [
        'id' => $r['id'],
        'nome' => $r['nome'],
        'email' => $r['email'],
    ];
}
