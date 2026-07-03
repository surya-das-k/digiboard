# DigiBoard v2 (PHP)

Same app as before — admin login, notice CRUD dashboard, live TV board —
rebuilt on **PHP + JSON file storage**, matching your existing LAMP /
Docker / Kubernetes stack instead of Node.

No frameworks, no Composer, no build step. Just PHP's standard library
(`password_hash`, `hash_hmac`, file locking) plus the same HTML/CSS/JS
frontend from before.

## What's inside

```
digiboard-php/
├── public/               # frontend — unchanged from the previous version
│   ├── login.html
│   ├── dashboard.html
│   ├── display.html
│   ├── css/theme.css
│   └── js/api.js
├── api/
│   ├── index.php         # front controller — all routes live here
│   └── lib/
│       ├── config.php    # JWT secret, DB path
│       ├── db.php        # read/write data/db.json (with file locking)
│       └── jwt.php       # hand-rolled HMAC-SHA256 JWT encode/decode
├── data/db.json           # notices + admin password hash
├── router.php              # entry point ONLY for `php -S` local testing
├── .htaccess               # routes for real Apache/LAMP hosting
├── api/.htaccess
└── Dockerfile               # php:8.3-apache image
```

## Run locally (no Apache needed)

```bash
php -S 0.0.0.0:5000 router.php
```

Open:
- `http://localhost:5000/login.html`
- `http://localhost:5000/dashboard.html`
- `http://localhost:5000/display.html` — put this fullscreen on the TV

`router.php` is only a stand-in for Apache's rewrite rules so you can test
without a full web server. On real Apache hosting, `.htaccess` does the
same job — just point the vhost's document root at this folder and make
sure `mod_rewrite` and `AllowOverride All` are on (the Dockerfile already
does this).

## Default admin login

```
email:    admin@gmail.com
password: 123456
```

Change it:
```bash
php -r "echo password_hash('YOUR_NEW_PASSWORD', PASSWORD_BCRYPT);"
```
Paste the result into `data/db.json` → `admin.passwordHash`.

## How auth works

No JWT library — it's ~40 lines in `api/lib/jwt.php`: base64url-encode a
header and payload, sign `header.payload` with `hash_hmac('sha256', ...)`,
and append the signature. `jwt_decode()` recomputes the signature with
`hash_equals()` (constant-time, avoids timing attacks) and checks
expiry. This is the same idea your original DigiBoard used.

## API reference

Identical routes to the Node version, all under `/api`:

| Method | Route                        | Auth | Description                        |
|--------|-------------------------------|------|-------------------------------------|
| POST   | `/api/auth/login`             | —    | `{ email, password }` → `{ token }` |
| GET    | `/api/auth/me`                | ✓    | current admin                       |
| GET    | `/api/notices`                | —    | all notices                         |
| GET    | `/api/notices?active=true`    | —    | only live, non-expired notices      |
| GET    | `/api/notices/{id}`           | —    | single notice                       |
| POST   | `/api/notices`                | ✓    | create                              |
| PUT    | `/api/notices/{id}`           | ✓    | update                              |
| PATCH  | `/api/notices/{id}/toggle`    | ✓    | flip live/hidden                    |
| DELETE | `/api/notices/{id}`           | ✓    | delete                              |
| GET    | `/api/health`                 | —    | liveness/readiness check            |

Protected routes expect `Authorization: Bearer <token>`.

## Docker

```bash
docker build -t digiboard-php:v2 .
docker run -p 8080:80 -e JWT_SECRET=change-me digiboard-php:v2
```

Then visit `http://localhost:8080/login.html`.

## For your k3s / AWS pipeline

- Mount `data/db.json` from a PVC so notices survive pod restarts —
  right now it's baked into the image, fine for a demo but not prod.
- `/api/health` is ready to use directly as a liveness/readiness probe.
- Set `JWT_SECRET` via a Kubernetes `Secret`, not baked into the image.
- This is a drop-in replacement for the Node version in your Jenkins
  pipeline — same Docker Hub push step, just a different Dockerfile/base
  image (`php:8.3-apache` instead of `node:20-alpine`).
# digiboard
