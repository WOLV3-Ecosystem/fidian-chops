# Decision register (WOLV3-WEBD, Alex)

Taken under the CEO's instruction "recommend and choose the best and proceed". The CEO can change any of these.

| # | Decision | Why |
|---|---|---|
| D1 | Laravel 13 (13.46.0 tested) on PHP 8.3+, target PHP 8.4 | Laravel 13 is the current release, supports PHP 8.3 to 8.5, and keeps the upgrade path to Laravel 14 (which needs 8.4). The constitution's "Laravel standard (8.4)" was read as PHP 8.4: to be confirmed. |
| D2 | MySQL/MariaDB (tested on MariaDB 10.11) | Constitution default. |
| D3 | Blade + Livewire 4 (4.4.12 tested) + Tailwind 4, one token file | Constitution 8.5. |
| D4 | Native Laravel Policies and Gates, no permission package | Fewer dependencies; every permission is one enum case. |
| D5 | Roles: Super Admin, Branch Manager, Cashier, Kitchen | CEO's answers. Only Cashier and Kitchen receive orders. |
| D6 | Managers change their branch's prices, but one edit may not exceed 30% (configurable) without the Super Admin; every change is price-history and audit logged | CEO said managers may change prices; the limit is Alex's safeguard (constitution 8.2 "within permitted limits"). |
| D7 | Only the Super Admin creates dishes, sizes and global prices; managers list/unlist dishes and set branch prices | Keeps one shared menu. CEO to confirm. |
| D8 | Pay online only (no pay on delivery) | CEO decision. |
| D9 | Alerts: live board (5-second refresh + chime) and email to branch Cashier/Kitchen | CEO: "site and email". |
| D10 | Refunds: Super Admin only, cancelled orders only | Moves money. |
| D11 | Riders are a name field on "out for delivery"; no tracking | CEO decision. |
| D12 | No hosted backend service. Third parties used: Paystack (payments) and an SMTP mail provider | CEO: no Supabase-style service. Paystack was chosen earlier by the CEO. |
| D13 | Items sold in sizes become payable online only after the Super Admin enters exact size prices | Nobody can charge a guessed price. |
| D14 | Inventory counting is out of version 1; "sold out" switch only | Simplicity. |
| D15 | The public website is now Blade + Livewire pages inside this application, but it reuses the CEO-approved stylesheet (ported unchanged, colours read from the shared token file) instead of being rewritten in Tailwind utility classes | The CEO asked for an exact match to the approved design. A pixel comparison confirms the match. **This departs from constitution 8.5 (Tailwind) and needs CEO approval.** The admin area uses Tailwind. |
| D16 | Two-step sign-in (authenticator app) is mandatory for Super Admins and optional for everyone else; password reset by email is available to all active accounts | Recommended in the previous report. TOTP written in-house and tested against the RFC test vectors. |
| D17 | The public site's basket and menu live in the server session and database; nothing about money is trusted from the browser | Money-Flow Standard. |
| D18 | The earlier static website project (`fidian-chops`) and its Node payment functions are retired and replaced by this application | One codebase, one standard. |

## Open items for the CEO
1. Confirm PHP 8.4 (D1) and approve a hosting direction (nothing has been bought).
2. Confirm D6 (30% price limit) and D7 (only the Super Admin creates dishes).
3. Approve D15 (public site reuses the approved stylesheet rather than Tailwind utilities).
4. An independent human Creative Critic review and a professional security review have NOT happened; see docs/REVIEWS.md.
5. Privacy notice and data-retention rule, checked by a Nigerian lawyer.
6. Paystack live account: not opened.
