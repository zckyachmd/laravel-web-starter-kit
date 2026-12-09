# Verification and performance

## Local QA

From a separate review checkout without `.env` or `.env.testing` (leave both in your active checkout), with PHP, PDO MySQL, MySQL Server 8.4 and the project dependencies already installed, run:

```sh
api/scripts/qa-local.sh quick --filter DatabaseInfrastructureTest
api/scripts/qa-local.sh full
```

Omit `--filter` to run the whole PHP suite in quick mode. Full mode also runs the Vite build (requires Node/npm and installed npm dependencies), Pint in check mode, PHPStan and the design-system contract check. Both modes stop at the first failing step. Set `MYSQL_BIN_DIR` to an absolute MySQL bin directory and `PHP_BIN` to a PHP command name or absolute executable path if the desired versions are off `PATH`.

Each run creates only the application schema `starter_kit_test` in a fresh MySQL instance with a private Unix socket and TCP disabled. The runner overrides the test connection and Laravel's config-cache path for its child processes and leaves `api/.env` and the existing config cache untouched. It cleans up its instance and temp directory on exit and catchable termination signals. Run in a scratch copy for isolated build output. Without installed dependencies, use `bash -n api/scripts/qa-local.sh` for syntax validation.

Playwright browser coverage and visual review remain separate gates. CI still verifies the reviewed revision, including platform requirements, dependency audits and secret scanning. Local QA uses installed tools and packages.

GitHub Actions runs CI on pushes to `main` and PRs targeting `main`. Work branches and PRs targeting other branches use local QA until targeted at `main`. When retargeting an existing PR, Actions starts on the next branch update; changing the PR description or title does not start a run. A diff consisting only of approved Markdown documentation or the root `.gitignore` skips quality/build/MySQL while secret scanning still runs. Uncertain diffs and changes to code, configuration, contracts, lockfiles or workflows retain all CI checks.

The hosted browser workflow was retired. Playwright specs stay versioned under `api/tests/browser/`; run the affected flows locally in an isolated app with disposable account/DB fixtures before requesting review, using the existing per-suite environment variables. Use macOS first for requested review screenshots, never capture real credentials or account data, and avoid screenshots when no visual review is needed. Before capturing a settled state, wait for a visible heading, form, or data row that proves the target content rendered after navigation; a loaded URL alone is not enough. Capture a pending state only when it is the state under review. For layout review, frame the complete state with its heading, useful page context and surrounding space; check that fixed chrome does not cover the content. Changes to shared UI, application routes, authentication or account security still need relevant browser evidence; include the tested browsers and any unverified environments in the PR. Local Chrome, Firefox, and WebKit coverage is not implied by a passing GitHub CI run.

## React pilot gate (planned)

[M03-04](M03-04.md) defines the deployment-mode matrix, contract tests and visual/behavioral evidence required before any wider React adoption. Do not treat the documentation PR as implementation evidence. Test the same FE build against Laravel and a contract-compatible mock, and retain all current Blade checks. Keep captures local/cloud and record results against the exact reviewed commit. Runtime API conformance is reproducible with `npm --prefix web run api:validate:mock`; use `USERS_API_URL=... npm --prefix web run api:validate:live` for the disposable Laravel endpoint. The live command accepts an optional `USERS_API_COOKIE` environment value and never writes credentials to the repository.

## Definition of done (per issue)
1. Functional correctness: happy/adverse paths, invariants, data integrity, config states; no silent failure or incomplete workflow.
2. UX: appropriate page patterns, clear feedback, cancellation/recovery, accessible and responsive controls; EN/ID parity.
3. Design: actual shared components/tokens, theme/recolor, keyboard/focus, motion/reduced motion, visual evidence where relevant.
4. Security/privacy: authentication, authorization, validation, redaction, abuse cases and OWASP mapping.
5. Performance/observability: bounded queries/assets/memory, no N+1, correlation and relevant audit, measured evidence for performance-sensitive work.
6. DX: maintainable native code, tests, accurate docs/guides, no unapproved dependencies or scope changes.

