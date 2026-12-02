$ErrorActionPreference = 'Stop'

$identity = [Security.Principal.WindowsIdentity]::GetCurrent()
$principal = New-Object Security.Principal.WindowsPrincipal($identity)
if (-not $principal.IsInRole([Security.Principal.WindowsBuiltInRole]::Administrator)) {
    throw 'Abre PowerShell como administrador y vuelve a ejecutar este script.'
}

$xamppPath = Read-Host 'Ruta de XAMPP [C:\xampp]'
if ([string]::IsNullOrWhiteSpace($xamppPath)) {
    $xamppPath = 'C:\xampp'
}
$xamppPath = [IO.Path]::GetFullPath($xamppPath)
$apachePath = Join-Path $xamppPath 'apache'
$httpdExe = Join-Path $apachePath 'bin\httpd.exe'
$xamppConfig = Join-Path $apachePath 'conf\extra\httpd-xampp.conf'
$secretsPath = Join-Path $apachePath 'conf\extra\cafecito-secrets.conf'

if (-not (Test-Path -LiteralPath $httpdExe) -or -not (Test-Path -LiteralPath $xamppConfig)) {
    throw "No encuentro Apache de XAMPP en '$xamppPath'."
}

$secureValue = Read-Host 'Clave API de SMS Masivos' -AsSecureString
$pointer = [Runtime.InteropServices.Marshal]::SecureStringToBSTR($secureValue)
try {
    $smsKey = [Runtime.InteropServices.Marshal]::PtrToStringBSTR($pointer)
} finally {
    [Runtime.InteropServices.Marshal]::ZeroFreeBSTR($pointer)
    $secureValue.Dispose()
}
if ([string]::IsNullOrWhiteSpace($smsKey) -or $smsKey -match '[\r\n"]') {
    throw 'Ingresa una clave SMS válida.'
}

$existingSecrets = Test-Path -LiteralPath $secretsPath
$previousSecrets = if ($existingSecrets) { [IO.File]::ReadAllBytes($secretsPath) } else { $null }
$lines = @()
if ($existingSecrets) {
    $lines = @(Get-Content -LiteralPath $secretsPath | Where-Object {
        $_ -notmatch '^\s*SetEnv\s+CAFECITO_SMS_API_KEY\s+'
    })
}
$lines += 'SetEnv CAFECITO_SMS_API_KEY "' + $smsKey.Replace('\', '\\') + '"'
$secretContent = ($lines -join "`r`n") + "`r`n"
$previousXamppConfigBytes = [IO.File]::ReadAllBytes($xamppConfig)
$previousXamppConfig = [Text.Encoding]::Default.GetString($previousXamppConfigBytes)
$includeDirective = 'IncludeOptional "conf/extra/cafecito-secrets.conf"'
$includeAdded = $previousXamppConfig -notmatch '(?m)^\s*IncludeOptional\s+"?conf/extra/cafecito-secrets\.conf"?\s*$'

try {
    Set-Content -LiteralPath $secretsPath -Value $secretContent -Encoding ASCII
    if ($includeAdded) {
        Add-Content -LiteralPath $xamppConfig -Value "`r`n$includeDirective`r`n" -Encoding ASCII
    }

    $previousErrorActionPreference = $ErrorActionPreference
    $ErrorActionPreference = 'Continue'
    $testOutput = & $httpdExe -t -f (Join-Path $apachePath 'conf\httpd.conf') 2>&1
    $testExitCode = $LASTEXITCODE
    $ErrorActionPreference = $previousErrorActionPreference
    if ($testExitCode -ne 0) {
        throw "Apache rechazó la configuración: $($testOutput -join ' ')"
    }
} catch {
    [IO.File]::WriteAllBytes($xamppConfig, $previousXamppConfigBytes)
    if ($existingSecrets) {
        [IO.File]::WriteAllBytes($secretsPath, $previousSecrets)
    } else {
        Remove-Item -LiteralPath $secretsPath -Force -ErrorAction SilentlyContinue
    }
    throw
} finally {
    $ErrorActionPreference = 'Stop'
    $smsKey = $null
}

Write-Host 'Clave SMS guardada. Las claves Stripe existentes no se modificaron.'
Write-Host 'Reinicia Apache desde el panel de XAMPP para activar SMS.'
