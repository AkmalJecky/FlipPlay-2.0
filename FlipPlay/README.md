# FlipPlay — Fullstack Media Library & Creator Studio

FlipPlay is a RESTful API (**Laravel 13 + PHP 8.4**) paired with a lightweight **Frontend** (`frontend/`) featuring JWT Authentication, Role-Based UI (`user` vs `creator`), Creator Studio CRUD, `FormData` cover image upload, loading/error states, and CORS support.

---

## Project Structure

- `FlipPlay/` — Laravel 13 REST API (JWT Auth, RBAC Middleware, Creator Studio, File Upload, CORS, Postman Collection)
- `frontend/` — Lightweight ES-module Frontend (Register, Login, Logout, Catalog, Watchlist, Role-Based Creator Studio, `FormData` Upload)

---

## Setup & Running Locally

### 1. Backend (`FlipPlay/`)
```bash
cd FlipPlay
cp .env.example .env
php artisan key:generate
php -d extension=pdo_sqlite -d extension=sqlite3 artisan migrate:fresh --seed
php artisan storage:link
php -d extension=pdo_sqlite -d extension=sqlite3 artisan serve --port=8000
```
Backend API runs at `http://127.0.0.1:8000/api`.

### 2. Frontend (`frontend/`)
```bash
cd frontend
cp .env.example .env
# Option A (with Vite):
npm install && npm run dev
# Option B (without npm install, using PHP built-in server):
php -S 127.0.0.1:5173 -t .
```
Frontend runs at `http://localhost:5173` (or `http://127.0.0.1:5173`), which is already allowed in `FlipPlay/.env` (`CORS_ALLOWED_ORIGINS`).

---

## Seeded Accounts

| Role | Email | Password | Membership |
|---|---|---|---|
| `creator` | `creator@flipplay.com` | `password` | `Premium` |
| `user` | `rafi@email.com` | `password` | `Premium` |
| `user` | `nisa@email.com` | `password` | `Free` |

---

## API Endpoint Documentation

| Method | Endpoint | Auth | Role | Description |
|---|---|---|---|---|
| `GET` | `/api` | Public | Any | API overview and available endpoints |
| `POST` | `/api/register` | Public | Any | Register a new `user` or `creator` and return JWT |
| `POST` | `/api/login` | Public | Any | Authenticate with email/password and return JWT |
| `GET` | `/api/me` | Bearer JWT | `user`, `creator` | Get currently authenticated user profile & stats |
| `POST` | `/api/logout` | Bearer JWT | `user`, `creator` | Revoke active JWT token (adds `jti` to blacklist) |
| `GET` | `/api/media` | Public | Any | List/search/filter public media catalog |
| `GET` | `/api/media/{media}` | Public | Any | Show media details and `cover_url` |
| `GET` | `/api/collection` | Bearer JWT | `user`, `creator` | List authenticated user's personal watchlist |
| `POST` | `/api/collection` | Bearer JWT | `user`, `creator` | Add media to personal watchlist |
| `DELETE` | `/api/collection/{media}` | Bearer JWT | `user`, `creator` | Remove media from personal watchlist |
| `GET` | `/api/users/{user}/collection` | Bearer JWT | Owner only | View user's collection (owner check enforced) |
| `POST` | `/api/users/{user}/collection` | Bearer JWT | Owner only | Add media to user's collection (owner check enforced) |
| `DELETE` | `/api/users/{user}/collection/{media}` | Bearer JWT | Owner only | Remove media from user's collection (owner check enforced) |
| `GET` | `/api/users` | Bearer JWT | `user`, `creator` | List registered users |
| `GET` | `/api/users/{user}` | Bearer JWT | `user`, `creator` | Show user details |
| `GET` | `/api/creator/studio/media` | Bearer JWT | `creator` | List media created by the logged-in creator + stats |
| `POST` | `/api/creator/studio/media` | Bearer JWT | `creator` | Create new media (supports `FormData` with `cover_image`) |
| `GET` | `/api/creator/studio/media/{media}` | Bearer JWT | `creator` (Owner) | Show creator's media detail |
| `PUT/PATCH` | `/api/creator/studio/media/{media}` | Bearer JWT | `creator` (Owner) | Update creator's media |
| `DELETE` | `/api/creator/studio/media/{media}` | Bearer JWT | `creator` (Owner) | Delete creator's media and stored cover file |
| `POST` | `/api/creator/studio/media/{media}/cover` | Bearer JWT | `creator` (Owner) | Upload/replace cover image (`jpg,jpeg,png,webp`, max 2MB) |
| `POST` | `/api/media` | Bearer JWT | `creator` | Direct media creation (creator only) |
| `PUT/PATCH` | `/api/media/{media}` | Bearer JWT | `creator` | Direct media update (creator only) |
| `DELETE` | `/api/media/{media}` | Bearer JWT | `creator` | Direct media deletion (creator only) |
| `GET` | `/storage/{path}` | Public | Any | Serve uploaded public assets (e.g. `/storage/covers/...`) |

---

## Testing

### Automated Backend Tests
```bash
cd FlipPlay
php -d extension=pdo_sqlite -d extension=sqlite3 vendor/phpunit/phpunit/phpunit
```

### Postman Collection
Import `FlipPlay/postman/FlipPlay_API.postman_collection.json` into Postman to test Auth, Public/Protected routes, Role-Based Access, Creator Studio CRUD, File Upload, and CORS.