## Design-system contract and visual gates

`php api/scripts/design-system-check.php` is a mandatory step in the existing `quality` job. It checks exact component/registry coverage, static primitive usages and enum APIs, CSS token references, unauthorized inline/raw-color overrides, exception-record shape, and positive/negative fixtures. Contract definitions are in `docs/design-system/components.json`; stable rules and the decision map are in `docs/design-system/rules.json` and `decision-map.json`. Dynamic Blade enum/class expressions and semantic accessibility still require focused tests and human review; the command reports dynamic enum bindings rather than claiming exhaustive analysis. Do not weaken rules or rewrite visual evidence to make a check pass.

The visual baseline gate is separate from CI. Pair actual screenshots of production primitives with viewport, language, theme, density, accent, browser/version and source revision; document concrete findings, severity, remediation and residual risk in `docs/DESIGN-SYSTEM-VISUAL-REVIEW.md`. A candidate remains provisional until independent visual review and explicit owner approval are recorded. Automated tests and screenshots alone do not satisfy that gate. M02-01 local browser verification does not add a browser job to routine CI.

## Test strategy
Unit tests for domain rules; feature tests for routes, auth, config states, validation, listing URL state and audit; integration tests for DB, Fortify/passkeys, packages, local file access, queue context, cache invalidation, actual backup/restore; browser E2E with Playwright for user journeys including back/forward, cancellation, stale/error states and touch/keyboard; WCAG checks (automated plus manual), visual regression on critical layouts/components, EN/ID translation parity; fresh install and reference module extension. Test supported DB engines only and explicitly name them. Test Chromium/Firefox/WebKit, representative widths from DESIGN.md, real supported devices/browser ceremony for passkeys as necessary. Do not represent browser emulation as real hardware verification. Emails verify HTML/plain text, language, link validity, basic client rendering. For error pages simulate DB/cache/storage unavailable. CI: Pint, static analysis, tests, frontend build, dependency audit, secret scanning; browser and heavier benchmarks can be separate/manual release checks to keep routine CI economical. Actual commands and versions recorded in M01.

### Test file layout

Keep one domain folder immediately below each suite: `api/tests/Feature/<Module>`, `api/tests/Unit/<Module>`, or `api/tests/browser/<module>`. Keep small cross-cutting infrastructure checks in Foundation rather than creating one-off folders. Choose the module that owns the behavior being verified, including when a test exercises several layers. For example, session lifecycle belongs to Auth, profile records belong to Account, and reusable controls belong to DesignSystem. Use PascalCase for PHPUnit module folders and match the namespace to the directory (for example, `Tests\Feature\Account`). Keep PHPUnit filenames ending in `Test.php`. Use kebab-case for browser module folders and spec filenames.

Keep shared PHPUnit setup in `api/tests/TestCase.php` and `api/tests/bootstrap.php`, Laravel fixture data in `api/tests/Fixtures`, Node mock data in `fixtures/`, and the secret-scan harness in `.github/tests`. When moving a test, update explicit paths in CI, scripts, and docs, and check paths resolved relative to the test file.

## Performance requirements
- SQL performs filtering/sorting/pagination; allowlisted bounded params, deterministic tie-breaker, indexes based on actual plans, relevant columns, eager loading, no query per row/component. Measure wildcard search and deep pagination; use cursor only when justified. Short transactions, concurrency constraints, batch log pruning.
- Resolve settings/preferences/catalog once per request, cache appropriate shared data and invalidate after commit; no stale authorization, no DB queries from primitive views. Avoid per-request diagnostics database writes. Audit critical writes reliably. Retention and resource budgets configurable.
- Assets page-specific; charts/passkeys only where needed, optimized CSS and versioned cacheable assets; Google Fonts for Plus Jakarta Sans with a system fallback, optimized thumbnails, no required CDN for application behavior; avoid layout shift and costly animation. SSR forms remain responsive; no unnecessary fetches.
- OpenSpout streaming with lazy queries, bounded rows/columns/ZIP expansion/file size, chunked persistence, time/memory/temp disk caps; avoid collecting full data. Queue heavy tasks, bound concurrency, stream files, image pixel limits. Verify backup peak disk/CPU/I/O and normal traffic impact. No unlimited memory/time as a fix.

