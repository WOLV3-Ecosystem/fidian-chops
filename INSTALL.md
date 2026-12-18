# Fidian Chops: installation guide

Pick the part that matches what you are doing:

- **Part A**: run it on your Windows computer with Laragon (to try it and test)
- **Part B**: put it on a live web host
- **Part C**: put it on GitHub
- **Part D**: switch on payments and go live
- **Part E**: when something goes wrong

You need three things before anything else: PHP 8.3 or newer, a MySQL or MariaDB database, and Composer.
(The "ready to run" zip already contains the website's `vendor` and `public/build` folders, so Composer and Node are not needed.)

---------------------------------------------------------------------------------------------------

## Part A: Laragon on Windows

### A1. Check Laragon
1. Start **Laragon** and click **Start All**. Apache (or Nginx) and MySQL (or MariaDB) should show as running.
2. Open Laragon's terminal (the **Terminal** button) and type `php -v`. It must say **PHP 8.3** or higher.
   If it is older, use Laragon's menu to switch PHP (Menu, then PHP, then Version) or add a newer PHP version. Menu names can differ
   slightly between Laragon versions. Restart Laragon after switching.
3. Type `composer -V`. If you are using the **ready to run** zip you can skip this.

### A2. Put the project in place
1. Unzip the project so you end up with **`C:\laragon\www\fidian-chops`** and inside it the files `artisan`, `composer.json`, `app`, `public`...
   (Not one folder deeper. If you see a second `fidian-chops` folder inside, move its contents up one level.)
2. Laragon's "Auto virtual hosts" will then give you `http://fidian-chops.test`. (If you prefer your own folder, such as
   `C:\laragon\myproject`, the steps are the same; just replace the path. Make sure the web address points at the project's **`public`**
   folder, never the project folder itself.)

