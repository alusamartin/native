@echo off
powershell -Command "Add-Content -Path 'C:\Windows\System32\drivers\etc\hosts' -Value '`r`n127.0.0.1       church.local www.church.local' -Force"
