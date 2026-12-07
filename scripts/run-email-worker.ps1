$ErrorActionPreference = 'Stop'

$projectRoot = (Resolve-Path (Join-Path $PSScriptRoot '..')).Path
$phpPath = Join-Path $env:SystemDrive 'xampp\php\php.exe'

if (-not (Test-Path $phpPath)) {
    $phpCommand = Get-Command php -ErrorAction Stop
    $phpPath = $phpCommand.Source
}

$logDirectory = Join-Path $projectRoot 'writable\logs'
$logFile = Join-Path $logDirectory 'email-worker.log'
New-Item -ItemType Directory -Path $logDirectory -Force | Out-Null

Push-Location $projectRoot
try {
    while ($true) {
        "Starting email worker at $(Get-Date -Format o)" | Add-Content -Path $logFile
        & $phpPath spark email:queue 25 --watch 2>&1 |
            ForEach-Object { Add-Content -Path $logFile -Value $_ }
        $exitCode = $LASTEXITCODE
        "Email worker exited with code $exitCode; retrying in 15 seconds." | Add-Content -Path $logFile
        Start-Sleep -Seconds 15
    }
}
finally {
    Pop-Location
}