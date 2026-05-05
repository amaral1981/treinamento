<?php
declare(strict_types=1);

/**
 * SQLite + migração + seed inicial (equivalente ao demo em localStorage).
 */
function app_db_path(): string
{
    $dir = __DIR__ . DIRECTORY_SEPARATOR . 'data';
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }
    return $dir . DIRECTORY_SEPARATOR . 'app.sqlite';
}

function new_id(): string
{
    return sprintf(
        '%04x%04x-%04x-%04x-%04x-%04x%04x%04x',
        random_int(0, 0xffff),
        random_int(0, 0xffff),
        random_int(0, 0xffff),
        random_int(0, 0x0fff) | 0x4000,
        random_int(0, 0x3fff) | 0x8000,
        random_int(0, 0xffff),
        random_int(0, 0xffff),
        random_int(0, 0xffff)
    );
}

function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }
    $path = app_db_path();
    $pdo = new PDO('sqlite:' . $path, null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    migrate($pdo);
    return $pdo;
}

function migrate_whatsapp_columns(PDO $pdo): void
{
    foreach (['professores', 'auxiliares'] as $table) {
        $cols = $pdo->query('PRAGMA table_info(' . $table . ')')->fetchAll(PDO::FETCH_ASSOC);
        $have = [];
        foreach ($cols as $c) {
            $have[$c['name']] = true;
        }
        if (!isset($have['whatsapp'])) {
            $pdo->exec('ALTER TABLE ' . $table . ' ADD COLUMN whatsapp TEXT');
        }
    }
}

function migrate_atletas_upload_columns(PDO $pdo): void
{
    $cols = $pdo->query('PRAGMA table_info(atletas)')->fetchAll(PDO::FETCH_ASSOC);
    $have = [];
    foreach ($cols as $c) {
        $have[$c['name']] = true;
    }
    $add = [
        'foto_aluno' => 'TEXT',
        'cpf' => 'TEXT',
        'rg' => 'TEXT',
        'doc_cpf_frente' => 'TEXT',
        'doc_cpf_verso' => 'TEXT',
        'doc_rg_frente' => 'TEXT',
        'doc_rg_verso' => 'TEXT',
    ];
    foreach ($add as $name => $type) {
        if (!isset($have[$name])) {
            $pdo->exec('ALTER TABLE atletas ADD COLUMN ' . $name . ' ' . $type);
        }
    }
}

function migrate_adm_master(PDO $pdo): void
{
    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS adm_master (
            id TEXT PRIMARY KEY,
            email TEXT NOT NULL UNIQUE,
            senha_hash TEXT NOT NULL,
            nome TEXT NOT NULL,
            criado_em TEXT NOT NULL
        )'
    );
    $n = (int) $pdo->query('SELECT COUNT(*) FROM adm_master')->fetchColumn();
    if ($n === 0) {
        $id = new_id();
        $now = (new DateTimeImmutable('now'))->format(DateTimeInterface::ATOM);
        $hash = password_hash('matriz2026', PASSWORD_DEFAULT);
        $pdo->prepare(
            'INSERT INTO adm_master (id, email, senha_hash, nome, criado_em) VALUES (?,?,?,?,?)'
        )->execute([$id, 'matriz@brotherscompany.com.br', $hash, 'Administrador da Matriz', $now]);
    }
}

