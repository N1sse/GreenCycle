<p align="center">
  <img src="docs/imgs/gcycle_white.png" alt="GreenCycle Logo" width="300">
</p>

# GreenCycle

**GreenCycle** is a gamified application where users manage a personal virtual greenhouse and grow digital trees.

Users can plant and care for trees, harvest mature trees to earn coins, purchase items, and use healing items from their inventory.

---

<p align="center">
  <img src="docs/imgs/gcycle_color.png" alt="GreenCycle Color Logo" width="300">
</p>

## 🌱 Current Scope — Sprint 3

Sprint 3 provides a Laravel API deployed on Render and connected to Neon PostgreSQL.

The current implementation includes:

- Registration, login, and logout using Laravel Sanctum tokens.
- Protected API routes and ownership checks.
- Planting, listing, viewing, and deleting owned trees.
- Tree care with a 60-minute cooldown.
- Health recovery of 20 points per valid care, capped at 100.
- One progress point per valid care.
- One level increase after five cares, resetting progress to zero.
- Tree maturity at level 10.
- Harvesting mature trees once to receive coins.
- An item catalog and personal inventory.
- Purchases that deduct coins and add inventory units.
- Purchase retry protection using UUID idempotency keys.
- Immediate healing items that restore 20 health points and consume one inventory unit.
- Database transactions and row locks for care, harvesting, purchases, and item use.
- Automated tests and manual production API tests.

A frontend is optional for this delivery.

Automatic health deterioration, scheduled effects, and item effects other than immediate healing are not implemented.

## Public Application

| Resource | Location |
|---|---|
| Repository | https://github.com/N1sse/GreenCycle |
| Evaluation branch | `main` |
| Public application | https://greencycle-7b8t.onrender.com |
| Health check | https://greencycle-7b8t.onrender.com/up |
| Production database | Neon `production` |
| Local development database | Neon `development` |

The application exposes an API. Protected endpoints require an authentication token; opening their URLs in a browser does not automatically provide one.

---

## 🛠️ Technologies and Requirements

| Area | Technologies |
|---|---|
| Backend | Laravel 13, PHP, Composer 2 |
| Authentication | Laravel Sanctum |
| Frontend tooling | Blade, HTML, CSS, JavaScript, Vite |
| Node environment | Node.js 26 and npm |
| Production database | PostgreSQL hosted on Neon |
| Automated testing | PHPUnit and SQLite in memory |
| Local environment | Laravel Herd or the PHP development server |
| Version control | Git and GitHub |
| Code quality | Laravel Pint |
| Continuous integration | GitHub Actions |
| Deployment | Render, Docker, FrankenPHP, and Caddy |

CI uses PHP 8.5. Use PHP 8.5 locally to match the CI environment and installed dependencies.

Docker is used for deployment and the CI image build. It is not required to run the application locally with Herd.

---

## 📁 Project Structure

Laravel is located directly at the repository root.

| Directory or file | Purpose |
|---|---|
| `app/Models/` | Eloquent models and relationships |
| `app/Http/Controllers/` | Authentication, trees, harvesting, catalog, inventory, purchases, and item use |
| `app/Http/Requests/` | Request validation classes |
| `app/Http/Resources/` | API response resources |
| `app/Policies/` | Ownership and authorization rules |
| `database/migrations/` | Database schema |
| `database/factories/` | Data factories for tests |
| `database/seeders/` | Reference seed types and catalog items |
| `routes/api.php` | API routes |
| `tests/Feature/` | Automated feature tests |
| `docs/` | Sprint documentation and development records |
| `docs/imgs/` | Project images and logos |
| `resources/`, `public/` | Application views and assets |
| `scripts/render-start.sh` | Production startup, migrations, and reference seeding |
| `Dockerfile` | Production image definition |
| `Caddyfile` | Web server configuration |
| `render.yaml` | Render deployment configuration |
| `.github/workflows/ci.yml` | Quality checks and Docker image build |

---

## API — Sprint 3

Production base URL:

```text
https://greencycle-7b8t.onrender.com
```

Only registration and login are public. The remaining API endpoints require a valid Laravel Sanctum token.

