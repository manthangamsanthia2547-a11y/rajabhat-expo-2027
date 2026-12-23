# Rajabhat Expo 2027

PHP + MySQL/MariaDB website in `php/`. There is no build step and no Node.js. Setup steps, folder guide and Git commands are in `README.md`.

Run locally: `php -S 127.0.0.1:8000 -t php` (public site at `/`, admin at `/admin/`).

## Team workflow (PHP site in `php/`)

This repo is worked on by three people in parallel. Agents MUST follow this split to avoid merge conflicts.

**Ownership**
- Frontend (friend): `php/assets/**`, `php/includes/**` (header, footer, components, icons, thai_patterns, page_layout), and the HTML/markup part of `php/pages/*.php`.
- Backend (teammate on `feature/backend`): `php/lib/**`, `php/config/**`, `php/data/**`, `php/index.php` (routing), and any new `php/api/` or `php/actions/`.
- Registration (third teammate on `feature/registration`): `php/pages/register*.php`, `php/assets/js/register-*.js`, and the new files `php/lib/registration.php` and `php/admin/registrations.php`. These files belong to this person, not to the two groups above. Work outside them is fine when agreed with the owner of the file.
- Shared files that registration also needs: `php/index.php` (handling the form POST), `php/lib/db.php` and `php/database/schema.sql` (new tables), `php/admin/index.php` and `php/admin/ui.php` (admin menu). Tell the backend owner before changing them and keep the change small. Only one person at a time may raise `DB_SCHEMA_VERSION`.

**Rules**
- Never commit directly to `main` and never force-push. Work on your own branch (`feature/frontend`, `feature/backend`, ...) and open a Pull Request.
- Before starting: `git pull origin main`, then merge `origin/main` into your branch.
- Do not edit files owned by the other side. If you must, keep the change minimal and tell the user first.
- Backend logic (reading `$_GET`, filtering, pagination, data access) lives in `php/lib/`. `php/pages/*.php` should only call those functions (`query_str`, `query_int`, `filter_*`, `paginate`, ...) and render HTML. Do not add query/filter logic back into pages.
- Frontend must not change function names/signatures in `php/lib/` or variable names that pages receive from them (`$filtered`, `$allCats`, `$slice`, `$totalPages`, ...) without agreeing with the backend owner.
- `matches_query()` lives in `php/includes/components.php` and is used by `php/lib/queries.php`; keep it.
- The public site sends a strict CSP (`php/includes/header.php`): no inline `<script>` and no `onclick`/`onchange` attributes, the browser blocks them. Put JavaScript in `php/assets/js/`. Outside fonts, scripts or iframes must be added to the CSP first.
- Every form that changes data needs a CSRF token, server-side validation and prepared statements. Follow `php/lib/contact.php`.
- Never commit secrets: `.env*`, DB passwords, API keys.
- Run `php -l <file>` on changed PHP files before committing.

## Database & admin (backend-owned)

- DB layer: `php/lib/db.php` (PDO, MySQL/MariaDB). Credentials live in `php/config/db.local.php` (gitignored; copy from `db.local.example.php`). Never commit it.
- Content (news, speakers, documents, schedule/exhibition/conference) is read through `expo_data()` in `php/data/expo_data.php`. If the DB is seeded it is the source of truth; otherwise it falls back to `php/data/expo_data.json`. Pages must keep reading via `expo_data()` / `php/lib/queries.php`, never run SQL themselves.
- Setup: `php php/database/setup.php` (creates tables + imports JSON once), `php php/database/create_admin.php <username>` (creates an admin; no default password).
- Admin panel: `php/admin/` (own CSS, no shared theme). Public pieces that touch the frontend: `php/pages/contact.php` (contact form, route `contact`) and a page-view counter called from `php/index.php`.
- Frontend: when adding a `<link>`/`<script>` use `asset_url()`; escape all output with `e()`.
