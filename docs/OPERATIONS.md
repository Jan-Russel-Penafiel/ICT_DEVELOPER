# Portal operations

Use Apache, PHP, one MySQL primary and the database email queue for a single campus installation. The table maps the architecture checklist to the current implementation and remaining work.

## Upgrade and rollback

1. Follow the [backup procedure](../README.md#production-checks-and-recovery). Record the previous batch with `php spark migrate:status`. Review all pending migrations before running `php spark migrate --all` during maintenance. The new index on `(status, reserved_at)` supports expired-job checks. Index creation may temporarily block writes.
2. Check `health/live` and `health/ready` over the canonical URL. Expect HTTP 200 from both. On readiness failure remove the node from rotation and check database access and writable paths.
3. Run `php spark email:status --no-header` before starting delivery. It reads counts and times only. Review overdue messages before restarting workers. Schedule this check every minute in your monitor. A nonzero exit indicates an expired lease, a failed job, a job waiting at least 300 seconds past its due time or an unavailable queue. Future retries are excluded. Historical failures keep the alert active until reconciled. Check SMTP acceptance before any resend.
4. Optionally set `GEMINI_ENABLED=false` on the server and restart PHP to keep questions local. The default is enabled. Verify a tracking question returns an FAQ and an unrelated question returns 503 when disabled. Remove the flag to restore provider access.
5. To revert, restore the previous code and restart workers. The additional index is compatible with older code. To remove it when this is the only new migration, run `php spark migrate:rollback -b N` using the recorded **previous** batch number for N. Never roll back unrelated migrations to remove this index.

## Proxy metrics and incidents

Install the [Nginx template](../deploy/nginx/ict-load-balancer.conf.example) following the [load balancing guide](LOAD_BALANCING.md). Run `nginx -t` before reload. The HTTPS access log changes to `/var/log/nginx/ict-metrics.log`. Update rotation and collectors. The proxy generates a request ID and overwrites client-supplied IDs. These IDs support proxy correlation only.

Feed a window of JSON lines to `php spark traffic:report --no-header < /var/log/nginx/ict-metrics.log` on Linux. In PowerShell use `Get-Content .\ict-metrics.log | php spark traffic:report --no-header`. The template excludes probes and includes assets. The report counts 429 separately. Throughput uses the interval between first and last completion with a one-second minimum. P99 uses nearest rank in milliseconds with one overflow bucket above 120 seconds. Invalid input causes a nonzero exit.

Proposed targets are 99.9% non-5xx responses per 30 days and P99 below two seconds. This allows 100 server errors per 100,000 requests. Track external probes separately because an offline proxy emits no access entries. Page the on-call owner after three failed minute probes. Investigate sustained 429s, overdue mail or high P99. Pause releases when the error budget is exhausted. Record impact, timeline, recovery, root cause and follow-up owners after an incident. No paging integration is installed.

## Implementation boundaries

| Items | Current behavior and deployment decisions |
| --- | --- |
| 1?7 | Route throttles, file cache, optional Nginx routing and limits, Compose DNS, locked Composer CI and main-branch image smoke test. Deployment is manual. No separate API gateway or registry. |
| 8?12 | Gemini uses a request deadline and model fallback. Three counted transport, timeout, 429 or 5xx failures less than 60 seconds apart open a 60-second cache circuit. Success clears it. Counts are best effort under concurrency and local to the cache. Queue retries use exponential delays with jitter. Same-status transitions are no-ops. No universal POST replay protection. |
| 13?19 | Shield events, database notifications, worker, terminal failed rows and cron cover local asynchronous work. SMTP may deliver duplicates and post-commit notifications can be lost. No external pub/sub broker, distributed transaction coordinator or saga. |
| 20?22 | Ordinary notification polling remains. WebSockets, long polling and SSE require connection capacity planning. |
| 23?33 | Indexed queue reads and batched Triads inserts. One primary owns writes. Database outages block dependent operations. Delivery is eventually consistent. Pooling, replicas, sharding, partitioning, replication and leader election require topology and workload decisions. |
| 34?42 | MySQL status row locks, conditional updates and worker leases limit races. Batches cap work per pass. Monitor worker memory and restart after upgrades. No distributed mutex, custom garbage collector, threaded runtime or automatic deadlock replay. |
| 43?53 | Measure saturation before resizing. Share sessions, files and limits before adding nodes. Version static assets for invalidation. Keep forms and authenticated pages private. Gemini flag and manual rollback are available. Autoscaling, CDN, blue-green, canary and rolling releases require a target environment. |
| 54?64 | Probes, queue checks and proxy reports provide local signals. Connect them to host monitoring. Full distributed tracing requires instrumentation. Targets above are proposals. |
| 65?78 | Use server-managed secrets, Shield roles, Google sign-in, trusted proxies, HTTPS, CSRF checks, query bindings, output escaping and fixed provider destinations. Keep cross-origin access restricted. Audit routes before granting access. JWT rotation requires a token issuer. Configure IAM, encrypted disks, upstream TLS across hosts, WAF and DDoS controls with the host. |
| 79?88 | Versioned migrations and manual backups. Test restores in isolation. In staging stop a disposable database and verify readiness fails while liveness stays healthy, then verify recovery. Automated backups, failover and multi-region recovery require recovery targets. No serverless runtime. |
| 89?101 | Track latency and throughput above. Synchronize clocks for leases. Monitor DNS and TCP connectivity. Template supports HTTP/2. HTTP/3, UDP, gRPC, webhooks and public API versioning require client and infrastructure decisions. Use semantic version tags for releases. |
| 102?109 | Compose and Nginx templates, dependency lock file, CI download cache and incident procedure. Terraform and Helm require a provider or cluster. Assign on-call ownership before production. |