| Method | Endpoint | Purpose | Success |
|---|---|---|---|
| POST | `/api/auth/register` | Register an account and obtain a token | 201 |
| POST | `/api/auth/login` | Log in and obtain a token | 200 |
| GET | `/api/user` | Retrieve the authenticated user | 200 |
| GET | `/api/items` | List catalog items | 200 |
| GET | `/api/inventory` | List the user's inventory | 200 |
| POST | `/api/trees` | Plant a tree | 201 |
| GET | `/api/trees` | List owned trees | 200 |
| GET | `/api/trees/{tree}` | Retrieve an owned tree | 200 |
| POST | `/api/trees/{tree}/care` | Care for an active tree | 200 |
| POST | `/api/trees/{tree}/harvest` | Harvest a mature tree | 200 |
| POST | `/api/items/{item}/purchase` | Purchase an item | 201, or 200 for a matching retry |
| POST | `/api/items/{item}/use` | Use an inventory item on an owned tree | 200 |
| DELETE | `/api/trees/{tree}` | Delete an owned tree | 200 |
| POST | `/api/auth/logout` | Revoke the current token | 200 |

Replace `{tree}` and `{item}` with actual resource IDs.

### Request headers

All API requests should include:

```text
Accept: application/json
```

Requests with a JSON body should also include:

```text
Content-Type: application/json
```

Protected endpoints require:

```text
Authorization: Bearer <TOKEN>
```

Replace `<TOKEN>` with the token returned by registration or login.

### Required request fields

| Operation | Required body fields |
|---|---|
| Register | `name`, `email`, `password`, `password_confirmation` |
| Login | `email`, `password` |
| Plant a tree | `seed_type_id` |
| Purchase an item | `quantity`, `idempotency_key` |
| Use an item | `tree_id` |

The remaining endpoints do not require body fields. There are no optional request fields in the operations listed above.

Registration requires a unique valid email, a name of at most 255 characters, and a password of at least eight characters matching `password_confirmation`. The email must also be at most 255 characters.

For purchases, `quantity` must be an integer between 1 and 100, and `idempotency_key` must be a valid UUID.

For planting, `seed_type_id` must reference an existing seed type. For item use, `tree_id` must be an integer referencing an existing tree owned by the authenticated user.

### Business rules

**Tree care**

- Only owned trees can be cared for.
- Trees in `DEAD`, `MATURE`, or `HARVESTED` status cannot receive care.
- A valid care restores 20 health points, capped at 100.
- Each care adds one progress point.
- Five progress points increase the level by one and reset progress to zero.
- Reaching level 10 changes the status to `MATURE`.
- A successful care sets the next care time 60 minutes later.

**Harvesting**

- Only owned trees in `MATURE` status can be harvested.
- The reward comes from the seed type's `harvest_reward`.
- A successful harvest sets `harvested_at`, changes the status to `HARVESTED`, and credits the user's coins.
- Repeating the harvest returns 409 and does not grant another reward.

**Purchases**

- The user must have enough coins.
- The server calculates the total using the current catalog price.
- The purchase records the historical unit price and total.
- The purchased quantity is added to the user's inventory.
- Repeating the same purchase with the same idempotency key returns the original purchase.
- Reusing the key with a different item or quantity returns 409.
- Generate a new key only for a new intentional purchase.

**Item use**

- The user must own the target tree and have inventory available.
- Trees in `DEAD`, `MATURE`, or `HARVESTED` status cannot receive items.
- The implemented item effect is immediate healing: `heal` with no duration.
- Healing restores 20 health points, capped at 100.
- A tree already at full health cannot consume a healing item.
- Each successful use consumes one inventory unit.

Item use does not accept an idempotency key. A second valid request may consume another unit if stock remains and the tree is still below full health.

### Important error codes

| Code | Meaning |
|---|---|
| 401 | Missing, invalid, or revoked authentication token; invalid login credentials |
| 403 | Attempt to access or modify another user's tree |
| 404 | Requested route-bound resource does not exist |
| 409 | Conflict with the current state, cooldown, balance, inventory, or purchase key |
| 422 | Validation failure or unsupported item effect |

An invalid `seed_type_id` or `tree_id` in the request body produces a validation error with status 422.

The complete endpoint examples and recorded production responses are included in the Sprint 3 API document submitted with the project.

