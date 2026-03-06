# External Integrations

**Analysis Date:** 2026-03-07

## APIs & External Services

**Fonts:**
- Google Fonts (via Bunny Fonts CDN) - "Instrument Sans" font family
  - Loaded in: `resources/views/app.blade.php`
  - URL: `https://fonts.bunny.net/css?family=instrument-sans:400,500,600`

**Email Services (configured but not actively used):**
- Postmark - Email delivery
  - Auth: `POSTMARK_API_KEY`
  - Config: `config/services.php`, `config/mail.php`
- Resend - Email delivery
  - Auth: `RESEND_API_KEY`
  - Config: `config/services.php`, `config/mail.php`
- AWS SES - Email delivery
  - Auth: `AWS_ACCESS_KEY_ID`, `AWS_SECRET_ACCESS_KEY`, `AWS_DEFAULT_REGION`
  - Config: `config/services.php`, `config/mail.php`
- SMTP - Generic SMTP transport
  - Auth: `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`
  - Config: `config/mail.php`

**Notifications (configured but not actively used):**
- Slack - Bot notifications
  - Auth: `SLACK_BOT_USER_OAUTH_TOKEN`, `SLACK_BOT_USER_DEFAULT_CHANNEL`
  - Config: `config/services.php`

**Note:** The default mailer is `log` (writes to Laravel log). No external email service is actively configured. These are Laravel's default service configurations available for future use.

## Data Storage

**Databases:**
- SQLite (default, active)
  - Connection: `DB_CONNECTION=sqlite`
  - File: `database/database.sqlite`
  - Client: Eloquent ORM
  - Config: `config/database.php`
- MySQL/MariaDB/PostgreSQL/SQL Server - configured as alternatives in `config/database.php`, not active by default

**File Storage:**
- Local filesystem (default)
  - Private disk: `storage/app/private` (with `serve: true`)
  - Public disk: `storage/app/public` (symlinked to `public/storage`)
  - S3 configured as alternative in `config/filesystems.php` (requires `AWS_ACCESS_KEY_ID`, `AWS_SECRET_ACCESS_KEY`, `AWS_BUCKET`)
  - Config: `config/filesystems.php`

**Caching:**
- Database cache (default)
  - Table: `cache` (created by migration `0001_01_01_000001_create_cache_table.php`)
  - Config: `config/cache.php`
  - Redis configured as alternative (requires `REDIS_HOST`, `REDIS_PORT`)

**Sessions:**
- Database sessions (default)
  - Table: `sessions` (created by migration `0001_01_01_000000_create_users_table.php`)
  - Lifetime: 120 minutes
  - Config: `config/session.php`

**Queue:**
- Database queue (default)
  - Tables: `jobs`, `job_batches`, `failed_jobs` (created by migration `0001_01_01_000002_create_jobs_table.php`)
  - Config: `config/queue.php`
  - Redis and SQS configured as alternatives

## Authentication & Identity

**Auth Provider:** Laravel Fortify (custom, headless)
- Implementation: Session-based authentication with Eloquent user provider
- Config: `config/fortify.php`, `config/auth.php`
- Provider: `app/Providers/FortifyServiceProvider.php`
- User model: `app/Models/User.php`

**Features enabled:**
- Registration (`Features::registration()`)
- Password reset (`Features::resetPasswords()`)
- Email verification (`Features::emailVerification()`)
- Two-factor authentication (`Features::twoFactorAuthentication()` with confirmation)

**Auth actions:**
- Create user: `app/Actions/Fortify/CreateNewUser.php`
- Reset password: `app/Actions/Fortify/ResetUserPassword.php`
- Password rules: `app/Concerns/PasswordValidationRules.php`

**Rate limiting:**
- Login: 5 requests/minute per email+IP combination
- Two-factor: 5 requests/minute per session
- Configured in: `app/Providers/FortifyServiceProvider.php`

**Password policy (production):**
- Min 12 characters, mixed case, letters, numbers, symbols, uncompromised
- Configured in: `app/Providers/AppServiceProvider.php`

**Auth guard:**
- Default: `web` (session-based)
- No API/token authentication configured (no Sanctum)

## Monitoring & Observability

**Error Tracking:**
- None (no Sentry, Bugsnag, or similar configured)

**Logs:**
- Monolog via Laravel's logging abstraction
- Default channel: `stack` -> `single` (file: `storage/logs/laravel.log`)
- Config: `config/logging.php`
- Laravel Pail available for real-time log tailing in dev (`php artisan pail`)

**References in phpunit.xml (disabled in testing):**
- `PULSE_ENABLED=false` - Laravel Pulse not active
- `TELESCOPE_ENABLED=false` - Laravel Telescope not active
- `NIGHTWATCH_ENABLED=false` - Laravel Nightwatch not active

## CI/CD & Deployment

**Hosting:**
- Laravel Herd (local development)
- No production deployment configuration detected (no Dockerfile, no Forge config, no deploy scripts)

**CI Pipeline:** GitHub Actions
- `.github/workflows/tests.yml` - Runs Pest tests on push/PR to develop, main, master, workos branches
  - Matrix: PHP 8.4 and 8.5
  - Node 22
  - SQLite (in-memory for tests)
- `.github/workflows/lint.yml` - Runs code quality checks on push/PR
  - Pint (PHP formatting)
  - Prettier (frontend formatting)
  - ESLint (frontend linting)
  - Auto-commit of fixes is commented out

**Dev Server:**
- `composer run dev` starts 4 concurrent processes:
  1. `php artisan serve` - PHP dev server
  2. `php artisan queue:listen` - Queue worker
  3. `php artisan pail` - Log viewer
  4. `npm run dev` - Vite dev server

## Environment Configuration

**Required env vars:**
- `APP_KEY` - Application encryption key (generated via `php artisan key:generate`)
- `APP_URL` - Application URL
- `DB_CONNECTION` - Database driver (default: `sqlite`)
- `DB_DATABASE` - Database path/name

**Optional env vars (for extended functionality):**
- `MAIL_MAILER` - Mail transport (default: `log`)
- `POSTMARK_API_KEY` / `RESEND_API_KEY` - External email service keys
- `AWS_ACCESS_KEY_ID`, `AWS_SECRET_ACCESS_KEY` - AWS credentials for SES/S3
- `REDIS_HOST`, `REDIS_PORT` - Redis connection (for cache/queue/session)
- `QUEUE_CONNECTION` - Queue driver (default: `database`)
- `CACHE_STORE` - Cache driver (default: `database`)
- `SESSION_DRIVER` - Session driver (default: `database`)

**Secrets location:**
- `.env` file (local, not committed)
- `.env.example` provides template

## Webhooks & Callbacks

**Incoming:**
- None detected

**Outgoing:**
- None detected

## Development Tools (MCP)

**Laravel Boost:**
- Config: `boost.json`
- Agent: Claude Code
- MCP enabled
- Skills: `wayfinder-development`, `pest-testing`
- Provides: `search-docs`, `tinker`, `database-query`, `database-schema`, `browser-logs`, `get-absolute-url`, `list-artisan-commands` tools

---

*Integration audit: 2026-03-07*
