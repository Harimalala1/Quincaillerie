# SoaBat

## Présentation

Ce projet est une application web développée en PHP avec le micro-framework **FlightPHP** et une base de données **SQLite**.

L'objectif est de fournir une architecture légère, simple à installer et facile à maintenir, sans nécessiter de serveur de base de données externe.

## Technologies utilisées

- **PHP** : langage de programmation principal.
- **FlightPHP** : micro-framework PHP pour la gestion des routes et des requêtes HTTP.
- **SQLite** : système de gestion de base de données embarqué.
- **Composer** : gestionnaire de dépendances PHP.

## Prérequis

Avant de commencer, assurez-vous d'avoir installé :

- PHP 8.1 ou supérieur.
- Composer.
- Les extensions PHP `pdo`, `pdo_sqlite` et `sqlite3`.
- Git (facultatif, pour cloner le projet).

## Installation

### 1. Récupérer le projet

```bash
git clone <URL_DU_DEPOT>
cd <NOM_DU_PROJET>
```

### 2. Installer les dépendances

```bash
composer install
```

### 3. Configurer la base de données (non necessaire)

Créer le fichier SQLite si celui-ci n'existe pas :

```bash
mkdir -p database
touch database/stockmanager.sqlite

# executer le database 
sqlite3 stockmanager.sqlite < migrations/003_script_base_final.sql

# executer le seed (données)
php database\seed.php   
```

Vérifier que PHP dispose bien de l'extension SQLite :

```bash
php -m | grep -i sqlite
```

### 4. Initialiser la base de données

Exécuter les éventuels scripts SQL d'initialisation ou de création des tables prévus dans le dossier `database/`.

### 5. Lancer le serveur de développement

```bash
php -S localhost:8000 -t public
```

L'application sera accessible à l'adresse suivante :

http://localhost:8000

## Configuration

Les paramètres de configuration de l'application doivent être définis dans le fichier `.env` ou dans le fichier de configuration prévu à cet effet.

Exemple :

```env
APP_ENV=development
APP_DEBUG=true
APP_URL=http://localhost:8000

DB_DRIVER=sqlite
DB_DATABASE=database/stockmanager.sqlite
```

## Développement

Les routes HTTP sont gérées par FlightPHP.

La connexion à la base de données SQLite peut être effectuée à l'aide de PDO.

Exemple de connexion :

```php
$pdo = new PDO('sqlite:database/database.sqlite');

$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
```

## Commandes utiles

Installer les dépendances :

```bash
composer install
```

Mettre à jour les dépendances :

```bash
composer update
```

Lancer le serveur local :

```bash
php -S localhost:8000 -t public
```

Vérifier la version de PHP :

```bash
php -v
```