Additional repository documentation:

- [Tree management and care](docs/sprint2-trees.md)
- [Harvesting](docs/sprint3-harvest.md)
- [Item use](docs/sprint3-use-items.md)

---

## 👥 Team & Collaboration

GreenCycle is developed by:

- **Gabriela Calderón Benavides — C31405**
- **Denisse Ramírez Villarreal — C06398**

The team collaborates on implementation, data modeling, API design, testing, documentation, and review.

### Git workflow

| Branch | Purpose |
|---|---|
| `main` | Final version for evaluation and production deployment |
| `develop` | Integration of completed work |
| `feature/*` | Feature development |
| `docs` | Documentation updates |
| `fix` or `fix/*` | Existing correction branches |

Changes are prepared on working branches and integrated through pull requests. The version selected for evaluation must be integrated into `main`.

Development records are maintained in [docs/Commits.md](docs/Commits.md). The complete history is available in GitHub.

---

<p align="center">
  <img src="docs/imgs/gc_divider.png" alt="GreenCycle divider" width="800">
</p>

## ⚙️ Local Installation

Run the following commands from the repository root, where `artisan`, `composer.json`, and `package.json` are located.

### 1. Clone the final evaluation branch

```powershell
git clone https://github.com/N1sse/GreenCycle.git
Set-Location GreenCycle
git switch main
git pull --ff-only origin main
```

For development changes, switch to the appropriate working branch before editing.

### 2. Configure PHP and Node.js

If PHP 8.5 is installed through Herd:

```powershell
herd isolate 8.5
```

Use Node.js 26:

```powershell
nvm use 26
node -v
php -v
```

### 3. Install dependencies

```powershell
composer install
npm.cmd ci
```

On Windows, `npm.cmd` avoids PowerShell execution-policy issues with `npm.ps1`.

### 4. Create the local environment file

For a fresh installation:

```powershell
Copy-Item .env.example .env
php artisan key:generate
```

Do not overwrite an existing configured `.env` file.

### 5. Configure Neon development

Use the Neon `development` branch for local work.

```env
APP_ENV=local
APP_DEBUG=true
APP_URL=http://greencycle.test

DB_CONNECTION=pgsql
DB_HOST=YOUR_NEON_DEVELOPMENT_HOST
DB_PORT=5432
DB_DATABASE=neondb
DB_USERNAME=YOUR_NEON_USERNAME
DB_PASSWORD=YOUR_NEON_PASSWORD
DB_SSLMODE=require
```

Replace the placeholders with the development database credentials.

If `DB_URL` is configured, ensure it points to the same intended development database. Do not leave a production connection URL in the local environment.

The PHP PostgreSQL driver must be available for a PostgreSQL connection.

### 6. Apply migrations and load reference data

After checking that the configured connection is development:

```powershell
php artisan config:clear
php artisan migrate
php artisan db:seed --class=SeedTypeSeeder
php artisan db:seed --class=ItemSeeder
php artisan migrate:status
```

The reference seeders provide seed types and catalog items.

Never run `migrate:fresh` against production or a database containing data you need to retain.

### 7. Run the application

With Herd:

```powershell
herd link greencycle
```

Local address:

```text
http://greencycle.test
```

Alternatively:

```powershell
php artisan serve
```

Use the address printed by the development server.

For asset development, run in a separate terminal:

```powershell
npm.cmd run dev
```

For a compiled asset build:

```powershell
npm.cmd run build
```

The API can be tested using PowerShell, curl, Postman, or another HTTP client.

---

## ▶ Production Deployment

Render runs the Docker application from the `main` branch.

Repository deployment settings:

| Setting | Value |
|---|---|
| Runtime | Docker |
| Branch | `main` |
| Application root | Repository root |
| Dockerfile | `./Dockerfile` |
| Docker context | `.` |
| Health check | `/up` |
| Automatic deployment trigger | After CI checks pass |

Production configuration must use:

```env
APP_ENV=production
APP_DEBUG=false
DB_CONNECTION=pgsql
DB_SSLMODE=require
```

Set `APP_KEY` and the Neon production connection credentials privately in Render Environment.

Configure either the production `DB_URL` or the corresponding PostgreSQL connection variables. Check that no stale connection URL overrides the intended database.

