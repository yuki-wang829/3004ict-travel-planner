# Travel Planner — 3004ICT

This app helps travellers to organise their trips, activities and important travel information in one place.

## Stack

Laravel 13, PHP 8.4.1 or newer for the locked dependencies (developed with PHP 8.5), SQLite, Laravel Breeze, Blade, Tailwind CSS, and Vite. Use Node.js 22.12+ for the current Vite version. Dependencies are locked in composer.lock and package-lock.json.

## Run locally

```bash
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
npm ci
npm run build
php artisan serve
```

Open http://127.0.0.1:8000 and register an account. The seed command adds destinations and tags; it does not create an administrator.

To enable administrator access for your own registered account in the local environment:

```bash
php artisan travel:make-admin your-email@example.com
```

Administrators manage destinations and tags. Ordinary users select existing destinations and tags and manage only their own trips.

## Features

- Registration, login, logout and profile management through Breeze.
- Trip create, list, view, edit and delete using Eloquent.
- Ownership policies, server-side validation and protected cover images (PNG/JPG, maximum 2 MB).
- Search, status filtering, date sorting and pagination.
- Activities with dates within the parent trip; completion updates without a page reload.
- Trip/tag many-to-many relationships.
- Administrator middleware protecting destination and tag management.
- Open-Meteo current weather and a five-day forecast including today, with caching and graceful error handling. No API key is required. Weather refers to recent destination conditions, not distant trip dates.

Weather data: https://open-meteo.com/ ; location data: https://www.geonames.org/ . Internet access is needed for live weather.

## Code navigation

- `routes/web.php`: application routes.
- `app/Models`: domain relationships and casts.
- `database/migrations`: schema and foreign keys.
- `app/Http/Controllers/TripController.php`: main CRUD and cover delivery.
- `app/Http/Requests/TripRequest.php`: trip validation.
- `app/Policies/TripPolicy.php`: ownership checks.
- `app/Http/Controllers/ActivityController.php`: activity operations and asynchronous completion.
- `app/Http/Middleware/EnsureAdmin.php`: administrator access.
- `app/Http/Controllers/TripWeatherController.php`: geocoding, weather requests and cache.
- `resources/views`: Blade pages.
- `tests/Feature`: authentication and application behavior tests.

## Tests

```bash
php artisan test --compact
```

Tests use an in-memory SQLite database. Weather tests fake external requests. Verified on 30 September 2026: 88 tests and 281 assertions passed, including zero-valued search terms, recovery after malformed tag input and form recovery after validation errors.

## Repository contents

The repository includes application source, migrations, seeders, tests and dependency lockfiles. Local `.env` credentials, SQLite data, uploaded images, logs, caches, `vendor`, `node_modules` and generated frontend assets are excluded. Rebuild the application using the setup steps above.

`BrowserDemoSeeder` is optional and local-only; it creates a synthetic demonstration account for development. It is not run by the default seed command.

## Coursework notes

This implementation was developed with AI assistance. Review and understand the code before the viva. The Blueprint is a separate coursework document. Codebase_Map_s5415967.docx and Codebase_Map_s5415967.pdf contain the feature claims and code locations. The AI log distinguishes AI-assisted fixes from the student's manual checks; review it for accuracy before submission. The weather provider is Open-Meteo. This README is not the assessed Codebase Map.
