(() => {
    const uploadFields = Array.from(document.querySelectorAll('[data-upload-field]'));
    if (uploadFields.length === 0) {
        return;
    }

    uploadFields.forEach((field) => {
        const input = field.querySelector('[data-upload-input]');
        const fileNameElement = field.querySelector('[data-upload-filename]');

        if (!(input instanceof HTMLInputElement) || !(fileNameElement instanceof HTMLElement)) {
            return;
        }

        const placeholder = fileNameElement.getAttribute('data-upload-placeholder') || 'No file selected';

        const syncFileName = () => {
            const fileName = input.files && input.files[0] ? input.files[0].name : '';
            fileNameElement.textContent = fileName !== '' ? fileName : placeholder;
        };

        input.addEventListener('change', syncFileName);
        syncFileName();
    });

    const createForm = document.querySelector('[data-product-create-form]');
    const previewPanel = document.querySelector('[data-product-preview-panel]');

    if (!(createForm instanceof HTMLFormElement) || !(previewPanel instanceof HTMLElement)) {
        return;
    }

    const nameInput = createForm.querySelector('#product_name');
    const barcodeInput = createForm.querySelector('#barcode');
    const categoryInput = createForm.querySelector('#category_id');
    const descriptionInput = createForm.querySelector('#description');
    const priceInput = createForm.querySelector('#price');
    const statusInput = createForm.querySelector('#is_active');
    const imageInput = createForm.querySelector('#image');

    const nameOutput = previewPanel.querySelector('[data-preview-name]');
    const barcodeOutput = previewPanel.querySelector('[data-preview-barcode]');
    const categoryOutput = previewPanel.querySelector('[data-preview-category]');
    const descriptionOutput = previewPanel.querySelector('[data-preview-description]');
    const priceOutput = previewPanel.querySelector('[data-preview-price]');
    const statusOutput = previewPanel.querySelector('[data-preview-status]');
    const imageOutput = previewPanel.querySelector('[data-preview-image]');
    const imagePlaceholder = previewPanel.querySelector('[data-preview-image-placeholder]');

    const toNumber = (value, fallback = 0) => {
        const parsed = Number.parseFloat(value);
        return Number.isFinite(parsed) ? parsed : fallback;
    };

    const formatPrice = (value) => {
        const amount = toNumber(value, 0);
        return `PHP ${amount.toFixed(2)}`;
    };

    const safeText = (value, fallback) => {
        const trimmed = String(value || '').trim();
        return trimmed !== '' ? trimmed : fallback;
    };

    let imageUrl = '';

    const syncPreview = () => {
        if (nameInput instanceof HTMLInputElement && nameOutput instanceof HTMLElement) {
            nameOutput.textContent = safeText(nameInput.value, 'New Product');
        }

        if (priceInput instanceof HTMLInputElement && priceOutput instanceof HTMLElement) {
            priceOutput.textContent = formatPrice(priceInput.value);
        }

        if (barcodeInput instanceof HTMLInputElement && barcodeOutput instanceof HTMLElement) {
            barcodeOutput.textContent = safeText(barcodeInput.value, '-');
        }

        if (categoryInput instanceof HTMLSelectElement && categoryOutput instanceof HTMLElement) {
            const selected = categoryInput.options[categoryInput.selectedIndex];
            categoryOutput.textContent = selected && selected.value !== '' ? safeText(selected.text, 'Uncategorized') : 'Uncategorized';
        }

        if (descriptionInput instanceof HTMLInputElement && descriptionOutput instanceof HTMLElement) {
            descriptionOutput.textContent = safeText(descriptionInput.value, '-');
        }

        if (statusInput instanceof HTMLSelectElement && statusOutput instanceof HTMLElement) {
            const selected = statusInput.options[statusInput.selectedIndex];
            statusOutput.textContent = safeText(selected ? selected.text : '', 'Active');
        }

        if (
            imageInput instanceof HTMLInputElement
            && imageOutput instanceof HTMLImageElement
            && imagePlaceholder instanceof HTMLElement
        ) {
            if (imageUrl !== '') {
                URL.revokeObjectURL(imageUrl);
                imageUrl = '';
            }

            const file = imageInput.files && imageInput.files[0] ? imageInput.files[0] : null;
            if (file !== null) {
                imageUrl = URL.createObjectURL(file);
                imageOutput.src = imageUrl;
                imageOutput.classList.remove('d-none');
                imagePlaceholder.classList.add('d-none');
            } else {
                imageOutput.removeAttribute('src');
                imageOutput.classList.add('d-none');
                imagePlaceholder.classList.remove('d-none');
            }
        }
    };

    [
        nameInput,
        barcodeInput,
        categoryInput,
        descriptionInput,
        priceInput,
        statusInput,
        imageInput,
    ].forEach((element) => {
        if (element instanceof HTMLElement) {
            element.addEventListener('input', syncPreview);
            element.addEventListener('change', syncPreview);
        }
    });

    syncPreview();
})();
