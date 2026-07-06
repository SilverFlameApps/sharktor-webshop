# Product Data Model

Date: 2026-07-05

This is the first practical WooCommerce product model for the local Sharktor Brewing / Next Level Cozy prototype.

## Shared WooCommerce Fields

Use native WooCommerce fields where possible:

- Name
- Short description
- Description
- Regular price
- SKU
- Stock monitoring
- Stock quantity
- Weight
- Shipping class
- Product categories
- Product images

## Beer Fields

Beer products should use:

- Name
- Style
- ABV
- Short description
- Description
- Ingredients
- Can size: `33cl` or `44cl`
- Stock monitoring
- Weight
- Shipping class: `Beer and glass`

Ingredient/allergen rule:

- Ingredients should be visible on the product page.
- Allergens should be bold inside the ingredient text, for example: `Water, <strong>barley</strong>, hops, yeast`.
- For now, ingredients are stored both in the product description for formatted display and as a WooCommerce attribute for filtering/export experiments.

## Hot Sauce / Merch Fields

Hot sauce and simple merch should use:

- Name
- Short description
- Description
- Ingredients, where relevant
- Stock monitoring
- Weight
- Shipping class: `Sauce and merch`

## Clothing Fields

Clothing products should use:

- Name
- Short description
- Description
- Size
- Color, if relevant
- Stock monitoring
- Weight
- Shipping class: `Clothing`

Current size terms:

- Small
- Medium
- Large
- XLarge
- XXLarge
- One size

## WooCommerce Attributes

Current prototype attributes:

- Brand
- Style
- ABV
- Can size
- Ingredients
- Size
- Color

Older local prototype attributes such as `Beer style`, `Packaging`, and `Allergens` may still exist in the local database from early bootstrap runs. They are not part of the current intended model and can be cleaned up after the product model settles.

## Shipping Classes

Current prototype shipping classes:

- Beer and glass
- Clothing
- Sauce and merch

These are placeholders for Shipmondo testing. They may change after real carrier/service-point rules are configured.
