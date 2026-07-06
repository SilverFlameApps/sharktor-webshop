# OnPay WooCommerce Integration

Date: 2026-07-06

## Feasibility

OnPay can be integrated into WooCommerce as a custom offsite/redirect payment gateway.

This is a good technical match because OnPay can create a hosted payment window and return a `payment_window` link. WooCommerce can create an order, call OnPay, then redirect the customer to that payment window.

## Recommended Integration Shape

Build a small WooCommerce payment gateway plugin:

`local-dev/wp-plugins/sharktor-onpay-gateway`

The plugin should extend WooCommerce's `WC_Payment_Gateway` class and register itself through the `woocommerce_payment_gateways` filter.

Gateway type:

- Offsite redirect gateway.
- No card fields on our checkout page.
- Lower PCI/security burden than direct card entry.

## OnPay Flow

1. Customer places order in WooCommerce.
2. WooCommerce creates the order as `pending` or `on-hold`.
3. Gateway sends `POST /v1/payment/create` to OnPay.
4. Request includes:
   - `currency`
   - `amount` in minor units
   - unique WooCommerce order reference
   - `accepturl`
   - `declineurl`
   - `callbackurl`
   - `website`
   - optional `cart`
   - optional customer/billing/shipping `info`
   - `testmode` during local/staging tests
5. OnPay returns a `payment_uuid` and `links.payment_window`.
6. WooCommerce stores the payment UUID/order meta and redirects customer to `links.payment_window`.
7. OnPay redirects customer back to accept/decline URL.
8. OnPay calls the callback URL when payment succeeds.
9. Callback handler verifies the transaction through OnPay's transaction API before marking the WooCommerce order paid.

## Required WooCommerce Pieces

Settings:

- Enable/disable gateway.
- Title shown at checkout.
- Description shown at checkout.
- API token.
- Test mode toggle.
- Payment method choice, probably initially `card` or blank to let OnPay show available methods.
- Payment window language, probably `da`/`en`.
- Optional design name.
- Optional auto-capture toggle.

Order metadata:

- OnPay payment UUID.
- OnPay transaction UUID or transaction number, once known.
- OnPay payment window URL.
- Test mode flag.
- Raw response/debug notes for local testing only.

Callbacks:

- WooCommerce `wc-api` endpoint for OnPay callback.
- Accept URL handler.
- Decline URL handler.
- Callback must be idempotent because payment providers may retry callbacks.

## Capture / Refund / Cancel

OnPay supports transaction operations that can map to WooCommerce admin actions later:

- Capture: `POST /v1/transaction/{uuid|transaction number}/capture`
- Refund: `POST /v1/transaction/{uuid|transaction number}/refund`
- Cancel: `POST /v1/transaction/{uuid|transaction number}/cancel`

Initial MVP should support payment authorization and callback verification first.

Refund/capture/cancel can be phase two unless OnPay requires capture before shipping for the current account setup.

## Security Notes

- API token must be stored as a WooCommerce setting and treated as secret.
- Do not commit real API tokens into Git.
- The callback should not trust the browser return alone.
- The callback should verify status by calling OnPay's transaction endpoint using the API token.
- If OnPay window integration secret/signature validation is needed, fetch and use the payment window v3 integration secret.

## Open Questions

- Does the current OnPay account have test mode enabled?
- Which payment methods are active: card, MobilePay, Apple Pay, Google Pay, etc.?
- Does Clearhaus remain the acquirer behind OnPay for this gateway?
- Should payments be authorized only, then captured manually/on fulfillment, or captured immediately?
- Which OnPay payment window design should be used?
- Which callback payload does OnPay send in practice? The API docs clearly mention callback URL but do not show the callback body in the section reviewed.
- Does the WooCommerce checkout block need support, or can we use classic checkout for the first prototype?

## Recommendation

Proceed with a local custom OnPay WooCommerce gateway prototype.

Start with:

- API-token auth.
- Test mode only.
- Create payment request.
- Redirect to OnPay payment window.
- Store OnPay payment UUID.
- Callback endpoint that verifies transaction status before calling WooCommerce `payment_complete()`.

Do not go live until real test orders have proven:

- successful payment
- failed/declined payment
- callback retry/idempotency
- stock reduction
- order emails
- capture
- refund
- cancel
