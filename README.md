# StockEasy

Base d'application de gestion de stock construite avec PHP 8.2, FlightPHP,
SQLite, HTML/CSS/JavaScript et Chart.js.

## Prérequis

- PHP 8.2 ou supérieur avec les extensions `pdo_sqlite` et `sqlite3`
- Composer

## Installation locale

```powershell
Copy-Item .env.example .env
composer install
composer migrate
composer serve
```

Ouvrir ensuite <http://localhost:8000>.

Le serveur PHP intégré est prévu uniquement pour le développement. En production,
configurer le serveur web pour que son document root pointe vers `public/`.

## Organisation

```text
app/
  Controllers/      Contrôleurs HTTP (récupèrent la requête et choisissent la vue)
  Core/             Base MVC, connexion SQLite, routeur et rendu de vues
  Middleware/       Contrôles d'accès, CSRF et autres filtres HTTP à ajouter
  Models/           Modèles métier à ajouter si nécessaire
  Repositories/     Requêtes SQLite et accès aux données
  Services/         Règles métier et cas d'utilisation
  Views/            Templates PHP, rangés par écran
database/
  migrations/       Schéma et migrations SQLite versionnées
public/
  assets/           CSS et JavaScript servis publiquement
  index.php         Point d'entrée HTTP unique
routes/
  web.php           Déclaration des routes FlightPHP
storage/            Base SQLite et journaux, non exposés par le serveur web
```

## Routes initiales

- `GET /` : tableau de bord avec indicateurs et graphique Chart.js
- `GET /produits` : liste des produits actifs
- `GET /produits/nouveau` : formulaire de création
- `POST /produits` : création d'un produit

La migration crée les tables `users`, `categories`, `suppliers`, `products`,
`stock_movements` et `audit_logs`. Le stock est calculé à partir des mouvements :
les quantités ne doivent pas être éditées directement depuis la fiche produit.

## Prochaines étapes métier

Compléter les modules de catégories, fournisseurs, authentification,
autorisations par rôle, mouvements transactionnels, historique, corbeille,
journal d'audit, pagination et tests. Ajouter la protection CSRF et les contrôles
d'accès serveur avant d'exposer les formulaires en production.
