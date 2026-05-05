# Servidor de teste local + abrir navegador quando a API responder
$ErrorActionPreference = "Stop"
$root = Split-Path -Parent $MyInvocation.MyCommand.Path
Set-Location -LiteralPath $root

$atletasDir = Join-Path $root "uploads\atletas"
if (-not (Test-Path -LiteralPath $atletasDir)) {
    New-Item -ItemType Directory -Path $atletasDir -Force | Out-Null
}
$pontosDir = Join-Path $root "uploads\pontos"
if (-not (Test-Path -LiteralPath $pontosDir)) {
    New-Item -ItemType Directory -Path $pontosDir -Force | Out-Null
}
$tavAulasDir = Join-Path $root "uploads\tav-aulas"
if (-not (Test-Path -LiteralPath $tavAulasDir)) {
    New-Item -ItemType Directory -Path $tavAulasDir -Force | Out-Null
}

function Find-PhpExe {
    $cmd = Get-Command php -ErrorAction SilentlyContinue
    if ($cmd -and $cmd.Source) {
        return $cmd.Source
    }
    foreach ($p in @(
            "C:\xampp\php\php.exe",
            "C:\wamp64\bin\php\php8.3.0\php.exe",
            "C:\wamp64\bin\php\php8.2.13\php.exe",
            "C:\wamp64\bin\php\php8.2.0\php.exe"
        )) {
        if (Test-Path -LiteralPath $p) {
            return $p
        }
    }
    $laragonPhp = "C:\laragon\bin\php"
    if (Test-Path -LiteralPath $laragonPhp) {
        $dir = Get-ChildItem -LiteralPath $laragonPhp -Directory -ErrorAction SilentlyContinue |
            Sort-Object Name -Descending |
            Select-Object -First 1
        if ($dir) {
            $exe = Join-Path $dir.FullName "php.exe"
            if (Test-Path -LiteralPath $exe) {
                return $exe
            }
        }
    }
    return $null
}

function Wait-FiliaisApi {
    param(
        [string]$ApiUrl,
        [int]$MaxSeconds = 25
    )
    $until = [DateTime]::UtcNow.AddSeconds($MaxSeconds)
    while ([DateTime]::UtcNow -lt $until) {
        try {
            $resp = Invoke-WebRequest -Uri $ApiUrl -UseBasicParsing -TimeoutSec 3
            if ($resp.StatusCode -eq 200) { return $true }
        } catch {}
        Start-Sleep -Milliseconds 450
    }
    return $false
}

$php = Find-PhpExe
if (-not $php) {
    Write-Host "ERRO: PHP nao encontrado."
    Write-Host "Instale o XAMPP (https://www.apachefriends.org) ou adicione o PHP ao PATH."
    Read-Host "Pressione Enter para sair"
    exit 1
}

$portParsed = $null
$portHint = ""
if (-not [string]::IsNullOrWhiteSpace($env:ACADEMIA_PHP_PORT)) {
    $vs = $env:ACADEMIA_PHP_PORT.Trim()
    if ($vs -match '^\d+$') {
        $nv = [int]$vs
        if ($nv -ge 1 -and $nv -le 65535) {
            $portParsed = $nv
            $portHint = "(ACADEMIA_PHP_PORT)"
        }
    }
}

if (-not $portParsed) {
    # Padrao: 8080. Se ocupada, percorre ate 8095 e so entao abre o navegador.
    $portParsed = $null
    for ($candidate = 8080; $candidate -le 8095; $candidate++) {
        $listening = @(Get-NetTCPConnection -LocalPort $candidate -State Listen -ErrorAction SilentlyContinue)
        if (-not $listening.Count) {
            $portParsed = $candidate
            if ($candidate -ne 8080 -and [string]::IsNullOrWhiteSpace($env:ACADEMIA_PHP_PORT)) {
                $portHint = "(8080 ocupada - usando porta $candidate; use esse numero na URL e no Tavares vite)"
            }
            break
        }
    }
    if (-not $portParsed) {
        Write-Host "ERRO: Nenhuma porta livre entre 8080 e 8095."
        Write-Host "Feche programas que usam essas portas ou defina uma porta fixa:"
        Write-Host '  $env:ACADEMIA_PHP_PORT = "8787"; .\servidor-local.ps1'
        Read-Host "Pressione Enter para sair"
        exit 1
    }
}

$port = $portParsed

if (-not [string]::IsNullOrWhiteSpace($env:ACADEMIA_PHP_PORT)) {
    $busyEnv = @(Get-NetTCPConnection -LocalPort $port -State Listen -ErrorAction SilentlyContinue)
    if ($busyEnv.Count -gt 0) {
        Write-Host "ERRO: A porta $port (ACADEMIA_PHP_PORT) ja esta em uso por outro programa."
        Write-Host "Feche-o ou escolha outra porta, por exemplo: `$env:ACADEMIA_PHP_PORT='8787'"
        Read-Host "Pressione Enter para sair"
        exit 1
    }
}

$urlHome = "http://127.0.0.1:$port/index.php"
$urlApi = "http://127.0.0.1:$port/api/filiais.php"

Write-Host ""
Write-Host " PHP encontrado: $php"
Write-Host " Pasta do site: $root"
Write-Host " Porta HTTP: $port $portHint"
Write-Host " Pagina inicial: $urlHome"
Write-Host " Teste direto da API: $urlApi"
Write-Host ""

$serverCmd = @"
Set-Location -LiteralPath '$($root.Replace("'", "''"))'
Write-Host 'Servidor PHP em http://127.0.0.1:$port' -ForegroundColor Green
Write-Host 'Pare com Ctrl+C ou feche esta janela.' -ForegroundColor Yellow
Write-Host ''
& '$($php.Replace("'", "''"))' -S 127.0.0.1:$port -t '$($root.Replace("'", "''"))'
"@

try {
    "ULTIMA_URL=$urlHome`nULTIMA_API=$urlApi" | Out-File -FilePath (Join-Path $root "urls-local.txt") -Encoding utf8 -Force
} catch {}

Start-Process -FilePath "powershell.exe" -ArgumentList @(
    "-NoExit",
    "-NoProfile",
    "-ExecutionPolicy", "Bypass",
    "-Command", $serverCmd
) | Out-Null

Write-Host "Aguardando a API ficar disponivel antes de abrir o navegador..."
Start-Sleep -Seconds 1
if (-not (Wait-FiliaisApi -ApiUrl $urlApi -MaxSeconds 28)) {
    Write-Host ""
    Write-Host "ERRO: Servidor PHP nao respondeu em api/filiais.php a tempo." -ForegroundColor Red
    Write-Host "Verifique:"
    Write-Host "  - A janela do PHP abriu e nao mostrou erro (extensao, firewall, antivirus)."
    Write-Host "  - Coloque esta URL no navegador: $urlApi"
    Write-Host '  - Deve aparecer JSON com "ok": true e a lista de filiais.'
    Read-Host "Pressione Enter para sair"
    exit 1
}

Start-Process $urlHome

Write-Host "Servidor OK. O navegador deve abrir em $urlHome"
Write-Host "Enderecos salvos tambem em urls-local.txt nesta pasta."
if ($port -ne 8080) {
    Write-Host ""
    Write-Host " Tavares npm run dev - defina na pasta tavares-app o arquivo .env.development.local:" -ForegroundColor Yellow
    Write-Host ('   VITE_PHP_BACKEND=http://127.0.0.1:{0}' -f $port) -ForegroundColor Yellow
}

Write-Host ""