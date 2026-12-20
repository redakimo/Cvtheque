# CVthèque

Plateforme de recrutement : les candidats gèrent leur profil et leurs CV, les recruteurs publient des offres et suivent les candidatures, les administrateurs pilotent la plateforme et les demandes liées aux données personnelles (loi 09-08).

## Stack

| Couche | Technologie |
|---|---|
| Application | Laravel 12 (PHP 8.4), Blade, Tailwind CSS 4, Alpine.js, Vite |
| Base de données | PostgreSQL 16 |
| Cache, sessions, files | Redis 7 |
| Recherche | Elasticsearch 8.15 |
| Fichiers (CV, photos, pièces jointes) | MinIO (compatible S3), bucket **privé** |
| Temps réel | Laravel Reverb (WebSocket) |
| Emails en développement | Mailpit |
| Rôles et permissions | spatie/laravel-permission (`candidate`, `recruiter`, `admin`, `super_admin`) |
| API | Sanctum, préfixe `/api/v1` |
| Tests | Pest 3 |

## Installation (Docker)

Prérequis : Docker Desktop (ou Docker Engine + Compose v2).

```bash
cp .env.example .env
docker compose up -d --build
docker compose exec app php artisan key:generate
docker compose up -d --force-recreate app worker reverb scheduler   # recharge APP_KEY
docker compose exec app php artisan migrate --seed
docker compose exec app php artisan elasticsearch:create-indices
docker compose exec app php artisan minio:setup
docker compose exec app npm run build
```

Le script `install.sh` (`make install`) enchaîne ces étapes.

`vendor/` et `node_modules/` vivent dans des volumes Docker, remplis à partir de l'image : ils n'apparaissent pas dans le dossier du projet. Pour l'autocomplétion de l'IDE, lancer un `composer install` local en plus si besoin.

### Adresses

| Service | URL par défaut |
|---|---|
| Application | http://localhost:8000 |
| Mailpit (emails capturés) | http://localhost:8025 |
| Console MinIO | http://localhost:9001 (`minioadmin` / `minioadmin`) |
| Kibana (optionnel) | http://localhost:5601, avec `docker compose --profile monitoring up -d` |

### Ports déjà occupés

Les ports exposés sur la machine se règlent dans `.env` : `APP_PORT`, `REVERB_PORT`, `DB_PORT_EXPOSED`, `REDIS_PORT_EXPOSED`, `ELASTICSEARCH_PORT_EXPOSED`, `MINIO_PORT`, `MINIO_CONSOLE_PORT`, `MAILPIT_UI_PORT`. Si `MINIO_PORT` change, mettre `MINIO_PUBLIC_ENDPOINT` à la même valeur (voir « Fichiers »).

Les noms de conteneurs sont fixes (`cvtheque_app`, …) : deux copies du projet ne peuvent pas tourner en même temps.

## Comptes de démonstration

Créés par `php artisan db:seed`. **À ne jamais utiliser en production.**

| Rôle | Email | Mot de passe |
|---|---|---|
| Super admin | `superadmin@cvtheque.ma` | `SuperAdmin@12345` |
| Admin | `admin@cvtheque.ma` | `Admin@12345` |
| Recruteur | `recruteur1@cvtheque.ma` … `recruteur5@cvtheque.ma` | `Recruiter@12345` |
| Candidat | `youssef@example.com` (et 4 autres) | `Candidate@12345` |

## Tests

```bash
docker compose exec app php artisan test
```

Les tests tournent **toujours** sur SQLite en mémoire. Dans Docker, les variables du conteneur (`DB_CONNECTION=pgsql`…) passent avant celles de `phpunit.xml` : `tests/TestCase.php` les impose donc avant le démarrage de Laravel, et interrompt la suite si la connexion n'est pas `sqlite` / `:memory:`. Sans ce garde-fou, `RefreshDatabase` viderait la base PostgreSQL de développement. Ne pas le retirer.

## Commandes utiles

| Commande | Rôle |
|---|---|
| `php artisan matching:compute [--job_id=]` | Recalcule les scores de matching (planifiée chaque nuit à 2 h) |
| `php artisan jobs:expire` | Expire les offres dépassées (chaque nuit à 1 h) |
| `php artisan elasticsearch:create-indices` | Crée les index |
| `php artisan elasticsearch:reindex --type=candidates` | Réindexe (chaque dimanche à 3 h) |
| `php artisan minio:setup` | Crée le bucket et vérifie l'écriture |

Le `Makefile` regroupe les commandes courantes : `make help`.

## Organisation du code

