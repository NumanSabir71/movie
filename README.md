# CinemaHub — Movie Management System

A PHP + MySQL movie catalog with public browsing, user ratings/comments, and a full admin panel for movies, categories, comments, and ratings.

## Features

- **Public site**: home, searchable/filterable movie list, movie detail pages
- **Auth**: signup, login, logout with hashed passwords and roles (`admin` / `user`)
- **Admin panel**: dashboard, movie CRUD, category CRUD, comment moderation, rating management
- **Categories**: many-to-many via `movie_categories` junction table
- **Comments & ratings**: users can post; admins can create/edit/delete/moderate
- **Security**: prepared statements, CSRF tokens, role checks, safe uploads, XSS escaping

## Requirements

- XAMPP (Apache + PHP 8+ + MySQL/MariaDB)
- PHP extensions: `pdo_mysql`, `fileinfo` (recommended: `mbstring`)

## Installation

1. Place the project under `C:\xampp\htdocs\movie` (already the expected layout).
2. Start **Apache** and **MySQL** in XAMPP.
3. Open phpMyAdmin → Import `Movies/sql/schema.sql`  
   (or run it in the MySQL console).
4. If your URL path is not `/movie/Movies`, edit `Movies/config/config.php` and change `BASE_URL`.
5. Visit once: [http://localhost/movie/Movies/setup.php](http://localhost/movie/Movies/setup.php)  
   This sets the admin password to **Admin@123**.
6. **Delete `setup.php`** after setup.
7. Open [http://localhost/movie/Movies/](http://localhost/movie/Movies/)

### Default admin

| Field    | Value                 |
|----------|-----------------------|
| Username | `admin`               |
| Email    | `admin@cinemahub.local` |
| Password | `Admin@123`           |

## Project structure

```
movie/
├── README.md
├── docs/
│   └── IMPLEMENTATION.md
└── Movies/
    ├── config/config.php
    ├── includes/          # db, auth, helpers, layout
    ├── admin/             # admin panel
    ├── assets/css|js|img
    ├── uploads/           # movie posters
    ├── sql/schema.sql
    ├── index.php
    ├── movies.php
    ├── movie-detail.php
    ├── login.php / signup.php / logout.php
    └── setup.php          # run once, then delete
```

## Database design (summary)

| Table | Purpose |
|-------|---------|
| `users` | Accounts + `role` |
| `categories` | Standalone category records |
| `movies` | Film catalog |
| `movie_categories` | Many-to-many movie ↔ category |
| `comments` | Per-movie comments |
| `ratings` | One score (1–5) per user per movie |

Creating a category only inserts into `categories`. Links are created when a movie is saved with selected categories (`movie_categories`). Deleting a category cascades junction rows only (movies remain).

## Usage

1. Log in as admin → **Admin** in the nav.
2. Create categories → add movies and assign categories.
3. Regular users can register, rate, and comment on movie detail pages.
4. Admins manage comments (edit/hide/delete) and ratings from the admin panel.

## Configuration

Edit `Movies/config/config.php`:

- `BASE_URL` — web path to the app
- `DB_*` — MySQL credentials (default XAMPP: `root` / empty password)

## License

Educational / personal use.
