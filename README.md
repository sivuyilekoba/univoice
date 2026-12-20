# Univoice CRM

Univoice is an account-scoped, single-workspace CRM built with Laravel, Inertia v3,
Vue 3 and Tailwind CSS v4. It brings contacts, conversations, an agent inbox, team
settings and an embeddable website chat widget together in one polling-based app
(no websockets).

## AI assist

AI is built into the CRM to help agents respond faster:

- **Easy setup:** administrators paste an OpenRouter API key in **Settings → AI**.
  The key is encrypted at rest, never sent back to the browser, and only the last
  four characters are shown. Saving the key automatically runs a connection test;
  **Test connection** re-checks it at any time.
- **Summarize conversations:** one click in the conversation header produces a
  concise summary of the public thread.
- **Draft replies:** open **Draft with AI** from the reply composer, add an optional
  instruction, choose a tone (friendly, professional or concise), and optionally
  start from your existing draft. Drafts are previewed first and only inserted on
  **Use draft** — they are never sent automatically.
- **Privacy-first:** transcripts include customer-visible messages only. Private
  notes and activity messages are never sent to the provider.
- **Safe defaults:** requests are throttled per agent, provider errors are mapped
  to safe messages, and logs never contain keys or conversation contents.
- **Provider defaults:** uses `openai-php/client` against OpenRouter's free model
  router (`openrouter/free`). Base URI, model and timeout can be overridden with
  environment variables.

## Screenshots

### Agent inbox

![Agent inbox with conversation list, message thread and contact panel](public/univoice-display/inbox.png)

### Contacts

![Searchable contacts list with pagination and contact details](public/univoice-display/contact-list.png)

### Widget setup

![Website widget settings and embed script](public/univoice-display/widget-setup.png)

### AI configuration

![AI settings page with encrypted key status and connection test](public/univoice-display/AI-config.png)

### AI-assisted replies

![AI summaries and draft replies in the CRM](public/univoice-display/AI-support-setup.png)

## Features

- **Inbox:** three-pane desk, assignment/status filters, unread counts, date
  separators, private notes, attachments, canned responses, status/assignee/team/labels
  and ~4-second polling.
- **Contacts:** search, pagination, create/edit/delete, internal notes, previous
  conversations, and block/unblock with automatic conversation resolution.
- **Admin settings:** inboxes and widget setup, members and roles, teams, labels,
  canned responses, and AI configuration at `/app/settings/ai`.
- **Website widget:** public chat page and embeddable iframe, pre-chat form,
  persistent visitor sessions, responsive layout and reduced-motion support.
- **Workspace and security:** account-scoped data, Laravel Fortify authentication
  (login, registration, password reset, email verification, 2FA, passkeys), light
  and dark themes.

## Google demo sign-in (paused)

Google sign-in is built and kept in the codebase, but it is **paused by default**
(`GOOGLE_LOGIN_ENABLED=false`). While paused, the buttons are hidden on `/login` and
`/register` and `/auth/google/*` returns 404.

To re-enable it later:

1. Create a **Web application** OAuth client in Google Cloud and add the
   authorized redirect URI `{APP_URL}/auth/google/callback` (for local development
   `http://localhost:8000/auth/google/callback`).
2. Set `GOOGLE_LOGIN_ENABLED=true`, `GOOGLE_CLIENT_ID` and
   `GOOGLE_CLIENT_SECRET` in `.env` (or the deployment dashboard), then run
   `php artisan config:clear`.
3. Open `/login` or `/register` and use **Continue with Google** / **Sign up with
   Google**.

How it works:

- Any verified Google account is accepted. First-time visitors get a verified user
  account with a random password and are attached to the seeded workspace
  (`GOOGLE_DEMO_ACCOUNT_SLUG`, default `univoice`) as **Administrator** so they can
  demo settings and AI configuration too. Existing members keep their current role,
  and existing passwords are never changed.
- After sign-in, visitors land on `/app/inbox`.
- Setting `GOOGLE_LOGIN_ENABLED=false` (the default) always pauses Google sign-in,
  even if OAuth credentials remain configured.
- Google OAuth routes are session-state protected and throttled; cancelled or
  failed consent returns to `/login` with a message.

## Requirements

- **PHP** 8.3 or newer (tested on PHP 8.4) with `ctype`, `curl`, `dom`, `fileinfo`,
  `filter`, `hash`, `mbstring`, `openssl`, `pcre`, `pdo`, `session`, `tokenizer`,
  `xml` and `zip`.
