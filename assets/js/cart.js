/**
 * Cart Operations Helper
 * College Canteen Ordering & Management System
 */

window.cartState = window.cartState || {};

/**
 * Retrieve CSRF token from the page (fetched dynamically)
 * @returns {string}
 */
function getCSRFToken() {
    // Try to get from a meta tag first
    const meta = document.querySelector('meta[name="csrf-token"]');
    if (meta) return meta.getAttribute('content');

    // Otherwise, fetch it from the server (cached)
    if (window._csrfToken) return window._csrfToken;

    // Generate a temporary one (will be validated server-side)
    return '';
}

/* ============================================================
   FLOATING CART BUTTON (kept for non-menu pages, no-op on menu)
   ============================================================ */

/**
 * Show or hide the floating "View Cart" button and update its count badge and total price.
 * @param {number} cartCount
 * @param {number|null} total
 */
function syncFloatingCart(cartCount, total = null) {
    const floatBtn   = document.getElementById('floating-cart-btn');
    const floatBadge = document.getElementById('floating-cart-badge');
    const floatTotal = document.getElementById('floating-cart-total');
    const count = parseInt(cartCount) || 0;
    
    if (floatBtn) {
        if (floatBadge) floatBadge.textContent = count;
        if (count > 0) {
            floatBtn.classList.add('show');
        } else {
            floatBtn.classList.remove('show');
            // Auto close drawer if it gets empty
            toggleDominosCartDrawer(false);
        }
    }
    
    if (floatTotal) {
        if (total !== null && total !== undefined) {
            floatTotal.textContent = '₹' + parseFloat(total).toFixed(2);
        } else {
            // Fallback: Fetch latest cart info
            fetch('../api/cart_action.php?action=get')
                .then(r => r.json())
                .then(response => {
                    if (response.success && response.total !== undefined) {
                        floatTotal.textContent = '₹' + response.total.toFixed(2);
                    }
                })
                .catch(err => console.error('Error fetching cart total:', err));
        }
    }
    
    // Also refresh Domino's panel if present
    refreshDominosCart();
}

/**
 * Toggle the visibility of the Domino's always-visible cart drawer and its backdrop.
 * @param {boolean} show
 */
function toggleDominosCartDrawer(show) {
    const cartCol = document.querySelector('.dominos-cart-col');
    const backdrop = document.getElementById('dominos-cart-backdrop');
    if (!cartCol) return;

    if (show) {
        cartCol.classList.add('show');
        if (backdrop) backdrop.classList.add('show');
        document.body.style.overflow = 'hidden'; // prevent page scroll while drawer is open
    } else {
        cartCol.classList.remove('show');
        if (backdrop) backdrop.classList.remove('show');
        document.body.style.overflow = '';
    }
}

/* ============================================================
   DOMINO'S STYLE ALWAYS-VISIBLE CART PANEL
   ============================================================ */

/**
 * Refresh the Domino's always-visible right-side cart panel.
 * Fetches latest cart from API and re-renders items, totals.
 * No-op if the panel doesn't exist on this page.
 */
