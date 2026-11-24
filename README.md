# School Report Portal

A web portal for a school to manage academic years, classes, students, guardians, marks and term reports, with a parent portal for published reports.

## Running with Docker

1. Copy the environment file and start the containers:

   ```bash
   cp .env.example .env
   docker compose up -d
   ```

2. Run the migrations and demo seeders:

   ```bash
   docker compose exec app php artisan migrate --seed
   ```

3. Open http://localhost:8080 (change the port with `APP_PORT` in `.env`).

## Demo logins

The seeder creates one user per role. All of them use the password `password`.

| Role     | Email                 | What they can do                                    |
|----------|-----------------------|-----------------------------------------------------|
| Admin    | `admin@example.com`   | Everything, including setup, audit log and exports  |
| Teacher  | `teacher@example.com` | Enter marks, view marks, compile reports            |
| Guardian | `guardian@example.com`| View published reports for linked children          |
| Student  | `student@example.com` | View published reports (no link to a student record yet) |

The seeder also adds demo setup data: academic year 2026/2027 with three terms, two classes (Grade 7A and Grade 8A) and four subjects.

## Parent sign-in

Parents sign in at `/parent-login` (or follow the "Sign in with your child's
birth-certificate ID" link on the login page) with the child's birth-certificate
ID **plus a password** — never just the ID alone.

- Admins enter each child's birth-certificate ID when adding or editing the student
  (Students → Add student). It is optional, but a child without one cannot be
  signed into by a parent.
- On the first login with an ID, the parent chooses a password (with a confirm
  field); the account is created for that child with that password. Later logins
  use the ID plus the same password, so everyone signing in with the same
  child's ID shares one parent account.
- The parent portal at `/portal` lists the child's published reports as PDF
  downloads.

## Running tests

```bash
docker compose exec -T app composer test:docker
```

Use this command rather than `php artisan test` inside the container. The Docker environment variables would otherwise override the test database settings in `phpunit.xml`.

## Import and export

The students, guardians and users pages each have an "Import" button (admins and anyone with the
import-export permission). Upload a CSV or Excel (.xlsx) file; nothing is written until you check the
preview page and press "Save N rows". Problem rows are listed with their row numbers and the reason,
and they are not saved. Rows for someone the school already has are updated, not duplicated
(students by admission number, guardians by phone, teachers by email). The same pages offer
"Export CSV" and "Export Excel" downloads.

Column layouts (the first row of the file must be the column names):
- students: `admission_number, name, date_of_birth, birth_certificate_number` (date of birth and
  birth certificate ID are optional)
- guardians: `name, phone, email, admission_number, relationship` (everything except the name is
  optional; the admission number links a child)
- teachers: `name, email, subjects` (subjects is a comma-separated list of subject names or codes;
  a temporary password is generated unless the teacher already has an account)

## Backups

The app runs `php artisan backup:database` every day, using `pg_dump`. Dumps go to `storage/app/backups` and are pruned after `BACKUP_KEEP_DAYS` (default 14). Restore one with `pg_restore`. Dumps stay on the server, so copy them off it yourself.

## Going to production

See [docs/production.md](docs/production.md) for the full runbook. Two commands do the parts that used to be manual:

```bash
docker compose -f docker-compose.prod.yml exec app php artisan portal:create-admin
docker compose -f docker-compose.prod.yml exec app php artisan portal:production-check
```

The first creates (or promotes) an administrator, since demo seeding is skipped in production. The second verifies env, TLS/cookies, drivers, assets, leftover demo accounts and admin presence, and exits non-zero if anything is unsafe.
