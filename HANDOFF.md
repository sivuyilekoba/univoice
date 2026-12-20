# HANDOFF

Single source of truth for this build. **Plan is locked** — change it only on an explicit
decision by the owner, and record that decision under Milestones. Never rewrite history:
append new milestone entries at the top of the log. Keep the file in the repo root.

---

# PLAN (locked)

## Product

Account-scoped, single-workspace support desk modelled on Chatwoot:
website widget -> inbox -> contact/contact_inbox (session) -> conversation -> messages.
Agents work in a three-pane inbox with statuses, assignment, labels, private notes,
canned responses and a contact panel.

Chatwoot rules that define behaviour:

1. Conversation status: `open | pending | resolved | snoozed`; incoming message on
   `resolved`/`snoozed` reopens it.
2. `waiting_since` / `first_reply_created_at` are derived: set on creation and customer
   messages, cleared by first human public reply and by resolution.
3. Private notes are `messages.private = true`; excluded from unread and first-reply logic.
4. `display_id` is per-account (UI/URLs); `uuid` is the public identifier.
5. `contact_inboxes.source_id` resolves the per-channel visitor session.

## Locked decisions

- **Tenancy:** `accounts` + `account_users` (roles agent/administrator), `account_id` on
  every tenant table, `BelongsToAccount` trait + global scope, `CurrentAccount`,
  `EnsureAccountMembership`. One seeded workspace. No switcher. No account id in agent URLs.
  **No spatie/laravel-multitenancy.** Isolation is covered by tests, not convention.
- **Tooling:** Laravel Boost MCP only (`database-schema`, `database-query`, `search-docs`,
  `get-absolute-url`, `browser-logs`, `tinker`, `list-routes`). Fallback: `php artisan`.
  No MCP server shipped with the app.
- **Frontend:** this starter's Inertia v3 pattern. Pages in `resources/js/pages`, layouts in
  `app.ts`, shared props in `HandleInertiaRequests`, Wayfinder for links/posts,
  `useForm`/`usePoll`/`useHttp`, existing `components/ui`. No vue-router, Pinia, axios or
  separate API-first SPA.
- **Styling:** Tailwind v4 + existing oklch tokens extended with a small semantic layer
  (`surface-1/2`, `border-weak`, bubble variants, runtime `--widget-color`).
- **Modern Web Guidance:** selective, styling-first; retrieve a guide only when building the
  matching surface. Applied: `css/size-aware-styling`, `ui-atoms/single-line-overflow`,
  `css/animate-to-intrinsic-sizes`, `ui-atoms/scroll-position-aware-elements`,
  `performance/defer-rendering-heavy-content`, `accessibility/respect-os-text-scale`,
  `forms/ime-safe-enter-submit`, `forms/required-field-feedback`,
  `forms/validate-input-after-interaction`.
  Deliberately skipped (covered by reka-ui/shadcn/Inertia): dialog, menu, tooltip, tabs,
  toasts, view transitions, navigation drawer. Browser policy: Baseline widely available;
  newly available only with the guide's documented fallback.
- **Realtime:** polling only. Agent: Inertia `usePoll` partial reloads (~4s). Widget:
  `useHttp` polling (~3-5s). No websockets.
- **Channel:** website live chat only (public page + iframe embed + `public/widget.js` +
  pre-chat form).
- **Dependencies:** none added in Phases 0-6. `php artisan storage:link` for attachments.

## Scope

**In:** 3-pane desk; list filters (Me/All/Unassigned, status, sort); thread with date
separators and bubble variants; composer (reply/private note, canned responses, attachments);
status/assignee/team/labels; activity messages; unread badges; contact panel with previous
conversations and notes; contacts CRUD/search/block; admin settings for inboxes, members,
teams, labels, canned responses; widget with pre-chat and session persistence; keyboard
shortcuts; responsive/mobile.

**Out:** other channels; reports; SLA; CSAT; campaigns; help center; Captain AI; automation
rules; macros; mentions; custom attributes; saved views; email/push notifications; workspace
switching; websockets.

## Data model

```
accounts(id, name, slug, support_email, settings)
users(existing) + display_name, availability, avatar_path
account_users(account_id, user_id, role, availability) unique

inboxes(account_id, name, channel_type, channel_id, greeting_*, enable_auto_assignment,
        timezone, settings json)
web_widget_channels(website_url, website_token, widget_color, welcome_*, reply_time,
                    pre_chat_form_enabled, pre_chat_form_options)

contacts(account_id, name, email, phone_number, identifier, last_activity_at, blocked)
contact_inboxes(contact_id, inbox_id, source_id) unique(inbox_id, source_id)

conversations(account_id, inbox_id, contact_id, contact_inbox_id, assignee_id, team_id,
              status, priority, uuid, display_id, last_activity_at, last_message_at,
              first_reply_created_at, waiting_since, snoozed_until, status_changed_at)
              unique(account_id, display_id)

messages(account_id, inbox_id, conversation_id, sender morph, message_type, content_type,
         private, content, content_attributes, status, source_id)
attachments(message_id, account_id, file_path, file_type, external_url, meta)

labels(account_id, title, color) + conversation_labels
teams(account_id, name, allow_auto_assign) + team_members
inbox_members | canned_responses | notes
conversation_reads(conversation_id, user_id, last_seen_at)
```

