# Payment flow (Money-Flow Standard, section 8.7)

1. **Checkout** `POST /api/checkout` sends dish names, sizes and quantities, never prices. `OrderPricing` prices every line from the
   database (branch price override, size price, sold-out and listing checks). `CheckoutService` creates the order, its lines and a
   pending payment in **one database transaction**, writes an audit entry, then asks Paystack for a payment page (amount in kobo).
   If Paystack cannot start it, the order is cancelled, not left hanging.
2. **Customer pays** on Paystack (card, bank, bank transfer, USSD, QR) and returns to `PUBLIC_SITE_URL/?reference=...`.
3. **Confirmation** happens three ways, all through `PaymentProcessor::confirm()`, which is safe to repeat:
   website return (`GET /api/verify`), Paystack webhook (`POST /api/webhook`), and a five-minute expiry sweep (`orders:expire`).
   It asks **Paystack directly** for the transaction, then in one transaction (row locks) checks reference, currency and exact
   amount, marks the payment and order paid, writes the order event and audit entry, and only after commit fires `OrderPaid`.
4. **Webhook source check:** the HMAC-SHA512 signature is verified before anything else; wrong signature = 401 and no database
   or Paystack call. A repeated body is ignored; a failed attempt is not remembered, so Paystack's retry works.
5. **Kitchen:** only a paid order appears on the Cashier/Kitchen boards, and the alert email goes to that branch's Cashier and
   Kitchen staff (never managers or the Super Admin). A mail failure never blocks the order.
6. **Edge cases handled:** amount or currency mismatch is never marked paid (audit `payment.mismatch`); a payment arriving after
   an order expired still counts; money for an order already cancelled is flagged (`payment.received_on_closed_order`) for a human;
   Paystack unreachable changes nothing.
7. **Refunds:** `RefundService`, Super Admin only, cancelled orders only. Paystack is called first; records change only if it accepts.
   Known limit: if Paystack accepts but the database write then fails, the refund exists at Paystack but not here; the exception is
   logged for manual fixing.

Pay on delivery does not exist (decision by the CEO). Items sold in sizes cannot be paid online until the Super Admin adds exact
size prices on the Menu screen.
