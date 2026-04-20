(() => {
    async function fetchRecipeData(endpoint, productId) {
        const response = await fetch(`${endpoint}?product_id=${encodeURIComponent(productId)}`, {
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
            },
        });

        let payload = null;

        try {
            payload = await response.json();
        } catch {
            payload = null;
        }

        if (!response.ok || !payload || payload.ok !== true) {
            const message = payload && typeof payload.error === 'string'
                ? payload.error
                : 'Unable to load product ingredient assignment.';
            throw new Error(message);
        }

        return payload;
    }

    const assignModal = document.querySelector('[data-assign-modal]');
    const previewModal = document.querySelector('[data-recipe-preview-modal]');
    const openAssignModalButton = document.querySelector('[data-open-assign-modal]');

    if (!(assignModal instanceof HTMLElement) && !(previewModal instanceof HTMLElement)) {
        return;
    }

    if (openAssignModalButton instanceof HTMLElement && assignModal instanceof HTMLElement) {
        openAssignModalButton.addEventListener('click', () => {
            if (!window.bootstrap || !window.bootstrap.Modal) {
                return;
            }

            const modalInstance = window.bootstrap.Modal.getOrCreateInstance(assignModal);
            modalInstance.show();
        });
    }

    if (assignModal instanceof HTMLElement) {
        const form = assignModal.querySelector('[data-assign-form]');
        const productSelect = assignModal.querySelector('[data-assign-product-select]');
        const itemsBody = assignModal.querySelector('[data-assign-items-body]');
        const rowTemplate = assignModal.querySelector('[data-assign-row-template]');
        const addRowButton = assignModal.querySelector('[data-assign-add-row]');
        const catalogScript = assignModal.querySelector('[data-assign-ingredient-catalog]');
        const errorBox = assignModal.querySelector('[data-assign-error]');
        const recipeEndpoint = assignModal.getAttribute('data-recipe-endpoint') || '';

        if (
            form instanceof HTMLFormElement
            && productSelect instanceof HTMLSelectElement
            && itemsBody instanceof HTMLTableSectionElement
            && rowTemplate instanceof HTMLTemplateElement
            && addRowButton instanceof HTMLElement
            && catalogScript instanceof HTMLElement
            && recipeEndpoint !== ''
        ) {
            let ingredientCatalog = [];

            try {
                const parsed = JSON.parse(catalogScript.textContent || '[]');
                ingredientCatalog = Array.isArray(parsed) ? parsed : [];
            } catch {
                ingredientCatalog = [];
            }

            const ingredientMap = new Map();
            ingredientCatalog.forEach((item) => {
                const ingredientId = String(item && item.id ? item.id : '');
                if (ingredientId === '') {
                    return;
                }

                ingredientMap.set(ingredientId, {
                    name: String(item.name || 'Ingredient'),
                    unit: String(item.unit || 'g'),
                    stock: Number.parseFloat(String(item.stock || 0)),
                });
            });

            function clearError() {
                if (!(errorBox instanceof HTMLElement)) {
                    return;
                }

                errorBox.classList.add('d-none');
                errorBox.textContent = '';
            }

            function showError(message) {
                if (!(errorBox instanceof HTMLElement)) {
                    return;
                }

                errorBox.classList.remove('d-none');
                errorBox.textContent = message;
            }

            function formatQty(value) {
                const number = Number.parseFloat(String(value));
                return Number.isFinite(number) ? number.toFixed(3) : '0.000';
            }

            function formatAvailable(item) {
                const stock = Number.isFinite(item.stock) ? item.stock : 0;
                const unit = item.unit !== '' ? item.unit : 'g';
                return `Available: ${stock.toFixed(3)} ${unit}`;
            }

            function createIngredientOptions(selectElement, selectedIngredientId = '') {
                if (!(selectElement instanceof HTMLSelectElement)) {
                    return;
                }

                selectElement.innerHTML = '';

                const placeholderOption = document.createElement('option');
                placeholderOption.value = '';
                placeholderOption.textContent = 'Select ingredient';
                selectElement.appendChild(placeholderOption);

                ingredientCatalog.forEach((item) => {
                    const ingredientId = String(item && item.id ? item.id : '');
                    if (ingredientId === '') {
                        return;
                    }

                    const option = document.createElement('option');
                    option.value = ingredientId;
                    option.textContent = String(item.name || 'Ingredient');
                    selectElement.appendChild(option);
                });

                selectElement.value = selectedIngredientId;
            }

            function syncRowMeta(rowElement) {
                const ingredientSelect = rowElement.querySelector('[data-assign-ingredient]');
                const availableElement = rowElement.querySelector('[data-assign-available]');
                const unitElement = rowElement.querySelector('[data-assign-unit]');

                if (
                    !(ingredientSelect instanceof HTMLSelectElement)
                    || !(availableElement instanceof HTMLElement)
                    || !(unitElement instanceof HTMLElement)
                ) {
                    return;
                }

                const selectedIngredient = ingredientMap.get(ingredientSelect.value);
                if (!selectedIngredient) {
                    availableElement.textContent = 'Available: -';
                    unitElement.textContent = '-';
                    return;
                }

                availableElement.textContent = formatAvailable(selectedIngredient);
                unitElement.textContent = String(selectedIngredient.unit || 'g').toUpperCase();
            }

            function ensureAtLeastOneRow() {
                if (itemsBody.querySelector('[data-assign-row]')) {
                    return;
                }

                addRow();
            }

            function addRow(selectedIngredientId = '', quantity = '') {
                const fragment = rowTemplate.content.cloneNode(true);
                const rowElement = fragment.querySelector('[data-assign-row]');

                if (!(rowElement instanceof HTMLTableRowElement)) {
                    return;
                }

                const ingredientSelect = rowElement.querySelector('[data-assign-ingredient]');
                const quantityInput = rowElement.querySelector('[data-assign-qty-input]');
                const removeButton = rowElement.querySelector('[data-assign-remove-row]');

                createIngredientOptions(ingredientSelect, selectedIngredientId);

                if (quantityInput instanceof HTMLInputElement && quantity !== '') {
                    quantityInput.value = formatQty(quantity);
                }

                if (ingredientSelect instanceof HTMLSelectElement) {
                    ingredientSelect.addEventListener('change', () => {
                        syncRowMeta(rowElement);
                    });
                }

                if (removeButton instanceof HTMLElement) {
                    removeButton.addEventListener('click', () => {
                        rowElement.remove();
                        ensureAtLeastOneRow();
                    });
                }

                itemsBody.appendChild(fragment);
                syncRowMeta(rowElement);
            }

            function clearRows() {
                itemsBody.innerHTML = '';
            }

            function buildRecipeInputs() {
                form.querySelectorAll('[data-generated-recipe="1"]').forEach((input) => {
                    input.remove();
                });

                const recipeTotals = new Map();
                const rows = Array.from(itemsBody.querySelectorAll('[data-assign-row]'));

                rows.forEach((rowElement) => {
                    const ingredientSelect = rowElement.querySelector('[data-assign-ingredient]');
                    const quantityInput = rowElement.querySelector('[data-assign-qty-input]');

                    if (!(ingredientSelect instanceof HTMLSelectElement) || !(quantityInput instanceof HTMLInputElement)) {
                        return;
                    }

                    const ingredientId = ingredientSelect.value.trim();
                    const quantity = Number.parseFloat(quantityInput.value);

                    if (ingredientId === '' || !Number.isFinite(quantity) || quantity <= 0) {
                        return;
                    }

                    const previous = recipeTotals.get(ingredientId) || 0;
                    recipeTotals.set(ingredientId, previous + quantity);
                });

                recipeTotals.forEach((quantity, ingredientId) => {
                    const hiddenInput = document.createElement('input');
                    hiddenInput.type = 'hidden';
                    hiddenInput.name = `recipe[${ingredientId}]`;
                    hiddenInput.value = quantity.toFixed(3);
                    hiddenInput.setAttribute('data-generated-recipe', '1');
                    form.appendChild(hiddenInput);
                });
            }

            function applyRecipe(recipe) {
                clearRows();

                const entries = Object.entries(recipe).filter(([, qty]) => {
                    const amount = Number.parseFloat(String(qty));
                    return Number.isFinite(amount) && amount > 0;
                });

                if (entries.length === 0) {
                    addRow();
                    return;
                }

                entries.forEach(([ingredientId, qty]) => {
                    addRow(ingredientId, String(qty));
                });
            }

            async function loadRecipe(productId) {
                clearError();

                if (!productId) {
                    clearRows();
                    addRow();
                    return;
                }

                try {
                    const payload = await fetchRecipeData(recipeEndpoint, productId);
                    const recipe = payload.recipe && typeof payload.recipe === 'object' ? payload.recipe : {};
                    applyRecipe(recipe);
                } catch (error) {
                    clearRows();
                    addRow();
                    showError(error instanceof Error ? error.message : 'Unable to load recipe.');
                }
            }

            addRowButton.addEventListener('click', () => {
                addRow();
            });

            productSelect.addEventListener('change', () => {
                loadRecipe(productSelect.value);
            });

            assignModal.addEventListener('show.bs.modal', () => {
                loadRecipe(productSelect.value);
            });

            form.addEventListener('submit', () => {
                buildRecipeInputs();
            });
        }
    }

    if (previewModal instanceof HTMLElement) {
        const titleElement = previewModal.querySelector('[data-recipe-preview-title]');
        const errorElement = previewModal.querySelector('[data-recipe-preview-error]');
        const bodyElement = previewModal.querySelector('[data-recipe-preview-body]');
        const recipeEndpoint = previewModal.getAttribute('data-recipe-endpoint') || '';

        if (!(bodyElement instanceof HTMLElement) || recipeEndpoint === '') {
            return;
        }

        function clearPreviewError() {
            if (!(errorElement instanceof HTMLElement)) {
                return;
            }

            errorElement.classList.add('d-none');
            errorElement.textContent = '';
        }

        function showPreviewError(message) {
            if (!(errorElement instanceof HTMLElement)) {
                return;
            }

            errorElement.classList.remove('d-none');
            errorElement.textContent = message;
        }

        function renderRows(rows) {
            bodyElement.innerHTML = '';

            if (!Array.isArray(rows) || rows.length === 0) {
                const emptyRow = document.createElement('tr');
                emptyRow.innerHTML = '<td colspan="2" class="text-muted">No ingredients assigned to this product yet.</td>';
                bodyElement.appendChild(emptyRow);
                return;
            }

            rows.forEach((row) => {
                const tr = document.createElement('tr');

                const ingredientCell = document.createElement('td');
                ingredientCell.textContent = String(row.ingredient_name || 'Ingredient');

                const quantityCell = document.createElement('td');
                const qty = Number.parseFloat(String(row.quantity_per_unit || 0));
                quantityCell.textContent = Number.isFinite(qty) ? qty.toFixed(3) : '0.000';

                tr.appendChild(ingredientCell);
                tr.appendChild(quantityCell);
                bodyElement.appendChild(tr);
            });
        }

        previewModal.addEventListener('show.bs.modal', async (event) => {
            const trigger = event.relatedTarget;
            if (!(trigger instanceof HTMLElement)) {
                renderRows([]);
                return;
            }

            const productId = trigger.getAttribute('data-product-id') || '';
            const productName = trigger.getAttribute('data-product-name') || 'Product Ingredients';

            if (titleElement instanceof HTMLElement) {
                titleElement.textContent = `${productName} Ingredients`;
            }

            clearPreviewError();
            bodyElement.innerHTML = '<tr><td colspan="2" class="text-muted">Loading ingredients...</td></tr>';

            if (productId === '') {
                renderRows([]);
                return;
            }

            try {
                const payload = await fetchRecipeData(recipeEndpoint, productId);
                const rows = Array.isArray(payload.ingredients) ? payload.ingredients : [];
                renderRows(rows);
            } catch (error) {
                renderRows([]);
                showPreviewError(error instanceof Error ? error.message : 'Unable to load product ingredients.');
            }
        });
    }
})();
