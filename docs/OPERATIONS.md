# Operations, recovery and infrastructure readiness

## V1 baseline
Traditional single-node PHP-FPM/web server deployment, chosen relational DB, database-backed cache/session/queue, local filesystem, native scheduler, native workers and mail. Document requirements, environment variables, PHP extensions/database utilities, file permissions, HTTPS, production debug off, dependency build, migrate once, catalog sync, optimize config/routes/views/events as applicable, worker reload, health and smoke checks. No secrets in committed configs or built artifacts. Native health endpoint minimal public response; protected diagnostics DB/cache/storage/version; no arbitrary commands or queue/scheduler dashboard. Scheduler documented cron and overlap controls; failed-job inspection/retry, bounded timeouts/backoff and safe retries, cleanup scheduled. Heavy backup/import/export not ordinary unbounded web request.

## Local backup and verified recovery (actual V1 implementation)
Spatie Backup preferred for create/cleanup/monitor; verify exact package and native DB tooling. Restore via compatible package or narrowly scoped CLI chosen after real test, not assume Spatie restores automatically. Select supported DB engine(s) in M01; each advertised engine requires end-to-end restore evidence. Manual/scheduled database backup, configurable included local files, private archives, manifest (time/app version/schema/DB engine/scope/disks/checksums), safe listing/status, authorized download, retention/cleanup, backup failure/unhealthy notification. Archive integrity and successful test restoration are distinct statuses. No remote destination implementation or automatic production restore.

Recovery contract: select opaque backup identifier; verify manifest/checksum and archive path safety, compatible app/schema and database tools, free disk/resource requirements, credentials, APP_KEY recovery, backup scope. Prepare maintenance, stop/drain workers/scheduler, block writes, take fresh safety backup, explicit typed confirmation of target/replacement; restore DB and included files with documented consistency strategy; verify record counts/representative content, referenced files, authentication and policy behavior, schema, smoke tests. Clear relevant caches, revoke stale sessions/remembered access according to recovery policy, resume only after successful verification. On failure remain in maintenance and follow safety backup/rollback runbook. Never restore automatically on schedule or expose restore endpoint in web UI. Operational record persisted outside restored DB. Recovery commands must refuse unsafe target, test in isolated disposable DB/storage, no destructive production testing. UI displays exact scope, verification vs restore evidence and instructions. Test DB-only and DB+files; verify missing/corrupt archive fails safely. Document RPO/RTO assumptions and consistency trade-offs, not guarantees.

## Future infrastructure — readiness ONLY
Docker, Redis, S3-compatible object storage, multi-node/load-balanced deployment, distributed workers and remote backups are **not implemented, provisioned or verified in V1**. No Dockerfile/compose, Redis service, object storage SDK integration/test, Kubernetes, multi-node test topology or remote backup implementation required. Avoid premature dependency. The following are design constraints and future adoption checklist, not support claims.

| Concern | V1 preparation / future requirement |
|---|---|
| Runtime | Keep app instances replaceable; config/env for infrastructure; future immutable image, nonroot, health checks, graceful shutdown, separate web/worker/scheduler processes |
| Sessions/cache | Configurable Laravel native drivers; DB default; cache invalidation after commit; future shared Redis or DB, no sticky session dependence |
| Auth | Account revocation across requests, consistent APP_KEY/domain/RP ID/origins, shared rate limits and permission state; future cross-node verification |
| Files | Logical disks and provider-neutral file keys, no assumed local rename/path for persistent media; local processing scratch allowed; future copy/verify/cutover/rollback before driver switch |
| Background work | Shared queue-compatible payloads, idempotent/retry-safe writes and overlap prevention; future shared staged input/output for cross-node jobs; local scratch per worker |
| Scheduler | Avoid duplicate schedule execution; future dedicated scheduler or centralized lock, not a replacement for idempotency |
| Logs | Structured channels, correlation and optional instance label; future collector via stdout/stderr |
| Deploy | Run migrations/catalog sync once as release step, compatible schema/release versions, runtime cache generation with secrets outside build, restart workers |
| Recovery | Future coordinated maintenance across nodes/workers; external objects need matching recovery manifest, actual restore procedure and tests, provider snapshot/versioning or copy strategy; do not label DB-only backup as full recovery |
| Signed links | Consistent trusted host, key and time; presigned object link revocation trade-off; future verify provider support |

Future adoption requires separate approved issues, implementation, integration/security/performance verification and documentation status change. Do not claim portability verification merely because native drivers exist.
