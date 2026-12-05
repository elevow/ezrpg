ezRPG 1.0.8
===========

A modular game engine written in PHP.

## Contribute
Contributing to the ezRPG project couldn't be easier!

1. Fork the project.
2. Make your changes, and push them to your forked repository.
3. Send a pull request with your changes.
4. We will review your changes, and accept them if they fix the problem without causing any problems.
[Note] While many developers build great 3rd-party modules to enhance your game, we will not include them in our official repo unless they are not game genre specific.

## Support
Need some help? Check out the [ezRPG Forums - EN](http://www.ezrpgproject.net)

## Noteable Mentions
[UgraGames - RU](http://www.ugragames.ru/forums/) | Edward Black has done great work keeping ezRPG 1.0.x dream alive and is a great asset in the Community for our Russian friends.

[MakeWebGames - EN](http://www.makewebgames.com/forumdisplay.php/328-ezRPG) | MakeWebGames has been a great second home for us includes a wide network of fellow Game developers like ourselves.

## Installation

1. [Download latest version of ezRPG](https://github.com/ezrpg/ezrpg-1.0.x.git).
2. Visit yourgame.com/docs/index.html in your browser to read the documentation of the engine.
3. Requires PHP 7.4 or newer. Run `composer install` in the game folder to download the third-party libraries (Smarty, HTML Purifier) into `vendor/`. If your host has no shell access, run it locally and upload `vendor/` too.
4. Give read/write permission to:
  * config.php
  * smarty/templates_c
5. Before installing the engine - create an empty database.
6. To set the engine to visit yourgame.com/install/ in your browser and follow the instructions.

### Upgrading an existing game

Passwords are now stored with PHP's `password_hash()` instead of salted SHA-1. Existing players don't need to do anything: their password is re-hashed the next time they log in. The `players.password` column has to grow from `VARCHAR(40)` to `VARCHAR(255)` for this, which the game does by itself the first time it saves a new hash. If your database user isn't allowed to `ALTER` tables, run this once yourself (change `ezrpg_` to your table prefix):

```sql
ALTER TABLE `ezrpg_players` MODIFY `password` VARCHAR(255) DEFAULT NULL;
```

Until the column is widened, existing players can still log in, but registering and changing passwords are refused, and the PHP error log says why.

The forum stored the names of topic starters and reply authors in 15 characters, so longer usernames were cut short and those players couldn't delete or lock their own topics. New games get 30 characters, the same as usernames. For an existing game, run:

```sql
ALTER TABLE `ezrpg_forum_top` MODIFY `starter` VARCHAR(30) NOT NULL;
ALTER TABLE `ezrpg_forum_mes` MODIFY `poster` VARCHAR(30) NOT NULL;
```

Names that were already cut short stay that way; only new posts get the full name.

## Running with Docker

Requires Docker with Compose v2.

```sh
cp .env.example .env        # optional: change ports, credentials, PHP version
docker compose up -d --build --wait
```

`--wait` returns once both services report healthy, meaning the game answers on its port (the first start takes a little longer while Composer checks the libraries). `docker compose ps` shows the health of each service. Then open http://localhost:8080/ and you'll be redirected to the installer. The database step is prefilled for the bundled MariaDB service: host `db`, plus the `DB_NAME` / `DB_USER` from `.env`. Enter `DB_PASSWORD` (default `ezrpg` if you have no `.env`).

**PHP version:** the image defaults to PHP 8.3. The game needs PHP 7.4 or newer; to try another version:

```sh
PHP_VERSION=8.2 docker compose up -d --build   # or set PHP_VERSION in .env
```

The image runs `composer install` when it is built and again on startup, so `vendor/` is filled in even with the bind-mounted working copy.

Notes:
- The compose file bind-mounts the working copy, so code and template edits show up immediately. The installer writes `config.php` into the repo root (git-ignored). It holds your DB password and `SECRET_KEY`, so back it up.
- The database lives in the `db_data` volume. `docker compose down -v` deletes it. To reinstall from scratch, also delete `config.php` and `install/lock`.
- MariaDB runs with `sql_mode=NO_ENGINE_SUBSTITUTION` because the legacy queries rely on non-strict MySQL behaviour.

**Smoke test:** `tests/crawl.sh` (bash; on Windows use Git Bash) installs a throwaway game with the table prefix `crawl_`, opens every page as a visitor, the admin and a regular player, sends the common forms, and fails if any page shows a PHP error, returns a 5xx, or logs a PHP warning. It cleans up after itself; `--keep` leaves the test game installed. Run it from a working copy with no `config.php`.

**Deploying to a VPS:** install Docker, clone the repo, create a `.env` with strong passwords, run `docker compose up -d --build`, and put a TLS-terminating reverse proxy (Caddy, Traefik or nginx) in front of the `web` service's port. After installing, delete or block the `install/` directory.

## Laravel port (work in progress)

ezRPG is being ported to Laravel in [`laravel/`](laravel/); progress is tracked in issue #25. The legacy engine is still the game until the port is complete.

```sh
docker compose up -d --build --wait app   # http://localhost:8081
docker compose exec app php artisan test
```

- The `app` service is in the `laravel` Compose profile, so a plain `docker compose up` (and a VPS deploy) leaves it out. Start it by name as shown above.
- It needs PHP 8.3 or newer (Laravel 13) and uses the same MariaDB database and table prefix (`DB_PREFIX`, default `ezrpg_`) as the legacy game, so both can run side by side on one database.
- `docker compose exec app php artisan migrate` creates the game's tables. If the legacy installer already created them, the migrations adopt them as they are: existing tables and rows are kept, and columns that older installers made too narrow (`players.password`, the forum's `poster`/`starter`) are widened. Rolling back never drops these tables.
- `bash laravel/tests/schema/compare-with-legacy.sh` checks the migrations column by column against the legacy installer's SQL on MariaDB, and checks adopting an existing install. It runs in CI. The PHPUnit tests use an in-memory SQLite database and refuse to run against anything else.
- On first start it creates `laravel/.env` with a fresh `APP_KEY`. The DB settings come from docker-compose and override `.env`.
- The legacy `web` container serves the whole repo, so `laravel/.htaccess` blocks everything under `laravel/` there. The app is served only from `laravel/public` by its own container.

## License

ezRPG is open-sourced software licensed under the GNU GPL v3 license.
A copy of the license is included in the distribution of the engine.

## 3rd Party Modules
ezRPG 1.0.8 merged with [Edward Black](http://www.makewebgames.com/member/70564-edwardblack)'s [ezRPG 1.0.x fork](https://github.com/EdwardBlack13/ezrpg-1.0.x.git). His compilation included numerous enhancements done by himself and the following others:
- [JesterC](https://ezrpgproject.net/user-14.html)
- [tREMor](https://ezrpgproject.net/user-22.html)
- [Hedge](http://www.makewebgames.com/member/65622-hedge)
- [DJPredator](https://ezrpgproject.net/user-30.html)