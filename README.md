# Library Management API

Simple Library Management System REST API — Assignment 8.

Built with Laravel 12, Laravel Sanctum and MySQL. No frontend, API only.

## What it does

- **Auth (Sanctum):** register, login, get profile, logout (Bearer token).
- **Categories CRUD:** `name`, `description`.
- **Books CRUD:** `title`, `author`, `price`, `category_id`.
- One Category has many Books; each Book belongs to one Category.
- Books and Categories endpoints are protected with `auth:sanctum`.
- Bonus: search books by title, pagination, filter books by category.

## Requirements

- PHP 8.2 or higher
- Composer
- MySQL (or MariaDB)

## Setup

```bash
# 1. Create the database
mysql -u root -p -e "CREATE DATABASE library_db;"

# 2. Install dependencies and configure
composer install
cp .env.example .env
php artisan key:generate
# Edit .env if your MySQL credentials differ (DB_DATABASE=library_db,
# DB_USERNAME=root, DB_PASSWORD=).

# 3. Migrate and seed (3 categories, 6 books)
php artisan migrate --seed

# 4. Run the server
php artisan serve
# API base URL: http://127.0.0.1:8000/api
```

### Windows + XAMPP

```bat
REM Start Apache and MySQL in the XAMPP Control Panel first.
REM Create the database once (phpMyAdmin or):
C:\xampp\mysql\bin\mysql -u root -e "CREATE DATABASE library_db;"

composer install
copy .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan serve
```

Or just double-click `setup.bat` — it does the steps above for you.

## API reference

### Auth

| Method | Endpoint | Auth | Body / Notes |
|---|---|---|---|
| POST | `/api/register` | — | `{ "name", "email", "password" }` → `201`, returns user + token |
| POST | `/api/login` | — | `{ "email", "password" }` → `200`, returns token |
| GET | `/api/user` | Bearer | Returns the logged-in user |
| GET | `/api/profile` | Bearer | Alias of `/api/user` |
| POST | `/api/logout` | Bearer | Revokes the current token |

### Categories

| Method | Endpoint | Auth | Body / Notes |
|---|---|---|---|
| GET | `/api/categories` | Bearer | Paginated list, each category with its books |
| POST | `/api/categories` | Bearer | `{ "name", "description" }` → `201` |
| GET | `/api/categories/{id}` | Bearer | One category with its books |
| PUT/PATCH | `/api/categories/{id}` | Bearer | Update (PATCH allows partial updates) |
| DELETE | `/api/categories/{id}` | Bearer | Deletes the category and its books |

### Books

| Method | Endpoint | Auth | Body / Notes |
|---|---|---|---|
| GET | `/api/books` | Bearer | Paginated list, each book with its category |
| POST | `/api/books` | Bearer | `{ "title", "author", "price", "category_id" }` → `201` |
| GET | `/api/books/{id}` | Bearer | One book with its category |
| PUT/PATCH | `/api/books/{id}` | Bearer | Update (PATCH allows partial updates) |
| DELETE | `/api/books/{id}` | Bearer | Delete a book |

Query parameters for `GET /api/books`:

- `?search=...` — search by title
- `?category_id=...` — filter by category
- `?per_page=...&page=...` — pagination (default 10 per page)

All responses are JSON with `success`, `message` and `data`. Errors use
the same format: `401` unauthenticated, `404` not found, `422` validation
error.

## Testing with Postman

Import the two files in the `postman/` folder:

- `Library_Management_API.postman_collection.json` (21 requests)
- `Library_Management_API.postman_environment.json`

Select the environment, then run the collection in order. Register and
Login save the token automatically; Logout is the last request.

You can also run the automated tests:

```bash
php artisan test
```

## Troubleshooting

- **`composer install` says a package "requires php ^8.3"** — you need
  PHP 8.2 or higher (`php -v` to check).
- **`vendor/autoload.php: Failed to open stream`** — `composer install`
  did not finish. Fix its error first, then run it again.
- **`cp is not recognized`** (Windows CMD) — use `copy .env.example .env`.
- **Connection refused / Access denied (MySQL)** — make sure MySQL is
  running and the `library_db` database exists. If your XAMPP MySQL
  runs on port **3307** instead of 3306, set `DB_PORT=3307` in `.env`.