Documented divergences from Chatwoot: pivot labels instead of taggable +
`cached_label_list`; per-agent `conversation_reads` instead of shared `agent_last_seen_at`.
`display_id` assigned in a transaction with `lockForUpdate()`.

## Routes

```
/app/inbox/{conversation?}        Agent\InboxController@show
/app/conversations/{c}/messages   Agent\MessageController@store
/app/conversations/{c}/status     Agent\ConversationStatusController@update
/app/conversations/{c}/assignee   Agent\ConversationAssignmentController@update
/app/conversations/{c}/labels     Agent\ConversationLabelController@update
/app/conversations/{c}/seen       Agent\ConversationReadController@update
/app/contacts[/{contact}]         Agent\ContactController
/app/settings/{inboxes,teams,labels,canned-responses}   Admin\*

/widget/{token}[/embed]           Widget\ChatController
POST /widget/{token}/session      Widget\SessionController@store
GET  /widget/{token}/messages     Widget\MessageController@index
POST /widget/{token}/messages     Widget\MessageController@store
public/widget.js                  hand-written loader (no build step)
```

## Phases

| #   | Phase                               | Deliverables                                                                                                                                                                         | Done when                                                                                  |
| --- | ----------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------ | ------------------------------------------------------------------------------------------ |
| 0   | Ground truth (~0.5d)                | Copy HANDOFF.md into repo; browser policy in AGENTS.md; verify Boost; factories/seeders; runnable shell                                                                              | `php artisan test` green, desk route renders, seeded conversation visible                  |
| 1   | Schema, tenancy, invariants (~1.5d) | migrations, models, enums, factories, trait/scope/middleware, policies, ConversationBuilder, MessageBuilder, assignment + label services, `Channel` contract, InboundMessageIngestor | isolation, status transition, first reply, private note, display_id tests pass             |
| 2   | Agent shell + list (~1.5d)          | DeskLayout, ConversationList/ListItem/Filters, unread badges, skeleton/empty states, polling                                                                                         | list props/filters/pagination, unread math, visibility policy tests pass                   |
| 3   | Thread + composer + actions (~2d)   | header, MessageList/MessageBubble/date separators, IME-safe composer, jump-to-latest, status/assignee/label/canned actions, activity messages                                        | reply stamps first reply; note excluded from unread; activity written; 403 for non-members |
| 4   | Website widget (~2d)                | widget/Chat + WidgetLayout, pre-chat form, session/contact resolution, message endpoints, public/widget.js bubble + iframe                                                           | token scoping, session resume, reopen-on-message, no cross-token leakage                   |
| 5   | Contacts, settings, canned (~1.5d)  | contact panel (info, previous conversations, notes), contacts CRUD/search/block, admin settings incl. channel-type-aware inbox shell                                                 | contact scoping, block auto-resolves, admin-only settings, short-code lookup               |
| 6   | Hardening + release (~1d)           | shortcuts dialog, mobile drawer, focus/aria-live, indexes, eager-loads, perf pass, full gates                                                                                        | pint, phpstan, vue-tsc, `vp check`, full suite green                                       |

Total ~9.5-10 days of focused work.

## Planned expansion (post-MVP, schema unchanged)

The channel is the polymorphic seam: `inboxes.channel_type/channel_id`, one `Channel`
contract (`displayName()`, `type`, `send(Message)`), one `InboundMessageIngestor` shared by
widget endpoints and future webhook controllers. Nothing in shared code is named after the
widget.

| Phase                              | Scope                                                                                                                                                  | Effort    |
| ---------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------ | --------- |
| 7 - Email                          | inbound parse (IMAP or provider webhook), threading via In-Reply-To/References + source_id, outbound mailer, attachments, auto-responder, queue worker | 2-3d      |
| 8 - WhatsApp Cloud API             | Meta app + webhook verify, phone_number_id -> inbox, template messages, 24h service window, delivery webhooks, media download                          | 3-4d      |
| 9 - Facebook Messenger / Instagram | page token + webhook subscription, PSID identity, 24h window + message tags                                                                            | ~3d       |
| Cross-cutting                      | outbound `webhooks` table, encrypted provider credentials, per-inbox rate limiting, delivery-status UI                                                 | folded in |

Cheap affordances added during MVP: `Channel` interface (single implementation),
`InboundMessageIngestor`, nullable `unique(inbox_id, source_id)` on messages, E.164 phone
validation, channel-type-aware inbox settings screen.

## Quality gates

Per phase: targeted Pest tests -> `vendor/bin/pint --dirty --format agent` ->
`phpstan analyse` -> `vue-tsc --noEmit` -> `vp check`.
Tenancy isolation suite is a release gate. Regenerate Wayfinder after any route change.
`npm run build` if the Vite manifest is stale.

## Risks

cross-account leakage (tests + middleware) | SQLite write contention (short transactions,
indexes, Postgres swap available) | polling load (partial reloads, pause when hidden) |
third-party cookies in iframe (localStorage token) | widget color contrast (compute
foreground) | scope creep (scope table is the contract).

---

# MILESTONES (newest first, append-only)

Template:

```
### <date> - Phase <n>: <name>
Status: complete | partial | blocked
Changed: <files/paths>
Failed: <exact error + what was tried, or "none">
Next: <one concrete action + acceptance criterion>
```

### 2026-12-20 - Feature: pause Google demo sign-in