function migrate(PDO $pdo): void
{
    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS filiais (
            id TEXT PRIMARY KEY,
            nome TEXT NOT NULL,
            cidade TEXT NOT NULL
        )'
    );
    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS professores (
            id TEXT PRIMARY KEY,
            filial_id TEXT NOT NULL,
            nome TEXT NOT NULL,
            email TEXT NOT NULL,
            senha_hash TEXT NOT NULL,
            whatsapp TEXT,
            FOREIGN KEY (filial_id) REFERENCES filiais(id)
        )'
    );
    $pdo->exec('CREATE UNIQUE INDEX IF NOT EXISTS idx_professores_email ON professores (email)');
    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS auxiliares (
            id TEXT PRIMARY KEY,
            filial_id TEXT NOT NULL,
            professor_id TEXT NOT NULL,
            nome TEXT NOT NULL,
            email TEXT NOT NULL,
            senha_hash TEXT NOT NULL,
            whatsapp TEXT,
            FOREIGN KEY (filial_id) REFERENCES filiais(id),
            FOREIGN KEY (professor_id) REFERENCES professores(id)
        )'
    );
    $pdo->exec('CREATE UNIQUE INDEX IF NOT EXISTS idx_auxiliares_email ON auxiliares (email)');
    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS patrocinadores (
            id TEXT PRIMARY KEY,
            filial_id TEXT NOT NULL,
            nome TEXT NOT NULL,
            whatsapp TEXT,
            instagram TEXT,
            FOREIGN KEY (filial_id) REFERENCES filiais(id)
        )'
    );
    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS atletas (
            id TEXT PRIMARY KEY,
            filial_id TEXT NOT NULL,
            professor_id TEXT,
            nome TEXT NOT NULL,
            email TEXT,
            telefone TEXT,
            data_nascimento TEXT,
            faixa TEXT,
            peso_sexo TEXT,
            peso_divisao TEXT,
            categoria_peso TEXT,
            peso_kg REAL,
            whatsapp TEXT,
            instagram TEXT,
            observacoes TEXT,
            status TEXT NOT NULL DEFAULT \'pendente\',
            criado_em TEXT NOT NULL,
            foto_aluno TEXT,
            cpf TEXT,
            rg TEXT,
            doc_cpf_frente TEXT,
            doc_cpf_verso TEXT,
            doc_rg_frente TEXT,
            doc_rg_verso TEXT,
            FOREIGN KEY (filial_id) REFERENCES filiais(id)
        )'
    );

    migrate_atletas_upload_columns($pdo);
    migrate_whatsapp_columns($pdo);

    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS reunioes_online (
            id TEXT PRIMARY KEY,
            filial_id TEXT NOT NULL,
            titulo TEXT NOT NULL,
            link_url TEXT NOT NULL,
            inicio_em TEXT NOT NULL,
            lembrete_minutos INTEGER NOT NULL DEFAULT 15,
            criado_em TEXT NOT NULL,
            FOREIGN KEY (filial_id) REFERENCES filiais(id)
        )'
    );

    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS pontos (
            id TEXT PRIMARY KEY,
            filial_id TEXT NOT NULL,
            professor_id TEXT,
            auxiliar_id TEXT,
            registro_em TEXT NOT NULL,
            foto_path TEXT NOT NULL
        )'
    );
    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_pontos_filial_em ON pontos (filial_id, registro_em)');
    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS video_aulas (
            id TEXT PRIMARY KEY,
            filial_id TEXT NOT NULL,
            titulo TEXT NOT NULL,
            descricao TEXT,
            video_url TEXT,
            arquivo_path TEXT,
            criado_por_tipo TEXT NOT NULL,
            criado_por_id TEXT NOT NULL,
            criado_em TEXT NOT NULL,
            FOREIGN KEY (filial_id) REFERENCES filiais(id)
        )'
    );
    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_video_aulas_filial_em ON video_aulas (filial_id, criado_em DESC)');

    migrate_tavares_aulas($pdo);

    migrate_adm_master($pdo);

    $n = (int) $pdo->query('SELECT COUNT(*) FROM filiais')->fetchColumn();
    if ($n === 0) {
        seed_demo($pdo);
    }
}

function migrate_tavares_aulas(PDO $pdo): void
{
    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS tav_teachers (
            id TEXT PRIMARY KEY,
            name TEXT NOT NULL,
            phone TEXT,
            email TEXT,
            active INTEGER NOT NULL DEFAULT 1,
            hourly_rate REAL NOT NULL DEFAULT 0,
            professor_link_id TEXT
        )'
    );
    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS tav_classes (
            id TEXT PRIMARY KEY,
            modality TEXT NOT NULL,
            teacher_id TEXT NOT NULL,
            class_date TEXT NOT NULL,
            scheduled_start_time TEXT NOT NULL,
            scheduled_end_time TEXT NOT NULL,
            group_name TEXT NOT NULL DEFAULT \'\',
            notes TEXT,
            created_at TEXT NOT NULL,
            FOREIGN KEY (teacher_id) REFERENCES tav_teachers(id)
        )'
    );
    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_tav_classes_data ON tav_classes (class_date, teacher_id)');
    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS tav_class_attendance (
            id TEXT PRIMARY KEY,
            class_id TEXT NOT NULL UNIQUE,
            teacher_id TEXT NOT NULL,
            checkin_time TEXT,
            checkout_time TEXT,
            checkin_photo_url TEXT,
            checkout_photo_url TEXT,
            checkin_latitude REAL,
            checkin_longitude REAL,
            checkout_latitude REAL,
            checkout_longitude REAL,
            total_hours REAL,
            status TEXT NOT NULL DEFAULT \'\',
            created_at TEXT NOT NULL,
            updated_at TEXT NOT NULL,
            FOREIGN KEY (class_id) REFERENCES tav_classes(id),
            FOREIGN KEY (teacher_id) REFERENCES tav_teachers(id)
        )'
    );
}

