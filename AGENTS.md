# AGENTS.md

Yii 2 specifics for `city_builder-cms`, the staff admin panel for game balance, assets and users. Project-wide rules live in the workspace `AGENTS.md` one level up. This file covers how this Yii2 app is built and what to watch for.

**System structure is in [architecture.adl](architecture.adl).** It lists the components, connectors, deployment and known drift. Update it in the same change when you add or remove a module, migration, config setting, connector or deploy step.

## Stack

- PHP 8.4 in the container (`Dockerfile`: `php:8.4-apache`). `composer.json` allows `>=7.4`; write for 8.4.
- Yii `~2.0.45` (basic app template), `yiisoft/yii2-bootstrap5`, `yiisoft/yii2-symfonymailer`, `yiisoft/yii2-redis ~2.0.8`, `rmrevin/yii2-fontawesome`, `kartik-v/yii2-date-range`.
- `kartik-v/yii2-date-range` is pinned to `dev-master`. `composer.lock` is its only pin, so change it deliberately.
- Dev-only packages (`yii2-debug`, `yii2-gii`, `yii2-faker`, Codeception) are not in the production image. Guard any code that uses them, as `config/web.php` does with `class_exists`.

## Architecture

- The app uses Domain-Driven Design by module. Each module under `modules/` is a bounded context and owns its controllers, views and services.
- Modules reach each other through models or a module's services, never through another module's controllers or views.
- Existing domain models sit in the shared `models/` folder. Leave them there unless you're moving them on purpose. New module-specific models go in `modules/<name>/models/`.

## Commands

```bash
composer install                      # add --no-dev only to mirror CI
php yii migrate --interactive=0       # apply pending migrations
php yii migrate/create <name>         # new migration in migrations/
vendor/bin/codecept build             # after adding or removing a Codeception module
vendor/bin/codecept run               # all suites
```

## Entry points and configuration

- `web/index.php` boots the web app with `config/web.php`. `yii` boots the console with `config/console.php`. Codeception uses `config/test.php` through `codeception.yml`.
- Config reads environment at load time. `config/db.php` and `config/redis.php` use `getenv()`. `web/index.php` reads `$_ENV` for `YII_ENV`, `YII_DEBUG` and `IMAGE_BASE_URL`. When you add a setting, read it the same way as its neighbours and never hard-code a value.
- `YII_DEBUG` is truthy for any non-empty string except `"0"`. Set it to `1` or `0`.
- `IMAGE_BASE_URL` is defined only in `web/index.php`. Referencing it from console code or tests raises an undefined-constant error.
- Gii and debug modules load only when `YII_ENV` is `dev`. The deployed infra sets `YII_ENV=dev`. Don't build features that depend on those modules.
- Mail uses the file transport (`useFileTransport`), so nothing is sent. Changing that is a deliberate config change.
- Secrets come from the environment only. `config/web.php` still has a literal `cookieValidationKey`. Don't copy that pattern; move the key to the environment.
- The DB charset is `utf8`, which is `utf8mb3` on MySQL 8. Four-byte characters need a deliberate `utf8mb4` change.

## Migrations

- Schema and seed data change only through `migrations/`. Never add SQL files elsewhere.
- Class name `m<yymmdd>_<hhmmss>_<snake_name>` extending `yii\db\Migration`. Generate it with `php yii migrate/create`.
- Every create-table migration includes `created_at` and `updated_at`:

```php
'created_at' => $this->dateTime()->defaultExpression('CURRENT_TIMESTAMP'),
'updated_at' => $this->dateTime()->defaultExpression('CURRENT_TIMESTAMP')->append('ON UPDATE CURRENT_TIMESTAMP'),
```

  The database refreshes `updated_at` on every change, and `CoreModel` sets it from code too.

- Implement `safeUp()` and `safeDown()`. Use `{{%table}}` names and the schema helpers (`createTable`, `addColumn`, `batchInsert`). Keep `safeDown()` a real reversal.
- MySQL commits DDL implicitly, so the transaction Yii wraps around `safeUp()` does not make a failed DDL migration atomic. Keep migrations small.
- Seed migrations look up referenced rows by a stable key and throw a `RuntimeException` when one is missing. Don't insert with a guessed id.
- Fix a bad applied migration with a new migration. Don't edit one that has run.
- Infra runs `php yii migrate --interactive=0` on deploy, so a migration merged to `master` runs against the deployed database.

## Models

- One `ActiveRecord` class per table. `tableName()` returns the plural snake_case table name. Existing models are in the shared `models/`; new module-specific models go in `modules/<name>/models/` (see Architecture).
- Extend `CoreModel` for new models. It adds `TimestampBehavior`, which sets `created_at` and `updated_at` from `NOW()`. `ConstructionSite`, `ContinentUnlock`, `Research`, `ResearchAdditionalCost` and `RedisKey` do not extend it, so don't assume they get automatic timestamps.
- Each entity has a trio to copy:
  - `<Name>Query` extends `yii\db\ActiveQuery`. `find()` returns `new <Name>Query(get_called_class())`.
  - `<Name>Search` extends the model and returns an `ActiveDataProvider` from `search($params)`. It overrides `scenarios()` to return `Model::scenarios()` so filter attributes validate. Keep that when copying.
  - The model itself, with `rules()`, `attributeLabels()` and relation getters documented `@return \yii\db\ActiveQuery|<Name>Query`.
- `CoreModel` provides `created_at_range` and `updated_at_range` for date filters in searches.
- Balance and calculation logic goes in the owning module's `services/` folder (`modules/<name>/services/`, namespace `app\modules\<name>\services`). The workspace `AGENTS.md` names `cms/services/`; for this repo the module folder takes its place. No `services/` folder exists yet. Keep controllers thin.

