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
            FOREIGN KEY (filial_id) REFERENCES filiais(id)
        )'
    );

    $n = (int) $pdo->query('SELECT COUNT(*) FROM filiais')->fetchColumn();
    if ($n === 0) {
        seed_demo($pdo);
    }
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
            peso_sexo, peso_divisao, categoria_peso, peso_kg, whatsapp, instagram, observacoes, status, criado_em
        ) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)'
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
    ]);
}

function reset_demo_data(PDO $pdo): void
{
    $pdo->exec('DELETE FROM atletas');
    $pdo->exec('DELETE FROM patrocinadores');
    $pdo->exec('DELETE FROM auxiliares');
    $pdo->exec('DELETE FROM professores');
    $pdo->exec('DELETE FROM filiais');
    seed_demo($pdo);
}
