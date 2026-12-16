# API F1 | TP Back-end 2

API REST de gestion des écuries, des pilotes et des infractions avec Symfony 6.4, Doctrine ORM, MySQL et authentification JWT. Les exemples ci-dessous utilisent PowerShell et une base de développement dédiée.
Fait par Malik KHELIF et Hugo PROST--PINEAU

## 1. Prérequis

- PHP **8.4.1 ou plus récent dans la branche 8.4**, avec les extensions `openssl`, `sodium` et `pdo_mysql`.
- Composer 2 et Git.
- Un serveur MySQL ou MariaDB démarré, avec un compte autorisé à créer et à modifier la base de développement. Si la base a déjà été créée par un administrateur, ne relancez pas sa création.

Clonez le dépôt avec l’adresse fournie par le bouton **Code** de GitHub, puis ouvrez PowerShell à sa racine, là où se trouve `composer.json` :

```powershell
php -v
php --ini
php -m | Select-String '^(openssl|sodium|pdo_mysql)$'
composer install
composer check-platform-reqs
```

Les trois extensions doivent apparaître. N’utilisez pas `--no-dev` pour cette installation : le bundle de fixtures est une dépendance de développement. Si une commande échoue, corrigez l’erreur avant de poursuivre.

## 2. Configuration locale

Si `.env` n’existe pas, créez-le à la racine avec `APP_ENV=dev`. Ne remplacez pas un fichier `.env` déjà fourni. Créez ensuite `.env.local` à côté de `composer.json`, puis adaptez ces valeurs à votre machine :

```dotenv
APP_ENV=dev
APP_SECRET="REMPLACER_PAR_UN_SECRET_ALEATOIRE"
DATABASE_URL="mysql://UTILISATEUR:MOT_DE_PASSE@127.0.0.1:3306/f1_api_dev?charset=utf8mb4"
JWT_PASSPHRASE="REMPLACER_PAR_UNE_PHRASE_SECRETE"
F1_FIXTURE_ADMIN_PASSWORD="REMPLACER_PAR_VOTRE_MOT_DE_PASSE_DE_TEST"
```

- **`DATABASE_URL`** : renseignez votre utilisateur, votre mot de passe, l’hôte et le port. Encodez les caractères réservés de l’URL dans les identifiants si nécessaire. Si vous précisez `serverVersion`, utilisez la version réelle de votre serveur, pas celle d’une autre installation.
- **`JWT_PASSPHRASE`** : phrase secrète utilisée pour la clé privée JWT. Gardez-la identique après génération des clés.
- **`F1_FIXTURE_ADMIN_PASSWORD`** : choisissez un mot de passe de test de 12 à 72 caractères ASCII. Ce sera le mot de passe de **`admin-f1@example.test`** à la création du compte. Un autre testeur choisit le sien sur sa machine. Recharger les fixtures ne réinitialise pas le mot de passe d’un compte déjà créé. Si vous avez oublié celui d’une ancienne base de démo, utilisez une nouvelle base locale dédiée pour refaire le test sans effacer la précédente.

**Ne versionnez pas** `.env.local`, les clés PEM, les jetons ou les mots de passe. Le fichier `.env`, s’il est committé, ne doit contenir aucun secret.

## 3. Base de données, clés JWT et fixtures

Lancez les commandes une par une depuis la racine. Vérifiez le SQL affiché par `--dry-run` avant d’appliquer les migrations, surtout si la base existe déjà.

```powershell
php bin/console doctrine:database:create --if-not-exists
php bin/console doctrine:migrations:migrate --dry-run
php bin/console doctrine:migrations:migrate
php bin/console lexik:jwt:generate-keypair --skip-if-exists
php bin/console doctrine:fixtures:load --env=dev --group=f1 --append --no-interaction
php bin/console debug:router
```

La migration `Version2026.php` crée la table utilisateur ; `Version2026_1.php` crée les tables F1 et `Version2026_2.php` complète leur schéma. Ne renommez pas une migration déjà exécutée. La génération JWT produit `config/jwt/private.pem` et `config/jwt/public.pem`.

**Gardez `--append`** : sans cette option, Doctrine purge les données par défaut. Sur une base neuve, la fixture ajoute cinq écuries fictives avec trois pilotes chacune (deux titulaires et un réserviste), des infractions d’exemple et un compte admin local. Un chargement répété ne remet pas à zéro une démo déjà modifiée.

## 4. Démarrage

Dans un premier terminal, démarrez le serveur et laissez-le ouvert. Gardez MySQL démarré. Pour arrêter le serveur, faites `Ctrl+C`.

```powershell
php -S 127.0.0.1:8000 -t public
```

Utilisez un **deuxième PowerShell** pour les tests suivants. Collez les blocs dans l’ordre, dans la même session. L’adresse de base est http://127.0.0.1:8000.

## 5. Connexion et vérification des données

À l’invite, saisissez le mot de passe de la fixture, pas `JWT_PASSPHRASE`. Ne partagez pas la valeur du jeton.