## D20 performance budgets — approved 2026-12-03
Core Web Vitals field targets at p75: LCP <=2.5s, INP <=200ms, CLS <=0.1. Lab measurements and interaction tests are proxies, not field p75 claims. Server-side p95 basic authenticated page <=200ms, standard listing <=300ms, ordinary mutation <=500ms (exclude interactive WebAuthn/external transfers/background processing; report separately). Existing asset limits use decimal KB: JS <=50 KB (50,000 bytes), CSS <=35 KB (35,000 bytes), initial compressed assets excluding images <=200 KB (200,000 bytes). Ordinary request PHP peak <=64 MiB; spreadsheet worker <=128 MiB; no N+1 growth; zero unexpected failures under defined normal load. M01-04 defines measurement and pass/fail rules without changing these values. The owner approved this D20 performance subsection on 2026-12-03; design tokens and the browser matrix remain separate, unaccepted proposals. Never silently relax an approved target.

Approved reference deployment profile (not yet measured): one Linux VM with 2 vCPU and 2 GiB RAM; PHP 8.4-FPM with OPcache; MySQL 8.4 LTS/InnoDB on the same VM; database-backed sessions/cache/queue; local logical filesystem disks; `APP_ENV=production`; `APP_DEBUG=false`. Record and hold constant PHP-FPM pool/worker limits, OPcache settings, MySQL buffer-pool size, reverse-proxy settings and queue-worker count. This accepted single-node profile is not evidence of Docker, Redis, external storage or multi-node support.

### Measurable budgets, workloads and pass/fail rules

The values below retain the existing targets unchanged; the comparison rules are explicit. They were accepted as the D20 performance subsection on 2026-12-03. Design tokens and the browser matrix remain separate proposals.

| Area | Pass rule | Measurement method |
|---|---|---|
| Core Web Vitals | Field p75 LCP <=2.5s, INP <=200ms, CLS <=0.1. | Use field data when available. Lighthouse/browser interaction checks are lab proxies, never field p75 claims. |
| Basic authenticated page | FPM server-side p95 <=200ms. | At 10 users, measure PHP-FPM request duration with its access log `%{microseconds}d`; report p50/p95/p99 by named route. |
| Standard listing | FPM server-side p95 <=300ms. | Same boundary; record validated filters, page depth, rows returned, SQL count/time and query plan. |
| Ordinary mutation | FPM server-side p95 <=500ms. | Measure the POST response and full POST/redirect/GET journey separately. A successful native HTML POST commonly returns 302; pin the route's exact redirect status and same-origin target. Exclude WebAuthn ceremony, external transfer and background completion. |
| Normal-load outcomes | Zero transport failures/timeouts, unexpected HTTP outcomes, unhandled exceptions, deadlocks, lost or duplicate writes at 10 users. | Classify each request by expected status, redirect destination and domain result; expected redirects and adverse 4xx outcomes are reported separately, not counted as failures. |
| Throughput | No absolute req/s capacity target is approved. | Report HTTP responses/second and completed successful journeys/second at 10 users. 25/50 users are saturation probes, not capacity promises. |
| Initial compressed assets | JS <=50,000 bytes, CSS <=35,000 bytes, initial non-image assets <=200,000 bytes. | Sum unique page-required emitted assets after RFC 1952 gzip with DEFLATE level 6; include fonts, exclude raster/vector images. Report raw and compressed bytes. Brotli is not included. |
| Ordinary request memory | PHP allocated peak <=67,108,864 bytes (64 MiB). | Use `memory_get_peak_usage(true)` after resetting the peak immediately before request dispatch. Report `false`/used bytes and worker RSS separately; PHP allocator values are not RSS. |
| Spreadsheet worker memory | PHP allocated peak <=134,217,728 bytes (128 MiB). | Same allocator metric for each import/export worker at every fixture size; also report duration and temporary disk. |
| Database behavior | No per-row/N+1 query growth; no fixed query-time budget is approved. | Sum Laravel `QueryExecuted` durations and count per request without logging SQL bindings or payloads. Save `EXPLAIN` for representative listing queries. |

