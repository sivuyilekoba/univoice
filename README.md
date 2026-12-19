# Univoice Support Desk

Univoice is an account-scoped, single-workspace customer support desk built with
Laravel, Inertia v3, Vue 3 and Tailwind CSS v4. It combines an agent inbox,
contact management, admin settings and an embeddable website chat widget.

The application is a polling-based MVP (no websockets): agents use an Inertia
desk that refreshes dynamically, and visitors chat through a public website
widget with session persistence.

## Screenshots

### Agent inbox

![Agent inbox showing the conversation list, message thread and contact panel](public/univoice-display/inbox.png)

### Contacts

![Contacts list with search, pagination and contact details](public/univoice-display/contact-list.png)

### Widget setup

![Website widget setup and embed script in admin settings](public/univoice-display/widget-setup.png)

### AI configuration and support setup

![AI settings page showing the encrypted key status, model and connection test](public/univoice-display/AI-config.png)

![AI summaries and draft replies setup in the support desk](public/univoice-display/AI-support-setup.png)

## Functionality

### Agent inbox (`/app/inbox`)

- Three-pane desk: conversation list, message thread and optional contact panel
  (inline on extra-large screens, slide-over sheet on smaller screens).
- Conversation filters: assignment scope (`All`, `Mine`, `Unassigned`), status
  (`Open`, `Pending`, `Resolved`, `Snoozed`, `All statuses`) and sort order
  (newest/oldest), with stable per-scope and per-status counts.
- Unread badges based on per-agent read receipts; opening a thread and new
  incoming messages mark the conversation as seen.
- Message thread with incoming/outgoing/activity messages, private notes, date
  separators, attachments and jump-to-latest.
- Reply and private-note composer:
    - `Enter` sends, `Shift + Enter` inserts a new line and IME composition is
      respected.
    - Type `/short_code` to search canned responses; `Tab`/`Enter` inserts the
      highlighted response.
    - Up to 5 attachments per message (images, PDF, Office documents, text/CSV,
      ZIP), max 10 MB each.
- Conversation actions: status, assignee, team and labels; every change writes
  an activity message.
- Contact panel with contact details, previous visible conversations, internal
  notes and block/unblock.
- AI assist (when an administrator has configured a provider key):
    - **Summarize** the conversation from the thread header.
    - **Draft with AI** from the reply composer with an optional instruction,
      tone (friendly, professional or concise) and existing draft text; drafts
      are previewed and only inserted into the composer on **Use draft** — they
      are never sent automatically.
    - AI transcripts include customer-visible messages only; private notes and
      activity messages are excluded.
- Automatic ~4-second polling for new messages, unread counts and thread updates.

### Contacts (`/app/contacts`)

- Searchable and paginated contact list scoped to the current account.
- Create, edit and delete contacts with email, phone and external identifier.
- Add internal notes and view previous visible conversations.
- Block/unblock a contact. Blocking automatically resolves all non-resolved
  conversations (with activity records) and prevents the contact from starting
  widget sessions, polling messages or sending messages.

### Admin settings (`/app/settings/*`)

Only workspace administrators can open these pages:

- **Inboxes** – create/update inboxes, channel-type-aware settings, website
  widget appearance/behavior and the generated embed script.
- **Members** – view workspace members and change roles between agent and
  administrator.
- **Teams** – create, update and delete teams, with membership and auto-assign
  settings.
- **Labels** – manage conversation labels, colors and descriptions.
- **Canned responses** – manage short codes and reusable reply content.
- **AI** – save an encrypted OpenAI-compatible provider key (OpenRouter by
  default, using the fixed `openrouter/free` model). Saving runs a connection
  test automatically, and **Test connection** re-checks the saved key. Only the
  last four key characters are shown; the full key is never sent to the
  frontend.

### Website widget

- Standalone public chat at `/widget/{token}` and embeddable iframe at
  `/widget/{token}/embed`.
- Hand-written loader at `/widget.js` (no build step) that injects a chat bubble
  and lazily creates the iframe when opened.