function refreshDominosCart() {
    const panel    = document.getElementById('dominos-cart-panel');
    if (!panel) return;

    const emptyEl  = document.getElementById('dcp-empty-state');
    const itemsEl  = document.getElementById('dcp-items-list');
    const footerEl = document.getElementById('dcp-footer');
    const countEl  = document.getElementById('dcp-item-count');

    fetch('../api/cart_action.php?action=get')
        .then(r => r.json())
        .then(response => {
            if (!response.success || !response.items || response.items.length === 0) {
                // Show empty state
                if (emptyEl)  emptyEl.style.display  = '';
                if (itemsEl)  itemsEl.style.display   = 'none';
                if (footerEl) footerEl.style.display  = 'none';
                if (countEl)  countEl.textContent      = '0 items';
                return;
            }

            // Show items
            const totalQty = response.items.reduce((s, i) => s + i.quantity, 0);
            if (countEl) countEl.textContent = totalQty + (totalQty === 1 ? ' item' : ' items');

            let html = '';
            response.items.forEach(item => {
                html += `
                    <div class="dcp-item" id="dcp-item-${item.id}">
                        <div class="dcp-item-info">
                            <span class="dcp-item-name">${item.name}</span>
                            <span class="dcp-item-price">&#8377;${item.price.toFixed(2)}</span>
                        </div>
                        <div class="dcp-item-controls">
                            <button class="dcp-qty-btn" onclick="dcpUpdateQty(${item.id}, ${item.quantity - 1})" aria-label="Decrease">
                                ${item.quantity === 1 ? '<i class="bi bi-trash3"></i>' : '<i class="bi bi-dash-lg"></i>'}
                            </button>
                            <span class="dcp-qty-val">${item.quantity}</span>
                            <button class="dcp-qty-btn" onclick="dcpUpdateQty(${item.id}, ${item.quantity + 1})" aria-label="Increase">
                                <i class="bi bi-plus-lg"></i>
                            </button>
                        </div>
                        <span class="dcp-item-total">&#8377;${item.total.toFixed(2)}</span>
                    </div>
                `;
            });
            if (itemsEl) itemsEl.innerHTML = html;

            // Totals
            const subtotalEl = document.getElementById('dcp-subtotal');
            const gstEl      = document.getElementById('dcp-gst');
            const totalEl    = document.getElementById('dcp-total');
            if (subtotalEl) subtotalEl.textContent = '\u20B9' + response.subtotal.toFixed(2);
            if (gstEl)      gstEl.textContent      = '\u20B9' + response.gst.toFixed(2);
            if (totalEl)    totalEl.textContent     = '\u20B9' + response.total.toFixed(2);

            // Sync floating cart total amount
            const floatTotal = document.getElementById('floating-cart-total');
            if (floatTotal) floatTotal.textContent = '₹' + response.total.toFixed(2);

            // Show panel
            if (emptyEl)  emptyEl.style.display  = 'none';
            if (itemsEl)  itemsEl.style.display   = '';
            if (footerEl) footerEl.style.display  = '';
        })
        .catch(err => console.error('Dominos cart refresh error:', err));
}

/**
 * Handle qty change from inside the Domino's cart panel.
 * @param {number} itemId
 * @param {number} qty
 */
function dcpUpdateQty(itemId, qty) {
    updateItemQty(itemId, qty);
    // Panel will auto-refresh via the updateItemQty -> syncFloatingCart -> refreshDominosCart chain
}

// Initialise Domino's cart panel on page load
document.addEventListener('DOMContentLoaded', function() {
    refreshDominosCart();

    // Intercept navbar cart link clicks if on browse page
    const navbarCartBtn = document.querySelector('a[aria-label="View shopping cart"]');
    if (navbarCartBtn && document.getElementById('dominos-cart-panel')) {
        navbarCartBtn.addEventListener('click', function(e) {
            e.preventDefault();
            toggleDominosCartDrawer(true);
        });
    }

    // Initialize floating cart display based on initial state
    fetch('../api/cart_action.php?action=get')
        .then(r => r.json())
        .then(response => {
            if (response.success) {
                syncFloatingCart(response.cart_count, response.total);
            }
        })
        .catch(err => console.error('Init cart sync error:', err));
});


/* ============================================================
   CART SIDEBAR DRAWER (Zomato / Swiggy style)
   ============================================================ */

/**
 * Open or close the right-side cart drawer overlay.
 * @param {boolean} show
 */
function toggleCartSidebar(show) {
    const sidebar  = document.getElementById('cartSidebar');
    const backdrop = document.getElementById('sidebarBackdropCart');
    if (!sidebar || !backdrop) return;

    if (show) {
        loadSidebarCartItems();
        sidebar.classList.add('show');
        backdrop.classList.add('show');
        document.body.style.overflow = 'hidden'; // prevent page scroll while drawer open
    } else {
        sidebar.classList.remove('show');
        backdrop.classList.remove('show');
        document.body.style.overflow = '';
    }
}

/**
 * Fetch cart items from the API and render them inside the sidebar drawer.
 */