#### Expected HTTP outcomes

Before each workload, pin the expected status, redirect target and domain result for every request. Native HTML workflows treat successful POST redirects as expected PRG responses, not failures: verify the same-origin destination and follow-up GET, then assert the mutation happened exactly once. Validation and failed-login redirects are expected when the error feedback appears and state is unchanged. Unauthenticated HTML access expects the documented login redirect; authorization denial expects the route's documented 403 or privacy-preserving 404. Rate-limited requests expect the configured throttle outcome (for example, the HTML redirect with an error bag or an explicit 429); count them separately.

Transport errors/timeouts, unexpected status or redirect targets, unexpected 5xx responses, unhandled exception logs, wrong domain results, lost writes and duplicate writes fail the run. Expected 3xx/4xx outcomes do not. The foundation smoke helper requires its warm-up `GET /` to return exactly 200. ApacheBench reports only whether measured responses are 2xx, so its measured loop fails on transport errors or non-2xx responses and reports that limitation; it does not claim to distinguish individual 2xx codes.

#### Timing and memory boundaries

The existing server-side latency budgets apply to PHP-FPM's per-request duration (`%{microseconds}d`), from FPM receiving the request through serving the PHP request. They exclude DNS, TCP/TLS setup and browser rendering. The current ApacheBench measurements instead time a client-observed loopback HTTP round trip through the final response byte; DNS/TLS are absent, and a fresh TCP connection is used per request. Do not compare those smoke percentiles to the FPM budgets. The in-process `latency_ms` starts after console/application bootstrap and wraps `Http\Kernel::handle()` plus `terminate()`; it excludes bootstrap and the network. For PRG, retain the individual FPM POST duration and separately report the whole POST/redirect/GET journey.