## Modules and controllers

- Modules are registered in `config/web.php` under `modules`. Each lives in `modules/<name>/` with a `<name>.php` class (lowercase, as in the existing ones), `$controllerNamespace = 'app\modules\<name>\controllers'`, and a `$defaultRoute` such as `manage`.
- Controller class `FooBarController` in `modules/<name>/controllers/` gives route `<module>/foo-bar`. Its views go in `modules/<name>/views/foo-bar/` with `index`, `view`, `create`, `update`, `_form` and `_search`.
- Controllers extend `app\controllers\BaseController`. Put shared helpers there.
- Add new admin pages to `views/layouts/Menu.php`. The menu links are hard-coded.
- **Access:** every action that changes data needs an `access` filter with `AccessControl` and `['allow' => true, 'roles' => ['@']]`. See `modules/age/controllers/ResearchController.php`. Of the 30 controllers other than `BaseController`, only 5 declare it. The other 25 don't, so a route in the admin is not protected by default. Check before assuming it is.
- State-changing actions take `POST` through `VerbFilter`. The building `ManageController` shows the `delete` pattern.
- Redis invalidation: after you change data the game reads from Redis, call `$this->deleteRedisKeysByPrefix('<prefix>')` from the save and delete actions. It uses `KEYS`, which scans the whole keyspace, so use it for admin writes only. Existing prefixes are `building`, `item`, `news`, `v*:buildings:all` and `v*:items:all`.
- Don't call `flushdb` from new code. The redis module's `actionPurge` does, and it wipes the whole database.

## CRUDS screens

CRUDS means Create, Read, Update, Delete and Search. Each entity screen uses the file layout under "Modules and controllers".

- Any list of tabular data uses `yii\grid\GridView`. Don't hand-write `<table>` markup, and don't use `ListView` for records.
- Search runs through the GridView filter row, a `_search.php` partial, or both. Either way, date filters follow the Dates section.
- Row actions (view, update, delete) go in an `ActionColumn`. Delete is a `POST`.

## Views and UI

- Forms use `yii\widgets\ActiveForm`, the most common import. Use `yii\bootstrap5\ActiveForm` where a page already does.
- Whenever a view shows an image URL, show the image next to it. Build the full URL from `IMAGE_BASE_URL` plus the stored path. In grids, use `Html::img($fullUrl, ['style' => 'max-width:150px;max-height:150px;'])` linked to the URL, as in `modules/map/views/manage/index.php`.
- In forms, update the preview when the URL changes. See `modules/age/views/construction-site/_form.php`, which reads `data-base-url` in its script. Its `_image.php` partial is the pattern for a link plus preview.
- Escape output with `Html::encode`. Don't echo request values raw.

## Dates

- Every date field in a grid filter or search uses the double date picker, `kartik\daterange\DateRangePicker`. The package is already in `composer.json`.
- Put it in the GridView filter row on a `<field>_range` attribute, as `modules/age/views/manage/index.php` does for `created_at` and `updated_at`. Copy its options (`convertFormat`, the time picker and the format).
- The search model declares the `<field>_range` attribute as `safe` and splits the value on ` - ` to filter. `CoreModel` declares `created_at_range` and `updated_at_range`. For other date fields, copy the pattern in `models/AgeSearch.php`.
- Don't add plain text or `datetime-local` inputs for dates in searches.
- A single-value date in a form is a separate case; see Known gaps.

## Tests

- Codeception suites: `unit` (Yii2 ORM, email and fixtures) and `functional` (Yii2 and Filesystem). `acceptance` is an example file only.
- `config/test_db.php` forces `mysql:host=localhost;dbname=yii2basic_test` whatever `DB_HOST` says. Never point it at a shared or production database.
- DB-backed unit tests read seeded rows (e.g. `ResearchTest` loads ages and research nodes). Run migrations against the test database first, with the console env pointed at it:

```bash
DB_HOST=localhost DB_NAME=yii2basic_test DB_USER=<user> DB_PASSWORD=<password> php yii migrate --interactive=0
```

- `tests/_output/` and `tests/_support/_generated/` are gitignored. Leave them out of commits.

## Deployment

- `Dockerfile`: `php:8.4-apache`, `DocumentRoot web/`, `COPY . /var/www/html`. There is no `.dockerignore`, so the whole checkout goes into the image, including `tests/`, `k8s/` and `vagrant/`. Keep secrets, kubeconfigs and database dumps out of the tree.
- `.github/workflows/deploy.yml` runs `composer install --no-dev` on the self-hosted runner before building the image. The image's `vendor/` is that `--no-dev` install. Any package the runtime needs must be in `require`, not `require-dev`, and `composer.json` and `composer.lock` must change together.
- Image assets are served from city_builder-static. Commit an image there before a migration that references it ships.

## Known gaps

The current list of drift (access filters, deployed dev settings, the cookie key, the PHP version mismatch with the workspace `AGENTS.md`, the misspelt query class) is in the **Drift** section of [architecture.adl](architecture.adl). Don't copy those patterns into new code.

These conventions above are not yet followed in the code:

- Domain models are in the shared root `models/`, not in their modules.
- `map/continent-unlock/index.php` lays the rules out as one form each, not a GridView.
- The `_search.php` partials (e.g. `modules/map/views/tile/_search.php`) use plain `created_at` text inputs, not the date range picker.
- `player-building-production/_form.php` has a single `end_time` `datetime-local` input. A range picker doesn't fit one column, so this needs a decision.
- The `research` and `continent_unlock_ages` create migrations have no `created_at` or `updated_at`.
