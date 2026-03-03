@echo off
title Starluck Birth Chart Tool Startup

echo 🚀 Starting Starluck Birth Chart Tool...
echo.

REM Terminal 1: Starluck API
 echo [1/5] Starting Starluck API on port 8001...
 start "Starluck API" /min cmd /k "cd /d "%~dp0starluck-epoch" && venv\Scripts\activate && uvicorn app.main:app --host 127.0.0.1 --port 8001 --reload"

REM Terminal 2: Laravel
 echo [2/5] Starting Laravel on port 8000...
 timeout /t 1 /nobreak
 start "Laravel" /min cmd /k "cd /d "%~dp0" && php artisan serve --host=127.0.0.1 --port=8000"

REM Terminal 3: Queue Listener
 echo [3/5] Starting Laravel queue listener...
 timeout /t 1 /nobreak
 start "Queue" /min cmd /k "cd /d "%~dp0" && php artisan queue:listen --tries=1 --timeout=0"

REM Terminal 4: Logs Viewer
 echo [4/5] Starting logs viewer (pail)...
 timeout /t 1 /nobreak
 start "Logs" /min cmd /k "cd /d "%~dp0" && php artisan pail --timeout=0"

REM Terminal 5: Vite Dev Server
 echo [5/5] Starting Vite dev server...
 timeout /t 1 /nobreak
 start "Vite Dev" /min cmd /k "cd /d "%~dp0" && npm run dev"

echo.
echo ✅ All processes started!
timeout /t 3 /nobreak
@REM start http://127.0.0.1:8000/birthchart