`memory_get_peak_usage(false)` is PHP `emalloc` memory in bytes; `true` is the peak memory PHP allocated from the system. Neither is process RSS. The request probe captures both current-use baselines and resets the peak after app bootstrap, immediately before kernel handling: its absolute peak includes memory retained at that boundary, while its delta is additional peak over the post-bootstrap baseline. Bootstrap peaks before the reset are excluded. The 64 MiB and 128 MiB budgets use the `true` allocated peak; report process RSS separately. PHP-FPM access-log `%M` may be used for the corresponding FPM allocated-memory observation. See [PHP-FPM access log formats](https://www.php.net/manual/en/install.fpm.configuration.php), [`memory_get_peak_usage`](https://www.php.net/manual/en/function.memory-get-peak-usage.php) and [`memory_reset_peak_usage`](https://www.php.net/manual/en/function.memory-reset-peak-usage.php).

For comparable future runs, use a 5-minute warm-up, a 15-minute steady run at 10 users, and three repetitions. Run 25- and 50-user capacity probes for five minutes each. Fix the commit, runtime, schema, fixtures, cache state, worker limits and load-generator location; report cold-cache runs separately. Keep these heavier benchmarks outside routine CI.

| Future slice | Synthetic fixture sizes | Comparable workload |
|---|---|---|
| Authentication/dashboard | 100, 10k, 100k users. | Login page and successful/failed password flows separately; TOTP and passkey ceremony latency reported separately. Measure dashboard/account reads, SQL count/time, errors, rate-limit behavior and memory. |
| Data listings | Same user counts; 25/50 rows per page. | First/deep pages; exact/prefix/wildcard search; filters and allowlisted sorts. Record result count, p50/p95/p99, throughput, query count/time and plans. |
| Activity/audit | 10k, 100k, 1m events. | Filter by actor, event, date and request ID; measure list and correlation lookup with deterministic timestamps and indexed fields. |
| Spreadsheet | 1k, 10k, 100k rows; fixed 12-column files. | Preview, validation, import/export completion, queue delay, worker peak and temp disk. Use a fixed 90% valid / 10% invalid import mix; large workloads are not synchronous requests. |
| Backup/restore | Standard: 10k users, 100k events, 100 MiB synthetic files. Stress: 100k users, 1m events, 1 GiB files. | Measure backup and isolated restore duration, DB/archive/file sizes, CPU, RSS and temp disk, plus latency/errors for the normal 10-user workload during backup. Verify restored records and files. |

Use deterministic synthetic fixtures with a recorded seed, reserved `.invalid` email domains and no copied production data. Record row width, validity ratio, file size, schema revision and cache state. At 10 users, pass only when applicable budgets hold and every response and domain result matches its predeclared expectation, with zero transport failures, unexpected statuses/redirects, unhandled exceptions, deadlocks, lost writes or duplicate writes. Report expected validation/authentication/rate-limit outcomes separately; see the HTTP outcome rules above. Report spreadsheet and backup duration/resource use; no wall-time target has been approved. MySQL concurrency is deferred until an implemented feature has a representative database workload and an isolated disposable host/schema is available. Then use a fresh `starter_kit_benchmark` schema: 1, 4 and 10 clients, 1,000 operations/client/repetition and three repetitions, read-only first and then the feature's actual read/write mix. Stop at 10 clients pending a capacity review. Report query p50/p95/p99, throughput, failures/deadlocks, DB CPU/memory, application query count/time and plans. Repeat applicable MySQL concurrency and production PHP-FPM regression measurements at M09-03. Neither is measured or claimed by M01-04; do not fabricate an application query workload before that feature exists.

### M01-04 measured foundation baseline — 2026-12-03

Measured source: `7f3619ccbd1f9e17388d0a5102f7c6c3ed344220` (`main` after M01-03). Host: MacBook Pro `Mac14,7`, macOS `27.2.1`, arm64, 8 cores (4 performance + 4 efficiency), 8 GiB RAM. Runtime: Laravel `13.45.0`; PHP `8.6.0` CLI/NTS, `memory_limit=128M`, OPcache enabled but disabled for CLI; Composer `2.11.3`; Node `26.13.1`; npm `11.20.0`; Vite `8.4.1`; ApacheBench `2.3`. This is not the proposed Linux/PHP 8.4/FPM reference profile.

| Measurement | Observed result | Limit |
|---|---|---|
| HTTP `GET /`, concurrency 1 | Three 3-run series (1,000 requests/run). Median throughput per series: 497.06 (496.71–497.16), 441.24 (423.56–481.10), then 479.16 (476.36–483.47) req/s. p50 stayed 2 ms; p95 was 2 ms, 2–4 ms, then 2 ms; p99 was 2 ms, 2–8 ms, then 2–3 ms. | One warm-up per series; `php artisan serve`, one PHP server process, loopback. ApacheBench percentiles have integer-ms resolution. Root is a 22-byte plain response. |
| HTTP `GET /`, concurrency 4 | Median throughput per series: 548.92 (548.33–550.86), 462.09 (448.14–485.96), then 535.37 (529.24–542.35) req/s. p50 was 7 ms, 7–8 ms, then 7 ms; p95 was 8 ms, 12–14 ms, then 8 ms; p99 was 8 ms, 20–30 ms, then 8–10 ms. | Same single-process development server; not PHP-FPM or four FPM workers. The series variability is visible and must not be averaged away as a capacity claim. |
| HTTP errors | 18,000/18,000 measured requests completed; zero failed and zero non-2xx responses. | No auth, listing, write path or production database-backed store. |
| In-process Laravel kernel request | One sample: status 200, 36.125 ms kernel time; 23,533,912-byte peak PHP used memory (2,777,552-byte increase); 25,165,824-byte allocator peak (2,097,152-byte increase); 0 observed SQL queries / 0 ms query time. | App bootstrap occurs before the timer. PHP CLI allocator values are not FPM worker RSS. Probe uses in-memory SQLite and array/sync stores. |
| Frontend build | CSS 19,493 raw / 4,685 gzip bytes; JS 0 raw / 20 gzip bytes; total 19,493 / 4,705 bytes. | `npm --prefix api run build`; current root response loads no assets. Sizes are Node zlib gzip output, matching Vite's report. |
| MySQL | No query latency or concurrency result. | Configured app DB is named `laravel` and was not touched. A read-only probe targeted `starter_kit_test`; the local MySQL socket was absent, the sandboxed TCP probe was denied, and an authorized retry returned `Connection refused`. No DB writes or fixtures were created. |

HTTP numbers are a local smoke baseline, not comparable to authenticated/listing/mutation budgets. The current app defaults use MySQL for session/cache/queue; the HTTP run overrode them with in-memory SQLite, array sessions/cache and sync queue for database safety. Production PHP-FPM measurement and bounded synthetic MySQL concurrency remain deferred to applicable feature workloads and the M09-03 performance audit; neither was available or claimed here.

### Post-remediation smoke retest — 2026-12-03

The original baseline above is retained. After the probe configuration changed, the HTTP helper and in-process request were rerun from the M01-04 worktree with pre-bootstrap cache/URL checks, explicit stderr logging, a random process-local key, and the resolved-connection check. Laravel `artisan serve --no-reload` passes the checked environment into its PHP child. The added one-request runtime check is outside the timed ApacheBench repetitions.

| Measurement | Retest result | Boundary and limitation |
|---|---|---|
| HTTP `GET /`, concurrency 1 | Run A: 473.79, 476.72 and 475.43 req/s; p50/p95 were 2 ms and p99 3 ms each. Run B: 358.43, 374.63 and 405.41 req/s; p50 was 2 ms, p95 5/4/3 ms and p99 15/9/6 ms. | Each run has 1,000 requests; one-process loopback `php artisan serve`, fresh TCP per request, integer-ms ApacheBench percentiles. |
| HTTP `GET /`, concurrency 4 | Run A: 521.18, 516.59 and 515.60 req/s; p50/p95 were 8 ms and p99 9/10/10 ms. Run B: 462.42, 477.63 and 539.35 req/s; p50 8/8/7 ms, p95 11/10/8 ms and p99 15/17/8 ms. | Same single-process development server, not PHP-FPM or four FPM workers. |
| HTTP outcomes | 12,000/12,000 measured responses completed; 0 transport failures and 0 non-2xx responses across both runs. Each warm-up returned exactly 200. | ApacheBench distinguishes 2xx from non-2xx, not individual 2xx status codes; the helper documents and enforces that boundary. |
| Resolved in-process request | Three status-200 samples: 31.661 ms direct, 30.438 ms in run A's pre-run check and 33.407 ms in run B's. Used peak 23,603,984–23,604,928 bytes (+2,777,552); allocated peak 25,165,824 bytes (+2,097,152); 0 SQL queries / 0 ms in each. | Timing includes kernel handle+terminate only; memory peak reset after bootstrap. The resolved SQLite config was inspected without opening PDO. |
| Frontend build | CSS 19,493 raw / 4,685 gzip bytes; JS 0 raw / 20 gzip bytes; total 19,493 / 4,705 bytes. | `npm --prefix api run build` followed by the explicit Node zlib gzip-level-6 command above; unchanged from the original result. |

The new request-latency samples differ from the original single sample, and HTTP throughput shifted across repetitions; no application route or asset changed, so these results do not establish a regression or a production capacity comparison. Run A used `BENCH_PORT=18765`. The default port 8765 was occupied by the PHP server in the separate M02-01 worktree during the first attempt; its inspected `/` route only returns a localized foundation string and contains no database call. That attempt's bounded readiness polling sent GETs there before the port-availability guard was added; it is excluded from benchmark totals. Run B later succeeded on 8765 after the bind check found it available. At post-collision inspection, the M02-01 worktree was clean; subsequent parallel edits remain outside this PR and were not touched. Future attempts now fail on an occupied port before issuing HTTP requests. No MySQL workload, production PHP-FPM run or fixture database was created.

#### Final-review startup isolation check — 2026-12-03

`php artisan test --testsuite=Unit --filter=BenchmarkPreflightTest` passed 3 tests / 29 assertions. The foreign-listener regression forces the port precheck to pass, keeps a foreign loopback listener bound, and simulates both an actual bind failure and a live child that prints a startup marker without owning the socket. It asserts that neither curl nor ApacheBench runs and the foreign listener remains bound. The PHP 8.4 focused regression was repeated 15 times; all 15 runs passed. The complete unit suite passed 6 tests / 51 assertions. A bounded live smoke, `BENCH_PORT=18772 BENCH_REQUESTS=5 api/scripts/benchmark-foundation-http.sh`, completed 30 measured requests (five in each of six runs), plus one HTTP 200 warm-up, with zero failed or non-2xx responses. This is a startup check, not a replacement for or comparison against the 1,000-request measurements above.

#### Post-merge CI follow-up — 2026-12-03

Main CI run [47027755674](https://github.com/zckyachmd/laravel-web-starter-kit/actions/runs/47027755674) exposed a startup race: `kill -0` showed that the launched Artisan process existed but did not prove it owned the benchmark port. The socket-owner check and live-process-without-socket regression above address that failure. PR validation run [47032253677](https://github.com/zckyachmd/laravel-web-starter-kit/actions/runs/47032253677) passed its test step but reported 11 PHPUnit warnings. Every warning traced to Laravel Dotenv attempting to read the absent `.env` during application boot; the tests shared that bootstrap path and did not have 11 separate defects. The CI job now creates an empty `.env.testing` before Artisan commands. Runtime settings remain supplied by the workflow and `phpunit.xml`, so it avoids the missing-file probe without loading `.env.example` defaults. Existing measurements and benchmark budgets above are unchanged.

### Reproduce the measured baseline

Both probes run `scripts/benchmark-preflight.php` before Laravel application bootstrap. It refuses a cached config at the default or resolved `APP_CONFIG_CACHE` path without clearing or modifying it, rejects a non-empty `DB_URL`, applies a random process-local `APP_KEY`, and requires explicit production/debug-off, `stderr` logging, SQLite `:memory:`, array cache/session and synchronous queue settings. The PHP probe then inspects Laravel's resolved connection driver/database/URL without opening a PDO connection. The HTTP helper runs that resolved-runtime check first, binds only to loopback, and starts `artisan serve --no-reload --tries=1` so the exact isolated environment is passed to the child PHP server. Before any HTTP request, it waits for Artisan's startup marker, checks the launched process, and confirms that the only listening socket on the benchmark port belongs to the launched Artisan process tree. It uses macOS `lsof` or Linux `ss` plus process ancestry from `ps`. On Linux it inspects every `ss` listener row and fails closed on inspection errors, missing or malformed PID metadata, or multiple PIDs in one row. It then rejects foreign or ambiguous process ownership without HTTP. It repeats liveness and socket-ownership checks before the warm-up and each measured run. These ownership checks are point-in-time observations; they do not prevent a different process from taking over the port afterward. Startup failure or port collision ends the run without sending HTTP to the port. The warm-up then requires exactly HTTP 200; ApacheBench runs three repetitions at concurrency 1 and 4, failing on any transport error or non-2xx response. `BENCH_REQUESTS` defaults to 1,000 per repetition; set it to a small value for bounded smoke checks. Set `BENCH_PORT` if 8765 is occupied.

```sh
api/scripts/benchmark-foundation-http.sh

php api/scripts/benchmark-foundation-request.php

npm --prefix api run build

node -e 'const fs=require("node:fs"),z=require("node:zlib"),m=JSON.parse(fs.readFileSync("api/public/build/manifest.json")),files=new Set(Object.values(m).flatMap(e=>[e.file,...(e.css||[]),...(e.assets||[])]).filter(f=>f&&!/\.(avif|gif|ico|jpe?g|png|svg|webp)$/i.test(f))); let raw=0,gzip=0; for (const f of files) { const b=fs.readFileSync(`api/public/build/${f}`),g=z.gzipSync(b,{level:6}); raw+=b.length; gzip+=g.length; console.log(`${f} raw=${b.length} gzip=${g.length}`); } console.log(`total raw=${raw} gzip=${gzip}`);'
```

The in-process PHP probe refuses cached or non-isolated configuration. It reports request status/latency, allocator peaks and query count/time without outputting SQL or bindings. The asset command uses Node's built-in zlib with an explicit gzip level 6 and reports bytes per unique manifest asset; for a route, use only its page-required entrypoint dependencies and deduplicate paths. Current scripts do not create or mutate a benchmark database. When MySQL is provisioned for a future applicable workload, create and verify a separate disposable schema before any synthetic fixture or concurrent workload.

M01-04 adds no application feature, dependency, CI job or benchmark service. Docker/Redis/object-storage/multi-node remain readiness documentation only.

## Release acceptance
- Every P01–P21 in PRD has linked issue/PR/test evidence; no unresolved critical/high security, data loss, broken core workflow, accessibility blocker or performance regression relative to accepted budget. Any residual risk explicitly documented and approved, not silently ignored.
- Fresh installation with secure provisioning and enabled features works; disabled feature direct access fails; UI/guide states consistent. No secret defaults.
- Actual recovery in isolated DB and local file target restores representative records and files, passes smoke/auth checks; invalid archive safely rejected. No restore status claim without evidence.
- Reference extension (nonprivileged example business module) follows documented model/migration, policy, permission/navigation, Blade/tokens/locale, URL listing, audit, spreadsheet and tests without modifying foundation internals unnecessarily. Verify a test-only public route/view using the reusable public layout and metadata contract alongside protected admin routes; replacing the default root redirect must not compromise access control, noindex, or shared design contracts. No bundled public business module or business module platform.
- All design surfaces and critical flows usable on supported widths and browsers, EN/ID, light/dark/system, compact/comfortable, reduced motion; errors and emails verified. User guides and developer/agent docs current.
- Local traditional deployment and resource baselines verified. Future infra clearly marked unimplemented/unverified. User approves release; GitHub template enabled only then if desired.

## Evidence report template
Issue/PR, commit, environment and versions, commands and actual outcomes (including failures/skips), fixtures and resource limits, functional/security/UX cases, screenshots or recordings where relevant, benchmark comparison, documentation links, remaining risks, recommendation (accept/rework/block). Never fabricate or infer passing results. Review independent from implementation.

## M01-02 foundation commands

Follow the dedicated MySQL test database setup in [README](../README.md#verification); tests recreate its tables. CI runs locked Composer/npm installation, platform requirements, MySQL migrations and tests, Vite build, Pint, Larastan, dependency audits and secret scanning. Run results are evidence only when observed on the specific commit; a workflow definition is not a passing CI result. Browser, localization, design, performance, recovery and authentication gates remain assigned to later milestones.

Secret scanning checks the commits introduced by a PR (from its merge base) or a default-branch push (from the previous head), including side-branch commits and merge-resolution changes. It requires a full checkout and fails if either endpoint is unavailable; it does not silently fall back to scanning the whole repository. `.github/tests/secret-scan-test.sh` exercises these ranges with synthetic markers and requires Gitleaks 8.24.3 on `PATH`. CI pins the binary and its SHA-256 in the workflow; update both from the official release together, and rerun the fixture and CI when upgrading. Dependabot maintains the separately pinned GitHub Actions.

### M01-03 foundation regression checks

The feature suite checks unsupported locale fallback, request context cleanup and ID spoofing resistance, redacted HTTP failure reports, protected surface access, and which local disk is exposed. The disposable MySQL integration also verifies that a persisted user has a bigint key and a UUID v7 route key. There are no browser workflows in this slice.
