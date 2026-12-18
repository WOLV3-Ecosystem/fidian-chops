# Architecture

One Laravel application, one database.

    Visitors --- / /menu /branches /services /about /contact --> Laravel (Blade + Livewire) --> MySQL/MariaDB
    Staff    --- /admin -----------------------------------------> Livewire screens (same app)  |-- Paystack (payments, refunds)
    Other    --- /api/menu /api/checkout /api/verify /api/webhook   |-- SMTP (new-order email)

- **Menu truth** is the database (`menu_items`, `menu_item_sizes`, `branch_menu_items`). `database/data/menu.json` is only the seed.
  One dish exists once; per-branch rows say whether the branch lists it, whether it is sold out, and its price override.
- **Orders** snapshot names and prices into `order_items`, so later menu edits never rewrite history. Status moves only through
  `OrderStateMachine` (who may make which move) and `OrderWorkflow` (transaction + audit).
- **Branch isolation:** `User::canAccessBranch()` plus policies. Livewire public properties (like the selected branch) come from
  the browser, so every component re-checks them on every request.
- **Audit log:** `audit_logs` is append-only (model refuses update and delete). Price history has its own table.
- **Live board:** the page polls every 5 seconds; a new paid order triggers a browser event and a chime (Web Audio). Works on any
  PHP host. Instant push (Laravel Reverb) is possible later if the host can keep a process running.
- **Scheduler:** `orders:expire` runs every 5 minutes (needs the one-line cron in DEPLOYMENT.md).
- **Design tokens:** `resources/css/tokens.css` is the only place colours and fonts are defined (Unified Interface Standard).
- **Public site:** six server-rendered Blade pages (each with its own title, description, canonical link and structured data). The menu
  board, basket, checkout and payment receipt are Livewire components. The basket lives in the visitor's session (one per branch),
  stores only dish ids and quantities, and every price is read fresh from the database. Wording and photos are in
  `resources/content/site.json`; branches, prices and availability come from the database.
- **Reports:** sales, orders, average order, delivery vs pickup, per-branch and top dishes, for the branches a person may see.
- **Sign-in security:** two-step codes (TOTP), recovery codes, emailed password reset, lock-outs, security headers.
- **Not built yet:** Content-Security-Policy, order-history search, push notifications beyond the live board, inventory counting.