- Optional pre-chat form (name/email, configurable in admin settings).
- Visitor sessions persist in `localStorage` per inbox; returning visitors resume
  their conversation, and resolved or snoozed conversations reopen when a new
  customer message arrives.
- Polls for new public messages; private notes, agent identities and internal
  fields are never returned to the widget.
- Responsive full-screen experience on mobile, Escape-to-close, focus handling
  and reduced-motion support.

### Workspace, security and accounts

- Multi-tenant data model scoped by `account_id` with an Eloquent global scope,
  request middleware and authorization policies.
- One seeded workspace; users must be members of the current account to access
  the desk. Administrators see all account conversations; agents see
  conversations in their inboxes and teams.
- Authentication via Laravel Fortify: login, registration, password reset,
  email verification, two-factor authentication and passkeys.
- Profile, appearance and security settings under `/settings/*`.

### Keyboard shortcuts

Open the in-app shortcut reference anytime with `?` or the keyboard button in
the header. Shortcuts are disabled while typing, composing with an IME, or when
another dialog/menu is open.

| Shortcut        | Action                                        |
| --------------- | --------------------------------------------- |
| `?`             | Open keyboard shortcuts                       |
| `J` / `K`       | Open the next / previous conversation         |
| `C`             | Focus the reply composer                      |
| `Enter`         | Send the reply (in the composer)              |
| `Shift + Enter` | Insert a new line (in the composer)           |
| `/`             | Search canned responses (in the composer)     |
| `↑` / `↓`       | Move through canned responses                 |
| `Tab` / `Enter` | Insert the highlighted canned response        |
| `Esc`           | Close dialogs, sheets, menus, and suggestions |

## Requirements

- **PHP** 8.3 or newer (tested on PHP 8.4) with the usual Laravel extensions:
  `ctype`, `curl`, `dom`, `fileinfo`, `filter`, `hash`, `mbstring`, `openssl`,
  `pcre`, `pdo`, `session`, `tokenizer`, `xml`, `zip`.
- For the default database: `pdo_sqlite` (SQLite 3). If you switch databases,
  enable `pdo_mysql` or `pdo_pgsql` instead.
- **Composer** 2.x.
- **Node.js** 22+ and **npm** (tested with Node 22.16 and npm 11.16).
- Ensure PHP upload limits allow attachments up to 10 MB
  (`upload_max_filesize` and `post_max_size` should be at least `12M`).
- Optional: Redis, MySQL/MariaDB or PostgreSQL if you do not use the SQLite
  defaults.

## Installation

1. Clone the repository and enter the project directory:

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

    On Windows PowerShell use `Copy-Item .env.example .env`.

4. Create the SQLite database file:

    ```bash
    # Linux / macOS
    touch database/database.sqlite
    ```

    ```powershell
    # Windows PowerShell
    New-Item database/database.sqlite -ItemType File -Force
    ```

5. Run migrations and seed the local demo workspace:

    ```bash
    php artisan migrate --seed
    ```

6. Link public storage so uploaded attachments and widget files can be served:

    ```bash
    php artisan storage:link
    ```

7. Install frontend dependencies and build assets:

    ```bash
    npm install
    npm run build
    ```

### Optional setup shortcut

`composer run setup` runs `composer install`, copies `.env.example` to `.env`
if needed, generates the application key, migrates the database, installs npm
packages and builds assets. It does **not** seed demo data or create the storage
link, so after using it run:

```bash
php artisan db:seed
php artisan storage:link
```

## Environment configuration

Copy `.env.example` to `.env` and adjust the values for your machine. Never
commit `.env`, real passwords, API keys, tokens or production credentials.

The repository includes `.env.example` as a safe, secret-free template. A
representative sample:

