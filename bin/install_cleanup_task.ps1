$ErrorActionPreference = 'Stop'
$cinemaRoot = Split-Path -Parent $PSScriptRoot
$cinemaPhp = 'C:\xampp\php\php.exe'
$cinemaCleanup = Join-Path $PSScriptRoot 'expire_reservations.php'
if (!(Test-Path -LiteralPath $cinemaPhp) -or !(Test-Path -LiteralPath $cinemaCleanup)) { throw 'PHP or cleanup script is missing.' }
$cinemaArguments = '-NoProfile -WindowStyle Hidden -Command "& ''{0}'' ''{1}'' | Out-Null"' -f $cinemaPhp, $cinemaCleanup
$cinemaAction = New-ScheduledTaskAction -Execute 'powershell.exe' -Argument $cinemaArguments -WorkingDirectory $cinemaRoot
$cinemaTrigger = New-ScheduledTaskTrigger -Once -At (Get-Date).AddMinutes(1) -RepetitionInterval (New-TimeSpan -Minutes 1)
$cinemaSettings = New-ScheduledTaskSettingsSet -Hidden -MultipleInstances IgnoreNew -ExecutionTimeLimit (New-TimeSpan -Minutes 2) -StartWhenAvailable
$cinemaPrincipal = New-ScheduledTaskPrincipal -UserId ([System.Security.Principal.WindowsIdentity]::GetCurrent().Name) -LogonType Interactive -RunLevel Limited
Register-ScheduledTask -TaskName 'QuanLyRapPhim-ExpireReservations' -Action $cinemaAction -Trigger $cinemaTrigger -Settings $cinemaSettings -Principal $cinemaPrincipal -Description 'Release unpaid cinema reservations after their deadline; preserve successful payments.' -Force | Select-Object TaskName,State