function loadSidebarCartItems() {
    const container = document.getElementById('cart-sidebar-items');
    const summary   = document.getElementById('cart-sidebar-summary');
    if (!container) return;

    // Loading spinner
    container.innerHTML = `
        <div class="text-center py-5">
            <div class="spinner-border" style="color: var(--primary);" role="status">
                <span class="visually-hidden">Loading...</span>
            </div>
        </div>
    `;

    fetch('../api/cart_action.php?action=get')
        .then(r => r.json())
        .then(response => {
            if (!response.success || !response.items || response.items.length === 0) {
                container.innerHTML = `
                    <div class="text-center py-5">
                        <i class="bi bi-cart-x" style="font-size: 3.5rem; color: var(--text-secondary);"></i>
                        <h6 class="mt-3 fw-bold" style="color: var(--text-primary);">Your cart is empty</h6>
                        <p class="small" style="color: var(--text-secondary);">Add items from the menu to get started!</p>
                    </div>
                `;
                if (summary) summary.classList.add('d-none');
                return;
            }

            let html = '';
            response.items.forEach(item => {
                const imgSrc = getProductImageUrlJS(item.image_path);
                html += `
                    <div class="cart-sidebar-item" id="sidebar-item-${item.id}">
                        <div class="cart-sidebar-item-info">
                            <img src="${imgSrc}" alt="${item.name}" class="cart-sidebar-item-img">
                            <div>
                                <span class="cart-sidebar-item-name">${item.name}</span>
                                <span class="cart-sidebar-item-price">₹${item.price.toFixed(2)} each</span>
                            </div>
                        </div>
                        <div class="cart-sidebar-item-controls">
                            <div class="qty-control">
                                <button class="qty-btn" onclick="updateSidebarCartQty(${item.id}, ${item.quantity - 1})" aria-label="Decrease">
                                    <i class="bi bi-dash-lg"></i>
                                </button>
                                <span class="qty-value">${item.quantity}</span>
                                <button class="qty-btn" onclick="updateSidebarCartQty(${item.id}, ${item.quantity + 1})" aria-label="Increase">
                                    <i class="bi bi-plus-lg"></i>
                                </button>
                            </div>
                            <span class="cart-sidebar-item-total">₹${item.total.toFixed(2)}</span>
                            <button class="btn btn-link btn-sm p-0" style="color: var(--danger);" onclick="updateSidebarCartQty(${item.id}, 0)" aria-label="Remove">
                                <i class="bi bi-trash3"></i>
                            </button>
                        </div>
                    </div>
                `;
            });
            container.innerHTML = html;

            // Update subtotal
            const subtotalEl = document.getElementById('sidebar-subtotal');
            if (subtotalEl) subtotalEl.textContent = '₹' + response.subtotal.toFixed(2);

            if (summary) summary.classList.remove('d-none');
        })
        .catch(err => {
            console.error('Cart sidebar load error:', err);
            container.innerHTML = `<div class="text-center py-4" style="color: var(--danger);">Failed to load cart. Please try again.</div>`;
        });
}

/**
 * Update a cart item quantity from inside the sidebar, then reload sidebar.
 * @param {number} itemId
 * @param {number} qty
 */
function updateSidebarCartQty(itemId, qty) {
    // Optimistic disable of buttons to prevent double-clicks
    updateItemQty(itemId, qty);
    setTimeout(loadSidebarCartItems, 350);
}

/* ============================================================
   CARD UI SYNC
   ============================================================ */

/**
 * Sync window.cartState after a card quantity changes.
 * @param {number} itemId
 * @param {number} qty
 */
function updateCardQtyUI(itemId, qty) {
    if (qty > 0) {
        window.cartState[itemId] = qty;
    } else {
        delete window.cartState[itemId];
    }
}

/* ============================================================
   LOCAL QTY ADJUSTMENT (browse page stepper)
   ============================================================ */

function incrementLocalQty(itemId) {
    const el = document.getElementById('local-qty-' + itemId);
    if (!el) return;
    let currentVal = parseInt(el.innerText) || 1;
    let newVal = currentVal + 1;
    if (window.cartState[itemId] !== undefined) {
        updateItemQty(itemId, newVal);
    } else {
        el.innerText = newVal;
    }
}