```dotenv
APP_NAME=Univoice
APP_ENV=local
APP_KEY=
APP_DEBUG=true
APP_URL=http://localhost:8000

APP_LOCALE=en
APP_FALLBACK_LOCALE=en
APP_FAKER_LOCALE=en_US

LOG_CHANNEL=stack
LOG_STACK=single
LOG_DEPRECATIONS_CHANNEL=null
LOG_LEVEL=debug

# Default database: SQLite at database/database.sqlite
DB_CONNECTION=sqlite
# DB_DATABASE=/absolute/path/to/database/database.sqlite

# Uncomment and set these to use MySQL or PostgreSQL instead of SQLite:
# DB_CONNECTION=mysql
# DB_HOST=127.0.0.1
# DB_PORT=3306
# DB_DATABASE=univoice
# DB_USERNAME=your_database_user
# DB_PASSWORD=

SESSION_DRIVER=database
SESSION_LIFETIME=120
SESSION_ENCRYPT=false
SESSION_PATH=/
SESSION_DOMAIN=null
SESSION_SECURE_COOKIE=false

BROADCAST_CONNECTION=log
FILESYSTEM_DISK=local
QUEUE_CONNECTION=database
CACHE_STORE=database

# Local development mail can be written to the log.
MAIL_MAILER=log
MAIL_FROM_ADDRESS="hello@example.com"
MAIL_FROM_NAME="${APP_NAME}"

# Optional: defaults to APP_KEY when omitted.
# PASSKEYS_USER_HANDLE_SECRET=

VITE_APP_NAME="${APP_NAME}"

# AI provider (OpenAI-compatible; OpenRouter free model by default).
OPENAI_BASE_URI=https://openrouter.ai/api/v1
OPENAI_MODEL=openrouter/free
OPENAI_TIMEOUT=30
# Optional CA bundle for TLS verification. When unset, storage/app/cacert.pem
# is used if present, otherwise Guzzle falls back to the system trust store.
# OPENAI_CA_BUNDLE=/absolute/path/to/cacert.pem
```

The AI API key itself is not stored in `.env`; administrators paste it on the
Settings → AI page and it is encrypted at rest in the workspace settings.
`OPENAI_BASE_URI`, `OPENAI_MODEL` and `OPENAI_TIMEOUT` are read from the
environment; `OPENAI_CA_BUNDLE` is only needed when PHP's cURL has no system CA
trust store (common on Windows PHP builds; the app will also use
`storage/app/cacert.pem` if you place a CA bundle there).

Key values:

- `APP_KEY` – generated by `php artisan key:generate`; required for encryption,
  sessions and signed data. Keep it secret.
- `APP_URL` – base URL used by asset links, widget embed snippets, mail and
  passkey origins. Use the HTTPS production URL in production.
- `DB_*` – SQLite is the default and needs no credentials. For MySQL/PostgreSQL,
  create the database and fill in the connection values.
- `SESSION_DRIVER`, `CACHE_STORE`, `QUEUE_CONNECTION` – default to `database`,
  whose tables are created by the migrations.
- `MAIL_*` – defaults to the `log` mailer for local development. Configure a
  real mail transport for production.
- For production also set `APP_ENV=production`, `APP_DEBUG=false`, a strong
  unique `APP_KEY`, and real database/mail credentials supplied through your
  environment or secret manager.

## Database setup

The default local database is SQLite at `database/database.sqlite`. The
`database` directory must be writable by the web server/PHP process.

Fresh setup:

```bash
php artisan migrate --seed
```

Rebuild the database from scratch (destructive – deletes existing data):

```bash
php artisan migrate:fresh --seed
```

The `DatabaseSeeder` creates:

- one workspace account named **Univoice**;
- a local administrator and a local agent (see
  `database/seeders/DatabaseSeeder.php` for the seed emails; the development
  password comes from `database/factories/UserFactory.php`);
- a website inbox with a widget channel, a team, three labels and two canned
  responses;
- sample contacts and conversations.

These credentials are for local demo use only. Change passwords and create real
users before using the application outside local development.

### Using MySQL or PostgreSQL

1. Create an empty database and a database user.
2. In `.env`, set `DB_CONNECTION` to `mysql` or `pgsql`, plus `DB_HOST`,
   `DB_PORT`, `DB_DATABASE`, `DB_USERNAME` and `DB_PASSWORD`.
3. Run `php artisan migrate --seed`.

