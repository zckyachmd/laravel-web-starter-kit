# M03-04 Phase 2 move map

## Ownership

| Current path | Phase 2 path | Owner | Notes |
| --- | --- | --- | --- |
| `app/`, `bootstrap/`, `config/`, `database/`, `lang/`, `resources/`, `routes/` | `api/<path>/` | Laravel | Move together; Blade source remains server-rendered. |
| `public/`, `storage/`, `artisan` | `api/<path>` | Laravel runtime | Keep the Laravel public entry point and runtime data boundary intact. |
| `tests/` | `api/tests/` | Laravel/browser | Preserve existing module grouping. |
| `composer.json`, `composer.lock`, `grumphp.yml`, `phpstan.neon`, `phpunit.xml` | `api/<file>` | PHP tooling | Composer owns the API package. |
| PHP files in `scripts/`, `scripts/qa-local.sh` | `api/scripts/` | Laravel tooling | Node contract validation resides in `web/scripts/`. |
| `web/` | `web/` | React | Node-only build and mock remain independent of `api/`. |
| `vite.config.js` | `api/vite.config.js` | Laravel asset tooling | App-owned scripts and dependencies are in `api/package.json`. |
| Root npm manifest, lockfile, and npm/Node settings | `api/` and `web/` | App tooling | Independent installs and lockfiles; no root npm package. |
| `fixtures/`, `tests/scripts/` | `docs/contracts/fixtures/`, `.github/tests/` | Shared contract/CI | Support files live with their owners. |

## Required path changes

- Run PHP commands from `api/`. Use `npm --prefix api run build` for Laravel assets. `npm --prefix web run build`, frontend tests, mock validation and type generation must not read `api/`.
- The shared Vite build keeps the existing Blade entry names in the manifest while resolving their source files under `api/`; its output is `api/public/build`.
- Laravel's `base_path()` becomes `api/`, while the shared OpenAPI contract and generated React types remain outside the API package.
- CI keeps the existing jobs and browser coverage, changing only working directories, cache keys, paths and command locations.

## Verification and rollback

1. `npm ci --prefix web`, `npm --prefix web run build`, `npm --prefix web run typecheck`, `npm --prefix web run test`, and `npm --prefix web run api:validate:mock` run without PHP or `api/` source.
2. `npm --prefix api run build` creates the Laravel manifest under `api/public/build`; API tests, design checks, Pint and PHPStan run from `api/`.
3. Fresh install uses `composer install --working-dir=api` and `api/.env`; same-origin Laravel routes remain unchanged.
4. Rollback is a checkout-level reversal of this move before deployment; no database, secret, or runtime data is moved or deleted by the code change.