function decrementLocalQty(itemId) {
    const el = document.getElementById('local-qty-' + itemId);
    if (!el) return;
    let currentVal = parseInt(el.innerText) || 1;
    if (currentVal <= 1) {
        if (window.cartState[itemId] !== undefined) {
            updateItemQty(itemId, 0);
        }
        return;
    }
    let newVal = currentVal - 1;
    if (window.cartState[itemId] !== undefined) {
        updateItemQty(itemId, newVal);
    } else {
        el.innerText = newVal;
    }
}

function addSelectedToCart(itemId) {
    const el = document.getElementById('local-qty-' + itemId);
    let qty = el ? (parseInt(el.innerText) || 1) : 1;
    updateItemQty(itemId, qty);
}

/* ============================================================
   CORE CART AJAX OPERATIONS
   ============================================================ */

/**
 * Update the quantity of an item in cart (also handles remove when qty=0).
 * @param {number} itemId
 * @param {number} qty
 */
function updateItemQty(itemId, qty) {
    if (qty < 0) return;
    ajaxPost('../api/cart_action.php', {
        action: 'update',
        item_id: itemId,
        quantity: qty,
        csrf_token: getCSRFToken()
    }, function(response) {
        if (response.success) {
            // Sync state
            if (response.cart) window.cartState = response.cart;
            updateCardQtyUI(itemId, qty);

            // Navbar badge (sync both desktop and mobile)
            const badges = [document.getElementById('cart-badge'), document.getElementById('m-cart-badge')];
            badges.forEach(badge => {
                if (badge) {
                    if (response.cart_count > 0) {
                        badge.innerText = response.cart_count;
                        badge.classList.remove('d-none');
                    } else {
                        badge.classList.add('d-none');
                    }
                }
            });

            // Floating cart button
            syncFloatingCart(response.cart_count, response.total);

            // Full cart page (if open)
            if (document.getElementById('cart-items-list')) {
                loadCartDetails();
            }
        } else {
            showToast('Stock Issue', response.message, 'danger');
        }
    });
}

/**
 * Add an item to the cart (keeps user on menu page).
 * @param {number} itemId
 * @param {number} quantity
 */
function addToCart(itemId, quantity = 1) {
    ajaxPost('../api/cart_action.php', {
        action: 'add',
        item_id: itemId,
        quantity: quantity,
        csrf_token: getCSRFToken()
    }, function(response) {
        if (response.success) {
            showToast('Added!', response.message, 'success');

            // Sync state
            if (response.cart) window.cartState = response.cart;
            const actualQty = response.cart ? (response.cart[itemId] || 0) : quantity;
            updateCardQtyUI(itemId, actualQty);

            // Navbar badge (sync both desktop and mobile)
            const badges = [document.getElementById('cart-badge'), document.getElementById('m-cart-badge')];
            badges.forEach(badge => {
                if (badge) {
                    badge.innerText = response.cart_count;
                    badge.classList.remove('d-none');
                }
            });

            // Floating cart button — show it, do NOT open drawer
            syncFloatingCart(response.cart_count, response.total);

        } else {
            showToast('Unable to Add', response.message, 'danger');
        }
    });
}

/**
 * Remove an item completely from the cart.
 * @param {number} itemId
 */
function removeFromCart(itemId) {
    ajaxPost('../api/cart_action.php', {
        action: 'remove',
        item_id: itemId,
        csrf_token: getCSRFToken()
    }, function(response) {
        if (response.success) {
            showToast('Removed', response.message, 'info');
            updateCardQtyUI(itemId, 0);

            // Reload full cart page view
            loadCartDetails();

            // Navbar badge (sync both desktop and mobile)
            const badges = [document.getElementById('cart-badge'), document.getElementById('m-cart-badge')];
            badges.forEach(badge => {
                if (badge) {
                    if (response.cart_count > 0) {
                        badge.innerText = response.cart_count;
                        badge.classList.remove('d-none');
                    } else {
                        badge.classList.add('d-none');
                    }
                }
            });

            // Floating cart button
            syncFloatingCart(response.cart_count, response.total);
        }
    });
}

/**
 * Alias used by cart.php page quantity steppers.
 * @param {number} itemId
 * @param {number} qty
 */
