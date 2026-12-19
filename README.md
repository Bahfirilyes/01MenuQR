# MenuQR

Menu digital par QR code pour restaurants (SaaS multi-restaurants), par 01Solutions.
Laravel 13 · PHP 8.3+ · MySQL · Tailwind 4 (espace restaurant) · CSS/JS natif (menu public).

## Installation locale

```bash
composer install
npm install && npm run build
cp .env.example .env && php artisan key:generate   # puis renseigner DB_* et MENUQR_*
php artisan migrate --seed       # crée l'admin et le restaurant de démo « Dar El Yasmine »
php artisan storage:link
php artisan serve                # http://127.0.0.1:8000
```

MySQL sans TCP : mettre `DB_HOST=localhost` et `DB_SOCKET=/var/run/mysqld/mysqld.sock`.

## Pages

| URL | Rôle |
|---|---|
| `/login`, `/register` | Connexion, inscription d'un restaurant (essai `MENUQR_TRIAL_DAYS` jours) |
| `/dashboard` | Statistiques, menu, tables et QR codes, paramètres |
| `/api/admin/*` | API d'administration, utilisée par l'admin central 01Solutions (jeton `ADMIN_API_TOKEN`) |
| `/r/{slug}?t={code}` | Menu public ; `t` = table, `lang` = fr / ar / en |

## Réglages (`.env`)

- `MENUQR_REGISTRATION` : inscription libre (true / false)
- `MENUQR_TRIAL_DAYS` : durée de l'essai
- `MENUQR_VENDOR_URL` : lien « MenuQR par 01Solutions » en bas des menus
- `MENUQR_ADMIN_*`, `MENUQR_DEMO_*` : comptes créés par `db:seed`

## Commande WhatsApp

Le client compose son panier ; le serveur recalcule les prix, enregistre la commande
(statistiques) et renvoie un lien `wa.me` avec la commande rédigée. Le client l'envoie depuis WhatsApp.

## Thèmes du menu

7 thèmes, choisis dans **Paramètres › Thème du menu** (colonne `restaurants.theme`) :
classique, nuit, grille, ardoise, elegant, pop, zen.

- Styles : `resources/css/menu-themes.css` (classe `t-<clé>` sur `<body>`), variables de base dans `menu.css`.
- Liste, descriptions et polices : `config/menuqr.php` › `themes`.
- Aperçu sans enregistrer : `/r/<slug>?theme=<clé>`, réservé au propriétaire connecté ou à l'admin.

## Formules (Essentiel / Pro)

Définies dans `config/menuqr.php` › `plans` ; modifiables sans toucher au code.

| | Essentiel | Pro |
|---|---|---|
| Plats | 40 max | illimité |
| Tables | 10 max | illimité |
| Langues | FR, AR | FR, AR, EN |
| Thèmes | Classique, Zen | les 7 |
| Commande WhatsApp + numérotation | – | ✓ |
| Statistiques détaillées | – (visites du jour) | ✓ |
| Mention « MenuQR par 01Solutions » | affichée | retirée |

- Règles centralisées dans `Restaurant` : `allows()`, `limit()`, `hasRoomFor()`, `activeLocales()`, `activeTheme()`, `canTakeOrders()`.
- Appliquées côté serveur (menu public, commande → 403, création de plats et tables, paramètres) et affichées dans le tableau de bord (badges « Pro », compteurs, carte Abonnement).
- Rétrogradation : rien n'est supprimé ; les plats et tables existants restent, seul l'ajout est bloqué.
- L'essai gratuit à l'inscription donne la formule `trial_plan` (Pro par défaut).

## Administration (01Solutions)

L'administration se fait dans l'**admin central** (`/var/www/html/admin01`, port 8100), commun à toutes les solutions :
restaurants (création, formule, échéance, suspension, mot de passe, « Ouvrir son espace », suppression),
formules et réglages, plateforme et e-mails. Il appelle l'API `/api/admin/*` de MenuQR (jeton `ADMIN_API_TOKEN` dans `.env`).

« Ouvrir son espace » passe par un lien signé `/sso/{user}` valable 2 minutes et utilisable une seule fois ;
le bandeau jaune « Revenir à l'admin » déconnecte et renvoie vers `ADMIN_CENTRAL_URL`.
Les réglages restent stockés dans la table `settings` de MenuQR (appliqués par `App\Support\Settings`).

## Rappels d'échéance

`php artisan menuqr:remind-expiring` (`--dry-run`) envoie les e-mails de rappel, une seule fois par étape (`restaurants.last_reminder`).
Lancement automatique chaque jour après 9 h : par la première visite du jour (middleware `RunDailyTasks`, aucune configuration), et/ou par la tâche cron Laravel si elle est installée :

```
* * * * * cd /chemin/vers/menuqr && php artisan schedule:run >> /dev/null 2>&1
```