- **Database:** anything Laravel supports — **SQLite** is the default; **MySQL**,
  **MariaDB** and **PostgreSQL** work by changing `DB_*` in `.env` (with the matching
  PDO driver enabled).
- **Composer** 2.x.
- **Node.js** 22+ and **npm** (tested with Node 22.16 and npm 11.16).
- Upload limits of at least `12M` for `upload_max_filesize` and `post_max_size`
  (attachments up to 10 MB).
- Optional: Redis for cache/queues.

## Installation

1. Clone the repository:

    ```bash
    git clone https://github.com/sivuyilekoba/univoice.git
    cd univoice
    ```

2. Install PHP dependencies:

    ```bash
    composer install
    ```

3. Create your environment file and generate the application key:

    ```bash
    cp .env.example .env
    php artisan key:generate
    ```

    Windows PowerShell: `Copy-Item .env.example .env`.

4. Configure your database in `.env`.

    **SQLite (default):**

    ```powershell
    # Linux / macOS
    touch database/database.sqlite

    # Windows PowerShell
    New-Item database/database.sqlite -ItemType File -Force
    ```

    **MySQL/MariaDB or PostgreSQL:** create an empty database and user, then set
    `DB_CONNECTION` (`mysql` or `pgsql`) along with `DB_HOST`, `DB_PORT`,
    `DB_DATABASE`, `DB_USERNAME` and `DB_PASSWORD` in `.env`. No manual schema
    import is needed.

5. Migrate and seed the local workspace:

    ```bash
    php artisan migrate --seed
    ```

    The seeder creates the **Univoice** workspace, an administrator, an agent, a
    widget inbox, a team, 5 labels, 3 canned responses, 8 realistic contacts and 8
    conversations (open, pending, resolved and snoozed) with private notes. It is
    idempotent: re-running it skips the seed when the `univoice` workspace already
    exists.

    **Demo login details:**

    | Role          | Email                 | Password        |
    | ------------- | --------------------- | --------------- |
    | Administrator | `admin@univoice.test` | `Univoice@2026` |
    | Agent         | `agent@univoice.test` | `Univoice@2026` |

    Replace these demo credentials before production use.

6. Link public storage (uploaded attachments and widget files):

    ```bash
    php artisan storage:link
    ```

7. Install frontend dependencies and build assets:

    ```bash
    npm install
    npm run build
    ```

### Optional setup shortcut

`composer run setup` runs `composer install`, creates `.env` if needed, generates
the application key, migrates, installs npm packages and builds assets. It does
**not** seed data or create the storage link, so run:

```bash
php artisan db:seed
php artisan storage:link
```

## Running the app

```bash
composer run dev
```

This starts the Laravel server, queue listener and Vite dev server together. Or run
them separately:

```bash
php artisan serve
php artisan queue:listen --tries=1
npm run dev
```

