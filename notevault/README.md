# NoteVault — Minimal Notes API

Lightweight PHP API for user registration, authentication (JWT), and personal notes CRUD.

Quick start

1. Place the `notevault` folder in your web root (for example `C:/xampp/htdocs/Notepad/notevault`).
2. Ensure PHP 7.4+ is available.
3. Point your webserver document root to `notevault/public` or use the PHP built-in server for quick testing:

```powershell
php -S localhost:8000 -t notevault/public
```

4. Endpoints
- POST /register {name,email,password}
- POST /login {email,password} -> {token}
- POST /password/forgot {email} -> returns reset_token for testing
- POST /password/reset {token,password}

Notes endpoints (require Authorization: Bearer <token>)
- GET /notes
- GET /notes/{id}
- POST /notes {title,content}
- PUT /notes/{id} {title,content}
- PATCH /notes/{id}/archive {archived:true}
- DELETE /notes/{id}

Storage
- Uses a SQLite DB at `data/notevault.sqlite` by default. A simple secret for JWT is persisted at `data/.jwt_secret`.

MySQL configuration (optional)

To use MySQL instead of the default SQLite, set environment variables before starting PHP/Apache. Example values:

```powershell
$env:NOTEVAULT_DB_DRIVER = 'mysql'
$env:NOTEVAULT_DB_HOST = '127.0.0.1'
$env:NOTEVAULT_DB_PORT = '3306'
$env:NOTEVAULT_DB_NAME = 'notevault'
$env:NOTEVAULT_DB_USER = 'nv_user'
$env:NOTEVAULT_DB_PASS = 'nv_pass'
$env:NOTEVAULT_DB_CHARSET = 'utf8mb4'
# Optional: provide JWT secret
$env:NOTEVAULT_JWT_SECRET = 'your-very-secret-value'
```

When configured for MySQL the app will use the provided credentials and create the necessary tables (InnoDB) if they do not already exist.

Composer & dotenv

This project uses Composer for autoloading. Install dependencies and generate the autoloader with:

```powershell
composer install -d C:/xampp/htdocs/Notepad/notevault
```

If you want to use environment variables from a file, copy `.env.example` to `.env` in the `notevault` folder and edit values. The app will load `.env` automatically when `vlucas/phpdotenv` is installed.

Database check script

There's a helper script at `scripts/check_mysql.php` that attempts to connect to your configured DB and prints the existing tables. Run it like:

```powershell
# from the project root
php scripts/check_mysql.php
```

Next steps
- Add unit tests with PHPUnit
- Integrate an email transport for password reset links
- Add search, attachments, or soft-delete as desired