```
app/
  Http/Controllers/
    Candidate/  Recruiter/  Admin/   espaces par rôle (routes /candidat, /recruteur, /admin)
    Api/V1/                          API Sanctum
    Auth/                            inscription, connexion, OAuth, 2FA
  Services/
    CVParserService.php              texte d'un CV (PDF via pdftotext, DOCX) et analyse par mots-clés
    AiCvExtractor.php                analyse d'un CV par Claude (désactivée par défaut)
    CvExtraction.php                 format commun et validation des données extraites
  Jobs/ParseCvImport.php             analyse d'un CV en file d'attente
    MatchingService.php              score candidat / offre
    ElasticsearchService.php         indexation et recherche
    CVGeneratorService.php           génération des CV en PDF (dompdf)
  Policies/                          droits d'accès (offres, candidats, CV)
  Support/PrivateFile.php            liens signés vers les fichiers privés
lang/fr/                             textes de l'interface, emails et validation
routes/web.php                       routes en français (/offres, /candidat/...)
```

### Fichiers et données personnelles

Le bucket MinIO n'est jamais public. Les liens vers une photo, un CV ou une pièce jointe sont des URL signées qui expirent après 30 minutes (`App\Support\PrivateFile::url()`). Ils sont signés avec le disque `minio_signer`, configuré sur l'adresse publique de MinIO (`MINIO_PUBLIC_ENDPOINT`). En production, cette variable doit pointer vers l'adresse publique (HTTPS) du stockage. Le téléchargement des CV passe en plus par un contrôleur qui vérifie la policy.

### Import de CV

1. Le candidat téléverse un PDF ou un DOCX. Le type est vérifié d'après le contenu du fichier, pas son extension. Le fichier est stocké en privé et une ligne `cv_imports` est créée.
2. Le job `ParseCvImport` (file Redis) extrait le texte avec `pdftotext` ou depuis le DOCX, puis le structure :
   - **par IA** (`AiCvExtractor`, Claude) si l'option est activée **et** si le candidat a coché le consentement ;
   - **sinon par mots-clés** (`CVParserService`). C'est aussi le mode de secours si l'appel à l'IA échoue.
3. Le fichier source est supprimé dès la fin de l'analyse.
4. Le candidat coche ce qu'il garde et complète si besoin les niveaux de langue et les dates d'expérience. Les compétences s'ajoutent au profil, sans remplacer celles qui existent déjà.
5. L'import est supprimé à la confirmation. Les imports non confirmés sont purgés au bout de 24 h (`model:prune`, chaque heure).

Les deux analyseurs produisent le même format, validé par `CvExtraction::normalize()` : la réponse du modèle est traitée comme une donnée non fiable.

#### Analyse par IA : activation

Elle est **désactivée par défaut**. Envoyer un CV à Anthropic (États-Unis) est un transfert de données personnelles hors du Maroc : avant de l'activer en production, faites valider le dispositif par un juriste et vérifiez les formalités auprès de la CNDP (loi 09-08), y compris le texte de consentement de `candidate/cv/import.blade.php`.

```dotenv
CV_AI_PARSER_ENABLED=true
ANTHROPIC_API_KEY=sk-ant-...          # clé créée dans la Console Anthropic
CV_AI_PARSER_MODEL=claude-opus-5-5
CV_AI_PARSER_EFFORT=medium            # low | medium | high
```

Redémarrez ensuite le worker (`docker compose restart worker`) : il garde la configuration en mémoire.

Ce qui est envoyé : le texte du CV seulement, après masquage local de l'email, des téléphones, des liens et du nom détecté. La réponse est contrainte par un schéma JSON (sorties structurées). En cas de refus par les filtres de sécurité, le serveur relance sur un modèle de repli (`fallbacks: "default"`). Un CV de plus de 60 000 caractères n'est pas envoyé (`CV_AI_PARSER_MAX_CHARS`) : l'analyse par mots-clés prend le relais. L'envoi est limité à 10 imports par heure et par compte.

### Matching

Le score se compose de 5 critères pondérés : compétences 40, expérience 25, localisation 15, disponibilité 10, salaire 10. Le détail de chaque critère est conservé (`matching_scores.details`) pour pouvoir expliquer le score. C'est une aide à la décision : il ne doit pas servir à écarter automatiquement un candidat.

## Limites connues

- Sans IA, l'analyse par mots-clés ne connaît qu'une liste fixe de technologies et n'extrait ni les expériences ni les niveaux de langue (le candidat les complète à la validation).
- Les PDF scannés (images sans texte) ne sont pas lus : pas d'OCR.
- Le matching ne connaît pas les équivalences entre compétences (« Postgres » / « PostgreSQL ») et recalcule tout en mémoire : il devra passer par un pré-filtrage Elasticsearch avant de grossir.
- Seul le modèle de CV « modern » existe ; « classic » et « professional » retombent sur lui.
- Pas de traduction anglaise ni arabe de l'interface (`lang/fr` uniquement).

## Feuille de route

1. Stabilisation du socle ✓
2. Analyse des CV par IA, avec validation par le candidat ✓
3. Normalisation des compétences et matching explicable
4. Recherche d'offres externes (sources autorisées)
5. Assistant IA pour candidats et recruteurs