```powershell
$base = 'http://127.0.0.1:8000'
function Get-ApiHeaders([string]$email) {
    $secret = Read-Host "Mot de passe de $email" -AsSecureString
    $credential = [pscredential\]::new($email, $secret)
    $body = @{ email = $email; password = $credential.GetNetworkCredential().Password } | ConvertTo-Json
    $login = Invoke-RestMethod -Method Post -Uri "$base/api/login_check" -ContentType 'application/json' -Body $body -ErrorAction Stop
    if (-not $login.token) { throw 'Aucun jeton recu.' }
    @{ Authorization = "Bearer $($login.token)" }
}

$adminHeaders = Get-ApiHeaders 'admin-f1@example.test'
Invoke-RestMethod -Uri "$base/api/me" -Headers $adminHeaders -ErrorAction Stop
$teams = Invoke-RestMethod -Uri "$base/api/teams?season=2026" -Headers $adminHeaders -ErrorAction Stop
$titulars = Invoke-RestMethod -Uri "$base/api/drivers/titulars?season=2026" -Headers $adminHeaders -ErrorAction Stop
$teams | Select-Object id, name, @{Name='Pilotes'; Expression={$_.drivers.Count}}
$titulars | Select-Object id, firstName, lastName, status, licensePoints, @{Name='Ecurie'; Expression={$_.team.name}}
```

Sur une base fraîchement initialisée, vérifiez que `/api/me` renvoie le compte admin, que les cinq écuries de la fixture ont trois pilotes chacune et que la liste contient dix titulaires avec leur écurie. Si aucun jeton n’est obtenu, arrêtez-vous avant les tests suivants.

## 6. Tester une sanction combinée et les filtres

Ce bloc **modifie la base de démo**. Ne rejouez pas le `POST` pour rafraîchir le résultat. Il vise un titulaire à 12 points et utilise les identifiants réels renvoyés par l’API.

```powershell
$driver = $titulars | Where-Object { $_.team.name -eq 'F1 Aurore' -and $_.licensePoints -eq 12 } | Select-Object -First 1
if (-not $driver) { throw 'Aucun titulaire de F1 Aurore a 12 points.' }
$driverId = [int]$driver.id
$teamId = [int]$driver.team.id
$day = '2026-03-08'
$sanction = @{
    driver = $driverId
    points = 12
    fine = '150.00'
    description = 'Test de sanction combinee'
    race = 'Grand Prix de demo'
    date = $day
} | ConvertTo-Json

$created = Invoke-RestMethod -Method Post -Uri "$base/api/infractions" -Headers $adminHeaders -ContentType 'application/json' -Body $sanction -ErrorAction Stop
$created | ConvertTo-Json -Depth 6

$matches = Invoke-RestMethod -Uri "$base/api/infractions?team=$teamId&driver=$driverId&date=$day" -Headers $adminHeaders -ErrorAction Stop
$matches | Where-Object { $_.id -eq $created.id }

$updated = Invoke-RestMethod -Uri "$base/api/teams?season=2026" -Headers $adminHeaders -ErrorAction Stop
$updated | Where-Object { $_.id -eq $teamId } | ForEach-Object { $_.drivers } |
    Where-Object { $_.id -eq $driverId } | Select-Object id, status, licensePoints
```

Attendu : création `201`, type `fine_and_penalty`, infraction retrouvée avec les trois filtres, puis `status: suspendu` et `licensePoints: 0`. Le pilote doit également disparaître de `/api/drivers/titulars?season=2026`.

Pour une sanction d’écurie, envoyez une **nouvelle** requête avec `team` à la place de `driver` et vérifiez que `penaltyPoints` augmente pour l’écurie sans changer les points de licence des pilotes. Pour une amende seule, omettez `points` ; pour une pénalité seule, omettez `fine`. N’envoyez jamais `driver` et `team` ensemble.

## 7. Tester l’effectif et les droits

### Modifier l’effectif

Le `PUT` remplace la liste complète des pilotes de l’écurie pour la saison choisie. Envoyer la liste actuelle permet de tester la route sans détacher de pilote :

```powershell
$team = $teams | Where-Object { $_.name -eq 'F1 Aurore' } | Select-Object -First 1
if (-not $team -or -not $team.drivers) { throw 'Ecurie de demo introuvable.' }
$roster = @{ drivers = @($team.drivers | ForEach-Object { [int]$_.id }) } | ConvertTo-Json
Invoke-RestMethod -Method Put -Uri "$base/api/teams/$($team.id)/drivers?season=2026" -Headers $adminHeaders -ContentType 'application/json' -Body $roster -ErrorAction Stop
```

