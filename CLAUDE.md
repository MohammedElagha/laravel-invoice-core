# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Overview

Laravel 9 (PHP ^8.0.2) teaching project for an invoicing system. Admin UI is AdminLTE 3 / Bootstrap 4, scaffolded with InfyOm Laravel Generator. Default DB is SQLite.

## Commands

```bash
composer install                      # add --ignore-platform-reqs if the local PHP version mismatches
npm install
cp .env.example .env && php artisan key:generate
touch database/database.sqlite        # with DB_CONNECTION=sqlite (remove DB_HOST/PORT/DATABASE/USERNAME/PASSWORD from .env)
php artisan migrate --seed            # or migrate:fresh --seed
npx mix                               # builds public/css/app.css and public/js/app.js
php artisan serve                     # http://localhost:8000/login
php artisan test                      # all tests (PHPUnit)
php artisan test --filter=ExampleTest # single test
./vendor/bin/pint                     # code style (Laravel Pint)
```

Seeded demo user: `demo@example.com` / `example` (the only user; no superadmin).

## Architecture notes

- **Assets use Laravel Mix, not Vite.** Blade layouts load `mix('css/app.css')` / `mix('js/app.js')`, and the sources are `resources/js/app.js` and `resources/sass/app.scss` (see `webpack.mix.js`). `package.json` only defines Vite scripts (`npm run build`), whose output in `public/build/` is unused. Use `npx mix` for assets.
- **Routes** (`routes/web.php`): there is no `/` route (it returns 404). Item CRUD routes are written out by hand with `ItemController`, followed by `/home` and `Auth::routes()`. Note that updating an item is `POST /items/{id}` (`items.save`).
- **Items module**: `ItemController` queries the `Item` model directly (fields: name, ean, price (integer), description). It does not use the repository or the InfyOm generated structure. `app/Repositories/BaseRepository.php` and `AppBaseController` are InfyOm leftovers.
- **Views**: `resources/views/layouts/{app,menu,sidebar}.blade.php` is the AdminLTE layout and `home` and `auth/*` extend it. The `items/*` views do not extend `layouts.app`, so they render as unstyled HTML. They use the `Form::` facade from Collective Html.
- The code includes some Czech comments (e.g. in validation).

## Remember
- Use the current coding style for all new tasks' code.
- Make the DB migrations using the standard Laravel style
