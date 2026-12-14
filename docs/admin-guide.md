# Admin guide

For operators who install, configure and run CiviDash. Editors who maintain content in
the admin panel read the [user guide](user-guide/en/00-introduction.md) instead
([German](user-guide/de/00-einstieg.md)).

## Install and deploy

- **CIVITAS/CORE (production path):** the
  [cividash-addon](https://github.com/jandaroscher/cividash-addon) repository. Its README
  covers inventory keys, required vaulted secrets, what the chart deploys and how to
  uninstall.
- **Docker without CORE:** [deployment/docker.md](deployment/docker.md) describes the two
  images, the entrypoint and how to adapt the smoke compose stack.
- **Server or VM without containers:**
  [deployment/installation-standalone.md](deployment/installation-standalone.md), including
  the first admin user, nginx, cron and Keycloak setup.
- Overview of all options: [deployment/README.md](deployment/README.md).

Services, ports and the important environment variables are listed in the
[README](../README.md#services-and-ports). For the HTTP headers your proxy should add,
read [deployment/security-headers.md](deployment/security-headers.md); for timestamps,
[deployment/timezone.md](deployment/timezone.md).

## Initial data

- Create the `default` tenant with `php artisan tenancy:backfill`, seed the roles with
  `php artisan db:seed --class=RoleSeeder --force`, then create the first admin with
  `php artisan cividash:create-admin admin@example.org`. `RoleSeeder` also makes the first
  user of every tenant a global admin, so run it on a fresh installation only or check the
  users first.
  ([standalone guide, step 8](deployment/installation-standalone.md#2-step-by-step-installation)).
  On CORE, admins can sign in through Keycloak when `KEYCLOAK_SSO_ENABLED` is set; the first
  admin's role is granted in Keycloak by hand, see the add-on's `docs/authentication.md`.
- Seed pages, navigation or dashboard content: [deployment/seeding.md](deployment/seeding.md).
- Import indicator data as JSON bundles: [user-guide/datenimport.en.md](user-guide/datenimport.en.md),
  formats in [upload/README.md](upload/README.md).
- Additional dashboards (tenants) with their own domain:
  [installation-standalone.md, section 7](deployment/installation-standalone.md#7-multi-dashboard-multi-tenant-setup).

## Login protection

Password login (admin panel and `POST /api/login`) has two limits:

- A throttle of 5 attempts per minute: per e-mail and IP address on the API, per IP
  address in the admin panel.
- A lock after repeated failures: 5 failed attempts for one account lock that account,
  20 failed attempts from one IP address lock login from that address, each for
  15 minutes. The login page names the waiting time; the API answers `429`.

Set the lock with `AUTH_LOCKOUT_MAX_ATTEMPTS`, `AUTH_LOCKOUT_IP_MAX_ATTEMPTS` and
`AUTH_LOCKOUT_MINUTES`. Counters live in the cache store (`CACHE_STORE`, the database by
default); they hold across app instances as long as all instances share that store. An
account lock ends early when the account gets a new password: through a reset link, in
the profile, or by an admin in user management. An IP lock always runs its full time.
Failures are counted for any e-mail address, known or not, so the lock does not reveal
which accounts exist.

The IP limit needs the real client address. The app reads it from `X-Forwarded-For`,
and the default `TRUSTED_PROXIES=*` only trusts the hop directly in front of the app. If
more than one proxy adds itself to the header (for example a load balancer in front of
the ingress), list the proxy networks in `TRUSTED_PROXIES`. Otherwise every visitor
shares one address, and 20 failures from anyone lock login for everyone. If no proxy sits in
front of the web server (for example nginx facing the internet directly), `*` trusts the
visitor itself, who can then send any `X-Forwarded-For` and escape the IP limit. In that
case set `TRUSTED_PROXIES=127.0.0.1` so the connecting address counts. The per-account
limit works either way.

Logins through Keycloak are not covered. Switch on Brute Force Detection in the Keycloak
realm settings; it is off by default.

## Scheduled jobs

The scheduler runs `php artisan schedule:run` every minute (cron on a server, the
`cividash-scheduler` deployment on CORE). `routes/console.php` registers:

| Command | When | Note |
|---------|------|------|
| `integration:sync-civitas` | daily 04:00, or hourly with `CIVITAS_SYNC_SCHEDULE=hourly` | Only with `APP_ENV=production`; does nothing unless `CIVITAS_ENABLED=true` |
| `sanctum:prune-expired --hours=24` | daily 03:30 | Deletes expired API tokens |
| `auth:clear-resets` | daily 03:35 | Deletes expired password reset tokens |
| `queue:prune-failed --hours=2160` | daily 03:40 | Deletes failed jobs older than 90 days |
| `dashboard:reset --force` | daily 03:00 | Only registered with `DASHBOARD_DEMO_RESET=true` and `APP_ENV=production`. **Deletes content**; for demo instances only |

`php artisan schedule:list` shows what is registered on a running instance. The queue
worker (`queue:work`) can run, but the application dispatches no queued jobs today.

## Logging

In containers, set `LOG_CHANNEL=stderr` so the platform collects the logs; the add-on
does this by default. On a server the default `stack` channel writes to
`storage/logs/laravel.log`. Use `LOG_LEVEL=warning` or `info` in production. The nginx
access log of `cividash-web` contains no client IP addresses; see the privacy section of
the [README](../README.md#privacy).

## Backups

CiviDash does not back itself up. Back up:

- the **PostgreSQL database**: it holds all tenants, users, content, settings and the
  import history. On CORE, backups are the job of whichever Postgres hosts the database.
- the **media**: the S3 bucket (`PUBLIC_S3_BUCKET` or `AWS_BUCKET`), or the volume behind
  `storage/app/public` with the local driver.
- the **`APP_KEY`**: changing it invalidates sessions and encrypted data. On CORE it lives
  in the `cividash-app-secret` Secret, which survives `helm uninstall`.

Back up the database before every update, since migrations run automatically.

## Updates and release pinning

Releases are tagged `vX.Y.Z` on GitHub ([CHANGELOG.md](../CHANGELOG.md)). Each release
publishes `cividash-app` and `cividash-web` with the tags `X.Y.Z`, `X.Y` and `latest`.

- Pin both images to the same full `X.Y.Z` tag; never run a moving tag in production. The
  add-on pins the tag in its `vars/software_references.yml`, and an inventory overrides
  it per image through `inv_addons.cividash.images.{app,web}.tag` (an inventory value for
  `software.addon_cividash.*` has no effect).
- Migrations run before the new version starts: the `cividash-migrate` Helm hook on CORE,
  the one-shot migrate service with Compose, or `php artisan migrate --force` in the
  [standalone update procedure](deployment/installation-standalone.md#6-update-procedure).
- The media library release copies files that content references by path into each
  dashboard's library (`media:adopt-existing`). The migration runs it, and so does the
  app container's entrypoint at every start, because the migrate job may run without the
  media volume (the Helm hook on CORE). The command is idempotent and only handles references
  that are still paths. Where it cannot reach the files it logs
  `Media library: none of the referenced files were found`; content keeps working with
  paths until it has run where the uploads are mounted.
- After a configuration change, recreate the app, queue and scheduler containers (with
  Compose `docker compose up -d`; `restart` keeps the old environment): the entrypoint
  caches the configuration at start.

Watch the GitHub repository for releases and security fixes. Report vulnerabilities as
described in [SECURITY.md](../SECURITY.md).
