# Test report (Daniel Brooks, QA): what was actually run

**Environment:** PHP 8.3.6 (Linux), Laravel 13.46.0, Livewire 4.4.12, PHPUnit 12.5.48, headless Chromium (Playwright).
Packages were fetched from their official GitHub repositories because the Composer registry was not reachable from the test machine;
on your side `composer install` works normally.

## Automated tests: 145 tests, 1,351 checks, all passing
Run twice: on **SQLite** and on **MariaDB 10.11.14** (the database your standard names). Same result both times.

| Area | Tests | What is proven |
|---|---:|---|
| Roles and order state machine | 7 | Role bundles; legal order moves only; nobody can force "paid" or skip steps |
| One-time codes (TOTP) | 6 | Passes the official RFC 6238 test vectors; clock drift tolerance; a code cannot be replayed |
| Sign-in | 9 | Guests redirected; no public registration; deactivated users refused and ejected mid-session; lock-out after 5 failures |
| Two-step sign-in | 12 | Super Admin cannot use the admin until it is on; password alone never signs in; codes and recovery codes work once; guessing is throttled; secrets encrypted in the database |
| Password reset by email | 5 | Same answer for unknown or deactivated emails; link works once; strong password enforced; two-step stays on |
| Branch isolation | 8 | Cashier/manager cannot see, move or cancel another branch's orders, change its menu, or tamper with branch ids |
| Order workflow | 9 | Full pickup/delivery flows with the right role at each step; wrong roles refused; board buttons per role; chime only for new orders |
| Checkout and pricing | 10 | Browser prices ignored; branch prices; sizes; ranged dishes refused online; sold-out/unlisted/paused refused |
| Payments (money flow) | 13 | Bad webhook signature touches nothing; replay pays once; wrong amount/currency never paid; Paystack down changes nothing; a database failure mid-way rolls back; late payment counted; refunds; alert email only to Cashier + Kitchen |
| Refunds and audit | 6 | Super Admin only; Paystack refusal changes nothing; audit entries cannot be edited or deleted |
| Menu management | 9 | Sold-out switch per role; price rights; 30% guardrail; price history; sizes and new dishes Super Admin only |
| Staff management | 9 | Managers create only Cashier/Kitchen in their own branch (form tampering ignored); no privilege escalation |
| Branch settings | 6 | Pause orders (website then refuses); fee, hours, inbox; recovery command |
| Reports and security headers | 5 | Sales numbers correct and exclude cancelled/refunded/expired; managers limited to their branch; headers; staff pages never cached |
| Public website | 26 | All six pages render with their own titles; designed 404; branch picker; live menu per branch; admin changes appear at once; basket; checkout; receipt; forged state refused; hostile text escaped |
| Seed data | 5 | The approved menu imports faithfully, including per-branch price/availability differences |

## Other checks that were run
- **Mutation checks:** 14 safeguards were broken on purpose one at a time (webhook signature, amount check, branch checks, manager price limit, server-side pricing, payment transaction, two-step at login, replay protection, forced setup, report scope, reset for deactivated accounts, staff branch, live prices). The tests failed every time.
- **Visual match to the approved site:** the Laravel-served pages were compared pixel by pixel against the approved static site at 1280 px. Menu, Branches, Services, Contact: identical. Home 0.01% and About under 0.01% of pixels differ (rendering noise).
- **Accessibility (axe-core, WCAG 2.0/2.1 A and AA plus best practice):** 0 issues on all six public pages, the open basket, and the admin screens checked (dashboard, orders, menu, staff, audit). It found real issues earlier (colour contrast, heading order, button names); they were fixed and re-checked.
- **Dependencies:** `npm audit` found 0 vulnerabilities. (`composer audit` could not be run here.)
- `npm run build` succeeds; admin and public screens rendered in a real browser with no script errors.

## NOT verified (outstanding)
- PHP 8.4 / 8.5 (CI for 8.3 and 8.4 is included but has not been run).
- A real Paystack payment, refund or webhook; real email delivery. All external services were simulated.
- Fonts and Google Maps (the test machine was offline), browsers other than Chromium, real phones, load testing.
- `composer audit` and a professional penetration test.
- Windows/Laragon itself (the guide is written for it; steps were not executed on a Windows machine).