function seed_demo(PDO $pdo): void
{
    $filialA = new_id();
    $filialB = new_id();
    $profA = new_id();
    $profB = new_id();

    $demoHash = password_hash('demo123', PASSWORD_DEFAULT);

    $stF = $pdo->prepare('INSERT INTO filiais (id, nome, cidade) VALUES (?,?,?)');
    $stF->execute([$filialA, 'Matriz Centro', 'São Paulo — SP']);
    $stF->execute([$filialB, 'Unidade Zona Sul', 'São Paulo — SP']);

    $stP = $pdo->prepare(
        'INSERT INTO professores (id, filial_id, nome, email, senha_hash) VALUES (?,?,?,?,?)'
    );
    $stP->execute([$profA, $filialA, 'Professor Demo Centro', 'prof.centro@equipe.com', $demoHash]);
    $stP->execute([$profB, $filialB, 'Professor Demo Sul', 'prof.sul@equipe.com', $demoHash]);

    $auxA = new_id();
    $auxB = new_id();
    $stX = $pdo->prepare(
        'INSERT INTO auxiliares (id, filial_id, professor_id, nome, email, senha_hash) VALUES (?,?,?,?,?,?)'
    );
    $stX->execute([$auxA, $filialA, $profA, 'Auxiliar Demo Centro', 'aux.centro@equipe.com', $demoHash]);
    $stX->execute([$auxB, $filialB, $profB, 'Auxiliar Demo Sul', 'aux.sul@equipe.com', $demoHash]);

    $stS = $pdo->prepare(
        'INSERT INTO patrocinadores (id, filial_id, nome, whatsapp, instagram) VALUES (?,?,?,?,?)'
    );
    $stS->execute([new_id(), $filialA, 'Kimonos Arte Suave', '5511999990001', 'artesuavekimonos']);
    $stS->execute([new_id(), $filialA, 'Suplementos Roll', '5511888880002', 'rollsuplementos']);
    $stS->execute([new_id(), $filialB, 'Fisio Grappling', '5511777770003', 'fisiograppling']);

    $now = (new DateTimeImmutable('now'))->format(DateTimeInterface::ATOM);
    $stA = $pdo->prepare(
        'INSERT INTO atletas (
            id, filial_id, professor_id, nome, email, telefone, data_nascimento, faixa,
            peso_sexo, peso_divisao, categoria_peso, peso_kg, whatsapp, instagram, observacoes, status, criado_em,
            foto_aluno, cpf, rg, doc_cpf_frente, doc_cpf_verso, doc_rg_frente, doc_rg_verso
        ) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)'
    );
    $stA->execute([
        new_id(),
        $filialA,
        $profA,
        'João Silva',
        'joao@email.com',
        '(11) 98765-4321',
        '1995-03-15',
        'Azul',
        'M',
        'adulto',
        'Médio (até 82,3 kg) — Adulto (18–29 anos) masculino',
        78.5,
        '55119876543210',
        'joaobjj',
        'Iniciante, plano mensal.',
        'pendente',
        $now,
        null,
        null,
        null,
        null,
        null,
        null,
        null,
    ]);
    $stA->execute([
        new_id(),
        $filialA,
        $profA,
        'Maria Santos',
        'maria@email.com',
        '(11) 91234-5678',
        '1990-07-22',
        'Roxa',
        'F',
        'adulto',
        'Leve (até 64 kg) — Adulto (18–29 anos) feminino',
        62,
        '55119123456789',
        'mariabjj',
        '',
        'aprovado',
        $now,
        null,
        null,
        null,
        null,
        null,
        null,
        null,
    ]);
}

function reset_demo_data(PDO $pdo): void
{
    require_once __DIR__ . DIRECTORY_SEPARATOR . 'lib' . DIRECTORY_SEPARATOR . 'cadastro_upload.php';
    require_once __DIR__ . DIRECTORY_SEPARATOR . 'lib' . DIRECTORY_SEPARATOR . 'ponto_upload.php';
    require_once __DIR__ . DIRECTORY_SEPARATOR . 'lib' . DIRECTORY_SEPARATOR . 'tav_aula_upload.php';
    require_once __DIR__ . DIRECTORY_SEPARATOR . 'lib' . DIRECTORY_SEPARATOR . 'video_aula_upload.php';
    tav_aula_apagar_todos();
    ponto_apagar_todos();
    video_aula_apagar_todos();
    $pdo->exec('DELETE FROM tav_class_attendance');
    $pdo->exec('DELETE FROM tav_classes');
    $pdo->exec('DELETE FROM tav_teachers');
    $ids = $pdo->query('SELECT id FROM atletas')->fetchAll(PDO::FETCH_COLUMN);
    foreach ($ids as $aid) {
        cadastro_remover_pasta_atleta((string) $aid);
    }
    $pdo->exec('DELETE FROM pontos');
    $pdo->exec('DELETE FROM video_aulas');
    $pdo->exec('DELETE FROM reunioes_online');
    $pdo->exec('DELETE FROM atletas');
    $pdo->exec('DELETE FROM patrocinadores');
    $pdo->exec('DELETE FROM auxiliares');
    $pdo->exec('DELETE FROM professores');
    $pdo->exec('DELETE FROM filiais');
    seed_demo($pdo);
}
