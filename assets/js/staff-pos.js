(() => {
    const root = document.querySelector('[data-staff-pos]');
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

    const productCards = Array.from(root.querySelectorAll('[data-product-card]'));
    const checkoutItemsRoot = root.querySelector('[data-checkout-items]');
    const emptyCheckoutElement = root.querySelector('[data-empty-checkout]');
    const subtotalElement = root.querySelector('[data-subtotal]');
    const totalElement = root.querySelector('[data-total]');
    const cashReceivedInput = root.querySelector('[data-cash-received]');
    const changePreviewElement = root.querySelector('[data-change-preview]');
    const productsGrid = root.querySelector('[data-products-grid]');
    const categoryButtons = Array.from(root.querySelectorAll('[data-category-button]'));
    const searchInput = root.querySelector('[data-product-search-input]');
    const searchButton = root.querySelector('[data-product-search-button]');
    const posMessage = root.querySelector('[data-pos-message]');
    const csrfTokenInput = root.querySelector('[data-pos-csrf-token]');
    const checkoutUrl = normalizeEndpointForSameOrigin(root.getAttribute('data-checkout-url') || '');
    const receiptEndpoint = normalizeEndpointForSameOrigin(root.getAttribute('data-receipt-url') || '');
    const defaultPrinterName = String(root.getAttribute('data-default-printer-name') || 'XP-58 (copy 2)').trim() || 'XP-58 (copy 2)';
    const qzEnabled = root.getAttribute('data-qz-enabled') !== '0';
    const qzSignUrl = normalizeEndpointForSameOrigin(root.getAttribute('data-qz-sign-url') || '');
    const qzCertificatePem = decodeBase64(root.getAttribute('data-qz-cert-b64') || '');
    const qzSignatureAlgorithm = String(root.getAttribute('data-qz-sign-algorithm') || 'SHA512').trim().toUpperCase() || 'SHA512';
    const prefillOrderRaw = String(root.getAttribute('data-prefill-order') || '').trim();
    const payConfirmOverlay = root.querySelector('[data-pay-confirm-overlay]');
    const payConfirmMessage = root.querySelector('[data-pay-confirm-message]');
    const payConfirmYesButton = root.querySelector('[data-pay-confirm-yes]');
    const payConfirmNoButton = root.querySelector('[data-pay-confirm-no]');
    const receiptOverlay = root.querySelector('[data-receipt-overlay]');
    const receiptCloseButton = root.querySelector('[data-receipt-close]');
    const receiptPrintButton = root.querySelector('[data-receipt-print]');
    const posTableLabelElement = root.querySelector('[data-pos-table-label]');
    const posCustomerLabelElement = root.querySelector('[data-pos-customer-label]');
    const receiptBranchElement = root.querySelector('[data-receipt-branch]');
    const receiptIdElement = root.querySelector('[data-receipt-id]');
    const receiptDateElement = root.querySelector('[data-receipt-date]');
    const receiptCashierElement = root.querySelector('[data-receipt-cashier]');
    const receiptTableElement = root.querySelector('[data-receipt-table]');
    const receiptCustomerElement = root.querySelector('[data-receipt-customer]');
    const receiptItemsElement = root.querySelector('[data-receipt-items]');
    const receiptSubtotalElement = root.querySelector('[data-receipt-subtotal]');
    const receiptTotalElement = root.querySelector('[data-receipt-total]');
    const receiptCashElement = root.querySelector('[data-receipt-cash]');
    const receiptChangeElement = root.querySelector('[data-receipt-change]');
    const payButton = root.querySelector('[data-pay-button]');
    const holdOrderButton = root.querySelector('[data-hold-order]');
    const cancelOrderButton = root.querySelector('[data-cancel-order]');
    const autoPrintToggle = root.querySelector('[data-auto-print-toggle]');
    const silentPrintToggle = root.querySelector('[data-silent-print-toggle]');
    const printerNameInput = root.querySelector('[data-printer-name-input]');
    const printerConnectButton = root.querySelector('[data-printer-connect]');
    const printerStatusElement = root.querySelector('[data-printer-status]');

    if (!checkoutItemsRoot || !subtotalElement || !totalElement || !payButton) {
        return;
    }

    const TAX_RATE = 0.0;
    const RECEIPT_BRAND_NAME = 'Big Blossom Pos';
    const RECEIPT_SUBTITLE = 'Big Blossom Restaurant';
    const HELD_ORDERS_STORAGE_KEY = 'staff-pos-held-orders';
    const AUTO_PRINT_STORAGE_KEY = 'staff-pos-auto-print-receipt';
    const SILENT_PRINT_STORAGE_KEY = 'staff-pos-silent-print-receipt';
    const PRINTER_NAME_STORAGE_KEY = 'staff-pos-printer-name';
    const THERMAL_LINE_WIDTH = 32;
    const CASH_DRAWER_PULSE_COMMAND = '\x1B\x70\x00\x19\xFA';
    const THERMAL_PRINTER_FALLBACK_CANDIDATES = ['XP-58 (copy 2)', 'XP-58', '58 Printer', '58EN', 'POS-58'];
    const VIRTUAL_PRINTER_KEYWORDS = ['microsoft print', 'print to pdf', 'xps', 'onenote', 'fax'];
    const QZ_CONNECT_OPTIONS = {
        host: ['127.0.0.1', 'localhost', 'localhost.qz.io'],
        usingSecure: false,
        usingSurf: false,
        port: {
            secure: [8181],
            insecure: [8182],
        },
        retries: 1,
        delay: 0.5,
    };
    const cart = new Map();
    let activeCategoryId = 'all';
    let searchTerm = '';
    let isSubmittingSale = false;
    let latestReceiptData = null;
    let currentTableLabel = 'Walk-in';
    let currentCustomerName = 'Walk-in Customer';
    let activeQrOrderId = 0;
    let qzIsConfigured = false;
    let qzConnectPromise = null;

    let prefillOrder = null;
    if (prefillOrderRaw !== '') {
        try {
            const parsedPrefillOrder = JSON.parse(prefillOrderRaw);
            if (parsedPrefillOrder && typeof parsedPrefillOrder === 'object') {
                prefillOrder = parsedPrefillOrder;
            }
        } catch {
            prefillOrder = null;
        }
    }

    if (prefillOrder && typeof prefillOrder === 'object') {
        const prefillQrOrderId = Number.parseInt(String(prefillOrder.qr_order_id || '0'), 10);
        if (Number.isFinite(prefillQrOrderId) && prefillQrOrderId > 0) {
            activeQrOrderId = prefillQrOrderId;
        }
    }

    function formatMoney(value) {
        const safe = Number.isFinite(value) ? value : 0;
        return `PHP ${safe.toFixed(2)}`;
    }

    function toNumber(value) {
        const parsed = Number.parseFloat(String(value));
        return Number.isFinite(parsed) ? parsed : 0;
    }

    function formatQuantity(value) {
        const safe = Number.isFinite(value) ? value : 0;
        return safe.toFixed(2);
    }

    function normalizeTableLabel(value) {
        const raw = String(value || '').trim();
        return raw === '' ? 'Walk-in' : raw;
    }

    function normalizeCustomerName(value) {
        const raw = String(value || '').trim();
        return raw === '' ? 'Walk-in Customer' : raw;
    }

    function setCurrentTableLabel(label) {
        currentTableLabel = normalizeTableLabel(label);

        if (posTableLabelElement instanceof HTMLElement) {
            posTableLabelElement.textContent = currentTableLabel;
        }
    }

    function setCurrentCustomerName(name) {
        currentCustomerName = normalizeCustomerName(name);

        if (posCustomerLabelElement instanceof HTMLElement) {
            posCustomerLabelElement.textContent = currentCustomerName;
        }
    }

    function decodeBase64(value) {
        const encoded = String(value || '').trim();
        if (encoded === '') {
            return '';
        }

        try {
            return window.atob(encoded);
        } catch {
            return '';
        }
    }

    function escapeHtml(value) {
        return String(value)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function getProductCardById(productId) {
        const lookupId = String(productId);

        return productCards.find((card) => card.getAttribute('data-product-id') === lookupId) || null;
    }

    function getProductStockLabel(card) {
        return card.querySelector('[data-product-stock-label]');
    }

    function getProductBaseStock(productId) {
        const card = getProductCardById(productId);
        if (!(card instanceof HTMLElement)) {
            return 0;
        }

        return toNumber(card.getAttribute('data-product-stock') || '0');
    }

    function getCartQuantity(productId) {
        const item = cart.get(productId);
        if (!item) {
            return 0;
        }

        return toNumber(item.qty);
    }

    function syncProductCardAvailability(card) {
        const productId = Number.parseInt(card.getAttribute('data-product-id') || '0', 10);
        if (!Number.isFinite(productId) || productId <= 0) {
            return;
        }

        const totalStock = toNumber(card.getAttribute('data-product-stock') || '0');
        const reservedInCart = getCartQuantity(productId);
        const available = Math.max(0, totalStock - reservedInCart);
        const stockLabel = getProductStockLabel(card);

        if (stockLabel instanceof HTMLElement) {
            stockLabel.textContent = `Stock: ${formatQuantity(available)}`;
        }

        const outOfStock = available <= 0;
        card.classList.toggle('is-out-of-stock', outOfStock);
        card.setAttribute('aria-disabled', outOfStock ? 'true' : 'false');
    }

    function syncAllProductCardsAvailability() {
        productCards.forEach((card) => {
            syncProductCardAvailability(card);
        });
    }

    function applyPurchasedStockAdjustments(purchasedItems) {
        purchasedItems.forEach((item) => {
            const card = getProductCardById(item.id);
            if (!(card instanceof HTMLElement)) {
                return;
            }

            const currentStock = toNumber(card.getAttribute('data-product-stock') || '0');
            const updatedStock = Math.max(0, currentStock - toNumber(item.qty));
            card.setAttribute('data-product-stock', updatedStock.toFixed(2));
        });
    }

    function clearPosMessage() {
        if (!(posMessage instanceof HTMLElement)) {
            return;
        }

        posMessage.classList.add('d-none');
        posMessage.textContent = '';
    }

    function showPosMessage(message, type) {
        if (!(posMessage instanceof HTMLElement)) {
            return;
        }

        posMessage.classList.remove('d-none', 'alert-danger', 'alert-success');
        posMessage.classList.add(type === 'success' ? 'alert-success' : 'alert-danger');
        posMessage.textContent = message;
    }

    function requestPayConfirmation(totalAmount) {
        if (!(payConfirmOverlay instanceof HTMLElement)
            || !(payConfirmMessage instanceof HTMLElement)
            || !(payConfirmYesButton instanceof HTMLButtonElement)
            || !(payConfirmNoButton instanceof HTMLButtonElement)) {
            return Promise.resolve(true);
        }

        payConfirmMessage.textContent = `Proceed to pay ${formatMoney(totalAmount)}?`;
        payConfirmOverlay.classList.remove('d-none');
        payConfirmOverlay.setAttribute('aria-hidden', 'false');
        payConfirmYesButton.focus();

        return new Promise((resolve) => {
            let settled = false;

            const closeConfirmation = (approved) => {
                if (settled) {
                    return;
                }

                settled = true;

                if (document.activeElement instanceof HTMLElement
                    && payConfirmOverlay.contains(document.activeElement)) {
                    document.activeElement.blur();
                }

                payConfirmOverlay.classList.add('d-none');
                payConfirmOverlay.setAttribute('aria-hidden', 'true');
                payConfirmYesButton.removeEventListener('click', onApprove);
                payConfirmNoButton.removeEventListener('click', onReject);
                payConfirmOverlay.removeEventListener('click', onOverlayClick);
                document.removeEventListener('keydown', onEscape);
                resolve(approved);
            };

            const onApprove = () => closeConfirmation(true);
            const onReject = () => closeConfirmation(false);
            const onOverlayClick = (event) => {
                if (event.target === payConfirmOverlay) {
                    closeConfirmation(false);
                }
            };
            const onEscape = (event) => {
                if (event.key === 'Escape') {
                    event.preventDefault();
                    closeConfirmation(false);
                }
            };

            payConfirmYesButton.addEventListener('click', onApprove);
            payConfirmNoButton.addEventListener('click', onReject);
            payConfirmOverlay.addEventListener('click', onOverlayClick);
            document.addEventListener('keydown', onEscape);
        });
    }

    function formatReceiptDate(dateValue) {
        if (typeof dateValue !== 'string' || dateValue.trim() === '') {
            return '-';
        }

        const parsed = new Date(dateValue);
        if (Number.isNaN(parsed.getTime())) {
            return dateValue;
        }

        return parsed.toLocaleString();
    }

    function hideReceiptPopup() {
        if (!(receiptOverlay instanceof HTMLElement)) {
            return;
        }

        if (document.activeElement instanceof HTMLElement && receiptOverlay.contains(document.activeElement)) {
            document.activeElement.blur();
        }

        receiptOverlay.classList.add('d-none');
        receiptOverlay.setAttribute('aria-hidden', 'true');
    }

    function loadAutoPrintPreference() {
        if (!(autoPrintToggle instanceof HTMLInputElement) || !window.localStorage) {
            return;
        }

        try {
            const saved = window.localStorage.getItem(AUTO_PRINT_STORAGE_KEY);
            if (saved === '1') {
                autoPrintToggle.checked = true;
            } else if (saved === '0') {
                autoPrintToggle.checked = false;
            }
        } catch {
            // Ignore storage read failures to keep checkout usable.
        }
    }

    function saveAutoPrintPreference(isEnabled) {
        if (!window.localStorage) {
            return;
        }

        try {
            window.localStorage.setItem(AUTO_PRINT_STORAGE_KEY, isEnabled ? '1' : '0');
        } catch {
            // Ignore storage write failures to keep checkout usable.
        }
    }

    function isAutoPrintEnabled() {
        if (!(autoPrintToggle instanceof HTMLInputElement)) {
            return true;
        }

        return autoPrintToggle.checked;
    }

    function setPrinterStatus(message, tone) {
        if (!(printerStatusElement instanceof HTMLElement)) {
            return;
        }

        const normalizedTone = tone === 'success' || tone === 'danger' || tone === 'warning'
            ? tone
            : 'muted';

        printerStatusElement.classList.remove('text-muted', 'text-success', 'text-danger', 'text-warning');
        printerStatusElement.classList.add(`text-${normalizedTone}`);
        printerStatusElement.textContent = message;
    }

    function loadSilentPrintPreference() {
        if (!(silentPrintToggle instanceof HTMLInputElement)) {
            return;
        }

        if (!qzEnabled) {
            silentPrintToggle.checked = false;
            return;
        }

        if (!window.localStorage) {
            return;
        }

        try {
            const saved = window.localStorage.getItem(SILENT_PRINT_STORAGE_KEY);
            if (saved === '1') {
                silentPrintToggle.checked = true;
            } else if (saved === '0') {
                silentPrintToggle.checked = false;
            }
        } catch {
            // Ignore storage read failures to keep checkout usable.
        }
    }

    function saveSilentPrintPreference(isEnabled) {
        if (!window.localStorage) {
            return;
        }

        try {
            window.localStorage.setItem(SILENT_PRINT_STORAGE_KEY, isEnabled ? '1' : '0');
        } catch {
            // Ignore storage write failures to keep checkout usable.
        }
    }

    function isSilentPrintEnabled() {
        if (!qzEnabled) {
            return false;
        }

        if (!(silentPrintToggle instanceof HTMLInputElement)) {
            return true;
        }

        return silentPrintToggle.checked;
    }

    function loadPrinterNamePreference() {
        if (!(printerNameInput instanceof HTMLInputElement)) {
            return;
        }

        let printerName = '';

        if (window.localStorage) {
            try {
                printerName = String(window.localStorage.getItem(PRINTER_NAME_STORAGE_KEY) || '').trim();
            } catch {
                printerName = '';
            }
        }

        if (printerName === '') {
            printerName = defaultPrinterName !== '' ? defaultPrinterName : 'XP-58 (copy 2)';
        }

        printerNameInput.value = printerName;
    }

    function savePrinterNamePreference(printerName) {
        if (!window.localStorage) {
            return;
        }

        try {
            window.localStorage.setItem(PRINTER_NAME_STORAGE_KEY, printerName);
        } catch {
            // Ignore storage write failures to keep checkout usable.
        }
    }

    function getThermalPrinterName() {
        if (printerNameInput instanceof HTMLInputElement) {
            const typedName = printerNameInput.value.trim();
            if (typedName !== '') {
                return typedName;
            }
        }

        if (defaultPrinterName !== '') {
            return defaultPrinterName;
        }

        return 'XP-58 (copy 2)';
    }

    function normalizePrinterName(value) {
        return String(value || '')
            .trim()
            .replace(/\s+/g, ' ')
            .toLowerCase();
    }

    function isVirtualPrinterName(printerName) {
        const normalized = normalizePrinterName(printerName);
        if (normalized === '') {
            return false;
        }

        return VIRTUAL_PRINTER_KEYWORDS.some((keyword) => normalized.includes(keyword));
    }

    function buildPrinterCandidates(preferredPrinterName) {
        const candidates = [];

        const addCandidate = (value) => {
            const normalizedValue = String(value || '').trim();
            if (normalizedValue === '') {
                return;
            }

            if (candidates.includes(normalizedValue)) {
                return;
            }

            candidates.push(normalizedValue);
        };

        addCandidate(preferredPrinterName);
        addCandidate(defaultPrinterName);
        THERMAL_PRINTER_FALLBACK_CANDIDATES.forEach((candidate) => addCandidate(candidate));

        return candidates;
    }

    function doesPrinterMatchCandidate(resolvedPrinterName, candidateName) {
        const normalizedResolved = normalizePrinterName(resolvedPrinterName);
        const normalizedCandidate = normalizePrinterName(candidateName);

        if (normalizedResolved === '' || normalizedCandidate === '') {
            return false;
        }

        if (normalizedResolved === normalizedCandidate) {
            return true;
        }

        const candidateTokens = normalizedCandidate
            .split(/\s+/)
            .map((token) => token.trim())
            .filter((token) => token.length > 1 && token !== 'printer');

        if (candidateTokens.length === 0) {
            return normalizedResolved.includes(normalizedCandidate);
        }

        return candidateTokens.some((token) => normalizedResolved.includes(token));
    }

    async function resolveThermalPrinterName(qzApi, preferredPrinterName) {
        const candidates = buildPrinterCandidates(preferredPrinterName);

        for (const candidate of candidates) {
            let resolvedPrinterName = '';

            try {
                resolvedPrinterName = String(await qzApi.printers.find(candidate) || '').trim();
            } catch {
                resolvedPrinterName = '';
            }

            if (resolvedPrinterName === '') {
                continue;
            }

            if (isVirtualPrinterName(resolvedPrinterName)) {
                continue;
            }

            if (!doesPrinterMatchCandidate(resolvedPrinterName, candidate)) {
                continue;
            }

            return resolvedPrinterName;
        }

        return '';
    }

    function getQzApi() {
        if (!qzEnabled || typeof window.qz !== 'object' || window.qz === null) {
            return null;
        }

        return window.qz;
    }

    function configureQzSecurity(qzApi) {
        if (qzIsConfigured) {
            return;
        }

        if (typeof qzApi.security?.setSignatureAlgorithm === 'function') {
            qzApi.security.setSignatureAlgorithm(qzSignatureAlgorithm);
        }

        if (typeof qzApi.security?.setCertificatePromise === 'function') {
            qzApi.security.setCertificatePromise((resolve) => {
                if (qzCertificatePem !== '') {
                    resolve(qzCertificatePem);
                    return;
                }

                resolve();
            });
        }

        if (typeof qzApi.security?.setSignaturePromise === 'function') {
            qzApi.security.setSignaturePromise((toSign) => (resolve, reject) => {
                const safeResolve = typeof resolve === 'function' ? resolve : () => {};
                const safeReject = typeof reject === 'function'
                    ? reject
                    : () => {
                        safeResolve();
                    };

                if (qzCertificatePem === '' || qzSignUrl === '') {
                    safeResolve();
                    return;
                }

                const csrfToken = csrfTokenInput instanceof HTMLInputElement
                    ? csrfTokenInput.value
                    : '';

                if (csrfToken === '') {
                    safeReject(new Error('Missing CSRF token for QZ signing.'));
                    return;
                }

                let requestToSign = '';

                if (typeof toSign === 'string') {
                    requestToSign = toSign;
                } else if (toSign === null || typeof toSign === 'undefined') {
                    requestToSign = '';
                } else {
                    try {
                        requestToSign = JSON.stringify(toSign);
                    } catch {
                        requestToSign = String(toSign);
                    }
                }

                if (requestToSign === '') {
                    safeReject(new Error('QZ signing payload is empty.'));
                    return;
                }

                const payload = new URLSearchParams();
                payload.set('_token', csrfToken);
                payload.set('request', requestToSign);

                const abortController = typeof AbortController === 'function'
                    ? new AbortController()
                    : null;
                const timeoutId = window.setTimeout(() => {
                    if (abortController) {
                        abortController.abort();
                    }
                }, 10000);

                fetch(qzSignUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: payload.toString(),
                    credentials: 'same-origin',
                    signal: abortController ? abortController.signal : undefined,
                })
                    .then(async (response) => {
                        window.clearTimeout(timeoutId);

                        let result = null;

                        try {
                            result = await response.json();
                        } catch {
                            result = null;
                        }

                        if (!response.ok || !result || result.ok !== true) {
                            const message = result && typeof result.error === 'string'
                                ? result.error
                                : 'Unable to sign QZ request.';
                            throw new Error(message);
                        }

                        const signature = typeof result.signature === 'string'
                            ? result.signature.trim()
                            : '';

                        if (signature === '') {
                            throw new Error('QZ signature was empty.');
                        }

                        safeResolve(signature);
                    })
                    .catch((error) => {
                        window.clearTimeout(timeoutId);

                        let message = error instanceof Error
                            ? error.message
                            : 'Unable to sign QZ request.';

                        if (String(message).toLowerCase().includes('failed to fetch')) {
                            message = 'Unable to reach QZ sign endpoint. Refresh POS and retry.';
                        }

                        safeReject(new Error(message));
                    });
            });
        }

        qzIsConfigured = true;
    }

    async function ensureQzConnection() {
        const qzApi = getQzApi();
        if (!qzApi) {
            throw new Error('QZ Tray script is unavailable. Unable to print to the configured thermal printer.');
        }

        if (!qzApi.websocket
            || typeof qzApi.websocket.connect !== 'function'
            || typeof qzApi.websocket.isActive !== 'function'
            || !qzApi.printers
            || typeof qzApi.printers.find !== 'function'
            || !qzApi.configs
            || typeof qzApi.configs.create !== 'function'
            || typeof qzApi.print !== 'function') {
            throw new Error('QZ Tray API is incomplete in this browser session.');
        }

        configureQzSecurity(qzApi);

        if (qzApi.websocket.isActive()) {
            return qzApi;
        }

        if (qzConnectPromise !== null) {
            await qzConnectPromise;
            return qzApi;
        }

        qzConnectPromise = qzApi.websocket.connect(QZ_CONNECT_OPTIONS);

        try {
            await qzConnectPromise;
        } catch {
            throw new Error('Unable to connect to QZ Tray. Start QZ Tray and trust this site.');
        } finally {
            qzConnectPromise = null;
        }

        return qzApi;
    }

    async function ensureThermalPrinterReady() {
        const preferredPrinterName = getThermalPrinterName();
        if (preferredPrinterName === '') {
            throw new Error('Thermal printer name is required.');
        }

        setPrinterStatus('Connecting to QZ Tray...', 'warning');

        const qzApi = await ensureQzConnection();

        const resolvedPrinterName = await resolveThermalPrinterName(qzApi, preferredPrinterName);

        if (resolvedPrinterName === '') {
            throw new Error(`Thermal printer "${preferredPrinterName}" was not detected. Set THERMAL_PRINTER_NAME to the exact Windows queue name.`);
        }

        setPrinterStatus(`Connected: ${resolvedPrinterName}`, 'success');

        return {
            qzApi,
            printerName: resolvedPrinterName,
        };
    }

    function sanitizeThermalText(value) {
        return String(value ?? '')
            .replace(/[\r\n\t]+/g, ' ')
            .replace(/[^\x20-\x7E]/g, '')
            .trim();
    }

    function wrapThermalText(value, width) {
        const safeWidth = Math.max(8, width);
        const text = sanitizeThermalText(value);
        if (text === '') {
            return [''];
        }

        const words = text.split(/\s+/);
        const lines = [];
        let currentLine = '';

        words.forEach((word) => {
            if (word.length > safeWidth) {
                if (currentLine !== '') {
                    lines.push(currentLine);
                    currentLine = '';
                }

                for (let index = 0; index < word.length; index += safeWidth) {
                    lines.push(word.slice(index, index + safeWidth));
                }
                return;
            }

            const nextLine = currentLine === '' ? word : `${currentLine} ${word}`;
            if (nextLine.length <= safeWidth) {
                currentLine = nextLine;
                return;
            }

            lines.push(currentLine);
            currentLine = word;
        });

        if (currentLine !== '') {
            lines.push(currentLine);
        }

        return lines;
    }

    function centerThermalText(value, width) {
        const safeWidth = Math.max(8, width);
        const text = sanitizeThermalText(value);
        if (text.length >= safeWidth) {
            return text.slice(0, safeWidth);
        }

        const leftPadding = Math.floor((safeWidth - text.length) / 2);
        const rightPadding = safeWidth - text.length - leftPadding;
        return `${' '.repeat(leftPadding)}${text}${' '.repeat(rightPadding)}`;
    }

    function alignThermalPair(label, value, width) {
        const safeWidth = Math.max(8, width);
        const normalizedLabel = sanitizeThermalText(label);
        const normalizedValue = sanitizeThermalText(value);

        if (normalizedValue.length >= safeWidth) {
            return normalizedValue.slice(0, safeWidth);
        }

        const maxLabelLength = Math.max(0, safeWidth - normalizedValue.length - 1);
        const trimmedLabel = normalizedLabel.length > maxLabelLength
            ? normalizedLabel.slice(0, maxLabelLength)
            : normalizedLabel;
        const gap = Math.max(1, safeWidth - trimmedLabel.length - normalizedValue.length);

        return `${trimmedLabel}${' '.repeat(gap)}${normalizedValue}`;
    }

    function formatThermalAmount(value) {
        return toNumber(value).toFixed(2);
    }

    function buildEscPosPayload(receiptData) {
        const items = Array.isArray(receiptData.items) ? receiptData.items : [];
        const saleId = Number.parseInt(String(receiptData.sale_id || 0), 10);
        const cashierName = sanitizeThermalText(String(receiptData.cashier_name || '-'));
        const tableLabel = sanitizeThermalText(normalizeTableLabel(receiptData.table_label || 'Walk-in'));
        const customerName = sanitizeThermalText(normalizeCustomerName(receiptData.customer_name || currentCustomerName));
        const createdAtRaw = sanitizeThermalText(String(receiptData.created_at || ''));
        const createdAt = createdAtRaw !== ''
            ? createdAtRaw
            : sanitizeThermalText(formatReceiptDate(String(receiptData.created_at || '')));
        const subtotalAmount = items.reduce((carry, item) => carry + toNumber(item.line_total || 0), 0);
        const totalAmount = toNumber(receiptData.total_amount || 0);

        const divider = '-'.repeat(THERMAL_LINE_WIDTH);
        const header = [
            centerThermalText(RECEIPT_BRAND_NAME, THERMAL_LINE_WIDTH),
            centerThermalText(RECEIPT_SUBTITLE, THERMAL_LINE_WIDTH),
            centerThermalText('OFFICIAL RECEIPT', THERMAL_LINE_WIDTH),
        ].join('\n');

        const bodyLines = [
            divider,
            `Receipt: ${saleId > 0 ? `#${saleId}` : '-'}`,
            `Date: ${createdAt === '' ? '-' : createdAt}`,
            `Cashier: ${cashierName === '' ? '-' : cashierName}`,
            `Table: ${tableLabel === '' ? 'Walk-in' : tableLabel}`,
            `Customer: ${customerName === '' ? 'Walk-in Customer' : customerName}`,
            divider,
        ];

        if (items.length === 0) {
            bodyLines.push('No items found.');
        } else {
            items.forEach((item) => {
                const productName = sanitizeThermalText(String(item.product_name || '-'));
                wrapThermalText(productName, THERMAL_LINE_WIDTH).forEach((line) => bodyLines.push(line));

                const qty = formatThermalAmount(item.quantity || 0);
                const unitPrice = formatThermalAmount(item.price || 0);
                const lineTotal = formatThermalAmount(item.line_total || 0);
                bodyLines.push(alignThermalPair(`${qty} x ${unitPrice}`, lineTotal, THERMAL_LINE_WIDTH));
            });
        }

        bodyLines.push(divider);
        bodyLines.push(alignThermalPair('Subtotal', formatThermalAmount(subtotalAmount), THERMAL_LINE_WIDTH));
        bodyLines.push(alignThermalPair('Total', formatThermalAmount(totalAmount), THERMAL_LINE_WIDTH));
        bodyLines.push(alignThermalPair('Cash', formatThermalAmount(receiptData.cash_received || 0), THERMAL_LINE_WIDTH));
        bodyLines.push(alignThermalPair('Change', formatThermalAmount(receiptData.change_amount || 0), THERMAL_LINE_WIDTH));

        if ((receiptData.void_id ?? null) !== null) {
            bodyLines.push(divider);
            bodyLines.push('STATUS: VOIDED');
            wrapThermalText(`Reason: ${String(receiptData.void_reason || '-')}`, THERMAL_LINE_WIDTH)
                .forEach((line) => bodyLines.push(line));
        }

        bodyLines.push(divider);
        bodyLines.push(centerThermalText('Thank you for your purchase.', THERMAL_LINE_WIDTH));

        const body = `${bodyLines.join('\n')}\n`;
        const shouldKickCashDrawer = (receiptData.void_id ?? null) === null;

        const trailerCommands = [];
        if (shouldKickCashDrawer) {
            trailerCommands.push(CASH_DRAWER_PULSE_COMMAND);
        }

        trailerCommands.push('\x1B\x64\x04');
        trailerCommands.push('\x1D\x56\x00');

        return [
            '\x1B\x40',
            '\x1B\x61\x01',
            `${header}\n`,
            '\x1B\x61\x00',
            body,
            ...trailerCommands,
        ];
    }

    async function printReceiptViaQz(receiptData) {
        if (!receiptData || typeof receiptData !== 'object') {
            throw new Error('Receipt data is not available for thermal printing.');
        }

        if (!qzEnabled) {
            throw new Error('Silent printing is disabled in application configuration.');
        }

        const { qzApi, printerName } = await ensureThermalPrinterReady();
        const saleId = Number.parseInt(String(receiptData.sale_id || 0), 10);

        const config = qzApi.configs.create(printerName, {
            copies: 1,
            encoding: 'Cp437',
            altPrinting: true,
            jobName: saleId > 0 ? `Receipt-${saleId}` : 'Receipt',
        });

        const payload = buildEscPosPayload(receiptData);
        await qzApi.print(config, payload);

        setPrinterStatus(`Printed on ${printerName}.`, 'success');

        return printerName;
    }

    function refreshPrinterStatus() {
        if (!qzEnabled) {
            setPrinterStatus('QZ Tray printing is disabled by configuration.', 'danger');
            return;
        }

        const thermalPrinterLabel = getThermalPrinterName() || 'thermal printer';

        if (qzCertificatePem === '' || qzSignUrl === '') {
            setPrinterStatus('QZ signing is not configured. Requests will be anonymous.', 'warning');
            return;
        }

        if (!isSilentPrintEnabled()) {
            setPrinterStatus(`Silent print is off. Auto-print to ${thermalPrinterLabel} is unavailable.`, 'warning');
            return;
        }

        if (getQzApi()) {
            setPrinterStatus('Ready. Click Connect Printer to validate.', 'muted');
            return;
        }

        setPrinterStatus(`QZ Tray script not loaded. Unable to print to ${thermalPrinterLabel}.`, 'danger');
    }

    function buildReceiptPageUrl(saleId, shouldAutoPrint) {
        if (!Number.isFinite(saleId) || saleId <= 0 || receiptEndpoint === '') {
            return '';
        }

        try {
            const receiptUrl = new URL(receiptEndpoint, window.location.origin);
            receiptUrl.searchParams.set('sale', String(saleId));

            if (shouldAutoPrint) {
                receiptUrl.searchParams.set('print', '1');
            } else {
                receiptUrl.searchParams.delete('print');
            }

            return receiptUrl.toString();
        } catch {
            const separator = receiptEndpoint.includes('?') ? '&' : '?';
            let builtUrl = `${receiptEndpoint}${separator}sale=${encodeURIComponent(String(saleId))}`;

            if (shouldAutoPrint) {
                builtUrl += '&print=1';
            }

            return builtUrl;
        }
    }

    function reserveReceiptWindow() {
        const reserved = window.open('', '_blank', 'width=460,height=860');
        return reserved && !reserved.closed ? reserved : null;
    }

    function closeReceiptWindow(windowRef) {
        if (!windowRef || windowRef.closed) {
            return;
        }

        try {
            windowRef.close();
        } catch {
            // Ignore cross-window close errors.
        }
    }

    function openReceiptWindow(receiptData, shouldAutoPrint, reservedWindow = null) {
        if (!receiptData || typeof receiptData !== 'object') {
            return false;
        }

        const saleId = Number.parseInt(String(receiptData.sale_id || 0), 10);
        if (!Number.isFinite(saleId) || saleId <= 0) {
            return false;
        }

        const receiptUrl = buildReceiptPageUrl(saleId, shouldAutoPrint);
        if (receiptUrl === '') {
            return false;
        }

        if (reservedWindow && !reservedWindow.closed) {
            try {
                reservedWindow.location.href = receiptUrl;
                reservedWindow.focus();
                return true;
            } catch {
                // Continue with a fresh popup if reserved window navigation fails.
            }
        }

        const popup = window.open(
            receiptUrl,
            '_blank',
            'width=460,height=860'
        );

        if (!popup) {
            return false;
        }

        popup.focus();
        return true;
    }

    function openBrowserReceiptPrint(receiptData, reservedWindow = null, { autoPrint = true } = {}) {
        const opened = openReceiptWindow(receiptData, autoPrint, reservedWindow);
        if (!opened) {
            throw new Error('Unable to open browser receipt window. Please allow popups and try again.');
        }

        if (autoPrint) {
            showPosMessage('Receipt opened in browser print mode.', 'success');
        }
    }

    function buildReceiptRow(item) {
        const row = document.createElement('div');
        row.className = 'pos-receipt-item-row';

        const name = document.createElement('span');
        name.textContent = String(item.product_name || '-');

        const qty = document.createElement('span');
        qty.className = 'text-end';
        const qtyValue = toNumber(item.quantity || 0);
        qty.textContent = Number.isFinite(qtyValue) ? qtyValue.toFixed(2) : '0.00';

        const unitPrice = document.createElement('span');
        unitPrice.className = 'text-end';
        unitPrice.textContent = formatMoney(toNumber(item.price || 0));

        const lineTotal = document.createElement('span');
        lineTotal.className = 'text-end';
        lineTotal.textContent = formatMoney(toNumber(item.line_total || 0));

        row.appendChild(name);
        row.appendChild(qty);
        row.appendChild(unitPrice);
        row.appendChild(lineTotal);

        return row;
    }

    function showReceiptPopup(receiptData) {
        if (!(receiptOverlay instanceof HTMLElement)
            || !(receiptBranchElement instanceof HTMLElement)
            || !(receiptIdElement instanceof HTMLElement)
            || !(receiptDateElement instanceof HTMLElement)
            || !(receiptCashierElement instanceof HTMLElement)
            || !(receiptTableElement instanceof HTMLElement)
            || !(receiptCustomerElement instanceof HTMLElement)
            || !(receiptItemsElement instanceof HTMLElement)
            || !(receiptSubtotalElement instanceof HTMLElement)
            || !(receiptTotalElement instanceof HTMLElement)
            || !(receiptCashElement instanceof HTMLElement)
            || !(receiptChangeElement instanceof HTMLElement)) {
            return;
        }

        if (!receiptData || typeof receiptData !== 'object') {
            return;
        }

        latestReceiptData = receiptData;

        const saleId = Number.parseInt(String(receiptData.sale_id || 0), 10);
        const items = Array.isArray(receiptData.items) ? receiptData.items : [];

        receiptBranchElement.textContent = RECEIPT_SUBTITLE;
        receiptIdElement.textContent = saleId > 0 ? `#${saleId}` : '-';
        receiptDateElement.textContent = formatReceiptDate(String(receiptData.created_at || ''));
        receiptCashierElement.textContent = String(receiptData.cashier_name || '-');
        receiptTableElement.textContent = normalizeTableLabel(String(receiptData.table_label || currentTableLabel));
        receiptCustomerElement.textContent = normalizeCustomerName(String(receiptData.customer_name || currentCustomerName));

        receiptItemsElement.innerHTML = '';

        const header = document.createElement('div');
        header.className = 'pos-receipt-item-head';

        const headName = document.createElement('span');
        headName.textContent = 'Item';
        const headQty = document.createElement('span');
        headQty.className = 'text-end';
        headQty.textContent = 'Qty';
        const headPrice = document.createElement('span');
        headPrice.className = 'text-end';
        headPrice.textContent = 'Price';
        const headTotal = document.createElement('span');
        headTotal.className = 'text-end';
        headTotal.textContent = 'Total';

        header.appendChild(headName);
        header.appendChild(headQty);
        header.appendChild(headPrice);
        header.appendChild(headTotal);

        receiptItemsElement.appendChild(header);

        if (items.length === 0) {
            const empty = document.createElement('p');
            empty.className = 'small text-muted mb-0 py-2';
            empty.textContent = 'No items found.';
            receiptItemsElement.appendChild(empty);
        } else {
            items.forEach((item) => {
                receiptItemsElement.appendChild(buildReceiptRow(item));
            });
        }

        const subtotalAmount = items.reduce((carry, item) => carry + toNumber(item.line_total || 0), 0);
        const totalAmount = toNumber(receiptData.total_amount || 0);

        receiptSubtotalElement.textContent = formatMoney(subtotalAmount);
        receiptTotalElement.textContent = formatMoney(totalAmount);
        receiptCashElement.textContent = formatMoney(toNumber(receiptData.cash_received || 0));
        receiptChangeElement.textContent = formatMoney(toNumber(receiptData.change_amount || 0));

        receiptOverlay.classList.remove('d-none');
        receiptOverlay.setAttribute('aria-hidden', 'false');
        if (receiptCloseButton instanceof HTMLButtonElement) {
            receiptCloseButton.focus();
        }
    }

    function buildReceiptDownloadHtml(receiptData) {
        const saleId = Number.parseInt(String(receiptData.sale_id || 0), 10);
        const receiptBrand = escapeHtml(RECEIPT_BRAND_NAME);
        const receiptSubtitle = escapeHtml(RECEIPT_SUBTITLE);
        const receiptId = saleId > 0 ? `#${saleId}` : '-';
        const receiptDate = escapeHtml(formatReceiptDate(String(receiptData.created_at || '')));
        const cashierName = escapeHtml(String(receiptData.cashier_name || '-'));
        const tableLabel = escapeHtml(normalizeTableLabel(String(receiptData.table_label || currentTableLabel)));
        const customerName = escapeHtml(normalizeCustomerName(String(receiptData.customer_name || currentCustomerName)));
        const subtotalAmount = (Array.isArray(receiptData.items) ? receiptData.items : []).reduce((carry, item) => {
            return carry + toNumber(item.line_total || 0);
        }, 0);
        const totalAmount = formatMoney(toNumber(receiptData.total_amount || 0));
        const subtotalDisplay = formatMoney(subtotalAmount);
        const cashAmount = formatMoney(toNumber(receiptData.cash_received || 0));
        const changeAmount = formatMoney(toNumber(receiptData.change_amount || 0));
        const items = Array.isArray(receiptData.items) ? receiptData.items : [];

        let itemRows = '';

        if (items.length === 0) {
            itemRows = '<tr><td colspan="4" style="padding:6px 0;text-align:center;">No items found.</td></tr>';
        } else {
            itemRows = items.map((item) => {
                const productName = escapeHtml(String(item.product_name || '-'));
                const qty = toNumber(item.quantity || 0).toFixed(2);
                const unitPrice = formatMoney(toNumber(item.price || 0));
                const lineTotal = formatMoney(toNumber(item.line_total || 0));

                return `<tr><td style="padding:6px 0;">${productName}</td><td style="padding:6px 0;text-align:right;">${qty}</td><td style="padding:6px 0;text-align:right;">${unitPrice}</td><td style="padding:6px 0;text-align:right;">${lineTotal}</td></tr>`;
            }).join('');
        }

        return `<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Receipt ${escapeHtml(receiptId)}</title>
    <style>
        body { margin: 0; padding: 22px; background: #f5f5f5; font-family: "Courier New", Courier, monospace; }
        .receipt { width: min(380px, 100%); margin: 0 auto; background: #fff; border: 1px dashed #111; border-radius: 6px; padding: 14px; color: #111; }
        .center { text-align: center; }
        .muted { color: #444; font-size: 12px; }
        .rule { border-top: 1px dashed #111; margin: 10px 0; }
        .meta { display: grid; grid-template-columns: 1fr; gap: 6px; font-size: 12px; }
        .meta div { display: flex; align-items: flex-start; justify-content: space-between; gap: 8px; }
        .meta div strong { text-align: right; }
        table { width: 100%; border-collapse: collapse; font-size: 12px; }
        th { text-align: left; font-size: 11px; letter-spacing: 0.06em; }
        th:nth-child(2), th:nth-child(3), th:nth-child(4) { text-align: right; }
        .totals { font-size: 13px; }
        .totals .row { display: flex; justify-content: space-between; margin: 4px 0; }
        .totals .row.total { font-weight: 700; border-top: 1px dotted #555; padding-top: 6px; margin-top: 6px; }
    </style>
</head>
<body>
    <article class="receipt">
        <p class="center" style="margin:0 0 4px;font-weight:700;">${receiptBrand}</p>
        <p class="center muted" style="margin:0;">${receiptSubtitle}</p>
        <h2 class="center" style="margin:0 0 4px;">OFFICIAL RECEIPT</h2>
        <div class="rule"></div>

        <div class="meta">
            <div><span>Receipt</span><strong>${escapeHtml(receiptId)}</strong></div>
            <div><span>Date</span><strong>${receiptDate}</strong></div>
            <div><span>Cashier</span><strong>${cashierName}</strong></div>
            <div><span>Table</span><strong>${tableLabel}</strong></div>
            <div><span>Customer</span><strong>${customerName}</strong></div>
            <div><span>Status</span><strong>PAID</strong></div>
        </div>

        <div class="rule"></div>

        <table>
            <thead>
                <tr><th>Item</th><th>Qty</th><th>Price</th><th>Total</th></tr>
            </thead>
            <tbody>
                ${itemRows}
            </tbody>
        </table>

        <div class="rule"></div>

        <div class="totals">
            <div class="row"><span>Subtotal</span><strong>${subtotalDisplay}</strong></div>
            <div class="row total"><span>Total</span><strong>${totalAmount}</strong></div>
            <div class="row"><span>Cash</span><strong>${cashAmount}</strong></div>
            <div class="row"><span>Change</span><strong>${changeAmount}</strong></div>
        </div>

        <div class="rule"></div>
        <p class="center muted" style="margin:0;">Thank you for your purchase.</p>
    </article>
</body>
</html>`;
    }

    function downloadReceiptFile(receiptData) {
        if (!receiptData || typeof receiptData !== 'object') {
            showPosMessage('Receipt data is not available.', 'danger');
            return;
        }

        const saleId = Number.parseInt(String(receiptData.sale_id || 0), 10);
        const htmlContent = buildReceiptDownloadHtml(receiptData);
        const blob = new Blob([htmlContent], { type: 'text/html;charset=utf-8' });
        const objectUrl = URL.createObjectURL(blob);
        const anchor = document.createElement('a');
        anchor.href = objectUrl;
        anchor.download = `receipt-${saleId > 0 ? saleId : 'latest'}.html`;
        document.body.appendChild(anchor);
        anchor.click();
        anchor.remove();
        window.setTimeout(() => URL.revokeObjectURL(objectUrl), 1000);
    }

    function loadHeldOrders() {
        if (!window.localStorage) {
            return [];
        }

        try {
            const raw = window.localStorage.getItem(HELD_ORDERS_STORAGE_KEY);
            if (!raw) {
                return [];
            }

            const parsed = JSON.parse(raw);
            return Array.isArray(parsed) ? parsed : [];
        } catch {
            return [];
        }
    }

    function saveHeldOrders(orders) {
        if (!window.localStorage) {
            return;
        }

        try {
            window.localStorage.setItem(HELD_ORDERS_STORAGE_KEY, JSON.stringify(orders));
        } catch {
            // Ignore storage write failures to keep POS usable.
        }
    }

    function updateHoldOrderButton() {
        if (!holdOrderButton) {
            return;
        }

        const heldOrders = loadHeldOrders();

        if (cart.size > 0) {
            holdOrderButton.disabled = false;
            holdOrderButton.textContent = 'Hold Order';
            holdOrderButton.setAttribute('title', 'Temporarily save the current cart and serve the next customer.');
            return;
        }

        if (heldOrders.length > 0) {
            holdOrderButton.disabled = false;
            holdOrderButton.textContent = `Resume Held (${heldOrders.length})`;
            holdOrderButton.setAttribute('title', 'Resume the most recently held order.');
            return;
        }

        holdOrderButton.disabled = true;
        holdOrderButton.textContent = 'Hold Order';
    }

    function serializeCartItems() {
        const items = [];

        cart.forEach((item) => {
            items.push({
                id: item.id,
                name: item.name,
                price: item.price,
                qty: item.qty,
            });
        });

        return items;
    }

    function restoreCartItems(items) {
        cart.clear();

        items.forEach((item) => {
            const id = Number.parseInt(String(item.id), 10);
            const price = Number.parseFloat(String(item.price));
            const qty = Number.parseInt(String(item.qty), 10);
            const name = String(item.name || 'Unnamed Product');

            if (!Number.isFinite(id) || !Number.isFinite(price) || !Number.isFinite(qty) || qty <= 0) {
                return;
            }

            cart.set(id, {
                id,
                name,
                price,
                qty,
            });
        });
    }

    function prefillCartFromQrOrder(order) {
        if (!order || typeof order !== 'object') {
            renderCart();
            return;
        }

        const orderItems = Array.isArray(order.items) ? order.items : [];
        if (orderItems.length === 0) {
            renderCart();
            return;
        }

        cart.clear();

        orderItems.forEach((item) => {
            if (!item || typeof item !== 'object') {
                return;
            }

            const productId = Number.parseInt(String(item.product_id || '0'), 10);
            const requestedQty = Math.round(toNumber(item.quantity || 0));

            if (!Number.isFinite(productId) || productId <= 0 || requestedQty <= 0) {
                return;
            }

            const card = getProductCardById(productId);
            if (!(card instanceof HTMLElement)) {
                return;
            }

            const product = getProductDataFromCard(card);
            if (!product) {
                return;
            }

            const maxStock = Math.floor(getProductBaseStock(productId));
            const safeQty = Math.max(0, Math.min(requestedQty, maxStock));

            if (safeQty <= 0) {
                return;
            }

            cart.set(productId, {
                id: productId,
                name: product.name,
                price: product.price,
                qty: safeQty,
            });
        });

        if (cart.size === 0) {
            showPosMessage('Accepted order has no available items in the current POS catalog.', 'danger');
            setCurrentTableLabel('Walk-in');
            setCurrentCustomerName('Walk-in Customer');
            activeQrOrderId = 0;
            renderCart();
            return;
        }

        const nextQrOrderId = Number.parseInt(String(order.qr_order_id || '0'), 10);
        activeQrOrderId = Number.isFinite(nextQrOrderId) && nextQrOrderId > 0 ? nextQrOrderId : 0;
        setCurrentTableLabel(String(order.table_label || 'Walk-in'));
        setCurrentCustomerName(String(order.customer_name || 'Walk-in Customer'));

        const orderCode = String(order.order_code || '').trim();
        if (orderCode !== '') {
            showPosMessage(`Loaded order ${orderCode} into checkout.`, 'success');
        } else {
            showPosMessage('Loaded accepted order into checkout.', 'success');
        }

        renderCart();
    }

    function showCategoryEmptyState(shouldShow) {
        if (!productsGrid) {
            return;
        }

        let emptyState = productsGrid.querySelector('[data-empty-category]');

        if (!shouldShow) {
            if (emptyState) {
                emptyState.remove();
            }
            return;
        }

        if (!emptyState) {
            emptyState = document.createElement('p');
            emptyState.className = 'text-muted small mb-0';
            emptyState.setAttribute('data-empty-category', '');
            emptyState.textContent = 'No products match your current filter.';
            productsGrid.appendChild(emptyState);
        }
    }

    function applyCategoryFilter(categoryId) {
        activeCategoryId = categoryId;
        const normalizedSearch = searchTerm.trim().toLowerCase();

        categoryButtons.forEach((button) => {
            const buttonCategoryId = button.getAttribute('data-category-id') || 'all';
            button.classList.toggle('is-active', buttonCategoryId === activeCategoryId);
        });

        let visibleCount = 0;

        productCards.forEach((card) => {
            const cardCategoryId = card.getAttribute('data-category-id') || '';
            const productName = (card.getAttribute('data-product-name') || '').toLowerCase();
            const categoryMatch = activeCategoryId === 'all' || cardCategoryId === activeCategoryId;
            const searchMatch = normalizedSearch === '' || productName.includes(normalizedSearch);
            const isVisible = categoryMatch && searchMatch;
            card.hidden = !isVisible;

            if (isVisible) {
                visibleCount += 1;
            }
        });

        showCategoryEmptyState(productCards.length > 0 && visibleCount === 0);
    }

    function calculateTotals() {
        let subtotal = 0;

        cart.forEach((item) => {
            subtotal += item.price * item.qty;
        });

        const tax = subtotal * TAX_RATE;
        const total = subtotal + tax;

        return {
            subtotal,
            tax,
            total,
        };
    }

    function getCashReceivedAmount(totalAmount) {
        if (!(cashReceivedInput instanceof HTMLInputElement)) {
            return totalAmount;
        }

        const parsed = toNumber(cashReceivedInput.value);
        return parsed >= 0 ? parsed : 0;
    }

    function syncCashInputForTotal(totalAmount) {
        if (!(cashReceivedInput instanceof HTMLInputElement)) {
            return;
        }

        if (cart.size === 0) {
            cashReceivedInput.value = '';
        }
    }

    function getProductDataFromCard(card) {
        const idRaw = card.getAttribute('data-product-id') || '0';
        const name = card.getAttribute('data-product-name') || 'Unnamed Product';
        const priceRaw = card.getAttribute('data-product-price') || '0';
        const stockRaw = card.getAttribute('data-product-stock') || '0';

        const id = Number.parseInt(idRaw, 10);
        const price = Number.parseFloat(priceRaw);
        const stock = Number.parseFloat(stockRaw);

        if (!Number.isFinite(id) || id <= 0) {
            return null;
        }

        return {
            id,
            name,
            price: Number.isFinite(price) ? price : 0,
            stock: Number.isFinite(stock) ? stock : 0,
        };
    }

    function recalculateTotals() {
        const totals = calculateTotals();
        syncCashInputForTotal(totals.total);

        const cashReceived = getCashReceivedAmount(totals.total);
        const changeAmount = Math.max(0, cashReceived - totals.total);
        const hasEnoughCash = cashReceived >= totals.total;

        subtotalElement.textContent = formatMoney(totals.subtotal);
        totalElement.textContent = formatMoney(totals.total);
        if (changePreviewElement instanceof HTMLElement) {
            changePreviewElement.textContent = formatMoney(changeAmount);
        }
        payButton.textContent = `Pay (${formatMoney(totals.total)})`;
        payButton.disabled = cart.size === 0 || isSubmittingSale || !hasEnoughCash;
        updateHoldOrderButton();

        return totals;
    }

    function buildCartRow(item) {
        const row = document.createElement('div');
        row.className = 'pos-checkout-row';
        row.setAttribute('data-cart-id', String(item.id));

        const nameWrap = document.createElement('div');
        nameWrap.className = 'pos-item-name';

        const removeButton = document.createElement('button');
        removeButton.type = 'button';
        removeButton.className = 'btn btn-link p-0 text-muted';
        removeButton.setAttribute('data-cart-action', 'remove');
        removeButton.setAttribute('data-cart-id', String(item.id));
        removeButton.setAttribute('aria-label', 'Remove item');

        const removeIcon = document.createElement('i');
        removeIcon.className = 'bi bi-trash3';
        removeButton.appendChild(removeIcon);

        const nameText = document.createElement('span');
        nameText.textContent = item.name;

        nameWrap.appendChild(removeButton);
        nameWrap.appendChild(nameText);

        const qtyControls = document.createElement('div');
        qtyControls.className = 'pos-qty-controls';

        const decButton = document.createElement('button');
        decButton.type = 'button';
        decButton.className = 'btn btn-sm btn-outline-primary';
        decButton.setAttribute('data-cart-action', 'dec');
        decButton.setAttribute('data-cart-id', String(item.id));
        decButton.textContent = '-';

        const qtyText = document.createElement('span');
        qtyText.textContent = String(item.qty);

        const incButton = document.createElement('button');
        incButton.type = 'button';
        incButton.className = 'btn btn-sm btn-outline-primary';
        incButton.setAttribute('data-cart-action', 'inc');
        incButton.setAttribute('data-cart-id', String(item.id));
        incButton.textContent = '+';

        qtyControls.appendChild(decButton);
        qtyControls.appendChild(qtyText);
        qtyControls.appendChild(incButton);

        const linePrice = document.createElement('div');
        linePrice.className = 'pos-line-price';
        linePrice.textContent = formatMoney(item.price * item.qty);

        row.appendChild(nameWrap);
        row.appendChild(qtyControls);
        row.appendChild(linePrice);

        return row;
    }

    function renderCart() {
        checkoutItemsRoot.innerHTML = '';

        if (cart.size === 0) {
            const empty = document.createElement('p');
            empty.className = 'text-muted small mb-0 px-2 py-2';
            empty.setAttribute('data-empty-checkout', '');
            empty.textContent = 'No items in order yet.';
            checkoutItemsRoot.appendChild(empty);

            recalculateTotals();
            syncAllProductCardsAvailability();
            return;
        }

        cart.forEach((item) => {
            checkoutItemsRoot.appendChild(buildCartRow(item));
        });

        recalculateTotals();
        syncAllProductCardsAvailability();
    }

    function addProductToCart(product) {
        if (!product || !Number.isFinite(product.id) || product.id <= 0) {
            return;
        }

        const currentQtyInCart = getCartQuantity(product.id);
        const maxStock = getProductBaseStock(product.id);

        if (maxStock <= 0 || currentQtyInCart + 1 > maxStock) {
            showPosMessage(`${product.name} is out of stock.`, 'danger');
            return;
        }

        const existing = cart.get(product.id);
        if (existing) {
            existing.qty += 1;
            cart.set(product.id, existing);
        } else {
            cart.set(product.id, {
                id: product.id,
                name: product.name,
                price: product.price,
                qty: 1,
            });
        }

        clearPosMessage();
        renderCart();
    }

    function updateCartItem(itemId, action) {
        const id = Number.parseInt(itemId, 10);
        if (!Number.isFinite(id) || !cart.has(id)) {
            return;
        }

        const current = cart.get(id);
        if (!current) {
            return;
        }

        if (action === 'remove') {
            cart.delete(id);
            clearPosMessage();
            renderCart();
            return;
        }

        if (action === 'inc') {
            const maxStock = getProductBaseStock(id);
            if (current.qty + 1 > maxStock) {
                showPosMessage(`Only ${formatQuantity(maxStock)} in stock for ${current.name}.`, 'danger');
                return;
            }

            current.qty += 1;
            cart.set(id, current);
            clearPosMessage();
            renderCart();
            return;
        }

        if (action === 'dec') {
            current.qty -= 1;
            if (current.qty <= 0) {
                cart.delete(id);
            } else {
                cart.set(id, current);
            }

            clearPosMessage();
            renderCart();
        }
    }

    productCards.forEach((card) => {
        card.addEventListener('click', () => {
            if (card.classList.contains('is-out-of-stock')) {
                const productName = card.getAttribute('data-product-name') || 'This product';
                showPosMessage(`${productName} is out of stock.`, 'danger');
                return;
            }

            const product = getProductDataFromCard(card);
            if (!product) {
                return;
            }
            addProductToCart(product);
        });

        card.addEventListener('keydown', (event) => {
            if (event.key !== 'Enter' && event.key !== ' ') {
                return;
            }

            event.preventDefault();

            if (card.classList.contains('is-out-of-stock')) {
                const productName = card.getAttribute('data-product-name') || 'This product';
                showPosMessage(`${productName} is out of stock.`, 'danger');
                return;
            }

            const product = getProductDataFromCard(card);
            if (!product) {
                return;
            }
            addProductToCart(product);
        });
    });

    payButton.addEventListener('click', async () => {
        if (cart.size === 0 || isSubmittingSale) {
            return;
        }

        if (checkoutUrl === '') {
            showPosMessage('Checkout endpoint is not configured.', 'danger');
            return;
        }

        const totals = calculateTotals();
        const cashReceived = getCashReceivedAmount(totals.total);

        if (cashReceived < totals.total) {
            showPosMessage('Cash received is less than total amount.', 'danger');
            return;
        }

        isSubmittingSale = true;
        payButton.disabled = true;
        payButton.textContent = 'Processing...';

        try {
            const shouldProceed = await requestPayConfirmation(totals.total);
            if (!shouldProceed) {
                return;
            }

            clearPosMessage();

            const csrfToken = csrfTokenInput instanceof HTMLInputElement ? csrfTokenInput.value : '';
            if (csrfToken === '') {
                showPosMessage('Security token is missing. Please refresh the page.', 'danger');
                return;
            }

            const payload = new URLSearchParams();
            payload.set('_token', csrfToken);
            payload.set('tax_rate', String(TAX_RATE));
            payload.set('cash_received', cashReceived.toFixed(2));
            payload.set('table_label', normalizeTableLabel(currentTableLabel));
            payload.set('customer_name', normalizeCustomerName(currentCustomerName));

            if (activeQrOrderId > 0) {
                payload.set('qr_order_id', String(activeQrOrderId));
            }

            let index = 0;
            cart.forEach((item) => {
                payload.set(`items[${index}][product_id]`, String(item.id));
                payload.set(`items[${index}][quantity]`, String(item.qty));
                index += 1;
            });

            const response = await fetch(checkoutUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: payload.toString(),
            });

            let result = null;

            try {
                result = await response.json();
            } catch {
                result = null;
            }

            if (!response.ok || !result || result.ok !== true) {
                const message = result && typeof result.error === 'string'
                    ? result.error
                    : 'Unable to complete sale right now.';
                throw new Error(message);
            }

            const saleId = Number.parseInt(String((result.sale || {}).sale_id || 0), 10);
            const saleLabel = Number.isFinite(saleId) && saleId > 0
                ? `Sale #${saleId} completed.`
                : 'Sale completed.';

            const purchasedItems = Array.from(cart.values()).map((item) => ({
                id: item.id,
                qty: item.qty,
            }));
            let saleMessage = saleLabel;
            latestReceiptData = result.receipt;

            applyPurchasedStockAdjustments(purchasedItems);

            showReceiptPopup(result.receipt);

            if (isAutoPrintEnabled()) {
                if (isSilentPrintEnabled()) {
                    try {
                        const printerName = await printReceiptViaQz(result.receipt);
                        saleMessage += ` Receipt sent to ${printerName}.`;
                    } catch (error) {
                        const thermalError = error instanceof Error
                            ? error.message
                            : 'Silent thermal printing failed.';
                        setPrinterStatus(thermalError, 'danger');
                        saleMessage += ` ${thermalError}`;
                    }
                } else {
                    saleMessage += ' Silent thermal printing is disabled.';
                }
            }

            cart.clear();
            activeQrOrderId = 0;
            setCurrentTableLabel('Walk-in');
            setCurrentCustomerName('Walk-in Customer');
            renderCart();
            showPosMessage(saleMessage, 'success');
        } catch (error) {
            let message = error instanceof Error ? error.message : 'Checkout failed.';

            if (String(message).toLowerCase().includes('failed to fetch')) {
                message = 'Unable to reach checkout endpoint. Refresh POS and make sure you are using one host consistently.';
            }

            showPosMessage(message, 'danger');
        } finally {
            isSubmittingSale = false;
            recalculateTotals();
        }
    });

    categoryButtons.forEach((button) => {
        button.addEventListener('click', () => {
            const categoryId = button.getAttribute('data-category-id') || 'all';
            applyCategoryFilter(categoryId);
        });
    });

    if (searchInput instanceof HTMLInputElement) {
        searchInput.addEventListener('input', () => {
            searchTerm = searchInput.value;
            applyCategoryFilter(activeCategoryId);
        });

        searchInput.addEventListener('keydown', (event) => {
            if (event.key !== 'Enter') {
                return;
            }

            event.preventDefault();
            searchTerm = searchInput.value;
            applyCategoryFilter(activeCategoryId);
        });
    }

    if (searchButton instanceof HTMLButtonElement) {
        searchButton.addEventListener('click', () => {
            if (searchInput instanceof HTMLInputElement) {
                searchTerm = searchInput.value;
            }

            applyCategoryFilter(activeCategoryId);
        });
    }

    if (cashReceivedInput instanceof HTMLInputElement) {
        cashReceivedInput.addEventListener('input', () => {
            clearPosMessage();
            recalculateTotals();
        });

        cashReceivedInput.addEventListener('change', () => {
            const raw = cashReceivedInput.value.trim();
            if (raw !== '') {
                const normalized = Math.max(0, toNumber(raw));
                cashReceivedInput.value = normalized.toFixed(2);
            }
            recalculateTotals();
        });
    }

    checkoutItemsRoot.addEventListener('click', (event) => {
        const target = event.target;
        if (!(target instanceof HTMLElement)) {
            return;
        }

        const actionButton = target.closest('[data-cart-action]');
        if (!(actionButton instanceof HTMLElement)) {
            return;
        }

        const action = actionButton.getAttribute('data-cart-action');
        const cartId = actionButton.getAttribute('data-cart-id');
        if (!action || !cartId) {
            return;
        }

        updateCartItem(cartId, action);
    });

    if (cancelOrderButton) {
        cancelOrderButton.addEventListener('click', () => {
            cart.clear();
            activeQrOrderId = 0;
            setCurrentTableLabel('Walk-in');
            setCurrentCustomerName('Walk-in Customer');
            clearPosMessage();
            renderCart();
        });
    }

    if (holdOrderButton) {
        holdOrderButton.addEventListener('click', () => {
            const heldOrders = loadHeldOrders();

            if (cart.size > 0) {
                heldOrders.push({
                    heldAt: new Date().toISOString(),
                    table_label: currentTableLabel,
                    customer_name: currentCustomerName,
                    qr_order_id: activeQrOrderId,
                    items: serializeCartItems(),
                });
                saveHeldOrders(heldOrders);
                cart.clear();
                activeQrOrderId = 0;
                setCurrentTableLabel('Walk-in');
                setCurrentCustomerName('Walk-in Customer');
                clearPosMessage();
                renderCart();
                return;
            }

            if (heldOrders.length === 0) {
                updateHoldOrderButton();
                return;
            }

            const latestHeldOrder = heldOrders.pop();
            saveHeldOrders(heldOrders);

            if (latestHeldOrder && Array.isArray(latestHeldOrder.items)) {
                restoreCartItems(latestHeldOrder.items);
                setCurrentTableLabel(String(latestHeldOrder.table_label || 'Walk-in'));
                setCurrentCustomerName(String(latestHeldOrder.customer_name || 'Walk-in Customer'));

                const heldQrOrderId = Number.parseInt(String(latestHeldOrder.qr_order_id || '0'), 10);
                activeQrOrderId = Number.isFinite(heldQrOrderId) && heldQrOrderId > 0 ? heldQrOrderId : 0;
            }

            clearPosMessage();
            renderCart();
        });
    }

    if (receiptCloseButton instanceof HTMLButtonElement) {
        receiptCloseButton.addEventListener('click', hideReceiptPopup);
    }

    if (receiptPrintButton instanceof HTMLButtonElement) {
        receiptPrintButton.addEventListener('click', async () => {
            if (isSilentPrintEnabled()) {
                try {
                    const printerName = await printReceiptViaQz(latestReceiptData);
                    showPosMessage(`Receipt printed on ${printerName}.`, 'success');
                    return;
                } catch (error) {
                    const thermalError = error instanceof Error
                        ? error.message
                        : 'Silent thermal printing failed.';
                    showPosMessage(thermalError, 'danger');
                    return;
                }
            }

            showPosMessage('Silent thermal printing is disabled.', 'danger');
        });
    }

    loadAutoPrintPreference();
    loadSilentPrintPreference();
    loadPrinterNamePreference();
    refreshPrinterStatus();

    if (autoPrintToggle instanceof HTMLInputElement) {
        autoPrintToggle.addEventListener('change', () => {
            saveAutoPrintPreference(autoPrintToggle.checked);
        });
    }

    if (silentPrintToggle instanceof HTMLInputElement) {
        silentPrintToggle.addEventListener('change', () => {
            saveSilentPrintPreference(silentPrintToggle.checked);
            refreshPrinterStatus();
        });
    }

    if (printerNameInput instanceof HTMLInputElement) {
        const syncPrinterName = () => {
            const normalized = printerNameInput.value.trim();
            printerNameInput.value = normalized;
            savePrinterNamePreference(normalized);
            refreshPrinterStatus();
        };

        printerNameInput.addEventListener('change', syncPrinterName);
        printerNameInput.addEventListener('blur', syncPrinterName);
    }

    if (printerConnectButton instanceof HTMLButtonElement) {
        printerConnectButton.addEventListener('click', async () => {
            if (!qzEnabled) {
                setPrinterStatus('QZ Tray printing is disabled by configuration.', 'danger');
                return;
            }

            printerConnectButton.disabled = true;

            try {
                const { printerName } = await ensureThermalPrinterReady();
                showPosMessage(`Thermal printer connected: ${printerName}.`, 'success');
            } catch (error) {
                const message = error instanceof Error
                    ? error.message
                    : 'Unable to connect to thermal printer.';
                setPrinterStatus(message, 'danger');
                showPosMessage(message, 'danger');
            } finally {
                printerConnectButton.disabled = false;
            }
        });
    }

    if (receiptOverlay instanceof HTMLElement) {
        receiptOverlay.addEventListener('click', (event) => {
            if (event.target === receiptOverlay) {
                hideReceiptPopup();
            }
        });
    }

    document.addEventListener('keydown', (event) => {
        if (event.key !== 'Escape') {
            return;
        }

        if (receiptOverlay instanceof HTMLElement && !receiptOverlay.classList.contains('d-none')) {
            event.preventDefault();
            hideReceiptPopup();
        }
    });

    if (emptyCheckoutElement) {
        emptyCheckoutElement.remove();
    }

    setCurrentTableLabel('Walk-in');
    setCurrentCustomerName('Walk-in Customer');
    applyCategoryFilter('all');

    if (prefillOrder && typeof prefillOrder === 'object') {
        prefillCartFromQrOrder(prefillOrder);
    } else {
        renderCart();
    }
})();
