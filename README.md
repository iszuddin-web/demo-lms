# LMS

A simple learning management system built on the Laravel Livewire starter kit: teachers create courses with lessons, students browse and enroll, and an admin oversees the platform.

> **Status:** Phase 0 — a clickable UI preview with demo data. Nothing is persisted yet. See [docs/PLAN.md](docs/PLAN.md) for scope, screens, and the backend phases.

## Requirements

- PHP 8.3+ (developed on 8.4) with the SQLite extension
- [Composer](https://getcomposer.org/) 2
- Node.js 20+ and npm
- Git (or download the ZIP instead)

## Download

```bash
git clone git@github.com:iszuddin-web/demo-lms.git
cd demo-lms
```

Use `https://github.com/iszuddin-web/demo-lms.git` if you don't have SSH keys set up. You can also download the repository as a ZIP from GitHub and extract it.

## Setup

The quickest path:

```bash
composer setup          # installs PHP deps, creates .env, generates the key, migrates, builds assets
php artisan db:seed     # creates the demo account
```

Or do it step by step:

```bash
# 1. PHP dependencies
composer install

# 2. Environment and app key
cp .env.example .env                     # PowerShell: Copy-Item .env.example .env
php artisan key:generate

# 3. SQLite database and tables
touch database/database.sqlite           # PowerShell: New-Item database/database.sqlite
php artisan migrate --seed

# 4. Frontend assets
npm install
npm run build
```

## Run

Start the app server, queue worker, and Vite together:

```bash
composer run dev
```

Or run them separately:

```bash
php artisan serve
npm run dev
```

Open <http://localhost:8000>. If you use Laravel Herd, link the project folder and open the local `.test` domain instead.

## Sign in

The seeder creates a pre-verified demo user:

- **Email:** `test@example.com`
- **Password:** `password`

Email verification is required, and `MAIL_MAILER=log`, so any verification email is written to `storage/logs/laravel.log`.

## Preview the UI

The amber bar at the top of the LMS screens switches between the **Student**, **Teacher**, and **Admin** preview roles. It is only available when `APP_ENV=local` (or while running tests); set `UI_PREVIEW=false` to hide it.

## Useful commands

```bash
php artisan test --compact
npm run build
vendor/bin/pint --format agent
vendor/bin/phpstan analyse --memory-limit=1G --no-progress
```
