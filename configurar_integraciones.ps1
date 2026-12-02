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

function Read-SecretText([string]$prompt) {
    $secureValue = Read-Host $prompt -AsSecureString
    $pointer = [Runtime.InteropServices.Marshal]::SecureStringToBSTR($secureValue)
    try {
        return [Runtime.InteropServices.Marshal]::PtrToStringBSTR($pointer)
    } finally {
        [Runtime.InteropServices.Marshal]::ZeroFreeBSTR($pointer)
        $secureValue.Dispose()
    }
}

function Escape-ApacheValue([string]$value) {
    return $value.Replace('\', '\\').Replace('"', '\"')
}

$publicKey = Read-Host 'Stripe publishable test key (pk_test_...)'
if ($publicKey -notmatch '^pk_test_[A-Za-z0-9_]+$') {
    throw 'La clave publicable debe ser una clave de prueba Stripe con formato pk_test_...'
}

$stripeSecret = Read-SecretText 'Stripe secret test key (sk_test_...)'
if ($stripeSecret -notmatch '^sk_test_[A-Za-z0-9_]+$') {
    throw 'La clave secreta debe ser una clave de prueba Stripe con formato sk_test_...'
}

$smsKey = Read-SecretText 'SMS Masivos API key (Enter para omitir)'
if ($smsKey -match '[\r\n"]') {
    throw 'La clave SMS contiene caracteres no admitidos por la configuración de Apache.'
}

$adminPhone = Read-Host 'Teléfono mexicano de administración (10 dígitos; Enter para omitir)'
$existingSecrets = Test-Path -LiteralPath $secretsPath
$previousSecrets = if ($existingSecrets) { [IO.File]::ReadAllBytes($secretsPath) } else { $null }
$previousSecretText = if ($existingSecrets) { [IO.File]::ReadAllText($secretsPath) } else { '' }
if ([string]::IsNullOrWhiteSpace($smsKey) -and $previousSecretText -match '(?m)^SetEnv\s+CAFECITO_SMS_API_KEY\s+"([^"]*)"\s*$') {
    $smsKey = $Matches[1]
}
if ([string]::IsNullOrWhiteSpace($adminPhone) -and $previousSecretText -match '(?m)^SetEnv\s+CAFECITO_ADMIN_PHONE\s+"([^"]*)"\s*$') {
    $adminPhone = $Matches[1]
}
if (-not [string]::IsNullOrWhiteSpace($adminPhone)) {
    $adminPhone = $adminPhone -replace '\D', ''
    if ($adminPhone.Length -eq 12 -and $adminPhone.StartsWith('52')) {
        $adminPhone = $adminPhone.Substring(2)
    }
    if ($adminPhone.Length -ne 10) {
        throw 'El teléfono debe contener 10 dígitos mexicanos, opcionalmente precedidos por 52.'
    }
}

$directives = @(
    'SetEnv CAFECITO_STRIPE_PUBLIC_KEY "' + (Escape-ApacheValue $publicKey) + '"'
    'SetEnv CAFECITO_STRIPE_SECRET_KEY "' + (Escape-ApacheValue $stripeSecret) + '"'
)
if (-not [string]::IsNullOrWhiteSpace($smsKey)) {
    $directives += 'SetEnv CAFECITO_SMS_API_KEY "' + (Escape-ApacheValue $smsKey) + '"'
}
if (-not [string]::IsNullOrWhiteSpace($adminPhone)) {
    $directives += 'SetEnv CAFECITO_ADMIN_PHONE "' + $adminPhone + '"'
}
$secretContent = ($directives -join "`r`n") + "`r`n"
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
    $ErrorActionPreference = 'Stop'
    [IO.File]::WriteAllBytes($xamppConfig, $previousXamppConfigBytes)
    if ($existingSecrets) {
        [IO.File]::WriteAllBytes($secretsPath, $previousSecrets)
    } else {
        Remove-Item -LiteralPath $secretsPath -Force -ErrorAction SilentlyContinue
    }
    throw
} finally {
    $stripeSecret = $null
    $smsKey = $null
}

Write-Host 'Configuración guardada fuera de htdocs y validada por Apache.'
Write-Host 'Reinicia Apache desde el panel de XAMPP para activar las variables.'
Write-Host 'No compartas ni publiques el archivo cafecito-secrets.conf.'
