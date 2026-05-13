#!/bin/bash
# ═══════════════════════════════════════════════════════════════
# EYESH AI Platform — One-click Installation Script
# ═══════════════════════════════════════════════════════════════

set -e
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
BLUE='\033[0;34m'
NC='\033[0m'

print_step() { echo -e "\n${BLUE}▶ $1${NC}"; }
print_ok()   { echo -e "${GREEN}✅ $1${NC}"; }
print_warn() { echo -e "${YELLOW}⚠️  $1${NC}"; }

echo "╔═══════════════════════════════════════╗"
echo "║     EYESH AI Platform — Setup         ║"
echo "╚═══════════════════════════════════════╝"

# ── Prerequisites ─────────────────────────────────────────────
print_step "Checking prerequisites..."
command -v php      >/dev/null || { echo "PHP 8.2+ required"; exit 1; }
command -v composer >/dev/null || { echo "Composer required"; exit 1; }
command -v node     >/dev/null || { echo "Node.js 18+ required"; exit 1; }
command -v mysql    >/dev/null || print_warn "MySQL not found — configure DB in .env manually"
print_ok "Prerequisites OK"

# ── Tesseract OCR ─────────────────────────────────────────────
print_step "Installing Tesseract OCR..."
if ! command -v tesseract &>/dev/null; then
    if command -v apt-get &>/dev/null; then
        sudo apt-get install -y tesseract-ocr tesseract-ocr-mon 2>/dev/null \
            || print_warn "Could not install Tesseract automatically"
    elif command -v brew &>/dev/null; then
        brew install tesseract 2>/dev/null || print_warn "Could not install via brew"
    else
        print_warn "Install Tesseract manually: https://github.com/tesseract-ocr/tesseract"
    fi
else
    print_ok "Tesseract already installed: $(tesseract --version 2>&1 | head -1)"
fi

# ── PHP Dependencies ──────────────────────────────────────────
print_step "Installing PHP dependencies..."
composer install --no-interaction --prefer-dist --optimize-autoloader
print_ok "Composer packages installed"

# ── Environment Setup ─────────────────────────────────────────
print_step "Setting up environment..."
if [ ! -f ".env" ]; then
    cp .env.example .env
    php artisan key:generate
    print_ok ".env created and APP_KEY generated"
else
    print_warn ".env already exists — skipping"
fi

# ── Node / Frontend ───────────────────────────────────────────
print_step "Installing frontend dependencies..."
npm install
npm run build
print_ok "Frontend assets built"

# ── Database ──────────────────────────────────────────────────
print_step "Running database migrations & seeders..."
php artisan migrate --force
php artisan db:seed --force
print_ok "Database ready"

# ── Storage ───────────────────────────────────────────────────
print_step "Linking storage..."
php artisan storage:link 2>/dev/null || true
chmod -R 775 storage bootstrap/cache
print_ok "Storage linked"

# ── Cache / Optimize ──────────────────────────────────────────
print_step "Optimizing application..."
php artisan config:cache
php artisan route:cache
php artisan view:cache
print_ok "Application optimized"

echo ""
echo "╔═══════════════════════════════════════════════════════════╗"
echo "║  ✅  EYESH AI Platform installed successfully!            ║"
echo "╠═══════════════════════════════════════════════════════════╣"
echo "║  🌐  Run:  php artisan serve                              ║"
echo "║  🔑  Admin:   admin@eyesh.mn  /  password                 ║"
echo "║  👤  Student: student@eyesh.mn / password                 ║"
echo "║  ⚙️   Set OPENAI_API_KEY in .env to enable AI features     ║"
echo "╚═══════════════════════════════════════════════════════════╝"
