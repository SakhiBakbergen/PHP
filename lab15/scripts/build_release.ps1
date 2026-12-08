# Использование: powershell -File scripts\build_release.ps1 release-a   ->  build\release-a
param([Parameter(Mandatory=$true)][string]$Ref)
$ErrorActionPreference = 'Stop'
$dest = "build\$Ref"
if (Test-Path $dest) { Remove-Item -Recurse -Force $dest }
New-Item -ItemType Directory -Path $dest | Out-Null
git archive --format=zip -o "build\$Ref.zip" $Ref          # без .env и tests/ (.gitattributes)
Expand-Archive "build\$Ref.zip" -DestinationPath $dest
git rev-parse $Ref | Set-Content "$dest\REVISION"
Push-Location $dest
composer install --no-dev --prefer-dist --optimize-autoloader --no-interaction
composer check-platform-reqs --no-dev
Pop-Location
Write-Host "Релиз собран: $dest"