Status: complete (paused by owner decision ahead of the deployment demo)
Changed: Added a master switch `services.google.enabled` read from `GOOGLE_LOGIN_ENABLED` (default `false`) in `config/services.php`. `App\Services\Auth\GoogleDemoLogin::configured()` now requires the enabled flag **and** both `GOOGLE_CLIENT_ID` and `GOOGLE_CLIENT_SECRET`; while paused, `FortifyServiceProvider` passes `canLoginWithGoogle: false` (so the buttons are hidden on `/login` and `/register`) and both OAuth routes `GET /auth/google/redirect` (`auth.google.redirect`) and `GET /auth/google/callback` (`auth.google.callback`) return 404. No Socialite controller/service/UI code was removed; `.env.example` and README document the paused state and re-enable steps. `tests/Feature/Auth/GoogleAuthenticationTest.php` now resets `services.google.enabled` in `beforeEach`, sets it `true` in `enableGoogleDemoLogin()`, and adds `google sign in stays hidden while paused even when credentials exist` (login/register props false and both routes 404 even with credentials present).
Failed: none - full suite green (200 tests / 1379 assertions) including the new paused-state test.
Next: None - Google sign-in stays paused for the EthioDeploy demo. To re-enable later: set `GOOGLE_LOGIN_ENABLED=true` plus `GOOGLE_CLIENT_ID`/`GOOGLE_CLIENT_SECRET`, register `{APP_URL}/auth/google/callback` in Google Cloud, and clear config; leave `GOOGLE_LOGIN_ENABLED=false` in deployment env.

### 2026-12-20 - Deployment prep + realistic demo seeder (EthioDeploy Free / Postgres)

Status: complete (owner requested deployment readiness)
Changed: `bootstrap/app.php` now calls `$middleware->trustProxies(at: '*')` so HTTPS URLs and secure cookies work behind EthioDeploy's TLS proxy. Replaced the `.well-known/passkey-endpoints` closure route in `routes/settings.php` with invokable `App\Http\Controllers\Settings\PasskeyEndpointsController` so `php artisan route:cache` (run by EthioDeploy on start) succeeds; verified `route:cache`, `config:cache` and `view:cache` locally then cleared them. Added a commented production/EthioDeploy block to `.env.example` (`APP_ENV=production`, `APP_DEBUG=false`, `APP_URL`, `DB_CONNECTION=pgsql`, `DB_URL` injected by the Postgres addon, `SESSION_DRIVER=database`, `CACHE_STORE=database`, `QUEUE_CONNECTION=sync`, `LOG_CHANNEL=stderr`, `SESSION_SECURE_COOKIE=true`). Rewrote `database/seeders/DatabaseSeeder.php` for realistic, small-footprint demo data: idempotent guard (returns when the `univoice` workspace exists) wrapped in a transaction; 2 users (`admin@univoice.test` Amina Yusuf administrator, `agent@univoice.test` Daniel Mwangi agent, both password `Univoice@2026`, verified, online); 1 `Website` web-widget inbox; 1 `Support` team; 5 labels (billing, bug, feature-request, onboarding, refund); 3 canned responses (greeting, refund, invoice); 8 contacts with realistic names/emails/phones; 8 conversations across all statuses (3 open, 2 pending, 2 resolved, 1 snoozed) with assignees, priorities, labels, teams, timestamps spread over ~4 days and 27 messages (including 3 agent private notes and 3 contact notes). No `conversation_reads` rows, so unread badges show naturally for the demo. The seeder avoids factories and `fake()` entirely (direct model creation) because `fakerphp/faker` is dev-only and EthioDeploy installs with `--no-dev`; verified `php artisan migrate --force`, `db:seed --force` twice and the idempotent skip in production mode against a temporary SQLite database. Added `tests/Feature/DemoSeederTest.php` (seeds twice to prove idempotency; asserts 1 workspace, 2 users, 8 contacts, 8 conversations with 3/2/2/1 status split, admin/agent roles, login with both demo credentials and `/app/inbox` renders). README documents demo login table, the EthioDeploy free-plan steps (Postgres addon, env vars, Start command `php artisan migrate --force && php artisan db:seed --force && ethiodeploy-start`, sleep/30 min, no persistent disk so uploads are lost on redeploy, `/up` health check) and the paused Google section. No schema or Postgres compatibility changes were needed (`config/database.php` already reads `DB_URL` and `DB_SSLMODE`; migrations are standard Laravel/Postgres-safe).
Failed: none - all gates green: pint, PHPStan, `route:cache`/`config:cache`/`view:cache` (then cleared), `vue-tsc --noEmit`, `npm run check`, `npm run build`, full suite (200 tests / 1379 assertions) including `DemoSeederTest` and the paused Google auth tests.
Next: Deploy to EthioDeploy: add the Postgres addon, set the production env vars (leave `GOOGLE_LOGIN_ENABLED=false`), set the Start command above, then verify `/up`, login as admin and agent with the demo credentials, and inspect the 8 seeded conversations.

### 2026-12-19 - Feature: Google demo sign-in with Laravel Socialite