- **Quatre pilotes** : envoyez quatre identifiants distincts dans `drivers`. Attendu : `400`.
- **Trois titulaires** : sur une base de démo avant toute suspension, détachez un titulaire d’une autre écurie en renvoyant l’effectif de cette autre écurie sans son ID. Essayez ensuite d’envoyer ses ID et ceux des deux titulaires de l’écurie cible, sans son réserviste. Attendu : `400`. Restaurez ensuite l’effectif initial de l’écurie source.
- Un pilote encore rattaché à une autre écurie doit d’abord en être détaché ; sinon, le `PUT` renvoie `409`.

### Vérifier les accès

```powershell
# Attendu : 401, car aucun jeton n'est transmis.
Invoke-RestMethod -Uri "$base/api/teams?season=2026"
```

Créez un compte **ordinaire** via `POST /api/user/create` si vous n’en avez pas encore. N’utilisez pas l’adresse de l’admin de la fixture et ne recréez pas un compte existant.

```powershell
$userEmail = 'lecteur-f1@example.test'
$userSecret = Read-Host 'Choisir un mot de passe pour le compte ordinaire' -AsSecureString
$userCredential = [pscredential\]::new($userEmail, $userSecret)
$userBody = @{ email = $userEmail; password = $userCredential.GetNetworkCredential().Password } | ConvertTo-Json
Invoke-RestMethod -Method Post -Uri "$base/api/user/create" -ContentType 'application/json' -Body $userBody -ErrorAction Stop
```

Connectez ce compte, vérifiez qu’il peut lire et que le même JSON de sanction préparé à l’étape 6 est refusé. Faites ce test sur la base de démo : un `201` à la place du `403` signale un défaut d’autorisation et crée une infraction.

```powershell
$userHeaders = Get-ApiHeaders 'lecteur-f1@example.test'
Invoke-RestMethod -Uri "$base/api/teams?season=2026" -Headers $userHeaders -ErrorAction Stop
# Attendu : 403, car ce compte n'a pas ROLE_ADMIN.
Invoke-RestMethod -Method Post -Uri "$base/api/infractions" -Headers $userHeaders -ContentType 'application/json' -Body $sanction
```

## Routes de l’API

| Méthode | Route | Accès et usage |
|---|---|---|
| `POST` | `/api/user/create` | Public. Inscription d’un compte ordinaire avec `email` et `password`. |
| `POST` | `/api/login_check` | Public. Renvoie le JWT avec `email` et `password`. |
| `GET` | `/api/me` | JWT. Profil du compte connecté. |
| `GET` | `/api/teams?season=2026` | JWT. Écuries et pilotes de la saison. |
| `GET` | `/api/drivers/titulars?season=2026` | JWT. Titulaires uniquement, avec leur écurie. |
| `PUT` | `/api/teams/{id}/drivers?season=2026` | JWT. Remplace l’effectif avec un tableau `drivers`. Maximum trois pilotes, dont deux titulaires. |
| `GET` | `/api/infractions` | JWT. Filtres combinables : `team`, `driver`, `date` au format `YYYY-MM-DD` (UTC). |
| `POST` | `/api/infractions` | `ROLE_ADMIN`. Une cible (`driver` ou `team`), `points` et/ou `fine`, `description`, `race` et, facultativement, `date` (`YYYY-MM-DD`, UTC). |

## Dépannage rapide

- **Erreur de version PHP ou extension absente** : vérifiez `php -v` et `php --ini`. Sous Windows, activez les extensions dans le `php.ini` du PHP CLI et vérifiez que `extension_dir` pointe vers le dossier `ext` de cette même installation. Ne désactivez pas TLS pour faire passer Composer.
- **Erreur OpenSSL pendant la génération des clés sous Windows** : si `openssl` est chargé, vérifiez que `OPENSSL_CONF` pointe vers un fichier `openssl.cnf` valide, généralement dans `extras/ssl` de l’installation PHP, puis relancez la génération dans le même terminal.
- **`doctrine:fixtures` introuvable** : vérifiez que les dépendances de dev sont installées et que le bundle est déclaré dans `config/bundles.php` pour `dev`.
- **Aucune fixture dans `f1`** : vérifiez `src/DataFixtures/F1Fixtures.php` et son enregistrement dans `config/services.yaml`. La commande `php bin/console debug:container --env=dev --tag=doctrine.fixture.orm` doit afficher la fixture.
- **`URI non valide`** : redéfinissez `$base` dans le terminal de test en recopiant l’étape 5. Si la connexion est refusée, vérifiez que le serveur du premier terminal tourne toujours et écoute sur le port 8000.
- **Pas de jeton** : vérifiez que les fixtures ont été chargées sans erreur, que vous utilisez le mot de passe choisi lors de la création de l’admin et que les deux clés PEM existent. Ne copiez pas le jeton ou le mot de passe dans un ticket.
- **Route introuvable** : lancez `php bin/console debug:router` et vérifiez l’import des contrôleurs F1 dans `config/routes.yaml`. Lancez le serveur depuis le même projet.

## Références

- [Symfony 6.4 : Doctrine et la base de données](https://symfony.com/doc/6.4/doctrine.html)
- [DoctrineFixturesBundle : groupes et chargement sans purge](https://symfony.com/b