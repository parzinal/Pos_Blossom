(() => {
    const modalElement = document.getElementById('editProductModal');
    if (!modalElement) {
        return;
    }

    function setFieldValue(selector, value) {
        const field = modalElement.querySelector(selector);
        if (!(field instanceof HTMLInputElement) && !(field instanceof HTMLSelectElement)) {
            return;
        }

        field.value = value;
    }

    modalElement.addEventListener('show.bs.modal', (event) => {
        const trigger = event.relatedTarget;
        if (!(trigger instanceof HTMLElement)) {
            return;
        }

        const title = modalElement.querySelector('[data-edit-modal-title]');
        const form = modalElement.querySelector('[data-edit-product-form]');
        const fileInput = modalElement.querySelector('#modal_image');
        const fileNameElement = modalElement.querySelector('[data-upload-filename]');

        const productId = trigger.getAttribute('data-product-id') || '';
        const categoryId = trigger.getAttribute('data-product-category-id') || '';

        if (title) {
            title.textContent = productId !== '' ? `Edit Product #${productId}` : 'Edit Product';
        }

        setFieldValue('[data-edit-field="product_id"]', productId);
        setFieldValue('[data-edit-field="product_name"]', trigger.getAttribute('data-product-name') || '');
        setFieldValue('[data-edit-field="barcode"]', trigger.getAttribute('data-product-barcode') || '');
        setFieldValue('[data-edit-field="description"]', trigger.getAttribute('data-product-description') || '');
        setFieldValue('[data-edit-field="category_id"]', categoryId === '0' ? '' : categoryId);
        setFieldValue('[data-edit-field="price"]', trigger.getAttribute('data-product-price') || '0.00');
        setFieldValue('[data-edit-field="stock"]', trigger.getAttribute('data-product-stock') || '0.00');
        setFieldValue('[data-edit-field="is_active"]', trigger.getAttribute('data-product-is-active') || '1');
        setFieldValue('[data-edit-field="remove_image"]', '0');

        if (fileInput instanceof HTMLInputElement) {
            fileInput.value = '';
        }

        if (fileNameElement instanceof HTMLElement) {
            const placeholder = fileNameElement.getAttribute('data-upload-placeholder') || 'No file selected';
            fileNameElement.textContent = placeholder;
        }

        if (form instanceof HTMLFormElement) {
            form.setAttribute('action', form.getAttribute('action') || '');
        }
    });
})();
