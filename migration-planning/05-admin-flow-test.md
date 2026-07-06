# Admin Flow Test

Date: 2026-07-05

Goal: make sure WooCommerce feels usable for day-to-day product work before investing heavily in design.

Local admin:

- URL: http://localhost:8080/wp-admin/
- Username: `admin`
- Password: `local-dev-change-me`

## Test 1 - Add Beer Product

Create one new beer product manually in WooCommerce admin.

Required fields:

- Name
- Regular price
- Style
- ABV
- Short description
- Description
- Ingredients with allergens in bold
- Can size: `33cl` or `44cl`
- Stock monitoring enabled
- Stock quantity
- Weight
- Shipping class: `Beer and glass`
- Category under Sharktor Brewing / Beers & More

Pass criteria:

- Product appears in the Sharktor Brewing storefront.
- Style, ABV, can size, and ingredients are visible enough for a customer.
- Stock quantity is visible and editable in admin.
- Product can be added to cart.

## Test 2 - Add Clothing Product

Create one new clothing product manually in WooCommerce admin.

Required fields:

- Name
- Regular price
- Short description
- Description
- Size: Small, Medium, Large, XLarge, XXLarge, or One size
- Color, if relevant
- Stock monitoring enabled
- Stock quantity
- Weight
- Shipping class: `Clothing`
- Category under Next Level Cozy / T-Shirts or Socks

Pass criteria:

- Product appears in the Next Level Cozy storefront.
- Size information is visible enough for a customer.
- Stock quantity is visible and editable in admin.
- Product can be added to the same cart as a beer product.

## Test 3 - Mixed Cart

Add at least one beer product and one clothing product to the same cart.

Pass criteria:

- Both brands can coexist in one cart.
- Checkout remains available.
- Shipping class difference does not break the cart.

## Test 4 - Featured Product Toggle

Mark one beer product and one clothing product as featured.

In WooCommerce this can be done with the built-in featured product control:

- From `Products`, click the star column for the product, or
- Edit the product and use the product visibility/featured setting.

Pass criteria:

- Featured Sharktor products appear on http://localhost:8080/sharktor-brewing/
- Featured Next Level Cozy products appear on http://localhost:8080/next-level-cozy/
- Featured products from both brands appear on http://localhost:8080/

## Notes To Capture

During testing, write down:

- Which admin fields were easy to find.
- Which fields felt awkward or hidden.
- Whether ingredients/allergen formatting is acceptable.
- Whether beer metadata should be custom fields instead of standard WooCommerce attributes.
- Whether clothing should use simple products or variable products for sizes.
