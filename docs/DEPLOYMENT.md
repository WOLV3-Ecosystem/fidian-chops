# Deployment

The step-by-step version (Windows/Laragon, live host, GitHub, going live, troubleshooting) is in **`INSTALL.md`**. This page keeps the checklist.


**Server needs:** PHP 8.3 or newer (8.4 recommended) with mbstring, openssl, pdo_mysql, tokenizer, xml, ctype, fileinfo, bcmath;
MySQL 8 or MariaDB 10.6+ (tested on 10.11); Composer; HTTPS; ability to add one cron line. Node 20+ is needed only to build the
CSS (build on your computer and upload `public/build` if the host has no Node). Vercel is not suitable for this application.
Choose between PHP shared hosting with SSH + cron (cheaper, fewer controls) and a VPS (more control, more upkeep). Prices not checked.

1. Upload the code; point the web root at `public/`. Never expose any other folder.
2. `composer install --no-dev --optimize-autoloader`; copy `.env.example` to `.env`; `php artisan key:generate`.
3. Set in `.env`: `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL`, `PUBLIC_SITE_URL`, database, `PAYSTACK_SECRET_KEY`,
   SMTP details, `SESSION_SECURE_COOKIE=true`.
4. `php artisan migrate --force && php artisan db:seed --force` (branches + menu). Create the first Super Admin with the
   `SUPERADMIN_*` values and `php artisan db:seed --class=SuperAdminSeeder`, then delete those two lines from `.env`.
   Create a SECOND Super Admin (Staff screen) so the business is never locked out.
5. Cron (every minute): `* * * * * cd /path/to/app && php artisan schedule:run >> /dev/null 2>&1`
6. `php artisan config:cache route:cache view:cache`.
7. Paystack dashboard: set the webhook URL to `https://YOUR-DOMAIN/api/webhook`. Test with `sk_test_` keys and a test card; only then
   switch to the live key.
8. Backups: daily `mysqldump` kept off the server for at least 14 days, plus a restore test. (`storage/` holds nothing customer-critical.)
9. Before launch: complete the Branch screen for each branch (hours, delivery fee, alert inbox), add staff accounts, enter size prices
   for dishes sold in sizes, and run one real small payment.
10. Privacy: customer names, phones and addresses are stored. Add a privacy notice and a retention rule; have a Nigerian lawyer check it.
