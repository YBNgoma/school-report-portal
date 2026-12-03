# Production deployment

Runbook for taking this app live with the Docker stack in
`docker-compose.prod.yml`. Everything here is what remains after the code:
server access, DNS and secrets are yours to supply.

## 0. What the app gives you

| Piece | Where |
|---|---|
| First-admin bootstrap | `php artisan portal:create-admin` |
| Go-live self-check | `php artisan portal:production-check` |
| Daily DB backup + retention | `backup:database` (scheduled daily, default 14 days) |
| Health endpoint | `GET /up` |
| TLS config | `docker/nginx/prod.conf` + certs in `docker/certs/` |

## 1. Server prerequisites

- A Linux host with Docker Engine + Compose v2
- A DNS `A`/`AAAA` record pointing your domain at the host
- Ports 80 and 443 open (80 is needed for the ACME challenge)

## 2. Configure the environment

```bash
git clone <your-repo> school-portal && cd school-portal
cp .env.production.example .env
```

Edit `.env` and set at minimum:

```dotenv
APP_ENV=production
APP_DEBUG=false
APP_URL=https://reports.your-school.example
APP_KEY=                       # generated in step 4
DB_DATABASE=school_portal
DB_USERNAME=school
DB_PASSWORD=<long random secret>
SESSION_SECURE_COOKIE=true
QUEUE_CONNECTION=redis
MAIL_MAILER=smtp
MAIL_HOST=...
MAIL_USERNAME=...
MAIL_PASSWORD=...
MAIL_FROM_ADDRESS=reports@your-school.example
BACKUP_KEEP_DAYS=14
DOMAIN=reports.your-school.example
LETSENCRYPT_EMAIL=admin@your-school.example
```

Generate the app key:

```bash
docker compose -f docker-compose.prod.yml run --rm --no-deps app php artisan key:generate --show
```

Paste the printed `base64:...` value into `APP_KEY`.

## 3. Certificates

**Option A — Let's Encrypt (recommended).** Start the stack once so the ACME
webroot exists, then request a certificate:

```bash
docker compose -f docker-compose.prod.yml up -d nginx
docker compose -f docker-compose.prod.yml --profile tls run --rm certbot
docker compose -f docker-compose.prod.yml restart nginx
```

The certbot profile copies `fullchain.pem` and `privkey.pem` into
`docker/certs/`, which is exactly what `docker/nginx/prod.conf` reads.

Renewal (add to the host crontab, monthly is plenty):

```cron
0 3 1 * * cd /srv/school-portal && docker compose -f docker-compose.prod.yml --profile tls run --rm certbot && docker compose -f docker-compose.prod.yml restart nginx
```

**Option B — your own certificate.** Put `fullchain.pem` and `privkey.pem` in
`docker/certs/` before starting nginx.

nginx will not start without both files; that failure is deliberate rather than
silently serving plain HTTP.

## 4. Build and start

```bash
docker compose -f docker-compose.prod.yml build
docker compose -f docker-compose.prod.yml up -d postgres redis
docker compose -f docker-compose.prod.yml up -d app
docker compose -f docker-compose.prod.yml exec app php artisan migrate --force
docker compose -f docker-compose.prod.yml up -d nginx queue scheduler
```

Create the roles and permissions (required before the first administrator; this
seeder creates no accounts):

```bash
docker compose -f docker-compose.prod.yml exec app \
  php artisan db:seed --class=RolesAndPermissionsSeeder --force
```

Do **not** run the full `db:seed` in production. `DatabaseSeeder` skips demo accounts when
`APP_ENV=production`, but the only accounts you want are the ones you create.

## 5. Create the first administrator

```bash
docker compose -f docker-compose.prod.yml exec app \
  php artisan portal:create-admin --name="Head Teacher" --email=head@your-school.example
```

Omit `--password` to be prompted (input is hidden). If the email already exists
the command promotes that account to administrator instead of duplicating it.
Then sign in at `https://your-domain/` and change the password from **Users**.

## 6. Verify before announcing

```bash
docker compose -f docker-compose.prod.yml exec app php artisan portal:production-check
```

Every line must say `PASS`. It checks env, debug mode, key, HTTPS URL, secure
cookies, DB password, queue and mail drivers, compiled assets, writable storage,
leftover demo accounts and that at least one administrator exists. It exits
non-zero, so you can gate a deploy on it.

Also check:

```bash
curl -fsS https://your-domain/up        # health endpoint
curl -sI https://your-domain/ | head -n 5   # 200 + HSTS header
docker compose -f docker-compose.prod.yml ps # all services healthy
docker compose -f docker-compose.prod.yml logs -f queue
```

## 7. Backups

`backup:database` runs daily via the `scheduler` container and writes
`storage/app/backups/backup-YYYY-MM-DD-HHMMSS.dump` (pg_dump custom format).
Dumps older than `BACKUP_KEEP_DAYS` (default 14) are pruned after each
successful backup. Manual run:

```bash
docker compose -f docker-compose.prod.yml exec app php artisan backup:database
```

Restore:

```bash
docker compose -f docker-compose.prod.yml exec -T postgres \
  pg_restore --username="$DB_USERNAME" --dbname="$DB_DATABASE" --clean --if-exists < backup-....dump
```

**Dumps live on the same server as the database.** Copy them off the host
(nightly `rclone`/`aws s3 sync` of `storage/app/backups`, or a volume snapshot).
A backup that dies with the server is not a backup.

## 8. Operations

| Task | Command |
|---|---|
| Restart app after a release | `docker compose -f docker-compose.prod.yml up -d --build app queue scheduler nginx` |
| Run migrations | `... exec app php artisan migrate --force` |
| Clear caches | `... exec app php artisan optimize:clear` |
| Warm caches | `... exec app php artisan optimize` |
| Follow errors | `... logs -f app queue` |
| Queue stuck | `... restart queue` |

Release order: `build` → `migrate --force` → `up -d` the app/queue/scheduler →
`production-check`. Migrations here are additive and reversible, so rolling back
the image is safe as long as you do not also roll back the schema.

Logs are capped at 10 MB × 5 files per container, so a noisy service cannot fill
the disk. Application logs remain in the `storage` volume.

## 9. Known limits

- Single host, no horizontal scaling: the scheduler uses `onOneServer` and one
  queue worker container. Fine for a school; revisit for a multi-school rollout.
- No automated restore drill. Practise the restore command once on a scratch
  database before you need it.
- Mail delivery depends entirely on your SMTP provider; `production-check`
  refuses to pass while `MAIL_MAILER=log`.
- Uploaded files are not part of the database backup (none are stored today —
  reports are generated on demand from marks).
