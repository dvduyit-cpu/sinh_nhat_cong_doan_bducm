@echo off
cd /d "%~dp0"
powershell.exe -NoProfile -ExecutionPolicy Bypass -Command "$lanSetup = Start-Process powershell.exe -Verb RunAs -WindowStyle Hidden -WorkingDirectory (Get-Location).Path -ArgumentList '-NoProfile -ExecutionPolicy Bypass -File .\allow-lan.ps1' -PassThru -Wait; exit $lanSetup.ExitCode"
if errorlevel 1 pause