Status: complete (owner-approved addition + dependency)
Changed: Added `laravel/socialite` `^5.33` and `services.google` config (`GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET`, `GOOGLE_REDIRECT_URI` defaulting to `/auth/google/callback` resolved against `APP_URL`, `GOOGLE_DEMO_ACCOUNT_SLUG` default `univoice`), documented in `.env.example` and README. New `App\Services\Auth\GoogleDemoLogin` resolves the seeded demo workspace and, in a transaction, finds or creates the user by lowercased email (verified, random hashed password, offline availability; existing users keep name/password) and attaches them as Administrator via `Account::addMember()` while preserving an existing member role; rejects missing emails. New `Auth\GoogleAuthController` with guest + `throttle:10,1` routes `GET /auth/google/redirect` (`auth.google.redirect`) and `GET /auth/google/callback` (`auth.google.callback`) in `routes/web.php`; both abort 404 unless client id and secret are configured, provider/cancel errors report and redirect to `login` with a status message, missing workspace or email redirects with a status message, success logs in with remember, regenerates the session, sets `account_id` and redirects with `intended(route('inbox'))`. `FortifyServiceProvider` passes `canLoginWithGoogle` to Login/Register Inertia pages. New plain-anchor `GoogleAuthButton` component (Wayfinder `auth/google` `redirect.url()` helper, inline Google G SVG) shown on `auth/Login` and `auth/Register` behind an "or" separator. Tests: new `tests/Feature/Auth/GoogleAuthenticationTest.php` (11 tests, 86 assertions) covering disabled/config props, 404 gating, guest redirects, provider redirect, provisioning + administrator role + verification + session/account_id/inbox redirect, existing-user password preservation, existing agent role preservation, missing email, provider failure and missing workspace.
Failed: PHPStan initially flagged the Socialite redirect return type (Symfony vs Illuminate `RedirectResponse`) and assigning `now()` (CarbonImmutable) to the Carbon-typed `email_verified_at`; fixed with a Symfony redirect return type and `Carbon::now()`. `vp check` formatting issues fixed with `npm run check:fix`. All gates green (pint, PHPStan, `vue-tsc --noEmit`, `npm run check`, `npm run build`; full suite 198 tests / 1334 assertions). Visually verified Login/Register at desktop and 360px with dummy credentials: the buttons render with the Google mark and `/auth/google/redirect` returns a 302 to Google with `client_id`, `redirect_uri`, `openid profile email` scope and state.
Next: None - awaits owner review. Real Google consent requires owner-supplied OAuth client credentials and redirect URI `{APP_URL}/auth/google/callback`; clearing `GOOGLE_CLIENT_ID`/`GOOGLE_CLIENT_SECRET` hides the buttons and returns OAuth routes to 404.

### 2026-12-19 - Design pass: Chatwoot-style welcome page

Status: complete (owner-approved landing redesign; palette unchanged)
Changed: Rebuilt `resources/js/pages/Welcome.vue` as a Chatwoot-style landing page using only the existing Cobalt Signal tokens (no palette changes; light/dark both supported; `ThemeToggle` kept). Sticky blurred header with anchor nav (AI, Channels, Features) and auth-aware CTAs; centered hero ("The modern customer support tool for your business") with badge, primary/secondary actions and meta row; accessible tabbed product showcase (roving tabindex, arrow/Home/End keys, `role="tab"`/`tabpanel`) using `public/univoice-display/{inbox,contact-list,AI-config,widget-setup}.png`; stats strip; AI section with numbered 01-04 list and `AI-support-setup.png`; channels grid (Website widget live; Email/WhatsApp/Messenger coming soon); 6-card core features grid; refreshed footer. Reused existing `Button`, `Badge`, `ThemeToggle`, `AppLogoIcon` and `ChannelBrandIcon`. Modern Web Guidance applied via progressive enhancement: tab-panel entrance animation and scroll-driven `animation-timeline: view()` reveals are gated behind `@supports` and `prefers-reduced-motion: no-preference`, so unsupported browsers and reduced-motion users get static content. Checked at 360/768/1280 widths with no horizontal overflow.
Failed: none - `vue-tsc --noEmit`, `npm run build`, and manual light/dark checks at mobile and desktop widths pass. Styling/copy-only change; no new tests added.
Next: None - awaits owner review; copy and the stats/channels/features arrays are plain data at the top of `Welcome.vue` if wording needs tweaking.

### 2026-12-19 - Docs: README slimmed and repositioned as a CRM

Status: complete
Changed: Rewrote `README.md` as a concise CRM-focused guide (no longer "support desk"), featuring a highlighted AI assist section (Settings -> AI encrypted key + connection test, Summarize, Draft with AI preview/Use draft, public-thread privacy, rate limits, provider defaults). Kept the five screenshots from `public/univoice-display/` with short captions, condensed the feature list, retained PHP/Node requirements and the full installation and run steps, and documented that any Laravel-supported database works (SQLite default; MySQL/MariaDB/PostgreSQL) alongside the AI environment variables and Windows CA bundle note.
Failed: none - docs only, no code or test changes.
Next: None.

### 2026-12-19 - Feature: AI connection test and TLS trust fix

