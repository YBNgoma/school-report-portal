# School Report Portal — Demo Guide

> Local demo only. Do NOT use these credentials in production.
> App URL: http://localhost:8080

## 1. Is this production-ready?

No — as currently running it is in **local / demo mode**:

- `APP_ENV=local`, `Debug Mode=ENABLED`
- Running `docker-compose.yml` (`target: dev`, bind-mounts)
- No TLS certs (`docker/certs/` is missing, required by `docker/nginx/prod.conf`)
- Demo accounts with known passwords exist in this database
- Backups stay on-server at `storage/app/backups`

For production use `docker-compose.prod.yml` with `APP_ENV=production`,
`APP_DEBUG=false`, real `APP_URL`, `APP_KEY`, strong `DB_PASSWORD`,
real `MAIL_*`, TLS certs in `docker/certs/`, off-server backup copies,
and create a real first admin (never run `--seed` in prod —
`DatabaseSeeder.php` correctly skips demo users when `app()->isProduction()`).

All 97 automated tests pass (`composer test:docker`).

---

## 2. Start the demo

```bash
docker compose up -d postgres redis
docker compose up -d app nginx queue scheduler

# first time only (or after fresh DB):
docker compose exec app php artisan migrate --force
docker compose exec app php artisan db:seed --force
```

Check: open http://localhost:8080/login — you should see the login page.

---

## 3. Login credentials (all passwords are `password`)

### Standard login — http://localhost:8080/login

| Role | Email | Password | What they can do |
|------|-------|----------|------------------|
| Admin | `admin@example.com` | `password` | Everything: setup, users, audit log, approve + publish reports |
| Teacher | `teacher@example.com` | `password` | Enter marks, view marks, compile reports |
| Guardian | `guardian@example.com` | `password` | View `/portal` for linked child (Thabo) |
| Student | `student@example.com` | `password` | View `/portal` (not linked to a student record yet) |

### Parent login — http://localhost:8080/parent-login

Parents sign in with birth-certificate ID **plus password** (never ID alone).

| Child | Birth-certificate ID | Class | Password to use |
|-------|----------------------|-------|-----------------|
| Thabo Mokoena | `00-0000001X00` | Grade 7A | `password` (already linked to `guardian@example.com` — entering a different password will fail) |
| Lerato Dlamini | `00-0000002B34` | Grade 8A | No parent account yet — on first login pick a password (min 8 chars, with confirmation). Later logins reuse it. |

Notes:

- IDs must be entered exactly (surrounding spaces are ignored).
- Unknown ID → error: “No child matches that birth-certificate ID.”
- Wrong password for an existing parent account → error: “That password does not match this child's parent account.”
- Everyone signing in with the same child's ID shares one parent account.

Demo data seeded by `SetupDemoSeeder`:

- Academic year `2026/2027` (active), Terms 1–3
- Classes: `Grade 7A`, `Grade 8A` (class teacher = demo teacher)
- Subjects: Mathematics (MATH), English (ENG), Science (SCI), History (HIST)
- Students: `ADM-DEMO-1` Thabo Mokoena, `ADM-DEMO-2` Lerato Dlamini
- Guardian record: Grace Mokoena (`guardian@example.com`) → Thabo (Mother)

---

## 4. Create a report end-to-end (full walkthrough)

Workflow: `enter marks (teacher) → compile (teacher) → approve (admin) → publish (admin) → view/download (guardian/student/parent)`.

### Step 1 — Teacher enters marks

1. Login as `teacher@example.com / password` at `/login`.
2. Go to `Marks` (`/marks`).
3. Select Term: `Term 1`, Assignment: e.g. `Grade 7A – Mathematics`.
4. You’ll see enrolled students (e.g. Thabo). Enter scores 0–100, optionally add a per-subject comment per student (prints on the PDF; blank falls back to the automatic band comment), click `Save` / `Marks saved.`
5. Repeat for English, Science, History if you want a meaningful average.

Permissions: admins can enter marks for any assignment; teachers only their own (`MarkController::assignableTo`). Scores are validated `nullable|numeric|between:0,100`, comments `nullable|string|max:500`.

