(() => {
    function init() {
        const root = document.querySelector('[data-qr-menu]');
        if (!root) {
            return;
        }

        function normalizeEndpointForSameOrigin(endpoint) {
            const raw = String(endpoint || '').trim();
            if (raw === '') {
                return '';
            }

            try {
                const parsed = new URL(raw, window.location.origin);
                if (parsed.origin !== window.location.origin) {
                    return `${parsed.pathname}${parsed.search}${parsed.hash}`;
                }

                return parsed.toString();
            } catch {
                return raw;
            }
        }

        const branchId = Number.parseInt(root.getAttribute('data-branch-id') || '0', 10);
        const requestOrderUrl = normalizeEndpointForSameOrigin(root.getAttribute('data-request-order-url') || '');
        const csrfToken = String(root.getAttribute('data-csrf-token') || '').trim();

        const searchInput = root.querySelector('[data-product-search]');
        const resetFiltersButton = root.querySelector('[data-reset-filters]');
        const categoryButtons = Array.from(root.querySelectorAll('[data-category-btn]'));
        const productCards = Array.from(root.querySelectorAll('[data-product-card]'));

        const openCartButton = root.querySelector('[data-open-cart]');
        const cartCount = root.querySelector('[data-cart-count]');
        const cartItems = root.querySelector('[data-cart-items]');
        const emptyRow = root.querySelector('[data-empty-row]');
        const cartTotal = root.querySelector('[data-cart-total]');
        const cartError = root.querySelector('[data-cart-error]');
        const clearCartButton = root.querySelector('[data-clear-cart]');
        const requestOrderButton = root.querySelector('[data-request-order]');
        const customerNameInput = root.querySelector('[data-customer-name-input]');
        const tableNumberInput = root.querySelector('[data-table-number-input]');
        const requestConfirmModalElement = root.querySelector('[data-request-confirm-modal]');
        const requestConfirmMessageElement = root.querySelector('[data-request-confirm-message]');
        const requestConfirmYesButton = root.querySelector('[data-request-confirm-yes]');
        const requestSuccessModalElement = root.querySelector('[data-request-success-modal]');
        const requestSuccessMessageElement = root.querySelector('[data-request-success-message]');

        const cartModalElement = root.querySelector('[data-cart-modal]');

        if (!(cartItems instanceof HTMLElement)
            || !(cartTotal instanceof HTMLElement)
            || !(cartModalElement instanceof HTMLElement)) {
            return;
        }

        const bootstrapModal = window.bootstrap && window.bootstrap.Modal
            ? window.bootstrap.Modal
            : null;

        if (!bootstrapModal) {
            return;
        }

        const cartModal = bootstrapModal.getOrCreateInstance(cartModalElement);
        const requestConfirmModal = requestConfirmModalElement instanceof HTMLElement
            ? bootstrapModal.getOrCreateInstance(requestConfirmModalElement)
            : null;
        const requestSuccessModal = requestSuccessModalElement instanceof HTMLElement
            ? bootstrapModal.getOrCreateInstance(requestSuccessModalElement)
            : null;

        const cart = new Map();
        let activeCategory = 'all';
        let searchTerm = '';
        let isRequestSubmitting = false;

        function escapeHtml(value) {
            return String(value)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#39;');
        }

        function formatMoney(value) {
            const amount = Number.isFinite(value) ? value : 0;
            return `PHP ${amount.toFixed(2)}`;
        }

        function normalizeCustomerName(value) {
            return String(value || '').trim().replace(/\s+/g, ' ');
        }

        function normalizeTableNumber(value) {
            return String(value || '').trim().replace(/\s+/g, ' ');
        }

        function showRequestSuccessPopup(message) {
            const safeMessage = String(message || '').trim() || 'Successfully requested order.';

            if (requestSuccessMessageElement instanceof HTMLElement) {
                requestSuccessMessageElement.textContent = safeMessage;
            }

            if (requestSuccessModal) {
                requestSuccessModal.show();
                return;
            }

            setCartError(safeMessage);
        }

        function showRequestConfirmPopup(message) {
            const safeMessage = String(message || '').trim()
                || 'This will be your FINAL order. You cannot change it after submitting. Continue?';

            if (requestConfirmMessageElement instanceof HTMLElement) {
                requestConfirmMessageElement.textContent = safeMessage;
            }

            if (!(requestConfirmModal && requestConfirmModalElement instanceof HTMLElement)) {
                setCartError(safeMessage);
                return Promise.resolve(false);
            }

            return new Promise((resolve) => {
                let resolved = false;

                const resolveOnce = (value) => {
                    if (resolved) {
                        return;
                    }

                    resolved = true;
                    requestConfirmModalElement.removeEventListener('hidden.bs.modal', handleHidden);

                    if (requestConfirmYesButton instanceof HTMLElement) {
                        requestConfirmYesButton.removeEventListener('click', handleConfirm);
                    }

                    resolve(value);
                };

                const handleHidden = () => {
                    resolveOnce(false);
                };

                const handleConfirm = () => {
                    resolveOnce(true);
                    requestConfirmModal.hide();
                };

                requestConfirmModalElement.addEventListener('hidden.bs.modal', handleHidden);

                if (requestConfirmYesButton instanceof HTMLElement) {
                    requestConfirmYesButton.addEventListener('click', handleConfirm);
                }

                requestConfirmModal.show();
            });
        }

        function setRequestButtonBusy(isBusy) {
            if (!(requestOrderButton instanceof HTMLButtonElement)) {
                return;
            }

            const cartHasItems = cart.size > 0;
            requestOrderButton.disabled = isBusy || !cartHasItems;
            requestOrderButton.textContent = isBusy ? 'Submitting...' : 'Request Order';
        }

        function setCartError(message) {
            if (!(cartError instanceof HTMLElement)) {
                return;
            }

            if (message === '') {
                cartError.classList.add('d-none');
                cartError.textContent = '';
                return;
            }

            cartError.classList.remove('d-none');
            cartError.textContent = message;
        }

        function getCardData(card) {
            const article = card.querySelector('.qr-product-card');
            if (!(article instanceof HTMLElement)) {
                return null;
            }

            const productId = Number.parseInt(article.getAttribute('data-product-id') || '0', 10);
            const productName = String(article.getAttribute('data-product-name') || '').trim();
            const productPrice = Number.parseFloat(article.getAttribute('data-product-price') || '0');

            if (!Number.isFinite(productId) || productId <= 0 || productName === '') {
                return null;
            }

            return {
                id: productId,
                name: productName,
                price: Number.isFinite(productPrice) ? productPrice : 0,
            };
        }

        function updateCartBadge() {
            if (!(cartCount instanceof HTMLElement)) {
                return;
            }

            let count = 0;
            cart.forEach((item) => {
                count += item.quantity;
            });

            cartCount.textContent = String(count);
            cartCount.classList.toggle('d-none', count <= 0);
        }

        function computeTotal() {
            let total = 0;

            cart.forEach((item) => {
                total += item.price * item.quantity;
            });

            return total;
        }

        function renderCart() {
            const rows = [];

            cart.forEach((item) => {
                const lineTotal = item.price * item.quantity;

                rows.push(`
                    <tr>
                        <td>
                            <strong>${escapeHtml(item.name)}</strong>
                            <div class="small text-muted">${formatMoney(item.price)} each</div>
                        </td>
                        <td class="text-center">
                            <div class="btn-group btn-group-sm" role="group" aria-label="Quantity controls">
                                <button type="button" class="btn btn-outline-secondary" data-qty-minus="${item.id}">-</button>
                                <button type="button" class="btn btn-outline-secondary" disabled>${item.quantity}</button>
                                <button type="button" class="btn btn-outline-secondary" data-qty-plus="${item.id}">+</button>
                            </div>
                        </td>
                        <td class="text-end">${formatMoney(lineTotal)}</td>
                        <td class="text-end">
                            <button type="button" class="btn btn-sm btn-outline-danger" data-remove-item="${item.id}">
                                Remove
                            </button>
                        </td>
                    </tr>
                `);
            });

            if (rows.length === 0) {
                if (emptyRow instanceof HTMLElement) {
                    emptyRow.classList.remove('d-none');
                }
            } else if (emptyRow instanceof HTMLElement) {
                emptyRow.classList.add('d-none');
            }

            cartItems.querySelectorAll('tr[data-dynamic-row]').forEach((row) => {
                row.remove();
            });

            if (rows.length > 0) {
                cartItems.insertAdjacentHTML('beforeend', rows.map((row) => row.replace('<tr>', '<tr data-dynamic-row>')).join(''));
            }

            const total = computeTotal();
            cartTotal.textContent = formatMoney(total);
            updateCartBadge();
            setRequestButtonBusy(isRequestSubmitting);
            setCartError('');
        }

        function buildRequestItems() {
            const items = [];

            cart.forEach((item) => {
                if (!Number.isFinite(item.id) || item.id <= 0) {
                    return;
                }

                if (!Number.isFinite(item.quantity) || item.quantity <= 0) {
                    return;
                }

                items.push({
                    product_id: item.id,
                    quantity: item.quantity,
                });
            });

            return items;
        }

        async function submitRequestOrder() {
            if (isRequestSubmitting) {
                return;
            }

            const requestItems = buildRequestItems();
            if (requestItems.length === 0) {
                setCartError('Your cart is empty. Add items before requesting your final order.');
                return;
            }

            if (requestOrderUrl === '' || csrfToken === '' || !Number.isFinite(branchId) || branchId <= 0) {
                setCartError('Ordering is not available right now. Please refresh and try again.');
                return;
            }

            const customerName = normalizeCustomerName(
                customerNameInput instanceof HTMLInputElement ? customerNameInput.value : ''
            );
            const tableNumber = normalizeTableNumber(
                tableNumberInput instanceof HTMLInputElement ? tableNumberInput.value : ''
            );

            if (customerName === '') {
                setCartError('Customer name is required before requesting order.');
                if (customerNameInput instanceof HTMLInputElement) {
                    customerNameInput.focus();
                }
                return;
            }

            if (tableNumber === '') {
                setCartError('Table number is required before requesting order.');
                if (tableNumberInput instanceof HTMLInputElement) {
                    tableNumberInput.focus();
                }
                return;
            }

            const isConfirmed = await showRequestConfirmPopup(
                'This will be your FINAL order. You cannot change it after submitting. Continue?'
            );

            if (!isConfirmed) {
                return;
            }

            isRequestSubmitting = true;
            setRequestButtonBusy(true);
            setCartError('');

            const body = new URLSearchParams();
            body.set('_token', csrfToken);
            body.set('branch_id', String(branchId));
            body.set('customer_name', customerName);
            body.set('table_label', tableNumber);

            requestItems.forEach((item, index) => {
                body.set(`items[${index}][product_id]`, String(item.product_id));
                body.set(`items[${index}][quantity]`, String(item.quantity));
            });

            try {
                const response = await window.fetch(requestOrderUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    credentials: 'same-origin',
                    body: body.toString(),
                });

                let payload = null;
                try {
                    payload = await response.json();
                } catch (_error) {
                    payload = null;
                }

                if (!response.ok || !payload || payload.ok !== true) {
                    const errorMessage = payload && typeof payload.error === 'string' && payload.error.trim() !== ''
                        ? payload.error.trim()
                        : 'Unable to submit order request right now.';
                    throw new Error(errorMessage);
                }

                cart.clear();
                renderCart();
                if (customerNameInput instanceof HTMLInputElement) {
                    customerNameInput.value = '';
                }
                if (tableNumberInput instanceof HTMLInputElement) {
                    tableNumberInput.value = '';
                }
                cartModal.hide();

                const successMessage = typeof payload.message === 'string' && payload.message.trim() !== ''
                    ? payload.message.trim()
                    : 'Successfully requested order.';
                showRequestSuccessPopup(successMessage);
            } catch (error) {
                const message = error instanceof Error && error.message.trim() !== ''
                    ? error.message.trim()
                    : 'Unable to submit order request right now.';
                setCartError(message);
            } finally {
                isRequestSubmitting = false;
                setRequestButtonBusy(false);
            }
        }

        function addToCart(product) {
            const existing = cart.get(product.id);

            if (existing) {
                existing.quantity += 1;
                cart.set(product.id, existing);
            } else {
                cart.set(product.id, {
                    id: product.id,
                    name: product.name,
                    price: product.price,
                    quantity: 1,
                });
            }

            renderCart();
        }

        function updateCategoryButtons() {
            categoryButtons.forEach((button) => {
                if (!(button instanceof HTMLButtonElement)) {
                    return;
                }

                const categoryId = button.getAttribute('data-category-id') || 'all';
                const isActive = categoryId === activeCategory;

                button.classList.toggle('btn-primary', isActive);
                button.classList.toggle('btn-outline-light', !isActive);
            });
        }

        function applyFilters() {
            const term = searchTerm.toLowerCase();

            productCards.forEach((card) => {
                if (!(card instanceof HTMLElement)) {
                    return;
                }

                const cardCategory = card.getAttribute('data-category-id') || '0';
                const article = card.querySelector('.qr-product-card');
                const name = article instanceof HTMLElement
                    ? String(article.getAttribute('data-product-name') || '').toLowerCase()
                    : '';

                const categoryPass = activeCategory === 'all' || activeCategory === cardCategory;
                const searchPass = term === '' || name.includes(term);
                card.classList.toggle('d-none', !(categoryPass && searchPass));
            });
        }

        root.addEventListener('click', (event) => {
            const target = event.target;
            if (!(target instanceof HTMLElement)) {
                return;
            }

            const addButton = target.closest('[data-add-to-cart]');
            if (addButton instanceof HTMLElement) {
                const card = addButton.closest('[data-product-card]');
                if (card instanceof HTMLElement) {
                    const cardData = getCardData(card);
                    if (cardData) {
                        addToCart(cardData);
                    }
                }
            }

            const plusButton = target.closest('[data-qty-plus]');
            if (plusButton instanceof HTMLElement) {
                const productId = Number.parseInt(plusButton.getAttribute('data-qty-plus') || '0', 10);
                const item = cart.get(productId);
                if (item) {
                    item.quantity += 1;
                    cart.set(productId, item);
                    renderCart();
                }
            }

            const minusButton = target.closest('[data-qty-minus]');
            if (minusButton instanceof HTMLElement) {
                const productId = Number.parseInt(minusButton.getAttribute('data-qty-minus') || '0', 10);
                const item = cart.get(productId);
                if (item) {
                    item.quantity -= 1;
                    if (item.quantity <= 0) {
                        cart.delete(productId);
                    } else {
                        cart.set(productId, item);
                    }
                    renderCart();
                }
            }

            const removeButton = target.closest('[data-remove-item]');
            if (removeButton instanceof HTMLElement) {
                const productId = Number.parseInt(removeButton.getAttribute('data-remove-item') || '0', 10);
                cart.delete(productId);
                renderCart();
            }

            const categoryButton = target.closest('[data-category-btn]');
            if (categoryButton instanceof HTMLElement) {
                const categoryId = categoryButton.getAttribute('data-category-id') || 'all';
                activeCategory = categoryId;
                updateCategoryButtons();
                applyFilters();
            }
        });

        if (searchInput instanceof HTMLInputElement) {
            searchInput.addEventListener('input', () => {
                searchTerm = searchInput.value.trim();
                applyFilters();
            });
        }

        if (resetFiltersButton instanceof HTMLButtonElement) {
            resetFiltersButton.addEventListener('click', () => {
                searchTerm = '';
                activeCategory = 'all';
                if (searchInput instanceof HTMLInputElement) {
                    searchInput.value = '';
                }
                updateCategoryButtons();
                applyFilters();
            });
        }

        if (openCartButton instanceof HTMLButtonElement) {
            openCartButton.addEventListener('click', () => {
                setCartError('');
                cartModal.show();
            });
        }

        if (clearCartButton instanceof HTMLButtonElement) {
            clearCartButton.addEventListener('click', () => {
                cart.clear();
                renderCart();
            });
        }

        if (requestOrderButton instanceof HTMLButtonElement) {
            requestOrderButton.addEventListener('click', () => {
                submitRequestOrder();
            });
        }

        updateCategoryButtons();
        applyFilters();
        renderCart();
    }

    window.addEventListener('DOMContentLoaded', init);
})();