No manual schema import is needed; all tables and indexes are managed by
migrations.

### Automated tests

Tests use an in-memory SQLite database configured in `phpunit.xml`, so no
separate test database setup is required.

## Running the application

### Development

The quickest option is:

```bash
composer run dev
```

This starts the Laravel development server, queue listener and Vite dev server
together. Use `Ctrl+C` to stop them.

Alternatively, run the processes in separate terminals:

```bash
php artisan serve
php artisan queue:listen --tries=1
npm run dev
```

Open `APP_URL` (default <http://localhost:8000>). Key URLs:

- `/` – landing page
- `/login` – agent/admin login
- `/dashboard` – post-login page; `/app` redirects to `/app/inbox`
- `/app/inbox` – agent desk
- `/app/contacts` – contacts
- `/app/settings/inboxes` – admin settings (administrators only)
- `/app/settings/ai` – admin AI settings and connection test
- `/widget/{token}` – public widget chat page
- `/widget/{token}/embed` – embeddable widget iframe

If a frontend change does not appear or you see
`Unable to locate file in Vite manifest`, run `npm run build` (or make sure
`npm run dev` is running). If port `8000` is already in use, run
`php artisan serve --port=8010` and update `APP_URL` if needed.

### Embedding the website widget

In the admin inbox settings, create or select a website inbox and copy its
generated embed script. It looks like this with your own token and color:

```html
<script
    src="http://localhost:8000/widget.js"
    data-token="YOUR_WIDGET_TOKEN"
    data-color="#2867e4"
    defer
></script>
```

Put the script on your website; the chat bubble appears at the bottom-right.
You can also share the direct chat URL `/widget/YOUR_WIDGET_TOKEN`.

### Production notes

- Build assets with `npm run build`.
- Run `php artisan migrate --force` during deployment.
- Ensure `php artisan storage:link` has been run and `storage/` and
  `bootstrap/cache/` are writable.
- Run a queue worker if queued work is added (`php artisan queue:work`).
- Cache configuration/routes/views as appropriate
  (`php artisan optimize`).
- Serve over HTTPS and set `APP_URL` to your public URL.
- `npm run build` changes the asset version; tabs open before a rebuild may
  receive a `409 Conflict` while polling and need one reload.

## Testing and quality gates

Run the full test suite:

```bash
php artisan test --compact
# or
composer test
```

Useful focused checks:

```bash
vendor/bin/pint --dirty --format agent
vendor/bin/phpstan analyse --memory-limit=1G
npx vue-tsc --noEmit
npx vp check
npm run build
```

If you add or change Laravel routes, regenerate Wayfinder route helpers for the
frontend:

```bash
php artisan wayfinder:generate --with-form
```

After verification, always use `--with-form`; omitting it removes generated
`.form()` helpers.

## Project structure

- `app/Http/Controllers/Agent` – inbox, messages, contacts, conversation
  actions and AI summary/draft endpoints.
- `app/Http/Controllers/Admin` – inbox, member, team, label, canned-response
  and AI settings.
- `app/Http/Controllers/Widget` – public chat, session and message endpoints.
- `app/Models` – account-scoped Eloquent models and global account scope.
- `app/Services` – conversation/message builders, ingestion, assignments,
  labels, contacts, widget session/message presentation, attachments and AI
  clients/settings/transcript helpers.
- `database/migrations` – schema, invariants and desk query indexes.
- `resources/js/pages` – Inertia Vue pages (`agent`, `widget`, `settings`,
  `auth`).
- `resources/js/components/desk` – inbox/thread/composer/contact UI components.
- `resources/js/layouts/DeskLayout.vue` – responsive desk shell with mobile
  navigation drawer and shortcuts dialog.
- `public/widget.js` – standalone website widget loader.
- `tests/Feature` – Pest feature tests covering tenancy, inbox, thread,
  contacts, admin settings and widget behavior.

## Browser support

Targets modern evergreen browsers (Baseline widely available). Layouts are
usable at 360px, 768px and 1280px widths, respect OS text scaling and
`prefers-reduced-motion`, and support light and dark themes.
