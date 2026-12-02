@echo off
cd /d "C:\Users\HP\Desktop\cashflow"
"C:\tools\php85\php.exe" artisan schedule:run >> "C:\Users\HP\Desktop\cashflow\storage\logs\schedule.log" 2>&1
