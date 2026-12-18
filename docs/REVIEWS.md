# Reviews: what was done, and what still needs a human

The constitution requires an independent Creative Critic review and a security review. These are **team-internal reviews carried out
by the same AI team that built the system**, so they are NOT independent. They are useful as a checklist; they do not replace a
human reviewer.

## Security review (Victor Stone): checklist and results
| Check | Result |
|---|---|
| Every state-changing route is authorised or deliberately public | Pass. Public by design: `POST /api/checkout` (throttled), `POST /api/webhook` (signature-checked), `POST /branch/{slug}` (throttled), sign-in/reset/two-step pages (throttled). Everything else needs sign-in, an active account, and a permission. |
| Authorisation enforced on the server, not by hiding buttons | Pass. Policies, gates and per-action checks; browser-supplied branch ids re-checked on every Livewire request; tests tamper with them. |
| Money flows: transaction, authorisation, audit log, executed test | Pass for checkout, payment confirmation and refunds. |
| Webhook verifies its source | Pass (HMAC-SHA512, timing-safe compare, before any change). |
| Passwords and sessions | Hashed; session regenerated at sign-in; lock-out after repeated failures; strong-password rules; reset links expire in 60 minutes and cannot be used for deactivated accounts. |
| Two-step sign-in | TOTP (RFC 6238 vectors pass), codes single-use, recovery codes single-use, secrets encrypted, required for Super Admins. Written in-house (about 60 lines) to avoid extra packages; a widely used library would be an acceptable alternative. |
| Injection and script attacks | Eloquent everywhere; LIKE input escaped; Blade escapes output; a hostile branch address cannot break out of the structured-data script (fixed during review). |
| Secrets | Only in `.env`; ignored by git. No keys in code. |
| Installer or setup tools left in place | None exist. |
| Third-party licences | Laravel, Livewire, Tailwind, Vite: MIT. Nothing copied from purchased products. |
| Security headers | nosniff, frame protection, referrer policy, permissions policy, HSTS over HTTPS, no caching of staff pages. |

**Known gaps:** no Content-Security-Policy yet (Livewire/Alpine need careful tuning); `composer audit` not run; no penetration test;
a refund accepted by Paystack followed by a database failure would need manual repair (logged); webhook/customer data retention rules not defined.

## Creative review (Victoria Sterling's checklist, self-assessed)
- **One brand across public site and admin:** both read colours and fonts from `resources/css/tokens.css` and use the same logo,
  type and red/charcoal/gold palette. The admin is deliberately plainer and denser than the public site.
- **Weakest points we can see:** the admin order board is functional but visually generic; the public site's service photos reuse the
  same ten images; Fraunces/Manrope/Caveat load from Google Fonts (a self-hosted copy would be faster and more private).
- **Not yet done:** a human designer's critique of the public site and admin side by side, on real phones.
