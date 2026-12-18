# Fidian Chops: backend, payments and admin system

Laravel 13 + Livewire 4 + Tailwind 4, MySQL/MariaDB. One application serves:

- the **public website** (home, menu and ordering, branches, services, about, contact), server-rendered
- the **public ordering API** (`/api/menu`, `/api/checkout`, `/api/verify`, `/api/webhook`)
- **Paystack payments** following the Money-Flow Standard
- the **admin and staff area** (`/admin`): Super Admin, Branch Manager, Cashier, Kitchen

**Installing? Start with `INSTALL.md`** (Windows/Laragon, live hosting, GitHub, going live).
Status and honest limits: `docs/TEST-REPORT.md`, `docs/DECISIONS.md`, `docs/REVIEWS.md`.

## Run it locally

    composer install
    cp .env.example .env && php artisan key:generate
    # create an empty MySQL/MariaDB database, put its details in .env
    php artisan migrate --seed          # branches + the approved menu
    # set SUPERADMIN_EMAIL and a 12+ character SUPERADMIN_PASSWORD in .env, then:
    php artisan db:seed --class=SuperAdminSeeder
    npm install && npm run build
    php artisan serve                   # http://localhost:8000/admin
    php artisan test                    # 145 tests

Lost the Super Admin password? On the server: `php artisan admin:reset-password you@example.com`.

## Where things are

    app/Enums/            Role, Permission, OrderStatus, PaymentStatus, Fulfilment
    app/Services/         OrderPricing, CheckoutService, PaymentProcessor, RefundService,
                          OrderStateMachine, OrderWorkflow, PaystackClient, AuditLogger
    app/Policies/         Order, Branch, User policies (branch isolation lives here)
    app/Livewire/Admin/   OrderBoard, BranchMenu, BranchSettings, Staff, Reports, AuditLog
    app/Livewire/Site/    BranchPicker, MenuBoard, CartDrawer, PaymentReturn (the public website)
    app/Http/Controllers/ Api (menu, checkout, verify, webhook) and Admin (login, dashboard, password)
    database/migrations/  every table is created by a migration
    database/data/        menu.json + site.json: the approved menu, imported by the seeders
    resources/css/tokens.css   the single design-token file (colours, fonts) for public site AND admin
    resources/css/site/        the approved public-site stylesheet (colours come from tokens.css)
    resources/views/site/      public pages;  resources/content/site.json = wording and photos
    resources/views/components/ui   shared UI components (button, card, badge, field)
    tests/                Unit + Feature tests (permissions, isolation, money flow, menu, staff)
    docs/                 ARCHITECTURE, ROLES-AND-PERMISSIONS, PAYMENTS, DEPLOYMENT, DECISIONS, TEST-REPORT

Never commit `.env`. Secrets live only in the server's environment.