Status: complete (follow-up to the completed AI feature)
Changed: `AiAssistant::testConnection()` performs a minimal 64-token chat round-trip using the saved key (or the just-submitted key) and maps failures through the existing sanitized `AiException` messages. Saving a key on Settings -> AI now runs the test automatically and flashes the result (`session('aiTest')` -> `testResult` prop), and a new `POST /app/settings/ai/test` endpoint (`settings.ai.test`, admin-only, `throttle:ai`; `AiSettingsController@test`) backs a "Test connection" button that re-tests the stored key without saving. Settings -> AI (`Ai.vue`) shows a success/failure banner with icon, loading states, and clears manual results on save/remove; `AdminAiSettings` type updated. Root cause of the local AI errors was `TransporterException` / `cURL error 60` (PHP cURL had no CA trust store on Windows); `services.openai.ca_bundle` now defaults to `storage/app/cacert.pem` (overridable via `OPENAI_CA_BUNDLE`, documented in `.env.example`) and `OpenAiClientFactory` passes it to Guzzle's `verify` option when the file exists — TLS verification stays enabled. Downloaded the CA bundle to `storage/app/cacert.pem` locally and verified a real round-trip against `openrouter/free` succeeds. Tests: extended `Admin/AiSettingsTest` (auto-test flash success/failure, `settings.ai.test` success/sanitized error/not configured/agent forbidden) and `Admin/SettingsAccessTest`.
Failed: none - `pint --dirty`, PHPStan, `vue-tsc --noEmit`, `vp check`, `npm run build` and the full suite (187 tests, 1248 assertions) pass.
Next: None - awaits owner review; open settings tabs need one reload after the rebuild.

### 2026-12-19 - Feature: AI connection test and TLS trust fix (in progress)

Status: in progress (follow-up to the completed AI feature)
Changed: Plan only. Saving an AI key will automatically run a minimal provider round-trip and report success/failure on Settings -> AI; a "Test connection" action will re-test the stored key without saving. Local provider calls currently fail with `TransporterException` / `cURL error 60` because PHP's cURL has no CA bundle configured on Windows; add an optional `services.openai.ca_bundle` (env `OPENAI_CA_BUNDLE`, default `storage/app/cacert.pem` when present) and use it for Guzzle TLS verification rather than disabling verification.
Failed: none (not yet built).
Next: Implement service/controller/routes/UI/tests, download the local CA bundle, run gates and append the completion milestone.

### 2026-12-19 - Feature: AI summaries and draft replies

Status: complete (owner-approved addition to the locked MVP)
Changed: Added `openai-php/client` `^0.22.0` (owner-approved dependency) configured in `config/services.php` (`services.openai`: base URI `https://openrouter.ai/api/v1`, model `openrouter/free`, timeout 30s; `OPENAI_BASE_URI`/`OPENAI_MODEL`/`OPENAI_TIMEOUT` overridable via env, documented in `.env.example`). `App\Services\Ai\AiSettings` stores the workspace API key encrypted with `Crypt` inside `accounts.settings.ai` (no migration, other settings preserved), exposes only a last-4 hint, and safely treats unreadable ciphertext as unconfigured; `OpenAiClientFactory` builds the OpenRouter-compatible client; `AiAssistant` builds public-only transcripts (private notes, activity and template messages excluded, newest 50 messages bounded per-message and in total) and calls chat completions, mapping failures to sanitized `AiException` messages (422/502) while logging only account/conversation IDs and exception class. Admin page Settings -> AI (`GET|PATCH|DELETE /app/settings/ai` via `Admin\AiSettingsController`, `UpdateAiSettingsRequest`, `account.admin`) has status, masked key, fixed model, save/replace and remove-key confirm; `AdminSettingsShell` links it. Agent endpoints `POST /app/conversations/{conversation}/ai/summary` and `/reply` (`Agent\AiController`, `DraftAiReplyRequest`, `ConversationPolicy`, `throttle:ai` per-user 20/min in `AppServiceProvider`) return JSON; `InboxController@show` shares `aiConfigured`. Desk UI: "Summarize" in `ConversationHeader` opens `ConversationAiSummaryDialog`; "Draft with AI" in `MessageComposer` reply mode opens `ConversationAiDraftDialog` (optional instruction, tone friendly/professional/concise, current composer text as starting draft) with preview and "Use draft" insertion only (never auto-sends), using Inertia `useHttp`, Wayfinder routes and a small `resources/js/lib/ai.ts` helper. Tests: `Admin/AiSettingsTest`, `Agent/ConversationAiTest` (fake `ClientFake`, transcript privacy, validation, auth/tenant isolation, provider error sanitization, throttling, `aiConfigured` prop), `Agent/AiClientTest` (captures the PSR-18 request to assert endpoint, bearer key and model) and extended `Admin/SettingsAccessTest`.
Failed: none - `pint --dirty`, PHPStan, `vue-tsc --noEmit`, `vp check`, `npm run build` and the full suite (181 tests, 1217 assertions) pass.
Next: None - awaits owner review; open polling tabs need one reload after the rebuild (asset version changed).

### 2026-12-19 - Feature: AI summaries and draft replies (approved, in progress)

Status: in progress (owner-approved addition to the locked MVP)
Changed: plan only, no app files changed yet. Owner approved AI assist: `openai-php/client` (new dependency) calling a fixed free model via OpenRouter (`openrouter/free`, base URI `https://openrouter.ai/api/v1`; base URI/model overridable via env). Admins paste an API key in a new Settings -> AI page (`GET|PATCH|DELETE /app/settings/ai`, `account.admin`); the key is encrypted at rest inside the existing `accounts.settings` JSON (no migration), never sent to the frontend, and only a masked hint is shown. Agents get thread summaries (`POST /app/conversations/{conversation}/ai/summary`) and reply drafting (`POST /app/conversations/{conversation}/ai/reply`), both tenant-scoped and authorized through `ConversationPolicy`. Transcripts include public messages only - private notes are excluded. Summary opens in a dialog from the conversation header; "Draft with AI" in the reply composer previews a draft and only fills the composer on explicit "Use draft" (never auto-sends). Frontend uses Inertia v3 `useHttp` and existing `components/ui`.
Failed: none (not yet built).
Next: Implement backend, Settings -> AI page, desk UI and tests; run full gates and append the completion milestone.

