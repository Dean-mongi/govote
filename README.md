# GoVote — Secure Online Voting for Schools

GoVote is a multi-school election management platform built with **Laravel 12 + MySQL**.
Each school's election officers manage their own elections, positions, candidates, voter
rolls and one-time voting codes. Students vote anonymously with a single-use code — no
student account is needed — and results stay protected from duplicate voting.

---

## Features

### Election management
- Multi-school platform: each school has its own workspace, team and data.
- Multiple election officers per school with roles: **owner**, **officer**, **viewer**.
- Elections with draft → open → closed lifecycle, optional start/end dates, and
  results publication control.
- Positions (Head Prefect, Vice President, Sports Captain, …) and candidates with
  **profile photo upload**, class, registration number, campaign slogan and manifesto.
- **Election preview** — see the exact student ballot before opening.
- **Live turnout dashboard** — eligible voters, ballots cast, percentage, checklist.
- **Printable voter code slips** and CSV export of the voter roll.
- **Voter code regeneration and revocation** — issue a new code, invalidate the old one.
- **Results** with bar charts, percentages, winners and ties.
- **Downloadable PDF election report** and CSV results export.
- **Public results page** — only visible after the officer closes and publishes.
- **Election backup and recovery** — JSON snapshot of positions, candidates, voters,
  hashed codes and ballots; download and restore.
- **Immutable audit log** of officer actions and important system events.
- System administrator area for user/school oversight.

### Voting process
1. Student enters their one-time voting code at `/vote`.
2. Code is verified: valid, active, unused, and the election is open.
3. Ballot shows every position with candidate photos, names, classes, slogans and manifestos.
4. Student selects one candidate per position (or abstains, if allowed).
5. Review screen shows the choices; student confirms.
6. Confirmation screen shows an anonymous ballot reference. The code is marked used.

### Security design
- **Separate voter identity from ballot storage.** `voters` holds eligible student records;
  `voter_codes` holds hashed one-time credentials; `votes` holds anonymous ballot selections
  with **no voter_id and no code_id**. An officer or database reader cannot connect a
  student to their choices.
- **One-time code redemption in an atomic transaction.** `VotingService::cast()` locks the
  credential row (`SELECT … FOR UPDATE`), verifies it is still active, writes the ballot and
  marks the code used in one transaction. Two concurrent submissions cannot both succeed.
- **Codes are stored salted-hashed** (SHA-256 with a per-code random salt). Plaintext codes
  are shown once at generation and never stored.
- **Database-level duplicate prevention:** `UNIQUE(ballot_id, position_id)` on `votes`.
- **CSRF protection** on all forms (Laravel), **SQL injection protection** via Eloquent
  parameter binding, **authorization checks** on every school/election query (ownership and
  role enforced), and **rate limiting** on login, signup and code verification.
- **Photo upload validation:** MIME/type check via `getimagesize`, extension whitelist
  (JPG/PNG/WebP), 2 MB limit, randomized UUID filename, stored under `storage/app/public/candidates`.
- **Results publication control:** public results return 404 unless the election is closed
  and `results_published = true`.

---

## Requirements

- PHP 8.2+ with extensions: `pdo_mysql`, `mbstring`, `xml`, `curl`, `zip`, `gd`, `intl`
- Composer 2
- MySQL 8 / MariaDB 10.6+
- Node.js is **not** required (no build step; CSS is plain and served from `public/css`)

## Installation

```bash
# 1. Install PHP dependencies
composer install

# 2. Configure environment
cp .env.example .env
php artisan key:generate

# 3. Create the database and set credentials in .env
#    DB_DATABASE=govote  DB_USERNAME=govote  DB_PASSWORD=your_password

# 4. Run migrations and seed demo data
php artisan migrate --seed

# 5. Link public storage (candidate photos)
php artisan storage:link

# 6. Start the server
php artisan serve
```

Open http://127.0.0.1:8000

