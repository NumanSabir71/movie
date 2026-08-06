# Implementation Document — CinemaHub

**Project:** Movie CRUD + Admin Panel  
**Stack:** PHP 8, MySQL (PDO), custom CSS (no Bootstrap dependency)  
**Date:** August 2026

---

## 1. Purpose

Rebuild the original simple movie CRUD app into a maintainable, secure application with:

- Fixed bugs from the previous codebase
- A polished, responsive public UI
- A complete admin panel (movies, categories, comments, ratings)
- A relational database design that scales for category assignment

---

## 2. Bugs fixed from the original app

| Issue | Fix |
|-------|-----|
| PDO DSN used `mysql:server=` | Corrected to `mysql:host=` via `includes/db.php` |
| Wrong session field (`user_name` vs `username`) | Session stores `user_id`; profile loaded from DB |
| Hard-coded `/Projects/Movies/` URLs | Central `BASE_URL` in `config/config.php` |
| `session_start()` missing in header | Started in config; auth helpers used everywhere |
| Edit form not prefilled | `admin/movie-form.php` loads and binds existing values |
| CRUD pages lacked auth | All admin routes call `require_admin()` |
| Empty landing page | New home with hero + latest movies |
| Logout flash broken after `session_destroy` | Fresh session started before flash on logout |

---

## 3. What was built

### 3.1 Public site

- **Home** — branded hero, latest movies grid
- **Movies** — search + category filter
- **Movie detail** — poster, categories, average rating, star picker, comments
- **Auth** — signup/login/logout with validation

### 3.2 Admin panel (`/admin`)

- **Dashboard** — counts + recent movies + quick actions
- **Movies** — list, add, edit, delete (with poster cleanup)
- **Categories** — create, update, delete
- **Comments** — create, edit, hide/show, delete
- **Ratings** — create/upsert, edit, delete

### 3.3 UI/UX improvements

- Cinema-inspired light theme (navy + amber)
- Display font (Bebas Neue) + body font (Source Sans 3)
- Sticky header, mobile nav toggle
- Card hover motion, staggered grid animation
- Flash alerts that auto-dismiss
- Confirm dialogs on destructive actions
- Responsive layout for phones and desktops
- Accessible skip link and star rating labels

---

## 4. Database design

### 4.1 Entity relationship (conceptual)

```
users ──┬──< comments >── movies
        └──< ratings  >──┘
                          │
                          └──< movie_categories >── categories
```

### 4.2 Why many-to-many for categories

A movie can belong to several genres (e.g. Action + Sci-Fi). A single `category_id` foreign key on `movies` would force one category only.

**Chosen approach:** junction table `movie_categories (movie_id, category_id)` with:

- Composite primary key
- `ON DELETE CASCADE` from both parents
- Index on `category_id` for filter queries

### 4.3 Category create behavior

When an admin creates a category:

1. One row is inserted into `categories` (name, unique slug, optional description).
2. **No** movie rows are created automatically.
3. Relationships appear only when a movie form posts selected category IDs → `sync_movie_categories()` replaces junction rows for that movie.

This is efficient and scalable: categories stay independent; assignment is O(n) for selected IDs only.

### 4.4 Ratings

- Unique `(movie_id, user_id)` — one rating per user per movie
- Upsert via `ON DUPLICATE KEY UPDATE`
- Average computed with SQL `AVG(score)` (indexed lookups by `movie_id`)

### 4.5 Cascades

Deleting a movie removes its junction rows, comments, and ratings.  
Deleting a category removes only junction links; movies stay intact.

---

## 5. Security & coding practices

- `declare(strict_types=1)` on PHP entry points
- PDO prepared statements; `ATTR_EMULATE_PREPARES = false`
- Password hashing with `password_hash` / `password_verify`
- CSRF token on all state-changing POST forms
- `htmlspecialchars` via `e()` for output
- Admin gate: `require_admin()`
- Upload checks: size, MIME (`finfo`), extension allow-list, unique filenames
- Session regenerate on login

---

## 6. How to operate (quick guide)

1. Import `Movies/sql/schema.sql`
2. Run `setup.php` once → login as `admin` / `Admin@123`
3. Delete `setup.php`
4. Admin → Categories → create genres
5. Admin → Movies → Add movie → select categories → upload poster
6. As a normal user: register → open a movie → rate + comment
7. Admin → Comments / Ratings → moderate as needed

---

## 7. File map (key files)

| Path | Role |
|------|------|
| `config/config.php` | Constants, session bootstrap |
| `includes/db.php` | PDO singleton |
| `includes/auth.php` | Login state & role checks |
| `includes/functions.php` | CSRF, uploads, category sync, helpers |
| `sql/schema.sql` | Full schema + seed categories |
| `admin/*` | Admin CRUD UI |
| `assets/css/style.css` | Full UI theme |
| `assets/js/app.js` | Nav, confirms, flash dismiss |

---

## 8. Removed legacy files

Replaced/removed old scripts that mixed concerns or had broken paths:

- `db-config.php`, `movie.php`, `insert.php`, `edit.php`, `delete.php`
- `templates/header.php`, `templates/footer.php`

---

## 9. Future enhancements (optional)

- Pagination on movie list and admin tables
- Soft-delete / audit log
- Image resizing on upload
- API endpoints for SPA clients
- Email verification for new users

---

## 10. Summary

The application was rebuilt end-to-end: bugs fixed, UI refreshed, and a role-based admin panel added. Categories use a proper many-to-many relational design so new categories are independent records and movie assignments are stored only in the junction table when selected—clean, efficient, and aligned with common industry practice.
