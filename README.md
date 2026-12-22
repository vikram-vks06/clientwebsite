# Rajni Bangles web projects

## Storefront (`rajaniwebsite`)

Next.js 16 App Router storefront. **Every public page body and title is fetched server-side from Laravel's client-scoped API and stored in MySQL `contents`.** The `/[slug]` route also renders CMS-created pages dynamically; `sitemap.xml` lists published CMS pages. Product, category, branch, and gallery records are fetched from Laravel through the server-only Next.js `/api/catalog` proxy and update their page sections. Inquiry submissions go through `/api/inquiries` to Laravel. Legacy HTML files are import sources only; they are not used as the storefront's live page source.

Use Node.js 20.9 or newer. Copy `.env.example` to `.env.local` and set `NEXT_PUBLIC_SITE_URL`, `CMS_API_URL`, `CMS_CLIENT_ID`, and `CMS_CLIENT_KEY`. These CMS credentials are server-only (never use a `NEXT_PUBLIC_` prefix). The homepage sections load from Laravel's `/api/v1/page-layout/home` endpoint; other page layouts load from `/api/v1/page-layout/{slug}`. The catalog proxy sends the credentials in headers to Laravel's `/api/v1/products`, `/api/v1/categories`, `/api/v1/branches`, and `/api/v1/gallery` endpoints.

## Laravel CMS and API (`webadmin`)

Laravel 12, PHP 8.2+, MySQL. Copy `.env.example` to `.env`, set `APP_KEY` with `php artisan key:generate`, configure the DB (default schema `clientwebsite`, username `root`), then run `composer install` and `php artisan migrate` from `webadmin`. Set `SUPERADMIN_NAME`, `SUPERADMIN_EMAIL`, and a long `SUPERADMIN_PASSWORD` in `.env`, then create the first account with `php artisan db:seed`.

Start Laravel locally with `php artisan serve --host=127.0.0.1 --port=8000`. Set `SUPERADMIN_NAME`, `SUPERADMIN_EMAIL`, and a private `SUPERADMIN_PASSWORD` in `.env` before `php artisan db:seed`. Sign into `/login` and create a client in **Clients**. Import the original pages into that client with `php artisan cms:import-legacy-pages <app_client_id>` (use `--directory=...` if the source HTML is elsewhere). The import command stores the complete editable page HTML in MySQL `contents`. Then copy the client ID and one-time key shown at client creation into `rajaniwebsite/.env.local` as `CMS_CLIENT_ID` and `CMS_CLIENT_KEY`, set `CMS_API_URL=http://127.0.0.1:8000`, and restart Next.js. The Laravel client key is stored as a SHA-256 digest, sent only as `X-Client-Key` with `X-Client-Id`, and checked by middleware before any API data is returned.

The versioned, client-scoped API is under `/api/v1/*`; inquiry creation is `POST /api/v1/inquiries`. Admin is `/login` and `/admin`.

Staff are scoped to their assigned client. Superadmins can select a client or view all clients. Create roles and grant per-module CRUD access through the role access screen; superadmins bypass permission checks. Each client's content, users, roles, and permission grants use its `app_client_id`.
