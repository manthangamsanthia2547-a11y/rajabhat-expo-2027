# figma-make-app

React + Vite + Tailwind CSS project running inside Figma Make.

This file is supplied as project instructions at the start of each task. Do not reread it before opening source.

## Development Server

A Vite development server is **already running** on `$PORT` (default 8443). You don't need to start it manually.

- Preview URL: The user can access the running app through the preview panel
- Hot reload: Changes to source files are reflected immediately

## Project Structure

This is the canonical project structure. Start with task-relevant files below. Only follow imports or inspect other files when required, when a documented path is missing, or when the repository contradicts this guide.

- `src/main.tsx` - React entrypoint; imports `src/index.css` and mounts `src/App.tsx` into the `#root` element
- `src/App.tsx` - Primary application component and the usual starting point for UI work (starts as a minimal stub that can be replaced directly for self-contained prototypes)
- `src/index.css` - Global CSS entrypoint and Tailwind CSS v4 import
- `index.html` - Vite HTML shell containing the `#root` element and loading `src/main.tsx`
- `package.json` - Project dependencies and the Vite build, development, preview, and formatting scripts
- `vite.config.ts` - Vite configuration with React, Tailwind CSS v4, and Figma Make plugins plus the `@` alias for `src`
- `.mise.toml` - Toolchain versions for Node.js and pnpm

## Dependencies

- Runtime: React 19 and React DOM 19
- Styling: Tailwind CSS v4 with the `@tailwindcss/vite` plugin
- Build tooling: Vite 8, TypeScript 5.7, and `@vitejs/plugin-react`
- Formatting: oxfmt

## Styling

This project uses **Tailwind CSS v4** through the `@tailwindcss/vite` plugin configured in `vite.config.ts`. `src/index.css` imports Tailwind with `@import 'tailwindcss';`. Use Tailwind utility classes directly in JSX and put global CSS or Tailwind v4 theme customization in `src/index.css`. This scaffold does not need a Tailwind config file or PostCSS config.

`src/main.tsx` imports `src/index.css`, so global font wiring belongs in `src/index.css`. Keep CSS `@import` statements first, then add any `@font-face` rules and font-family defaults there.

Tailwind emits utility classes in `@layer utilities`, and CSS outside any cascade layer overrides every layer regardless of specificity. Put global element styles, such as resets and defaults for `body`, headings, `button`, or `input`, inside `@layer base { ... }` so utility classes on those elements still apply. Tailwind's Preflight already applies `box-sizing: border-box`, removes default margins, and sets `font: inherit` on form controls, so do not repeat those rules.

## Code quality

- Use double quotes for strings containing apostrophes (`"We're here to help"`), or escape them in single-quoted strings. An unescaped apostrophe in a single-quoted string breaks the build.
- Ensure JSX tags are closed and braces are balanced.
- Export components as default exports.

## Team workflow (PHP site in `php/`)

This repo is worked on by two people in parallel. Agents MUST follow this split to avoid merge conflicts.

**Ownership**
- Frontend (friend): `php/assets/**`, `php/includes/**` (header, footer, components, icons, thai_patterns, page_layout), and the HTML/markup part of `php/pages/*.php`.
- Backend (teammate on `feature/backend`): `php/lib/**`, `php/config/**`, `php/data/**`, `php/index.php` (routing), and any new `php/api/` or `php/actions/`.

**Rules**
- Never commit directly to `main` and never force-push. Work on your own branch (`feature/frontend`, `feature/backend`, ...) and open a Pull Request.
- Before starting: `git pull origin main`, then merge `origin/main` into your branch.
- Do not edit files owned by the other side. If you must, keep the change minimal and tell the user first.
- Backend logic (reading `$_GET`, filtering, pagination, data access) lives in `php/lib/`. `php/pages/*.php` should only call those functions (`query_str`, `query_int`, `filter_*`, `paginate`, ...) and render HTML. Do not add query/filter logic back into pages.
- Frontend must not change function names/signatures in `php/lib/` or variable names that pages receive from them (`$filtered`, `$allCats`, `$slice`, `$totalPages`, ...) without agreeing with the backend owner.
- `matches_query()` lives in `php/includes/components.php` and is used by `php/lib/queries.php`; keep it.
- Never commit secrets: `.env*`, DB passwords, API keys.
- Run `php -l <file>` on changed PHP files before committing.

## Database & admin (backend-owned)

- DB layer: `php/lib/db.php` (PDO, MySQL/MariaDB). Credentials live in `php/config/db.local.php` (gitignored; copy from `db.local.example.php`). Never commit it.
- Content (news, speakers, documents, schedule/exhibition/conference) is read through `expo_data()` in `php/data/expo_data.php`. If the DB is seeded it is the source of truth; otherwise it falls back to `php/data/expo_data.json`. Pages must keep reading via `expo_data()` / `php/lib/queries.php`, never run SQL themselves.
- Setup: `php php/database/setup.php` (creates tables + imports JSON once), `php php/database/create_admin.php <username>` (creates an admin; no default password).
- Admin panel: `php/admin/` (own CSS, no shared theme). Public pieces that touch the frontend: `php/pages/contact.php` (contact form, route `contact`) and a page-view counter called from `php/index.php`.
- Frontend: when adding a `<link>`/`<script>` use `asset_url()`; escape all output with `e()`.
