# PowerShell Installer Script for Bubulo Reports LMS
# Must be run with Administrator privileges (handled by install.bat)

$ErrorActionPreference = "Stop"

# Clear screen and display branding
Clear-Host
Write-Host "==========================================================" -ForegroundColor Cyan
Write-Host "          Adwari Secondary School LMS Installer           " -ForegroundColor Cyan
Write-Host "==========================================================" -ForegroundColor Cyan
Write-Host ""

# 1. Verify XAMPP Installation
$xamppPath = "C:\xampp"
if (!(Test-Path $xamppPath)) {
    Write-Host "[ERROR] XAMPP was not found at C:\xampp!" -ForegroundColor Red
    Write-Host "Please download and install XAMPP to the default C:\xampp folder before running this installer." -ForegroundColor Yellow
    Write-Host ""
    Write-Host "Press Enter to exit..."
    [void][System.Console]::ReadLine()
    Exit
}

Write-Host "[OK] XAMPP installation found at C:\xampp." -ForegroundColor Green

# 2. Automated File Placement
$targetDir = "C:\xampp\htdocs\bubulo-reports"
$currentDir = $PSScriptRoot

if ($currentDir -ne $targetDir) {
    Write-Host ""
    Write-Host "Copying application files to: $targetDir..." -ForegroundColor Yellow
    
    if (!(Test-Path $targetDir)) {
        New-Item -ItemType Directory -Path $targetDir -Force | Out-Null
    }
    
    # Copy all files recursively, overwrite existing
    Copy-Item -Path "$currentDir\*" -Destination $targetDir -Recurse -Force
    Write-Host "[OK] Files copied successfully." -ForegroundColor Green
    
    # Re-launch installer from the target directory
    Write-Host "Continuing setup from target directory..." -ForegroundColor Yellow
    Start-Process -FilePath "powershell.exe" -ArgumentList "-NoProfile -ExecutionPolicy Bypass -File `"$targetDir\install.ps1`"" -Verb RunAs
    Exit
}

# 3. Ensure Services are Running
Write-Host ""
Write-Host "Checking and starting XAMPP web services..." -ForegroundColor Yellow

$mysqlRunning = Get-Process -Name "mysqld" -ErrorAction SilentlyContinue
if (!$mysqlRunning) {
    Write-Host "Starting MySQL server..." -ForegroundColor Yellow
    Start-Process -FilePath "C:\xampp\mysql\bin\mysqld.exe" -ArgumentList "--defaults-file=C:\xampp\mysql\bin\my.ini" -WindowStyle Hidden
    Start-Sleep -Seconds 3
} else {
    Write-Host "[OK] MySQL server is already running." -ForegroundColor Green
}

$apacheRunning = Get-Process -Name "httpd" -ErrorAction SilentlyContinue
if (!$apacheRunning) {
    Write-Host "Starting Apache web server..." -ForegroundColor Yellow
    Start-Process -FilePath "C:\xampp\apache\bin\httpd.exe" -WindowStyle Hidden
    Start-Sleep -Seconds 2
} else {
    Write-Host "[OK] Apache web server is already running." -ForegroundColor Green
}

# 4. Initialize Database Scheme & Seed Data
Write-Host ""
Write-Host "Initializing database and seeding records..." -ForegroundColor Yellow

if (Test-Path "C:\xampp\php\php.exe") {
    $setupResult = & "C:\xampp\php\php.exe" setup.php
    if ($LASTEXITCODE -eq 0) {
        Write-Host "[OK] Database successfully configured and seeded." -ForegroundColor Green
    } else {
        Write-Host "[WARNING] Database setup returned an exit code. Please check setup.php manually." -ForegroundColor Yellow
    }
} else {
    Write-Host "[ERROR] PHP executable not found at C:\xampp\php\php.exe!" -ForegroundColor Red
    Write-Host "Please make sure your XAMPP installation includes PHP." -ForegroundColor Yellow
    [void][System.Console]::ReadLine()
    Exit
}

# 5. Create Desktop Shortcut (Edge App Mode with Custom School Icon)
Write-Host ""
Write-Host "Creating Desktop Shortcut..." -ForegroundColor Yellow

$desktopPath = [System.Environment]::GetFolderPath("Desktop")
$shortcutFile = Join-Path $desktopPath "Adwari LMS.lnk"
$iconPath = Join-Path $targetDir "assets\images\LOGO.ico"

try {
    $WshShell = New-Object -ComObject WScript.Shell
    $Shortcut = $WshShell.CreateShortcut($shortcutFile)
    $Shortcut.TargetPath = "msedge.exe"
    $Shortcut.Arguments = "--app=http://localhost/bubulo-reports/index.php"
    $Shortcut.WorkingDirectory = $targetDir
    
    if (Test-Path $iconPath) {
        $Shortcut.IconLocation = $iconPath
    }
    
    $Shortcut.Save()
    Write-Host "[OK] Shortcut 'Adwari LMS' created on your Desktop." -ForegroundColor Green
} catch {
    Write-Host "[WARNING] Could not create Desktop shortcut automatically: $_" -ForegroundColor Yellow
}

# 6. Success & Launch
Write-Host ""
Write-Host "==========================================================" -ForegroundColor Green
Write-Host "  Installation completed successfully!                    " -ForegroundColor Green
Write-Host "==========================================================" -ForegroundColor Green
Write-Host "Opening LMS login page..." -ForegroundColor Yellow

Start-Process -FilePath "msedge.exe" -ArgumentList "--app=http://localhost/bubulo-reports/index.php"

Write-Host ""
Write-Host "Press Enter to close this window..."
[void][System.Console]::ReadLine()
