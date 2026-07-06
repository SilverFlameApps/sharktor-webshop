# Age Verification Notes

## Current Sharktor setup

The live DanDomain shop loads a Bewise/MitID script:

```html
<script async src="https://mitid.bewise.dk/script/da74d01d-0fce-4401-bdc3-eff3b02b69d7/shop103401"></script>
```

The same reference exists in both downloaded template bundles:

- `template007_1/partials/bodyBottom.js.tpl`
- `template007_1_copy_copy/partials/bodyBottom.js.tpl`

## What the script does

The script is shop-specific. It contains:

- `ageVerificationShopIdentifier = "shop103401"`
- `ageVerificationShopGuid = "da74d01d-0fce-4401-bdc3-eff3b02b69d7"`
- `ageVerificationUrl = "https://mitid.bewise.dk"`

It depends on DanDomain/SmartWeb globals:

- `window.platform.language.iso`
- `window.platform.page.isCheckout`
- `window.platform.cart.CartProduct`
- `window.platform.user`
- checkout country selector `#country`

It calls Bewise-hosted endpoints:

- `POST https://mitid.bewise.dk/VerifyBasket`
- `POST https://mitid.bewise.dk/VerifyToken`
- `POST https://mitid.bewise.dk/VerifyCustomer`
- redirect to `https://mitid.bewise.dk/start-verification`

The popup is injected only when Bewise says the basket needs verification. The customer is redirected to Bewise/MitID, then a short-lived cookie stores verification flags such as `ageVerified18`, `ageVerified16`, timestamp, and an `idToken`.

## Reuse assessment

Do not copy this directly into WooCommerce as-is.

Reasons:

- It is configured for the old DanDomain shop id and GUID.
- It expects DanDomain-specific JavaScript state and old product ids.
- The product/basket decision appears to happen on the Bewise server.
- The legal/commercial right to use the service likely depends on the Bewise agreement, not just script access.

## Recommended path

For the WooCommerce migration, use one of these:

1. Install a maintained WooCommerce-compatible MitID/age-verification plugin.
2. Ask Bewise whether they can issue a WooCommerce/WordPress setup using the existing account.
3. Integrate with a MitID age-verification provider using an official/server-side flow.

Avoid a simple checkbox-only age gate for beer checkout. It may be useful as a UX warning, but it should not be treated as the compliance mechanism.
