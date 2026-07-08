(function () {
    const settings = window.sharktorStorefront || {};

    function setBusy(control, busy) {
        control.classList.toggle('is-busy', busy);
        control.querySelectorAll('button').forEach((button) => {
            button.disabled = busy;
        });
    }

    function setQuantity(control, quantity) {
        const safeQuantity = Math.max(0, parseInt(quantity, 10) || 0);
        control.dataset.quantity = String(safeQuantity);
        control.classList.toggle('is-active', safeQuantity > 0);
        const count = control.querySelector('.sharktor-card-cart__count');
        if (count) {
            count.textContent = String(safeQuantity);
        }
    }

    function refreshCartDisplay(data) {
        if (data && typeof data.cartCount !== 'undefined') {
            document.querySelectorAll('.cart-contents .count, .cart-count, [data-cart-count]').forEach((element) => {
                element.textContent = String(data.cartCount);
                if (element.hasAttribute('data-cart-count')) {
                    element.setAttribute('data-cart-count', String(data.cartCount));
                }
            });
        }

        if (window.jQuery && window.jQuery(document.body).trigger) {
            window.jQuery(document.body).trigger('wc_fragment_refresh');
        }

        document.body.dispatchEvent(new CustomEvent('wc-blocks_added_to_cart', {
            bubbles: true,
            detail: {
                preserveCartData: false,
            },
        }));
    }

    function updateQuantity(control, quantity) {
        const ajaxUrl = settings.ajaxUrl || (window.woocommerce_params && window.woocommerce_params.ajax_url) || '/wp-admin/admin-ajax.php';
        const nonce = settings.nonce || control.dataset.nonce || '';

        if (!ajaxUrl || !nonce) {
            return;
        }

        const body = new URLSearchParams();
        body.set('action', 'sharktor_storefront_set_cart_quantity');
        body.set('nonce', nonce);
        body.set('product_id', control.dataset.productId || '');
        body.set('quantity', String(Math.max(0, quantity)));

        setBusy(control, true);

        fetch(ajaxUrl, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
            },
            body: body.toString(),
        })
            .then((response) => response.json())
            .then((data) => {
                if (!data || !data.success) {
                    throw new Error('Cart update failed');
                }

                setQuantity(control, data.data.quantity);
                refreshCartDisplay(data.data);
                document.body.dispatchEvent(new CustomEvent('sharktor:cart-updated', { detail: data.data }));
            })
            .catch(() => {
                control.classList.add('has-error');
                window.setTimeout(() => control.classList.remove('has-error'), 1400);
            })
            .finally(() => setBusy(control, false));
    }

    document.addEventListener('click', (event) => {
        const button = event.target.closest('.sharktor-card-cart button');
        if (!button) {
            return;
        }

        const control = button.closest('.sharktor-card-cart');
        const quantity = parseInt(control.dataset.quantity, 10) || 0;

        if (button.classList.contains('sharktor-card-cart__quick')) {
            updateQuantity(control, 1);
            return;
        }

        if (button.classList.contains('sharktor-card-cart__minus')) {
            updateQuantity(control, quantity - 1);
            return;
        }

        if (button.classList.contains('sharktor-card-cart__plus')) {
            updateQuantity(control, quantity + 1);
        }
    });

    document.addEventListener('change', (event) => {
        const input = event.target.closest('[data-sharktor-auto-filter] input');
        if (!input) {
            return;
        }

        input.form.submit();
    });

    let placementAttempts = 0;
    let placementTimer = 0;

    function findHeaderCartTarget() {
        const cartTargets = Array.from(document.querySelectorAll(
            '.wp-block-woocommerce-mini-cart, .wc-block-mini-cart, [data-block-name="woocommerce/mini-cart"], .wc-block-cart-link'
        ));

        if (!cartTargets.length) {
            return null;
        }

        return cartTargets.find((cartTarget) => {
            const rect = cartTarget.getBoundingClientRect();
            return rect.top < 220 && rect.width > 0 && rect.height > 0;
        }) || cartTargets[0];
    }

    function placeCurrencySwitcher() {
        const switcher = document.querySelector('.sharktor-currency-switcher');
        const cartLink = document.querySelector('.sharktor-cart-icon-link');
        if (!switcher || !cartLink) {
            return;
        }

        const account = document.querySelector('.wp-block-woocommerce-customer-account');
        const headerCartTarget = findHeaderCartTarget();
        const navGroup = document.querySelector('header .wp-block-group.is-content-justification-right') ||
            document.querySelector('header .wp-block-navigation') ||
            document.querySelector('.wp-site-blocks > header');

        if (headerCartTarget && headerCartTarget.parentElement) {
            document.querySelectorAll('.sharktor-header-cart-cluster').forEach((cluster) => {
                if (cluster !== headerCartTarget.parentElement) {
                    cluster.classList.remove('sharktor-header-cart-cluster');
                }
            });
            headerCartTarget.parentElement.classList.add('sharktor-header-cart-cluster');
            headerCartTarget.parentElement.insertBefore(switcher, headerCartTarget);
        } else if (account && account.parentElement) {
            account.parentElement.insertBefore(switcher, account);
            account.parentElement.insertBefore(cartLink, account.nextSibling);
        } else if (navGroup) {
            navGroup.appendChild(switcher);
            navGroup.appendChild(cartLink);
        }

        if (headerCartTarget) {
            cartLink.hidden = true;
        } else {
            cartLink.hidden = false;
        }
        switcher.classList.remove('is-pending');
        cartLink.classList.remove('is-pending');
    }

    function scheduleCurrencyPlacement() {
        window.clearTimeout(placementTimer);
        placementTimer = window.setTimeout(() => {
            placeCurrencySwitcher();
            placementAttempts += 1;

            if (placementAttempts < 12) {
                scheduleCurrencyPlacement();
            }
        }, placementAttempts < 3 ? 120 : 500);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', scheduleCurrencyPlacement);
    } else {
        scheduleCurrencyPlacement();
    }

    window.addEventListener('load', scheduleCurrencyPlacement);
    document.body.addEventListener('wc-blocks_added_to_cart', scheduleCurrencyPlacement);
    document.body.addEventListener('wc-blocks_removed_from_cart', scheduleCurrencyPlacement);
})();
