param(
    [string]$PhpPath = 'php'
)

$ErrorActionPreference = 'Stop'
$root = Resolve-Path (Join-Path $PSScriptRoot '..')
$phpFiles = Get-ChildItem -Path $root -Filter '*.php' -Recurse

if (-not (Get-Command $PhpPath -ErrorAction SilentlyContinue) -and -not (Test-Path $PhpPath)) {
    throw "PHP tidak ditemukan: $PhpPath"
}

foreach ($file in $phpFiles) {
    & $PhpPath -l $file.FullName
    if ($LASTEXITCODE -ne 0) {
        throw "Lint PHP gagal: $($file.FullName)"
    }
}

$placeholderFiles = @(
    'actions\register-process.php',
    'pelanggan\booking-process.php'
)
foreach ($relativePath in $placeholderFiles) {
    $path = Join-Path $root $relativePath
    if (Select-String -Path $path -Pattern 'http_response_code\(501\)' -Quiet) {
        throw "Endpoint placeholder ditemukan: $relativePath"
    }
}

Write-Output "Smoke checks lulus: $($phpFiles.Count) file PHP dan endpoint placeholder."