### Step 2 — Compile reports

1. Still as teacher, go to `Reports` (`/reports`).
2. Select `Term 1`.
3. Click `Compile`. This averages each student’s non-null marks for the term and creates/updates `COMPILED` reports (`compiled_at` set). Already `APPROVED`/`PUBLISHED` reports are skipped (locked).
4. You should see one row per student with status `compiled` and the average. If some students have no marks yet, the message names them so you can follow up.
5. On the same page, use the `Report remarks` cards: class teachers (or admins) write the class-teacher comment; staff with approval rights write the principal (head) comment. Both print on the PDF when enabled in `Settings → Report template`. Published reports lock remarks.

Teacher has `reports.compile` but NOT `reports.approve` / `reports.publish` (see `App\Support\Permissions::rolePermissions()`).

### Step 3 — (Optional) Record attendance

On the same `Reports` page, per class:

1. Enter `days_total` (0–400) and `days_present` per student.
2. Save. Admins can do any class; class teachers only their own class.

Attendance appears on the PDF.

### Step 4 — Admin approves and publishes

1. Logout, login as `admin@example.com / password`.
2. Go to `Reports`, select `Term 1`.
3. For each report click `Approve` (`COMPILED → APPROVED`, sets `approved_at`), then `Publish` (`APPROVED → PUBLISHED`, sets `published_at`).
4. Wrong-order clicks fail with “Only compiled reports can be approved” / “Only approved reports can be published.” This is intentional.
5. Click `PDF` to download the report card (`report-<admission>-term-<id>.pdf`). Layout matches `docs/sample-report.pdf`: logo header, overall-score strip, subjects with progress bars and teacher comments, attendance, class-teacher + principal remarks, footer. Auto band when no custom comment: Outstanding ≥85, Very Good ≥75, Good ≥60, else Needs Improvement.
6. Admin toggles every PDF section (overall-score strip, attendance, academic performance, subject comments, both remarks boxes, grading key, signature line) at `Settings → Report template` (`/settings/report-template`) — unticked sections simply don't print. The PDF also shows each student's position in class (e.g. `1 of 2`) whenever the overall-score strip is on.

### Step 5 — Guardian / student / parent views it

1. Login as `guardian@example.com / password` at `/login`, OR parent-login with `00-0000001X00 / password` at `/parent-login`.
2. Go to `Portal` (`/portal`). Only `PUBLISHED` reports for linked children appear, grouped per child with attendance and the term-on-term trend.
3. Click `View` for a printable summary (average, band, position, attendance + `Print` button) or `PDF` to download the full card.

`student@example.com` can also open `/portal` but sees nothing until linked to a student record.

---

## 5. Other useful pages

| Page | Path | Who |
|------|------|-----|
| Dashboard | `/dashboard` | all (staff also get a Term-progress panel: published % bar, in-review count, term average, missing-marks/comment blockers) |
| Users & roles | `/users` | admin (`users.manage`) |
| Students | `/students` | admin + teacher (enrol own classes) |
| Guardians | `/guardians` | admin |
| Setup (years/terms/classes/subjects/assignments) | `/setup` | admin (`setup.manage`) |
| Report template | `/settings/report-template` | admin |
| Audit log | `/audit` | admin |
| Parent portal | `/portal` | guardian/student (`portal.reports.view`) |

Registration (`/register`) is open for `guardian` + `student` only — admins/teachers must be created by an admin at `/users`.

---

## 6. Troubleshooting

- `Login` 200 OK? `curl -w "%{http_code}\n" http://localhost:8080/login`
- DB empty? Re-run `migrate --force` + `db:seed --force`.
- Queue crash-loop `getaddrinfo for redis failed`? Start `redis` first, then `restart queue`: `docker compose up -d redis && docker compose restart queue`.
- PDF fails? Needs `barryvdh/laravel-dompdf` (already in `composer.json`) + GD extension (in `docker/php/Dockerfile`).

---

Generated for local demo 2026-11-18. Tests: 97 passed.