### A3. Create the database
1. Laragon, then **Database**, which opens HeidiSQL. Open the local connection (Laragon's default user is `root` with an empty password).
2. Right-click, then **Create new**, then **Database**. Name it **`fidian_chops`**, collation **`utf8mb4_unicode_ci`**, click OK.

### A4. Configure
In the Laragon terminal:

    cd C:\laragon\www\fidian-chops
    copy .env.example .env
    php artisan key:generate

Open `.env` in a text editor and set:

    APP_URL=http://fidian-chops.test
    PUBLIC_SITE_URL=http://fidian-chops.test
    DB_CONNECTION=mysql            (use mariadb if Laragon runs MariaDB)
    DB_DATABASE=fidian_chops
    DB_USERNAME=root
    DB_PASSWORD=                   (empty on a fresh Laragon)
    SUPERADMIN_NAME="Your Name"
    SUPERADMIN_EMAIL=you@example.com
    SUPERADMIN_PASSWORD=choose-a-long-password-12+chars

### A5. Install and build (source zip only)
    composer install
    npm install
    npm run build

(Ready-to-run zip: skip this step.)

### A6. Create the tables and load the menu
    php artisan migrate --seed
    php artisan db:seed --class=SuperAdminSeeder

You should see the three branches and 131 dishes loaded. Now **delete the `SUPERADMIN_PASSWORD` line from `.env`**.

### A7. Open it
- Website: **http://fidian-chops.test**
- Staff area: **http://fidian-chops.test/admin**

Sign in with the Super Admin email and password. You will be sent straight to **Security** to switch on two-step sign-in:
install an authenticator app (Google Authenticator, Microsoft Authenticator or Authy) on your phone, choose "Enter a setup key", type the key shown,
then enter the 6-digit code. **Save the 8 recovery codes it shows you.** They are shown once.

If the address does not open, try: `php artisan serve` in the project folder, then open **http://127.0.0.1:8000**.

### A8. First things to do in the admin
1. **Branch** screen, for each branch: opening hours, delivery fee, an alert email inbox if wanted.
2. **Staff** screen: create a Branch Manager for each branch, then each manager creates their own Cashier and Kitchen accounts.
   Create a second Super Admin as a backup. Each person gets a one-time password to change at first sign-in.
3. **Menu** screen: for dishes sold in sizes (Chicken, fish, yoghurts...), add the sizes and exact prices so they can be paid online.

### A9. Try an order locally
Put your Paystack **test** secret key in `.env` (`PAYSTACK_SECRET_KEY=sk_test_...`), pick a branch on the site, add dishes, pay with a Paystack test card.
Paystack cannot call your computer's webhook, but the site confirms the payment when the customer returns from Paystack.
Run `php artisan schedule:work` in a second terminal if you want unpaid orders to be closed automatically while testing.
Emails go to `storage/logs/laravel.log` while `MAIL_MAILER=log`.

---------------------------------------------------------------------------------------------------

## Part B: a live web host

Needs: PHP 8.3+ (8.4 recommended) with the extensions mbstring, openssl, pdo_mysql, tokenizer, xml, ctype, fileinfo, bcmath; MySQL 8 or MariaDB 10.6+;
HTTPS; and a way to add one cron job. SSH access makes it far easier. Vercel and similar static hosts do **not** run this application.

1. Create a MySQL/MariaDB database and user in your host's control panel (cPanel: "MySQL Databases").
2. Upload the project (use the **ready to run** zip if you have no SSH/Composer). Set the domain's **document root to the project's `public` folder**.
   On cPanel hosts that cannot change it, keep the project **outside** `public_html` and place the contents of `public` in `public_html`, editing `index.php` so its
   two `__DIR__.'/../...'` paths point at the project folder. (Ask your host if unsure. Never leave `.env`, `app` or `vendor` web-accessible.)
3. Create `.env` from `.env.example` and set:

       APP_ENV=production
       APP_DEBUG=false
       APP_URL=https://www.fidianchops.com
       PUBLIC_SITE_URL=https://www.fidianchops.com
       DB_CONNECTION=mysql   DB_HOST=...   DB_DATABASE=...   DB_USERNAME=...   DB_PASSWORD=...
       SESSION_SECURE_COOKIE=true
       PAYSTACK_SECRET_KEY=sk_test_...        (live key only after testing)
       MAIL_MAILER=smtp  MAIL_HOST=...  MAIL_PORT=587  MAIL_USERNAME=...  MAIL_PASSWORD=...  MAIL_FROM_ADDRESS=orders@fidianchops.com
       SUPERADMIN_EMAIL=...  SUPERADMIN_PASSWORD=...

4. With SSH: 

       composer install --no-dev --optimize-autoloader     (skip for the ready-to-run zip)
       php artisan key:generate
       php artisan migrate --force
       php artisan db:seed --force
       php artisan db:seed --class=SuperAdminSeeder --force
       php artisan config:cache && php artisan route:cache && php artisan view:cache

   Then delete `SUPERADMIN_PASSWORD` from `.env` and run `php artisan config:cache` again.
   Make sure `storage` and `bootstrap/cache` are writable by the web server.
5. Cron (every minute): `* * * * * cd /path/to/project && php artisan schedule:run >> /dev/null 2>&1`
6. Sign in at `https://YOUR-DOMAIN/admin`, set up two-step sign-in, and follow A8.
7. Backups: a daily database export (`mysqldump`) stored away from the server, and a restore test.

---------------------------------------------------------------------------------------------------

## Part C: GitHub

    git init
    git add .
    git commit -m "Fidian Chops website"
    git branch -M main
    git remote add origin https://github.com/YOUR-NAME/fidian-chops.git
    git push -u origin main

- `.gitignore` already keeps `.env`, `vendor`, `node_modules` and local databases out. **Never** upload `.env`.
- Make the repository **private**.
- After your first `composer install`, commit the generated `composer.lock` (and `package-lock.json`).
- `.github/workflows/tests.yml` runs all tests automatically on every push once the repository is on GitHub.

---------------------------------------------------------------------------------------------------

## Part D: payments and going live

1. Open a verified **Paystack** business account. Copy the **secret** key (`sk_test_...` first).
2. Put it in `.env` as `PAYSTACK_SECRET_KEY`, then `php artisan config:cache` (live host).
3. Paystack dashboard, Settings, API Keys & Webhooks: set the webhook URL to **`https://YOUR-DOMAIN/api/webhook`**.
4. Place a test order with a Paystack **test card**. Check: Paystack shows the payment, the order appears on the Cashier/Kitchen board with a chime, the new-order email arrives.
5. Switch `PAYSTACK_SECRET_KEY` to the **live** key, refresh the config cache, and place one small real order. Refund it from the admin to test refunds.
6. Final checks: `APP_DEBUG=false`, HTTPS working, two Super Admins with two-step sign-in, backups scheduled, privacy notice added.

---------------------------------------------------------------------------------------------------

## Part E: problems

| Problem | Fix |
|---|---|
| Blank page or "500" | Set `APP_DEBUG=true` briefly on a test copy, or read `storage/logs/laravel.log`. Run `php artisan config:clear`. |
| "No application encryption key" | `php artisan key:generate` |
| Page shows folders / `.env` visible | Your web address points at the wrong folder. It must be the `public` folder. Fix this immediately. |
| "could not find driver" | Enable the `pdo_mysql` PHP extension. |
| Site has no styling | `npm run build` (source zip) or make sure `public/build` was uploaded. |
| "Class not found" after uploading | Run `composer install`, or use the ready-to-run zip. |
| Cannot write to `storage` | Make `storage` and `bootstrap/cache` writable. |
| Locked out of the Super Admin account | On the server: `php artisan admin:reset-password you@example.com`. Lost your phone: use a recovery code, or run that command, then set up two-step again. |
| Payments never confirm | Check the secret key, the webhook URL, and that the site is reachable over HTTPS. The site also confirms when the customer returns. |
| New-order emails missing | Check the SMTP settings; look in `storage/logs/laravel.log`. Orders still appear on the board. |
