# scripts/start-starluck.ps1
Set-Location "$PSScriptRoot/../starluck-epoch"

# ensure virtualenv exists and dependencies are installed
if (-not (Test-Path ".venv")) {
    Write-Host "Creating virtual environment..."
    python -m venv .venv
}

if (Test-Path ".venv\Scripts\Activate.ps1") {
    & ".venv\Scripts\Activate.ps1"
} else {
    Write-Warning "Unable to activate .venv; please activate manually or ensure python is on PATH."
}

if (Test-Path "requirements.txt") {
    Write-Host "Installing/upgrading dependencies..."
    pip install -r requirements.txt
}

python -m uvicorn app.main:app --host 127.0.0.1 --port 8001 --reload