### Production startup

`scripts/render-start.sh`:

1. Prepares writable Laravel directories.
2. Discovers Laravel packages.
3. Runs pending migrations with `php artisan migrate --force`.
4. Runs `SeedTypeSeeder` and `ItemSeeder`.
5. Optimizes Laravel.
6. Starts FrankenPHP using the Caddy configuration.

The reference seeders use `updateOrCreate` so repeated startup does not intentionally duplicate reference entries.

Production startup does not create demo accounts or grant test coins.

Keep Neon environments separate:

| Environment | Purpose |
|---|---|
| `development` | Local development |
| `production` | Render and evaluation |
| SQLite in memory | Automated tests |

---

## Testing and Verification

### Automated checks

Run from the repository root:

```powershell
php artisan test
.\vendor\bin\pint --test
npm.cmd run build
php artisan route:list --path=api
```

The API route list contains 14 endpoints.

Automated tests cover authentication, authorization, tree operations, harvesting, purchases, inventory, item use, and data relationships.

### Continuous integration

GitHub Actions defines two jobs:

- **Laravel quality checks:** Composer validation, dependency installation, Pint, asset build, and automated tests.
- **Docker image build:** builds the production image after the quality job succeeds.

Check the current GitHub Actions run for the final commit. Earlier local test results do not replace the final CI result.

### Manual production verification

On December 2, 2026, the following flows were exercised against Render:

- Registration and login.
- Retrieval of the authenticated user.
- Catalog and inventory queries.
- Planting, listing, viewing, and caring for trees.
- Rejection of harvesting an active tree.
- Successful harvesting and rejection of a second harvest.
- Purchase and retry using the same idempotency key.
- Verification that the retry preserved the coin balance and inventory quantity.
- Healing item use and inventory consumption.
- Tree deletion.
- Logout followed by a protected request returning 401.

For the recorded harvest test, tree 5 was manually prepared in Neon with level 10 and status `MATURE`.

For the recorded healing test, tree 6 was manually prepared with health 70. Item use returned health 90 and remaining quantity zero. That tree was subsequently deleted.

These SQL updates prepared specific test conditions; they do not demonstrate automatic growth or health deterioration.

Recorded examples are historical snapshots. For a new test run, use the IDs and tokens returned by your own requests.

---

## Demo Access and Evaluation

Dedicated demonstration account:

```text
demo@greencycle.example
```

The password must be supplied privately with the course submission. It is not published in this repository.

An evaluator can also register a new account using a unique email address and a password of at least eight characters.

New accounts start with zero coins. Purchase tests require sufficient coins, and healing tests require an owned active tree with health below 100 and an available inventory item.

For a complete test flow:

1. Register a unique account.
2. Log in and retain the token privately.
3. Retrieve the user, catalog, and inventory.
4. Plant a tree and use the returned ID.
5. List and retrieve the tree.
6. Care for it, respecting the cooldown.
7. Harvest when the tree reaches `MATURE`.
8. Purchase an item using a new UUID key.
9. Retry that purchase with the same key to verify duplicate protection.
10. Use the item on a suitable active tree.
11. Delete a disposable owned tree.
12. Log out.
13. Verify that the revoked token returns 401 on a protected route.

The API document submitted with the project explains request parameters, response examples, expected HTTP codes, and prerequisites for all 14 endpoints.

---

## Security

Do not commit or publish:

- `.env` files containing private configuration.
- Database passwords or connection strings.
- `APP_KEY`.
- Authentication tokens.
- API keys.
- Personal or demo passwords.

Use `.env.example` to document configuration without secrets.

Check staged changes before committing:

```powershell
git status
git diff --cached
```

---

## Resources & Attribution

The project uses Laravel, Laravel Sanctum, PHPUnit, Laravel Pint, Vite, GitHub Actions, Neon, Render, and FrankenPHP.

AI-assisted tools were used to support technical explanations, debugging, documentation, and test planning.

The team remains responsible for reviewing the implementation, verifying results, and explaining project decisions.

---

<p align="center">
  <img src="docs/imgs/gcycle_color.png" alt="GreenCycle Color Logo" width="300">
</p>

<p align="center">
  <strong>Plant. Care. Grow.</strong>
</p>