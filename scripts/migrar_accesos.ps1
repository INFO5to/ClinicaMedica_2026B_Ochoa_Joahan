param([Parameter(Mandatory=$true)][int]$AdministradorId)
$ErrorActionPreference='Stop'
if ($AdministradorId -le 0) { throw 'ID de administrador inválido' }
$mysql='C:\xampp\mysql\bin\mysql.exe'
$tables=& $mysql -u root --batch --skip-column-names softwarekush -e "SHOW TABLES LIKE 'migraciones';"
if ($LASTEXITCODE -ne 0) { throw 'No se pudo conectar a MySQL' }
if ($tables) { throw 'Ya existe el historial de migraciones. No se volverá a modificar la base.' }
$valid=& $mysql -u root --batch --skip-column-names softwarekush -e "SELECT COUNT(*) FROM user WHERE pk_user=$AdministradorId AND activationstatus=1;"
if ($valid -ne '1') { throw 'El administrador no existe o no está activado' }
$backup='C:\xampp\backups\softwarekush-migracion-'+(Get-Date -Format yyyyMMdd-HHmmss)
New-Item -ItemType Directory -Path $backup | Out-Null
& C:\xampp\mysql\bin\mysqldump.exe -u root --single-transaction --result-file="$backup\softwarekush.sql" softwarekush
if ($LASTEXITCODE -ne 0) { throw 'Falló respaldo; migración cancelada' }
Get-Content "$PSScriptRoot\..\database\001_accesos.sql" -Raw | & $mysql -u root --default-character-set=utf8mb4 softwarekush
if ($LASTEXITCODE -ne 0) { throw 'Falló migración. Revisar cambios parciales antes de repetir; DDL no es transaccional.' }
& $mysql -u root softwarekush -e "START TRANSACTION; INSERT INTO usuario_roles SELECT $AdministradorId,id FROM roles WHERE nombre='administrador'; INSERT INTO migraciones(version) VALUES ('001_accesos'); COMMIT;"
if ($LASTEXITCODE -ne 0) { throw 'No se completó la asignación inicial' }
Write-Output "Migración aplicada. Respaldo: $backup"