### 2026-12-19 - Feature: add agents from workspace settings

Status: complete (owner-approved addition)
Changed: `POST /app/settings/members` (`settings.members.store`, admin-only) backed by `StoreMemberRequest` (validated name/email/unique/confirmed password/role) and `MemberController@store` creates a verified user and attaches them to the current account via `Account::addMember` inside a transaction. Settings -> Members (`Members.vue`) now has an "Add agent" dialog with name, email, password + confirmation (using `PasswordInput` and the configured `passwordRules`), and role selector; password is hashed by the User cast. Tests: create agent, create administrator, validation failures, and agents forbidden from storing members.
Failed: none - `pint --dirty`, PHPStan, `vue-tsc --noEmit`, `vp check`, `npm run build` and full suite (157 tests, 1034 assertions) pass.
Next: None.

### 2026-12-19 - Design pass: Cobalt Signal palette and theme toggle

Status: complete (plan unchanged; palette/toggle milestone approved by owner)
Changed: `resources/css/app.css` replaced the "Tidal Ink" palette with the approved "Cobalt Signal" system - cool porcelain neutrals, deep ink type, cobalt brand primary `oklch(0.55 0.2 262)` (dark `oklch(0.72 0.15 262)`), deep-ink sidebar in light mode, semantic status tokens (`--status-open/pending/resolved/snoozed`, success/warning/info) and `--overlay`; `:root`/`.dark` declare `color-scheme`, `meta[name=color-scheme]` is mapped onto `color-scheme`, and canvas/controls follow the active scheme. `app.blade.php` pre-paint script and canvas styles use the new tokens with matching `meta[name=theme-color]`. `useAppearance` now shares module state, syncs across tabs via `storage`, follows system changes only in system mode, updates meta tags, ignores site storage in embedded widget frames (`?theme=` + `postMessage`), and adds `toggleAppearance()`; new `ThemeToggle` in desk/settings/auth/welcome chrome, restyled three-state `AppearanceTabs` and settings Appearance page. Swept hardcoded Tailwind palette colors across desk, auth, profile, settings, dialogs/sheets (overlays now `bg-overlay`), destructive buttons/badges (`text-destructive-foreground`), form focus states and status dots (`bg-status-*`). Widget uses a `widget-accent` class with `contrast-color(var(--widget-color))` and static white fallback, default brand hex `#2867E4` across widget loader, controllers, factories, migration, settings defaults and README. Desk `usePoll` now passes `background: 'pause'`.
Failed: none - `vue-tsc --noEmit`, `vp check` (after `vp check --fix`), `npm run build`, `pint --dirty`, PHPStan and the full suite (154 tests, 1021 assertions) pass.
Next: None - awaits owner review; open polling tabs need one reload after the rebuild (asset version changed).

### 2026-12-17 - Phase 6: hardening and release

Status: complete
Changed: keyboard shortcuts dialog (`desk/ShortcutsDialog`) wired through `DeskLayout` (header button, drawer item, global `?`), plus `j`/`k` conversation navigation and `c` composer focus in `agent/Inbox` guarded against editable targets, IME composition and open overlays; focus moves to the thread/list on selection and close with a polite `role="status"` announcement; composer focus is exposed through `ConversationThread`/`MessageComposer`; responsive workspace navigation drawer (`Sheet`) with desktop nav and skip link preserved; reduced-motion CSS in `app.css`; contacts result summary is a live status region. Performance: migration `2026_12_17_120415_add_desk_performance_indexes` adds composite indexes for inbox/team visibility, contact inbox lookup, contact/conversation activity, unread messages, attachments, notes, labels and blocked counts; `InboxController` wraps `thread`, `activeContact`, `members`, `teams`, `labels` and `cannedResponses` in lazy props and eager-loads active conversation relations, so partial reloads skip unrequested queries; desk polling requests only `conversations`, `counts`, `thread` and `activeContact`; `WidgetSession` eager-loads contact/inbox and sets relations on started sessions. Tests: `tests/Feature/DeskPerformanceTest.php` (composite index presence, flat desk query count as the list grows, partial reload skips unrequested props). Full suite green (154 tests, 1021 assertions); gates green (`pint --dirty`, PHPStan, `vue-tsc --noEmit`, `vp check`, `npm run build`).
Failed: `vp check` reported formatting in `ShortcutsDialog.vue` and `Inbox.vue` - fixed with `vp check --fix`; the partial-reload query assertion first banned `messages`, but list previews eager-load `lastMessage`, so the assertion now targets only the skipped static props (`teams`, `canned_responses`, `notes`).
Next: None - Phase 6 closes the locked MVP; post-MVP expansion (Phase 7+) awaits owner decision. Open polling tabs need one reload after the rebuild (asset version changed).

### 2026-12-16 - Phase 5: contacts, settings and canned responses

