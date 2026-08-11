# Réservations

Gestion des réservations clients pour un réseau de magasins à La Réunion.
Un commercial enregistre la demande d'un client sur une référence du catalogue
Navision, la suit jusqu'à la livraison, et l'annote au fil des échanges.

Back-office [Filament](https://filamentphp.com) sur [Laravel](https://laravel.com),
plus une API REST pour les intégrations tierces.

## Domaine

| Modèle | Rôle |
|---|---|
| `Shop` | Un magasin du réseau (Saint-Denis, Saint-Gilles…) |
| `User` | Commercial, responsable (`is_manager`) ou administrateur (`is_admin`) |
| `Product` | Référence du catalogue Navision, avec ses stocks par emplacement |
| `Reservation` | Demande d'un client sur une référence, rattachée à une boutique |
| `ReservationComment` | Suivi de la relation client, horodaté et attribué |

### Cloisonnement par boutique

Un utilisateur ne voit et ne modifie que les réservations de la boutique à
laquelle il est rattaché. Cette règle est portée par le scope
`Reservation::visibleTo()` et les policies ; elle n'est pas laissée à
l'appréciation de chaque écran.

Un administrateur n'a pas de boutique de rattachement et voit tout le réseau.

### États d'une réservation

Définis une seule fois dans `App\Enums\ReservationStatus`, avec leurs libellés
et couleurs : à contacter, acompte validé, en stock, annulée, livrée.

## Installation

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
```

Puis `composer dev` (serveur, queue, logs et Vite en parallèle), ou
`php artisan serve` seul.

Le back-office est sur `/admin`. Le seeder crée un compte par rôle, tous avec
le mot de passe `password` :

- `admin@example.re` — administrateur réseau
- `responsable.sd@example.re` — responsable Saint-Denis
- `commercial.sd@example.re` — commercial Saint-Denis

(idem pour `sg`, `sp`, `sz`, `sc`.)

## Import du catalogue

`/admin/import-products`, réservé aux administrateurs. Accepte un export
Navision en `.xlsx`, `.xls` ou `.csv`, dont la première ligne porte les
en-têtes.

Seule `ref` est obligatoire et sert de clé de rapprochement : une référence
déjà connue voit ses prix et stocks mis à jour, elle n'est pas dupliquée. Un
export complet peut donc être rejoué à volonté. Les prix acceptent la virgule
décimale et les séparateurs de milliers.

Colonnes reconnues : `ref`, `name`, `name2`, `prix_revient`, `prix_vente`,
`family`, `sous_family`, et les emplacements de stock listés dans
`Product::STOCK_COLUMNS`.

## API

Authentification par token Sanctum.

```bash
curl -X POST https://…/api/auth/login \
  -H 'Accept: application/json' \
  -d 'email=commercial.sd@example.re&password=…&device_name=integration'
```

Le token retourné se présente ensuite en `Authorization: Bearer …`.

| Méthode | Route | Description |
|---|---|---|
| `POST` | `/api/auth/login` | Émet un token (6 tentatives/minute) |
| `POST` | `/api/auth/logout` | Révoque le token courant |
| `GET` | `/api/user` | Utilisateur authentifié |
| `GET` | `/api/products` | Catalogue paginé — `search`, `family`, `in_stock`, `per_page` |
| `GET\|POST\|PUT\|DELETE` | `/api/products/{id}` | CRUD catalogue |
| `GET` | `/api/shops` | Boutiques du réseau |

## Tests

```bash
php artisan test
```

La suite couvre les policies, le cloisonnement par boutique, l'API, l'import
et le rendu du panel.

## Qualité

```bash
./vendor/bin/pint    # formatage
composer audit       # avis de sécurité des dépendances
```
