#!/usr/bin/env bash
# ============================================================
# CVthèque - Script d'installation automatique
# ============================================================
set -euo pipefail

RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
BLUE='\033[0;34m'
CYAN='\033[0;36m'
NC='\033[0m'

step() { echo -e "\n${CYAN}▶ $1${NC}"; }
success() { echo -e "${GREEN}✓ $1${NC}"; }
warn() { echo -e "${YELLOW}⚠ $1${NC}"; }
error() { echo -e "${RED}✗ $1${NC}" >&2; exit 1; }

echo -e "${BLUE}"
cat << 'EOF'
  ____     ____   _        _
 / ___|_  / ___| | |_ __ _(_) __ _ _   _  ___
| |  | \ | |     | __/ _` | |/ _` | | | |/ _ \
| |__| |_| |___  | || (_| | | (_| | |_| |  __/
 \____\__\\____|  \__\__, |_|\__,_|\__,_|\___|
                     |___/
        Platform RH - Installation v1.0
EOF
echo -e "${NC}"

# ─── Vérifications préalables ────────────────────────────────────────────
step "Vérification des prérequis"

command -v docker &>/dev/null || error "Docker n'est pas installé"
command -v docker &>/dev/null && docker compose version &>/dev/null || error "Docker Compose n'est pas disponible"
command -v php &>/dev/null || warn "PHP CLI non trouvé (non requis si tout passe par Docker)"
command -v composer &>/dev/null || warn "Composer non trouvé localement (sera utilisé depuis Docker)"

success "Prérequis vérifiés"

# ─── Configuration .env ──────────────────────────────────────────────────
step "Configuration de l'environnement"

if [ ! -f .env ]; then
    cp .env.example .env
    success "Fichier .env créé depuis .env.example"
else
    warn ".env existe déjà, conservation des valeurs actuelles"
fi

# ─── Construction des conteneurs ─────────────────────────────────────────
step "Construction des conteneurs Docker"
docker compose build --no-cache
success "Conteneurs construits"

# ─── Démarrage des services ───────────────────────────────────────────────
step "Démarrage des services (PostgreSQL, Redis, Elasticsearch, MinIO)"
docker compose up -d postgres redis elasticsearch minio
echo "Attente des services (30s)..."
sleep 30

# ─── APP_KEY ─────────────────────────────────────────────────────────────
step "Génération de la clé d'application"
docker compose run --rm app php artisan key:generate --force
success "APP_KEY généré"

# ─── Démarrage de l'application ───────────────────────────────────────────
step "Démarrage de l'application"
docker compose up -d
echo "Attente de l'application (15s)..."
sleep 15

# ─── Dépendances Composer ────────────────────────────────────────────────
step "Installation des dépendances PHP (Composer)"
docker compose exec app composer install --no-interaction --optimize-autoloader
success "Dépendances Composer installées"

# ─── Dépendances NPM + build assets ──────────────────────────────────────
step "Installation des dépendances Node.js et build des assets"
docker compose exec app npm install
docker compose exec app npm run build
success "Assets frontend construits"

# ─── Publication des configurations ──────────────────────────────────────
step "Publication des configurations des packages"
docker compose exec app php artisan vendor:publish --provider="Laravel\Sanctum\SanctumServiceProvider" --force
docker compose exec app php artisan vendor:publish --provider="Spatie\Permission\PermissionServiceProvider" --force
docker compose exec app php artisan vendor:publish --tag="reverb-config" --force
docker compose exec app php artisan vendor:publish --tag="excel-config" --force
docker compose exec app php artisan vendor:publish --tag="dompdf-config" --force
success "Configurations publiées"

# ─── Migrations ──────────────────────────────────────────────────────────
step "Exécution des migrations de base de données"
docker compose exec app php artisan migrate --force
success "Migrations exécutées"

# ─── Seeders ─────────────────────────────────────────────────────────────
step "Exécution des seeders"
docker compose exec app php artisan db:seed --force
success "Données initiales insérées"

# ─── Permissions Storage ─────────────────────────────────────────────────
step "Configuration des permissions"
docker compose exec app chmod -R 775 storage bootstrap/cache
docker compose exec app chown -R www-data:www-data storage bootstrap/cache 2>/dev/null || true
success "Permissions configurées"

# ─── Configuration Elasticsearch ─────────────────────────────────────────
step "Configuration des index Elasticsearch"
docker compose exec app php artisan elasticsearch:create-indices
success "Index Elasticsearch créés"

# ─── Configuration MinIO ──────────────────────────────────────────────────
step "Configuration du bucket MinIO"
docker compose exec app php artisan minio:setup
success "MinIO configuré"

# ─── Cache ────────────────────────────────────────────────────────────────
step "Optimisation du cache"
docker compose exec app php artisan optimize
success "Cache optimisé"

# ─── Rapport final ────────────────────────────────────────────────────────
echo -e "\n${GREEN}════════════════════════════════════════════════════════${NC}"
echo -e "${GREEN}  ✅  Installation terminée avec succès !${NC}"
echo -e "${GREEN}════════════════════════════════════════════════════════${NC}\n"

echo -e "  🌐  Application    : ${BLUE}http://localhost:8000${NC}"
echo -e "  🗄️  PostgreSQL     : localhost:5432"
echo -e "  📦  MinIO Console  : ${BLUE}http://localhost:9001${NC}  (minioadmin / minioadmin)"
echo -e "  🔍  Kibana         : ${BLUE}http://localhost:5601${NC}  (docker compose --profile monitoring up -d)"
echo -e ""
echo -e "  👤  Admin par défaut :"
echo -e "      Email    : ${YELLOW}admin@cvtheque.ma${NC}"
echo -e "      Password : ${YELLOW}Admin@12345${NC}"
echo -e ""
echo -e "  📖  Documentation : README.md"
echo -e ""
