# Forager Archive

A small Symfony app for keeping a journal of resources found in Forager. Entries can be added, edited and deleted. Each entry belongs to an island and can optionally link to another resource. Image uploads are stored in `public/uploads`.

## Requirements

- PHP 8.4 or newer with PDO MySQL enabled
- Composer
- MySQL 8

## Setup

1. Install dependencies with `composer install`.
2. Copy `.env.local.example` to `.env.local` and set your local `APP_SECRET` and MySQL `DATABASE_URL`.
3. Create the database and apply the migration:

   ```sh
   php bin/console doctrine:database:create
   php bin/console doctrine:migrations:migrate
   php bin/console doctrine:fixtures:load
   ```

4. Start the Symfony server with `symfony server:start`.

The committed `.env` contains placeholders only. Keep real credentials in the ignored `.env.local` file.