## Deploying to Vercel

This project uses the container deployment defined by `Dockerfile`, `Caddyfile`,
and `vercel.json`. Set these variables in the Vercel project for Production and
Preview before deploying:

- `APP_KEY`: generate with `php artisan key:generate --show`; use a different
  stable key for each Vercel environment.
- `APP_URL`: the public URL for that environment.
- `DB_CONNECTION=mysql`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`,
  and `DB_PASSWORD`: credentials for a remotely reachable MySQL database.
- `SESSION_DRIVER=database`.

After configuring the database variables, run `php artisan migrate --force`
against that database once before using the deployment. Do not use the local
SQLite file in a Vercel container; container files are temporary and are not
shared between instances. Vercel does not receive the local `.env` file.

Candidate photos currently use Laravel's local `public` disk. They can be lost
when a container is replaced, so configure persistent shared object storage
before relying on photo uploads in production.

### Demo accounts (created by `DemoSeeder`)

| Role | Email | Password |
|------|-------|----------|
| Election officer | `officer@mwanza.ac.tz` | `Govote2026` |
| System admin | `admin@govote.app` | `Govote2026` |

The seeder creates **Mwanza Secondary School** with a 2026 Student Council Election,
4 positions, 9 candidates, 40 voters and demo ballots.

> To seed only the demo data: `php artisan db:seed --class=DemoSeeder`

---

## Project structure

```
app/
  Http/Controllers/   Auth, Dashboard, School, Election, Position, Candidate,
                      Voter, Vote, Results, Admin
  Models/             User, School, Election, Position, Candidate, Voter,
                      VoterCode, Vote, AuditLog, ElectionBackup
  Services/           CodeService, VotingService, ResultsService,
                      BackupService, AuditService
database/
  migrations/         users, schools, school_user, elections, positions,
                      candidates, voters, voter_codes, votes, audit_logs,
                      election_backups
  seeders/            DemoSeeder
resources/views/      Blade templates (layouts, auth, schools, elections,
                      vote, results, pdf, admin)
public/css/app.css    Design system (deep indigo + amber)
docs/screenshots/     Application screenshots
routes/web.php        All routes
```

## Key routes

| Route | Purpose |
|-------|---------|
| `/` | Public landing page |
| `/login`, `/signup` | Officer authentication |
| `/dashboard` | Officer dashboard |
| `/schools/{id}` | School workspace |
| `/elections/{id}` | Election workspace (Overview, Positions & Candidates, Voters & Codes, Results, Settings) |
| `/vote` | Student voting entry |
| `/results/{slug}` | Public results (after publication) |
| `/admin` | System administration |

## Screenshots

| File | Screen |
|------|--------|
| `docs/screenshots/01-home.png` | Public landing page |
| `docs/screenshots/02-login.png` | Officer sign-in |
| `docs/screenshots/03-dashboard.png` | Officer dashboard |
| `docs/screenshots/04-school.png` | School workspace |
| `docs/screenshots/05-election-overview.png` | Election overview & live turnout |
| `docs/screenshots/06-candidates.png` | Positions & candidate photo cards |
| `docs/screenshots/07-voters-codes.png` | Voter roll & code management |
| `docs/screenshots/08-results.png` | Results with bar charts |
| `docs/screenshots/09-settings.png` | Election settings, backup & recovery |
| `docs/screenshots/10-public-results.png` | Public results report |
| `docs/screenshots/11-vote-entry-mobile.png` | Mobile voting entry |

## Notes and limitations

- **No email or SMS sending.** Voting codes are generated and downloaded/printed by the
  election officer and distributed physically. There is no password-reset email.
- **No payments or subscription billing.**
- **No real-time websockets.** Turnout and results refresh on page load.
- **Backups contain hashed codes only** — plaintext codes cannot be recovered from a backup.
- Candidate photos are stored on the local `public` disk; for production, configure a
  persistent shared disk or object storage.
