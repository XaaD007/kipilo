# Sauvegarde complete de la base kipilo_reel dans C:\KipiloPrive\sauvegardes\
# Utilisation (PowerShell) :  & "C:\Users\xavie\kDrive 2\KIPILO\scripts\sauvegarder_reel.ps1"
# Les acces sont lus dans C:\KipiloPrive\mysql-reel.cnf (jamais dans Git).
param([string]$Dossier = 'C:\KipiloPrive\sauvegardes')

$ErrorActionPreference = 'Stop'
$cnf       = 'C:\KipiloPrive\mysql-reel.cnf'
$mysqldump = 'C:\xampp\mysql\bin\mysqldump.exe'

if (-not (Test-Path $cnf)) { throw "Fichier d'acces introuvable : $cnf" }
New-Item -ItemType Directory -Force -Path $Dossier | Out-Null

$fichier = Join-Path $Dossier ("kipilo_reel_" + (Get-Date -Format 'yyyy-MM-dd_HHmmss') + ".sql")
& $mysqldump "--defaults-extra-file=$cnf" --single-transaction --routines --triggers `
    --default-character-set=utf8mb4 "--result-file=$fichier" kipilo_reel
if ($LASTEXITCODE -ne 0) { throw "La sauvegarde a echoue (code $LASTEXITCODE)." }

$taille = [math]::Round((Get-Item $fichier).Length / 1KB, 1)
Write-Host "Sauvegarde OK : $fichier ($taille Ko)"
