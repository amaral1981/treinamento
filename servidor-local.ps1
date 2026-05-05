# Servidor de teste local + abrir navegador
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

$php = Find-PhpExe
if (-not $php) {
    Write-Host "ERRO: PHP nao encontrado."
    Write-Host "Instale o XAMPP (https://www.apachefriends.org) ou adicione o PHP ao PATH do Windows."
    Read-Host "Pressione Enter para sair"
    exit 1
}

$port = 8080
for ($p = 8080; $p -le 8095; $p++) {
    $inUse = Get-NetTCPConnection -LocalPort $p -State Listen -ErrorAction SilentlyContinue
    if (-not $inUse) {
        $port = $p
        break
    }
}

$url = "http://127.0.0.1:$port/index.php"
Write-Host ""
Write-Host " PHP encontrado: $php"
Write-Host " Pasta do site: $root"
Write-Host " URL no navegador: $url"
Write-Host ""

$serverCmd = @"
Set-Location -LiteralPath '$($root.Replace("'", "''"))'
Write-Host 'Servidor PHP em http://127.0.0.1:$port' -ForegroundColor Green
Write-Host 'Pare com Ctrl+C ou feche esta janela.' -ForegroundColor Yellow
Write-Host ''
& '$($php.Replace("'", "''"))' -S 127.0.0.1:$port -t '$($root.Replace("'", "''"))'
"@

Start-Process -FilePath "powershell.exe" -ArgumentList @(
    "-NoExit",
    "-NoProfile",
    "-ExecutionPolicy", "Bypass",
    "-Command", $serverCmd
) | Out-Null

Start-Sleep -Seconds 1
Start-Process $url

Write-Host "Uma nova janela abriu com o servidor. O navegador deve abrir em $url"
Write-Host "Se a pagina nao carregar, aguarde 1 segundo e atualize (F5)."
Write-Host ""
