# =========================================================================
# AUTO BACKUP SCRIPT UNTUK MA / MASMIFHDA (SQL 30 HARI LOKAL + UPLOAD SYNC)
# Catatan: Source code sudah tersimpan di Git, jadi tidak perlu ZIP harian.
# =========================================================================

# 1. KONFIGURASI LOKASI & RETENSI
$LocalBackupDir     = "D:\Backup_MA_SQL"
$DriveBackupDir     = "H:\Drive Saya\MAMH_BACKUP"
$MySQLBin           = "c:\xampp\mysql\bin\mysqldump.exe"
$RetentionLocalDays = 30
$RetentionDriveDays = 7

# 2. PERSIAPAN TANGGAL & FOLDER
$DateStr       = Get-Date -Format "yyyy-MM-dd"
$LocalDailyDir = Join-Path -Path $LocalBackupDir -ChildPath "Backup_$DateStr"
if (-not (Test-Path -Path $LocalDailyDir)) {
    New-Item -ItemType Directory -Path $LocalDailyDir -Force | Out-Null
}
$DriveDailyDir = Join-Path -Path $DriveBackupDir -ChildPath "Backup_$DateStr"
if ((Test-Path -Path $DriveBackupDir) -and (-not (Test-Path -Path $DriveDailyDir))) {
    New-Item -ItemType Directory -Path $DriveDailyDir -Force | Out-Null
}

# 3. BACKUP DATABASE (DUMP SQL SAJA)
$Databases = @("aula_db", "aula_siakad_db", "aula_absen_db", "aula_absensi_db")

foreach ($db in $Databases) {
    $LocalSqlFile = Join-Path -Path $LocalDailyDir -ChildPath "$db.sql"
    Write-Host "Sedang membackup database $db ke $LocalSqlFile ..."

    & $MySQLBin -u root --single-transaction --routines --triggers $db | Out-File -FilePath $LocalSqlFile -Encoding utf8

    if (Test-Path -Path $DriveDailyDir) {
        $DriveSqlFile = Join-Path -Path $DriveDailyDir -ChildPath "$db.sql"
        Copy-Item -Path $LocalSqlFile -Destination $DriveSqlFile -Force
    }
}

# 4. SINKRONISASI FILE UPLOAD (1 SALINAN INCREMENTAL KE GOOGLE DRIVE - HEMAT KUOTA)
$UploadsSyncDir = Join-Path -Path $DriveBackupDir -ChildPath "uploads_sync"
if (Test-Path -Path $DriveBackupDir) {
    $UploadSources = @(
        @{ Src = "c:\xampp\htdocs\masmifhda\public\uploads"; Dst = (Join-Path $UploadsSyncDir "public_uploads") },
        @{ Src = "c:\xampp\htdocs\masmifhda\uploads";        Dst = (Join-Path $UploadsSyncDir "uploads") }
    )
    foreach ($item in $UploadSources) {
        if (Test-Path -Path $item.Src) {
            if (-not (Test-Path -Path $item.Dst)) {
                New-Item -ItemType Directory -Path $item.Dst -Force | Out-Null
            }
            Write-Host "Sinkronisasi file upload baru/diubah dari $($item.Src) ..."
            & robocopy $item.Src $item.Dst /E /XO /R:1 /W:1 /NP /NDL /NJH /NJS | Out-Null
        }
    }
}

# 5. AUTO-CLEANUP BACKUP LAMA
Write-Host "Membersihkan backup lokal lebih dari $RetentionLocalDays hari..."
Get-ChildItem -Path $LocalBackupDir -Directory | Where-Object {
    $_.Name -match "^Backup_\d{4}-\d{2}-\d{2}$" -and $_.CreationTime -lt (Get-Date).AddDays(-$RetentionLocalDays)
} | Remove-Item -Recurse -Force

if (Test-Path -Path $DriveBackupDir) {
    Write-Host "Membersihkan backup Google Drive lebih dari $RetentionDriveDays hari..."
    Get-ChildItem -Path $DriveBackupDir -Directory | Where-Object {
        $_.Name -match "^Backup_\d{4}-\d{2}-\d{2}$" -and $_.CreationTime -lt (Get-Date).AddDays(-$RetentionDriveDays)
    } | Remove-Item -Recurse -Force
}

Write-Host "========================================="
Write-Host "PROSES BACKUP MA SELESAI!"
Write-Host "========================================="
