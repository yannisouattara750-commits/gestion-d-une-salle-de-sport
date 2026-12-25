# Gestion de salle de sport

Application web réalisée avec HTML, CSS, JavaScript, MySQL et Laravel 12.

## Installation

Il faut PHP 8.2 ou plus récent, Composer et MySQL (XAMPP, WAMP ou Laragon conviennent).
Extensions PHP à activer dans `php.ini` : `pdo_mysql`, `mbstring`, `fileinfo`, `zip`, `gd`.

1. Créez une base de données vide nommée `salle_sport` (par exemple dans phpMyAdmin).
2. Dans le dossier du projet :

```
composer install
copy .env.example .env        (sous Mac ou Linux : cp .env.example .env)
php artisan key:generate
```

3. Dans `.env`, indiquez l'utilisateur et le mot de passe MySQL (`DB_USERNAME`, `DB_PASSWORD`).
4. Créez les tables et les données de démonstration, puis lancez le site :

```
php artisan migrate --seed
php artisan serve
```

5. Ouvrez http://localhost:8000

## Comptes de démonstration

Mot de passe commun : `Motdepasse2026`

| E-mail | Rôle |
| --- | --- |
| admin@example.com | Administrateur |
| coach@example.com | Coach |
| membre@example.com | Membre |

## Droits

| Module | Administrateur | Coach | Membre |
| --- | --- | --- | --- |
| Séances | tout | ses séances | consulter et réserver |
| Athlètes | tout | consulter | sa fiche |
| Équipements | tout | consulter | aucun accès |
| Salles et carte | tout | consulter | consulter |
| Paiements et factures | tout | aucun accès | ses factures |
| Fiches de paie | tout | ses fiches | aucun accès |
| Comptes | tout | aucun accès | aucun accès |

## Organisation du code

- `app/Http/Controllers/ModuleController.php` : liste, recherche, filtres, tri, ajout, modification, suppression, impression, import, export et PDF, communs à tous les modules.
- Les autres contrôleurs décrivent les colonnes, champs, règles et droits de leur module.
- `app/Support/Tableur.php` : fichiers CSV et Excel.
- `database/migrations` : structure de la base.
- `resources/views` : pages HTML ; `resources/views/pdf` : factures, fiches de paie, attestations, feuilles de présence.
- `public/css/app.css` et `public/js` : styles et scripts.

## Réglages utiles

- Nom, adresse, identifiant et devise des documents : variables `SALLE_…` dans `.env`.
- « Mot de passe oublié » : par défaut, l'e-mail est écrit dans `storage/logs/laravel.log`. Renseignez les variables `MAIL_…` pour un envoi réel.
- La géolocalisation du navigateur exige `localhost` ou une adresse `https://`. Le fond de carte OpenStreetMap demande une connexion Internet.

## Mise en ligne

N'utilisez pas `--seed` : les mots de passe de démonstration sont publics. Lancez `php artisan migrate --force`, puis `php artisan salle:admin` pour créer l'administrateur.
Dans `.env` : `APP_ENV=production`, `APP_DEBUG=false`, `SESSION_SECURE_COOKIE=true`, et l'adresse `https://` dans `APP_URL`.
Le serveur web doit pointer vers le dossier `public`.

Les fiches de paie reprennent les retenues saisies à la main. L'application ne calcule pas les cotisations légales.

## Tests

`php artisan test`