function updateCartQty(itemId, qty) {
    updateItemQty(itemId, qty);
}

/**
 * Direct purchase – delegates to addToCart (no page redirect).
 * @param {number} itemId
 */
function buyNow(itemId) {
    addToCart(itemId, 1);
}

/* ============================================================
   FULL CART PAGE RENDER  (cart.php)
   ============================================================ */

function loadCartDetails() {
    const itemsContainer = document.getElementById('cart-items-list');
    if (!itemsContainer) return;

    fetch('../api/cart_action.php?action=get')
        .then(r => r.json())
        .then(response => {
            if (!response.success || response.items.length === 0) {
                itemsContainer.innerHTML = `
                    <div class="text-center py-5 text-secondary">
                        <i class="bi bi-cart-x text-muted" style="font-size: 3rem;"></i>
                        <h5 class="mt-3 fw-bold">Your cart is empty</h5>
                        <p class="small mb-4">Go to the Browse Menu to add some delicious food!</p>
                        <a href="browse.php" class="btn btn-primary">Browse Menu</a>
                    </div>
                `;
                const billCard = document.getElementById('billing-summary-card');
                if (billCard) billCard.classList.add('d-none');
                return;
            }

            const billCard = document.getElementById('billing-summary-card');
            if (billCard) billCard.classList.remove('d-none');

            let html = '';
            response.items.forEach(item => {
                html += `
                    <div class="cart-item-row">
                        <!-- Thumbnail -->
                        <img src="${getProductImageUrlJS(item.image_path)}" alt="${item.name}" class="cart-item-thumb">
                        <!-- Info -->
                        <div class="cart-item-info">
                            <span class="cart-item-name">${item.name}</span>
                            <span class="cart-item-meta">&#8377;${item.price.toFixed(2)} &bull; <i class="bi bi-clock" style="font-size:10px;"></i> ${item.prep_time}m</span>
                        </div>
                        <!-- Qty stepper -->
                        <div class="cart-item-stepper">
                            <button class="cart-stepper-btn" onclick="updateCartQty(${item.id}, ${item.quantity - 1})" aria-label="Decrease">
                                ${item.quantity === 1 ? '<i class="bi bi-trash3" style="font-size:11px;"></i>' : '<i class="bi bi-dash-lg" style="font-size:11px;"></i>'}
                            </button>
                            <span class="cart-stepper-val">${item.quantity}</span>
                            <button class="cart-stepper-btn" onclick="updateCartQty(${item.id}, ${item.quantity + 1})" aria-label="Increase">
                                <i class="bi bi-plus-lg" style="font-size:11px;"></i>
                            </button>
                        </div>
                        <!-- Line total -->
                        <span class="cart-item-total">&#8377;${item.total.toFixed(2)}</span>
                        <!-- Remove -->
                        <button class="cart-item-remove" onclick="removeFromCart(${item.id})" aria-label="Remove item">
                            <i class="bi bi-x-lg"></i>
                        </button>
                    </div>
                `;
            });
            itemsContainer.innerHTML = html;

            document.getElementById('bill-subtotal').innerText = '₹' + response.subtotal.toFixed(2);
            document.getElementById('bill-discount').innerText = '-₹' + response.discount.toFixed(2);
            const gstEl = document.getElementById('bill-gst');
            if (gstEl) gstEl.innerText = '₹' + response.gst.toFixed(2);
            document.getElementById('bill-total').innerText = '₹' + response.total.toFixed(2);

            const couponInput = document.getElementById('coupon-code');
            const couponBtn   = document.getElementById('coupon-btn');
            if (couponInput && couponBtn) {
                if (response.coupon_code) {
                    couponInput.value    = response.coupon_code;
                    couponInput.disabled = true;
                    couponBtn.innerText  = 'Remove';
                    couponBtn.className  = 'btn btn-outline-danger';
                    couponBtn.setAttribute('onclick', 'removeCoupon()');
                } else {
                    couponInput.value    = '';
                    couponInput.disabled = false;
                    couponBtn.innerText  = 'Apply';
                    couponBtn.className  = 'btn btn-primary';
                    couponBtn.setAttribute('onclick', 'applyCoupon()');
                }
            }
        });
}