Status: complete
Changed: contact panel (`ContactPanel`) in an xl inline aside and mobile Sheet on the desk,
with contact info, previous conversations and notes; contacts page (`agent/Contacts`, layouts
via `DeskLayout` top nav) with search/pagination, CRUD, block/unblock and notes; admin settings
shell and pages for inboxes (channel-type-aware website widget fields + embed script), members,
teams, labels and canned responses; `/app/settings/members` added for role management;
`EnsureAccountAdministrator` (`account.admin`) guards settings, with middleware priority so
account scoping runs before route bindings; blocked contacts are rejected on widget start,
polling and message send, and blocking auto-resolves all non-resolved conversations with
activity messages; composer `/short_code` typeahead (`matchShortCodeToken`) expands canned
responses at the caret with keyboard navigation and accessible listbox. Tests:
`tests/Feature/Agent/{ContactTest,ContactBlockTest}.php` and
`tests/Feature/Admin/{SettingsAccessTest,InboxSettingsTest,TeamSettingsTest,LabelSettingsTest,CannedResponseSettingsTest,MemberSettingsTest}.php`.
Failed: `Contact::isBlocked()` returned null on freshly created models (DB default not
hydrated) - fixed with a null fallback; PHPStan flagged untyped Contact timestamps and
WebWidget `pre_chat_form_options` - fixed with model property annotations. All gates green
(pint, PHPStan, vue-tsc, `vp check`, `npm run build`; 151 tests, 995 assertions).
Next: Phase 6 - hardening and release: shortcuts dialog, mobile drawer, focus/aria-live,
indexes/eager-loads/perf pass, full gates; suite is green (151 tests now).

### 2026-12-12 - Phase 4: website widget

Status: complete
Changed: public routes (`widget.chat|embed|session|messages.index|messages.store`) with
`Widget\ChatController`, `Widget\SessionController`, `Widget\MessageController`; `WidgetSession`
resolves the inbox by `website_token` and keys the visitor's `contact_inboxes.source_id` per
inbox in the session (email reuse, anonymous sessions when the pre-chat form is off);
`WidgetMessagePresenter` returns only public messages so notes and activity never reach the
visitor; `widget/Chat` page + `WidgetLayout` (pre-chat form, reply/note-free composer, 4s
`useHttp` polling); hand-written `public/widget.js` (lazy iframe, Escape, reduced-motion,
full-screen on mobile); `storage:link` run for widget-visible attachments. Tests:
`tests/Feature/Widget/WidgetChatTest.php` (token scoping, session resume, reopen-on-message,
anonymous start, private-note hiding, cross-token isolation).
Failed: Inertia reuses the page component when the session redirect lands on the same page, so
the locally copied message list and the polling timer never started and the chat looked empty
after the pre-chat submit - fixed by watching `messages`/`visitor` props. `wayfinder:generate`
without `--with-form` again deleted every `.form()` helper; regenerate with the flag (and the
build plugin does it). The dev server moved to another port and left `public/hot` pointing at a
dead URL, which stalled page loads; rebuilt assets and removed the hot file.
Next: Phase 5 - contact panel, contacts CRUD/search/block, admin settings for inboxes, members,
teams, labels and canned responses. Accept: contact scoping, block auto-resolves, admin-only
settings, short-code lookup; suite green (97 tests now).

### 2026-12-12 - Phase 3: thread, composer and actions

Status: complete (commit `ab23452`)
Changed: `InboxController` now resolves and authorises the URL conversation and ships `thread`
(last 100 messages with senders and attachments), `members`, `teams`, `labels`,
`cannedResponses`; `ConversationStatus/Assignment/Label/Read/MessageController` + form requests;
`AttachmentStore` + `AttachmentFileType::fromMimeType()` (public disk, 5 files, 10 MB, meta
name/size/mime); `ConversationThread`, `ConversationHeader` (status/assignee/team/label menus),
`MessageList` (day separators, jump-to-latest, `role=log`), `MessageBubble`, `MessageComposer`
(IME-safe Enter, reply/note, canned responses, attachments); desk polling now includes the
thread and posts `seen` on open and on new inbound messages; widget-style anonymous contacts
fall back to "Visitor". Tests: `tests/Feature/Agent/Conversation*Test.php`.
Failed: PHPStan level 7 flagged enum casts, `Attachment`/`Message` collection generics and the
belongsToMany `$pivot`; fixed with model property annotations and by reading members through
`AccountUser`. A message-only POST is rejected unless an attachment is present.
Next: Phase 4 - website widget. Accept: token scoping, session resume, reopen-on-message, no
cross-token leakage; suite green.

### 2026-12-12 - Design pass: Univoice theme

Status: complete (plan unchanged)
Changed: `resources/css/app.css` now holds the "Tidal Ink" palette - primary deep teal
`oklch(0.415 0.072 210)`, warm paper canvas `oklch(0.984 0.005 95)`, seafoam accent, dark-teal
sidebar - plus a full dark scheme, the semantic layer (`surface-1/2`, `border-weak`, bubble and
widget tokens), Manrope as `--font-sans` and radius 0.75rem. `vite.config.ts` fetches Manrope;
`app.blade.php` declares `color-scheme` and the matching canvas colours. New equalizer
`AppLogoIcon`; split-panel `layouts/auth/AuthSimpleLayout`; `Login.vue` drops the passkey block;
`AppSidebar` navigates Inbox/Settings and no longer links the starter repo; the desk list uses
`surface-1`, `border-weak` and an inset primary bar for the active row; `Welcome.vue` is a branded
landing page; `ConversationFilters` hides count chips below `sm` so labels do not truncate.
Failed: `Inbox.vue` and `Welcome.vue` had fragment roots (`<Head>` + `<div>`), which triggered
"Extraneous non-props attributes" warnings - `<Head>` now lives inside the single root element.
`wayfinder:generate` without `--with-form` deleted every `.form()` helper (15 `vue-tsc` errors).
`npm run build` changes the asset version, so open polling tabs get `409 Conflict` until reloaded.
Next: Phase 3 - thread, composer and conversation actions, styled with the new tokens. Accept:
reply stamps first reply, note excluded from unread, activity written, 403 for non-members;
`php artisan test --compact` green (64 tests) as it is now.

