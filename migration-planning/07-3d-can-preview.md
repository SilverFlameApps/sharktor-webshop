# 3D Can Preview Prototype

Date: 2026-07-05

## Goal

Show a lightweight 3D can preview on beer product pages only. Product grids, featured boxes, and non-beer product pages should keep the normal WooCommerce product image.

## First Prototype

The first implementation uses a small local WordPress plugin:

`local-dev/wp-plugins/sharktor-3d-can`

It renders on WooCommerce single product pages when the product looks like beer:

- Product is in `beers-more` or `beer-packs`, or
- Product has beer attributes such as `ABV`, `Can size`, or `Style`.

The viewer:

- Uses a simple web-native can mesh.
- Uses the WooCommerce product image as a near-full wrap label.
- Maps labels using the physical source label size: `120mm x 205mm`.
- Loads a local vendored Three.js module on product pages where the viewer appears.
- Allows drag-to-rotate.
- Pauses auto-rotation for a few seconds after manual rotation.
- Leaves shop/product cards unchanged.
- Moves WooCommerce product tabs next to the 3D preview on beer product pages.
- Uses a wider two-column product-page band so tab content has room to breathe on desktop.
- Spans the full product layout width instead of being constrained to one product-grid column.
- Inserts the 3D/tabs band after the top product columns block, not inside the product image column.
- Uses the same `alignwide` width behavior as the top product block so the section edges line up.

## Label Mapping

Current assumption:

- Label artwork size: 120mm high x 205mm wide.
- 205mm is treated as the can circumference for the 44cl can.
- The viewer leaves a tiny seam at the back by wrapping 98.5% of the cylinder.

Calculation:

```text
can radius = 1 scene unit
can circumference = 2 * pi * radius
mm_to_units = circumference / 205
label_height_units = 120 * mm_to_units
label_wrap_angle = 2 * pi * 0.985
```

## STL Note

The local STL file exists at:

`E:\Docker\Website\can.stl`

The STL is useful as shape reference, but STL generally does not contain UV mapping. For reliable label placement, the prototype uses generated web geometry instead of the STL.

If this direction works, a later pass can create a proper UV-mapped `.glb` can model for better realism.

## Test Product

Use the manually created product:

`Sherbert Sour 6%`

The product image is expected to work as a front decal.