function applyCoupon() {
    const code = document.getElementById('coupon-code').value;
    ajaxPost('../api/cart_action.php', {
        action: 'apply_coupon',
        coupon_code: code,
        csrf_token: getCSRFToken()
    }, function(response) {
        if (response.success) {
            showToast('Coupon Applied!', response.message, 'success');
            loadCartDetails();
        } else {
            showToast('Invalid Coupon', response.message, 'danger');
        }
    });
}

function removeCoupon() {
    ajaxPost('../api/cart_action.php', {
        action: 'remove_coupon',
        csrf_token: getCSRFToken()
    }, function(response) {
        if (response.success) {
            showToast('Coupon Removed', response.message, 'info');
            loadCartDetails();
        }
    });
}

/* ============================================================
   IMAGE URL HELPER
   ============================================================ */

function getProductImageUrlJS(imagePath) {
    const localImages = ['biryani.jpg', 'idli.jpg', 'paneer.jpg', 'sandwich.jpg', 'tea.jpg'];
    if (localImages.includes(imagePath)) return '../uploads/' + imagePath;

    const unsplashMappings = {
        'classic_maggi.jpg':    'https://images.unsplash.com/photo-1612927601601-6638404737ce?auto=format&fit=crop&w=500&q=80',
        'cheese_maggi.jpg':     'https://images.unsplash.com/photo-1551183053-bf91a1d81141?auto=format&fit=crop&w=500&q=80',
        'veggie_maggi.jpg':     'https://images.unsplash.com/photo-1569718212165-3a8278d5f624?auto=format&fit=crop&w=500&q=80',
        'samosa.jpg':           'https://images.unsplash.com/photo-1601050690597-df056fb4ce78?auto=format&fit=crop&w=500&q=80',
        'fries.jpg':            'https://images.unsplash.com/photo-1573080496219-bb080dd4f877?auto=format&fit=crop&w=500&q=80',
        'sandwich.jpg':         'https://images.unsplash.com/photo-1528735602780-2552fd46c7af?auto=format&fit=crop&w=500&q=80',
        'paneer_roll.jpg':      'https://images.unsplash.com/photo-1668236543090-82eba5ee5976?auto=format&fit=crop&w=500&q=80',
        'aloo_tikki.jpg':       'https://images.unsplash.com/photo-1589301760014-d929f3979dbc?auto=format&fit=crop&w=500&q=80',
        'hot_coffee.jpg':       'https://images.unsplash.com/photo-1541167760496-1628856ab772?auto=format&fit=crop&w=500&q=80',
        'masala_chai.jpg':      'https://images.unsplash.com/photo-1576092768241-dec231879fc3?auto=format&fit=crop&w=500&q=80',
        'hot_chocolate.jpg':    'https://images.unsplash.com/photo-1544787219-7f47ccb76574?auto=format&fit=crop&w=500&q=80',
        'iced_coffee.jpg':      'https://images.unsplash.com/photo-1517701604599-bb29b565090c?auto=format&fit=crop&w=500&q=80',
        'lime_soda.jpg':        'https://images.unsplash.com/photo-1513558161293-cdaf765ed2fd?auto=format&fit=crop&w=500&q=80',
        'cold_drink.jpg':       'https://images.unsplash.com/photo-1622483767028-3f66f32aef97?auto=format&fit=crop&w=500&q=80',
        'cold_coffee.jpg':      'https://images.unsplash.com/photo-1541658016709-82535e94bc69?auto=format&fit=crop&w=500&q=80',
        'brownie.jpg':          'https://images.unsplash.com/photo-1564355808539-22fda35bed7e?auto=format&fit=crop&w=500&q=80',
        'ice_cream.jpg':        'https://images.unsplash.com/photo-1497034825429-c343d7c6a68f?auto=format&fit=crop&w=500&q=80',
        'chocolate_shake.jpg':  'https://images.unsplash.com/photo-1572490122747-3968b75cc699?auto=format&fit=crop&w=500&q=80'
    };
    return unsplashMappings[imagePath] || 'https://images.unsplash.com/photo-1546069901-ba9599a7e63c?auto=format&fit=crop&w=500&q=80';
}