### 2026-12-12 - Phase 2: agent shell + list

Status: complete
Changed: account-scoped `/app/inbox` route and controller; conversation visibility and unread-count
scopes; filtered/paginated `ConversationListQuery`; desk layout, list, filters, polling and TS types;
feature coverage in `tests/Feature/Agent/InboxTest.php`.
Failed: the 500 on `/app/inbox` was a stale Vite manifest (page file missing) - fixed with
`npm run build`; scope counts in `ConversationListQuery::counts()` ignored the active scope and are
now computed from the status-filtered query only; `Illuminate\Contracts\Pagination\LengthAwarePaginator`
has no `through()`, so the service returns the concrete paginator. `wayfinder:generate` must run with
`--with-form` or every `.form()` helper disappears.
Next: Phase 3 - thread, composer and conversation actions. Accept: reply stamps first reply, note
excluded from unread, activity written, 403 for non-members; `php artisan test --compact` green
(64 tests) as it is now.

### 2026-12-12 - Phase 1: schema, tenancy, invariants

Status: complete
Changed: 21 migrations (accounts -> conversation_reads); enums; models + `BelongsToAccount`
scope; `CurrentAccount`; `Channel` contract + `Channel\WebWidget`; services
(`ConversationBuilder`, `MessageBuilder`, `InboundMessageIngestor`, status/assignment/label);
`EnsureAccountMembership`; `ConversationPolicy`/`InboxPolicy`; factories; `DatabaseSeeder`;
tests for account isolation, lifecycle and visibility. `tests/Pest.php` now applies
`RefreshDatabase` globally (the starter had it commented out, so the stock suite failed).
Failed: PHPStan hit the 128M default limit (run with `--memory-limit=1G`); level 7 required
relation generics, fixed with `@return HasMany<Model, $this>` docblocks.
Next: Phase 2 - agent shell: `DeskLayout`, inbox routes/controllers, conversation list,
filters, unread badges, polling. Accept: `/app/inbox` renders seeded conversations and the
suite stays green.

### 2026-12-12 - Phase 0: bootstrap

Status: complete
Changed: HANDOFF.md committed to repo root; browser-support policy appended to AGENTS.md;
Boost MCP unavailable in this session, so `php artisan` used throughout; migrations verified
with `migrate:fresh --seed` (1 account, 2 conversations, 4 messages); `pint` and `phpstan`
clean; 55 tests green.
Failed: none (PHPStan memory limit noted above).
Next: Phase 1.

---

# GOTCHAS

- Run `php artisan wayfinder:generate` after touching routes, else TS route imports break.
- Wayfinder must be generated with `--with-form`; without it every `.form()` helper is removed.
- `npm run build` when Vite manifest is stale / "Unable to locate file in Vite manifest".
- After `npm run build`, tabs still running the old asset version get `409 Conflict` on polling - reload once.
- A page component needs a single root element; keep `<Head>` inside it or shared props land as stray attrs.
- This machine already uses ports 8000 and 5173 for another app: run `php artisan serve --port=8010` and `npm run dev` (Vite falls back to 5174).
- Boost MCP is session-bound; reconnect with `php artisan boost:mcp` if tools vanish.
- DB is SQLite at `database/database.sqlite`.
- `display_id` needs `lockForUpdate()` inside a transaction.
- Widget visitor token lives in `localStorage` (iframe third-party cookies are blocked).
- Modern Web Guidance CLI on Windows: `npx.cmd -y modern-web-guidance@latest search|retrieve`.
- Google demo sign-in is paused: `GOOGLE_LOGIN_ENABLED=false` (default) hides the buttons and makes `/auth/google/*` return 404 even when credentials exist. Re-enable with `GOOGLE_LOGIN_ENABLED=true` plus `GOOGLE_CLIENT_ID`/`GOOGLE_CLIENT_SECRET`; the Google Cloud authorized redirect URI must match `{APP_URL}/auth/google/callback`. Google visitors join the seeded `univoice` workspace as administrators.
- EthioDeploy runs `route:cache` on start, so keep route files free of closures (the passkey well-known route uses `PasskeyEndpointsController`).
- EthioDeploy Start command: `php artisan migrate --force && php artisan db:seed --force && ethiodeploy-start`. `DatabaseSeeder` is idempotent (skips when the `univoice` workspace exists); `--force` is required in production.
- EthioDeploy Free has no persistent disk: files in `storage/app` (attachments) disappear on redeploy, and the app sleeps after 30 idle minutes. Use the Postgres addon (`DATABASE_URL` is passed to Laravel as `DB_URL` with `DB_CONNECTION=pgsql`; do not set `DB_CONNECTION=sqlite` in the dashboard).
- Demo credentials: `admin@univoice.test` / `Univoice@2026` (administrator) and `agent@univoice.test` / `Univoice@2026` (agent).
