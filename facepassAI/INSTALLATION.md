# FacePass AI — Guide d'installation

> Guide destiné à toute personne qui clone le dépôt depuis GitHub et veut faire tourner l'application en local.

---

## Prérequis

| Outil | Version minimale | Vérification |
|-------|-----------------|--------------|
| Git | toute version récente | `git --version` |
| PHP | 8.2+ | `php -v` |
| Composer | 2.x | `composer --version` |
| Node.js | 18+ | `node -v` |
| npm | 9+ | `npm -v` |
| Docker Desktop | toute version récente | `docker --version` |

> **Docker Desktop** est nécessaire pour le setup recommandé. Téléchargement : https://www.docker.com/products/docker-desktop

---

## 1. Cloner le dépôt

```bash
git clone https://github.com/<organisation>/facepassAI.git
cd facepassAI/facepassAI
```

---

## 2. Configurer l'environnement

```bash
cp .env.example .env
```

Ouvrir `.env` et remplir **au minimum** ces valeurs :

```env
# Clé de l'application (génération automatique à l'étape suivante)
APP_KEY=

# Mail Gmail — créer un mot de passe d'application sur :
# https://myaccount.google.com/apppasswords
MAIL_USERNAME=votre.email@gmail.com
MAIL_PASSWORD="xxxx xxxx xxxx xxxx"
MAIL_FROM_ADDRESS=votre.email@gmail.com
```

Les autres valeurs (DB, Redis…) sont pré-configurées pour Docker et n'ont pas besoin d'être modifiées.

---

## 3. Setup avec Docker (recommandé)

### 3.1 Démarrer Docker Desktop

Ouvrir Docker Desktop et attendre qu'il soit prêt (icône baleine dans la barre des tâches).

### 3.2 Lancer les conteneurs

```bash
docker compose up -d
```

Cela démarre automatiquement :
- **Nginx** → http://localhost:8088 (l'application)
- **PHP-FPM** (app Laravel)
- **MySQL 8** → port 3308
- **Redis** → port 6379
- **Queue worker** (emails en arrière-plan)
- **Scheduler** (alertes absents à 10h, fiches de paie le 1er du mois)
- **MailHog** → http://localhost:8025 (emails de test)

### 3.3 Installer les dépendances et préparer l'application

```bash
# Installer les dépendances PHP (dans le conteneur)
docker compose exec app composer install --ignore-platform-reqs

# Générer la clé de l'application
docker compose exec app php artisan key:generate

# Vider le cache de config (important si .env a été modifié)
docker compose exec app php artisan config:clear

# Créer les tables en base de données
docker compose exec app php artisan migrate --force

# Créer les données de démonstration (rôles, comptes de test)
docker compose exec app php artisan db:seed
```

### 3.4 Compiler les assets frontend

```bash
npm install
npm run build
```

### 3.5 Accéder à l'application

Ouvrir http://localhost:8088

---

## 4. Setup sans Docker (WAMP / XAMPP)

> Utilise cette méthode si Docker n'est pas disponible.

### 4.1 Prérequis supplémentaires

- WAMP ou XAMPP avec MySQL/MariaDB
- Extensions PHP requises : `pdo_mysql`, `mbstring`, `gd`, `xml`, `intl`, `bcmath`, `pcntl`, `zip`

### 4.2 Configuration base de données

Dans WAMP, noter le port de MySQL/MariaDB (souvent 3306 ou 3307).

Modifier `.env` :

```env
DB_HOST=127.0.0.1
DB_PORT=3307          # adapter selon votre installation
DB_DATABASE=facepassai
DB_USERNAME=root
DB_PASSWORD=
```

Créer la base de données :

```bash
php -r "new PDO('mysql:host=127.0.0.1;port=3307', 'root', '')->exec('CREATE DATABASE IF NOT EXISTS facepassai CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');"
```

### 4.3 Installer et lancer

```bash
composer install
php artisan key:generate
php artisan migrate --force
php artisan db:seed
npm install && npm run build
php artisan serve
```

L'application sera accessible sur http://localhost:8000

### 4.4 Lancer le worker (emails)

Dans un **second terminal** :

```bash
php artisan queue:work --sleep=3 --tries=3
```

---

## 5. Service de reconnaissance faciale (Python)

Le pointage biométrique nécessite un microservice Python séparé.

```bash
# Depuis la racine du dépôt (pas dans facepassAI/)
cd face-service

# Créer un environnement virtuel Python
python -m venv venv

# Activer l'environnement
# Windows :
venv\Scripts\activate
# Mac/Linux :
source venv/bin/activate

# Installer les dépendances
pip install -r requirements.txt

# Lancer le service (port 8001)
uvicorn main:app --host 0.0.0.0 --port 8001 --reload
```

> Le service sera accessible sur http://localhost:8001/docs (Swagger UI)
>
> Sans ce service, le pointage biométrique est désactivé mais le reste de l'application fonctionne.

---

## 6. Comptes de démonstration

Après `php artisan db:seed` :

| Rôle | Email | Mot de passe |
|------|-------|-------------|
| Administrateur | admin@facepass.test | password |
| Gestionnaire | gestionnaire@facepass.test | password |
| Consultant | consultant@facepass.test | password |
| Employé | employe@facepass.test | password |

---

## 7. Ports utilisés

| Service | URL / Port |
|---------|-----------|
| Application (Docker) | http://localhost:8088 |
| Application (WAMP) | http://localhost:8000 |
| MySQL Docker (host) | 127.0.0.1:3308 |
| Redis | 127.0.0.1:6379 |
| MailHog (emails test) | http://localhost:8025 |
| Face service Python | http://localhost:8001 |

---

## 8. Commandes utiles

```bash
# Voir les logs des conteneurs
docker compose logs -f

# Accéder au shell du conteneur app
docker compose exec app bash

# Vider tous les caches
docker compose exec app php artisan optimize:clear

# Reconstruire les caches (production)
docker compose exec app php artisan optimize

# Arrêter les conteneurs
docker compose down

# Arrêter et supprimer les volumes (reset complet)
docker compose down -v
```

---

## 9. Problèmes fréquents

### "Class not found" au démarrage

```bash
docker compose exec app composer install --ignore-platform-reqs
docker compose exec app php artisan optimize:clear
```

### La page s'affiche mais les données sont vides

```bash
docker compose exec app php artisan migrate --force
docker compose exec app php artisan db:seed
```

### Les emails ne partent pas

1. Vérifier que `MAIL_USERNAME` et `MAIL_PASSWORD` sont remplis dans `.env`
2. Le mot de passe doit être un **mot de passe d'application Gmail** (pas le mot de passe du compte)
3. Vérifier que le worker tourne : `docker compose ps worker`

Pour tester sans Gmail (emails locaux), utiliser MailHog en modifiant `.env` :

```env
MAIL_HOST=127.0.0.1
MAIL_PORT=1025
MAIL_USERNAME=null
MAIL_PASSWORD=null
MAIL_ENCRYPTION=null
```

### Port 8088 déjà occupé

Modifier `docker-compose.yml` ligne Nginx :
```yaml
ports:
  - "8090:80"   # changer 8088 par un port libre
```

### Le service facial renvoie une erreur

Vérifier que le service Python tourne sur le port 8001 :
```bash
curl http://localhost:8001/health
```

Si le service n'est pas démarré, le pointage biométrique est désactivé silencieusement — les autres fonctions restent opérationnelles.