Open `APP_URL` (default <http://localhost:8000>). Key pages:

- `/login` — agent/administrator sign in
- `/app/inbox` — agent inbox
- `/app/contacts` — contacts
- `/app/settings/ai` — AI configuration (administrators)
- `/app/settings/inboxes` — inbox and widget settings (administrators)
- `/widget/{token}` — public widget chat

## Deploying to EthioDeploy (Free plan)

The app is ready for [EthioDeploy](https://ethiodeploy.com/deploy/laravel): PHP
8.4 and nginx/PHP-FPM are detected from `composer.json`, `composer install --no-dev
--optimize-autoloader` runs automatically, Vite assets are built on Node 22 with
`npm run build`, and `storage:link`, `config:cache`, `route:cache` and `view:cache`
run on start. `bootstrap/app.php` trusts the platform proxy so HTTPS URLs and
cookies work behind TLS termination.

1. Push the repository to GitHub and create a project on EthioDeploy.
2. **Add the Postgres addon** (Free includes 512 MB). EthioDeploy injects the
   connection string as `DATABASE_URL` and passes it to Laravel as `DB_URL` with
   `DB_CONNECTION=pgsql`. Do **not** set `DB_CONNECTION=sqlite` in the dashboard.
3. Add these environment variables in the project settings:

    | Variable                | Value                                                        |
    | ----------------------- | ------------------------------------------------------------ |
    | `APP_ENV`               | `production`                                                 |
    | `APP_DEBUG`             | `false`                                                      |
    | `APP_URL`               | `https://<your-project>.ethiodeploy.app`                     |
    | `APP_KEY`               | leave unset on first deploy so EthioDeploy generates one     |
    | `SESSION_DRIVER`        | `database`                                                   |
    | `CACHE_STORE`           | `database`                                                   |
    | `QUEUE_CONNECTION`      | `sync` (Free has no background workers; the app has no jobs) |
    | `LOG_CHANNEL`           | `stderr`                                                     |
    | `SESSION_SECURE_COOKIE` | `true`                                                       |
    | `GOOGLE_LOGIN_ENABLED`  | `false` (keep Google demo sign-in paused)                    |

4. Set the **Start command** in Settings → Build so migrations and the idempotent
   demo seeder run before the platform start script:

    ```bash
    php artisan migrate --force && php artisan db:seed --force && ethiodeploy-start
    ```

    Leave the Install and Build commands blank — EthioDeploy's Laravel defaults are
    correct. The seeder only runs once; later deploys find the existing `univoice`
    workspace and skip it.

Notes for the Free plan:

- The app sleeps after 30 minutes of inactivity and wakes on the next request
  (first load can take a few seconds).
- There is no persistent disk: files uploaded to `storage/app` (attachments) are
  lost on redeploy. The seeded demo does not upload any files.
- Health checks use the `/up` endpoint; the demo database is tiny (~8 contacts and
  8 conversations).
- AI assist stays inert until an administrator saves an OpenRouter key in
  **Settings → AI**; Google demo sign-in stays paused unless explicitly enabled.

## Environment notes

- `APP_KEY` — required for encryption, sessions and signed data. Keep it secret.
- `APP_URL` — used in asset links, widget embed snippets and passkey origins.
- Database — SQLite needs no credentials; for MySQL/PostgreSQL use `DB_*`.
- `MAIL_*` — defaults to `log` locally; configure a real transport for production.
- AI provider (`config/services.php`):

    | Variable           | Default                               | Purpose                               |
    | ------------------ | ------------------------------------- | ------------------------------------- |
    | `OPENAI_BASE_URI`  | `https://openrouter.ai/api/v1`        | OpenAI-compatible base URL            |
    | `OPENAI_MODEL`     | `openrouter/free`                     | Fixed model used for summaries/drafts |
    | `OPENAI_TIMEOUT`   | `30`                                  | Request timeout in seconds            |
    | `OPENAI_CA_BUNDLE` | `storage/app/cacert.pem` when present | CA bundle for TLS verification        |

    The API key itself is saved through **Settings → AI** and encrypted in the
    workspace settings — never put it in `.env`. On Windows, if PHP's cURL has no CA
    trust store, place a CA bundle at `storage/app/cacert.pem` or set
    `OPENAI_CA_BUNDLE`.

- Google demo sign-in (`config/services.php`, paused by default):

    | Variable                   | Default                 | Purpose                                                          |
    | -------------------------- | ----------------------- | ---------------------------------------------------------------- |
    | `GOOGLE_LOGIN_ENABLED`     | `false`                 | Master switch for Google sign-in; must be `true` to show buttons |
    | `GOOGLE_CLIENT_ID`         | blank                   | Google OAuth client ID; blank also hides the buttons             |
    | `GOOGLE_CLIENT_SECRET`     | blank                   | Google OAuth client secret                                       |
    | `GOOGLE_REDIRECT_URI`      | `/auth/google/callback` | Resolved against `APP_URL`; set an absolute URL if needed        |
    | `GOOGLE_DEMO_ACCOUNT_SLUG` | `univoice`              | Seeded workspace Google visitors join as administrators          |

For production, set `APP_ENV=production`, `APP_DEBUG=false`, a unique `APP_KEY`,
real database/mail credentials and HTTPS `APP_URL`; build assets with
`npm run build` and run `php artisan migrate --force`.

## Testing and quality checks

```bash
php artisan test --compact      # full Pest suite (in-memory SQLite)
vendor/bin/pint --dirty --format agent
vendor/bin/phpstan analyse --memory-limit=1G
npx vue-tsc --noEmit
npx vp check
npm run build
```

After changing Laravel routes, regenerate Wayfinder helpers with
`php artisan wayfinder:generate --with-form`.

## Project structure

- `app/Http/Controllers/Agent` — inbox, messages, contacts, conversation actions,
  AI summary/draft endpoints.
- `app/Http/Controllers/Admin` — inboxes, members, teams, labels, canned responses
  and AI settings.
- `app/Http/Controllers/Widget` — public widget chat endpoints.
- `app/Models` — account-scoped Eloquent models.
- `app/Services` — conversation/message builders, contacts, widget presentation,
  attachments and AI services.
- `resources/js/pages` — Inertia Vue pages; `resources/js/components/desk` — inbox,
  thread, composer and contact UI.
- `public/widget.js` — standalone website widget loader.
- `tests/Feature` — Pest feature tests.
