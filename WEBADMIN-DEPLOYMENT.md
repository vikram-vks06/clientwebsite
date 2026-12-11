# Central webadmin deployment

Host Laravel at `https://webadmin.edobiz.in`, with the web server document root pointing to `webadmin/public`. Configure DNS and an HTTPS certificate for the domain.

In the production Laravel environment, set `APP_URL=https://webadmin.edobiz.in`, configure a unique `APP_KEY`, disable debug mode and configure the production database and session settings. Keep the local `.env` values for local development.

For each deployed Next.js website, set `CMS_API_URL=https://webadmin.edobiz.in` and configure that website's own `CMS_CLIENT_ID` and `CMS_CLIENT_KEY` as server-only environment variables. Do not prefix the client key with `NEXT_PUBLIC_` or commit it to source control.

This website's `/login` route redirects to the login page on its configured `CMS_API_URL`. Add the same route or a server-level redirect to each additional website. Local settings can continue to point to the local Laravel server.

Next.js requires a suitable Node.js deployment or hosting provider; copying its source files into public_html alone does not run the application.
