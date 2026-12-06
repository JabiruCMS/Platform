# JabiruCMS platform

This is a fork AsgardCMS platform, an excellent modular CMS that was built on the Laravel framework. The original project is no longer maintained, but I will try to keep this fork maintained and compatible with the new Laravel releases. The current JabiruCMS version runs on Laravel 13 and PHP 8.5 (modules require PHP 8.3+).

This repository is the template every new JabiruCMS project starts from.

## Differences vs AsgardCMS

The original CMS was fully modular in the initial versions, but later moved to monorepo pattern with all modules included. Modules were still extracted using subtree split into individual repositories, however it made contributing to individual modules outside of the platform much more complicated. JabiruCMS returns back to the original concept, where each module has its own standalone repository and is no longer part of the Platform repository.

## Versioning

Modules are developed on `master` and tagged `vMAJOR.MINOR`, where MAJOR is the Laravel version they support: `v13.x` runs on Laravel 13. This is not SemVer; the minor number just counts releases. Projects require modules by tag (e.g. `"jabirucms/core-module": "^13.0"`), so a project stays on its Laravel line until it is upgraded. The last Laravel 9 state is tagged `v9.0`.

This template requires the modules by tag (`^13.0`). The forks of upstream packages (`jabirucms/stylist`, `jabirucms/laravel-menus`, `jabirucms/laravel-sidebar`) keep their own versioning and are required from `dev-master` by Core and Menu. A fix in a module reaches projects once it is tagged (`v13.1`, ...): tag the module's `master` after merging.

The temporary `L13` branches of the Laravel 13 transition now mirror `master`; they are deleted once no project requires `dev-L13`.

## Modules and module development

Each module and theme is a Composer package installed from source into `Modules/<Name>` or `Themes/<Name>`: every one of those folders is its own git clone. Commit and push module changes in the module's repository; this repository only tracks `composer.json` and `composer.lock`.

Not all modules used by the platform are public: `bocian`, `catalog`, `stock`, `eshop`, `postal` and `shipping` (Bitbucket), and `contact`, `payment`, `search` and `seo` (GitHub). You can use the platform without them, as they are not required for the platform to run. In order to do so, first clone the repository and then remove these modules from the require section in `composer.json` (Eshop needs Payment and Shipping, so the three go together).

The Page module's frontend routes are disabled: the homepage and CMS pages come from the project's own Website module, and its frontend theme usually starts from [ThemeSkeleton](https://github.com/JabiruCMS/ThemeSkeleton). Until a project adds them, the public site answers 404 and only the admin and the auth pages work.

## New project

This repository is a GitHub template repository: do not fork it, create the project's repository from it.

* `gh repo create JabiruCMS/<Project> --template JabiruCMS/Platform --private --clone`, or on GitHub: **Use this template** → **Create a new repository** (owner `JabiruCMS`, Private, without "Include all branches"); the new repository starts with one commit holding the template's current files
* rename the `jabirucms-*` containers and network (`docker-compose.yml`, `.docker/nginx/default.conf`, `.env.example`) and pick free ports in `docker-compose.yml`; `dcp` finds the PHP container by its `container_name` ending in `php`
* keep only the modules the project needs in `composer.json` (Eshop needs Payment and Shipping)
* add the project's own Website module and theme (from [ThemeSkeleton](https://github.com/JabiruCMS/ThemeSkeleton)) to `require` and `repositories` in `composer.json`, and enable them in `modules_statuses.json`
* continue with the installation below

## Installation

* clone the repository
* check `composer.json` and remove modules you do not have access to
* copy `.env.example` -> `.env`
* run `./dcp build` to make sure the containers will be built with the most up-to-date config (in some cases you can run `./dcp up` instead if you know for sure there were no docker config changes since the last time)
* run `./dcp composer install`
* run `./dcp artisan migrate`
* run `./dcp artisan module:migrate --all`
* run `./dcp artisan asgard:simple-install` and follow prompts (it also sets `INSTALLED=true` in `.env`)
* run `./dcp artisan module:publish --all`
* application should now run on the port of the `-web` container in `docker-compose.yml` (http://127.0.0.1:33000 for this repository), the admin at `/backend`
* clear all cache
  * `./dcp artisan cache:clear`
  * `./dcp artisan config:clear`
  * `./dcp artisan route:clear`
* never run `route:cache` (or `optimize`): module frontend routes are only registered outside the console, so a route cache would break the public site; `app/Console/Commands/RouteCacheCommand.php` refuses it

## Docker

`./dcp` is a docker compose shortcut: `./dcp build`, `./dcp up`, `./dcp reload`, `./dcp artisan <cmd>`, `./dcp composer <cmd>`; anything else is passed to docker compose.

* `jabirucms-web`: nginx, http://127.0.0.1:33000
* `jabirucms-php`: PHP-FPM built from `ubuntu:24.04` and the ondrej PPA (the packaging Ploi uses); the version is `PHP_VERSION` in `.env`, rebuild with `./dcp build`
* `jabirucms-mysql`: 127.0.0.1:33001
* `jabirucms-mail`: MailHog, UI at http://127.0.0.1:33002, SMTP `jabirucms-mail:1025`
* `jabirucms-redis`

The PHP container runs as the host user (uid 1000), so files that Composer and artisan create belong to you. It mounts `~/.ssh` (private repositories), `~/.config/composer` (GitHub token in `auth.json`) and `~/.cache/composer`. Containers no longer run `composer install` or migrations on start. `docker compose exec` (and so `./dcp artisan`) prints nothing without a terminal: from scripts use `docker exec -w /var/www jabirucms-php php artisan ...`.

## Frontend

* The root `package.json` builds the admin bundle (Vue 2, laravel-mix 2) into `public/js/app.js` and `public/css/app.css`: `nvm use` (Node 22), `npm ci --legacy-peer-deps`, `npm run prod`. `node-sass` is aliased to dart-sass, and the npm scripts set `NODE_OPTIONS=--openssl-legacy-provider` for webpack's MD4 hashing.
* A project's frontend theme lives in `Themes/<Name>` with its own build (see ThemeSkeleton).

## Tests

* `tests/Feature/Smoke/` holds the critical-path tests: admin login and every admin menu page, page edit, media upload, password reset, the contact API, the login and 404 pages. A project adds tests for its own pages.
* They run on `<DB_DATABASE>_testing`, a copy of the dev DB: create or refresh it with `tests/refresh-test-db.sh` (on the host) before the first run and after migrating the dev DB. Each test runs in a transaction.
* Run them with `docker exec -w /var/www jabirucms-php vendor/bin/phpunit`.
* Comments in `phpunit.xml`, `tests/TestCase.php` and `tests/CreatesApplication.php` explain the non-obvious setup: `APP_ENV=local` (not `testing`, which changes AsgardCMS), `APP_RUNNING_IN_CONSOLE=(false)`, `$bootInAdministration` for admin tests and `$bootLocale` for the locale in every URL.

## Tooling

* Rector (`rector.php`) and Larastan level 0 (`phpstan.neon`) are dev dependencies: `docker exec -w /var/www jabirucms-php vendor/bin/phpstan analyse --memory-limit=2G`.
* `LOG_DEPRECATIONS_CHANNEL=deprecations` collects PHP and Laravel deprecations in `storage/logs/deprecations.log`.
