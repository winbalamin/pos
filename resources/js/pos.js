const config = window.posConfig;

if (config && document.getElementById('pos-app')) {
    const products = config.products;
    const cart = [];
    let selectedProductId = null;
    let selectedBatchId = null;
    let submitting = false;

    const productSearch = document.getElementById('pos-product-search');
    const productList = document.getElementById('pos-product-list');
    const productEmpty = document.getElementById('pos-product-empty');
    const batchList = document.getElementById('pos-batch-list');
    const batchTitle = document.getElementById('pos-batch-title');
    const batchPlaceholder = document.getElementById('pos-batch-placeholder');
    const selectedBatchHint = document.getElementById('pos-selected-batch-hint');
    const qtyInput = document.getElementById('pos-qty');
    const addButton = document.getElementById('pos-add-btn');
    const errorBox = document.getElementById('pos-error');
    const cartBody = document.getElementById('pos-cart');
    const cartEmpty = document.getElementById('pos-cart-empty');
    const cartTotal = document.getElementById('pos-total-qty');
    const cartTotalAmount = document.getElementById('pos-total-amount');
    const cartCount = document.getElementById('pos-cart-count');
    const customerNameInput = document.getElementById('pos-customer-name');
    const customerPhoneInput = document.getElementById('pos-customer-phone');
    const remarksInput = document.getElementById('pos-remarks');
    const clearButton = document.getElementById('pos-clear-btn');
    const confirmButton = document.getElementById('pos-confirm-btn');

    const statusBadgeClasses = {
        ok: 'badge badge-ok',
        expiring: 'badge badge-warning',
        expired: 'badge badge-danger',
    };

    const round2 = (value) => Math.round((Number(value) + Number.EPSILON) * 100) / 100;

    const formatQty = (value) => round2(value).toLocaleString('en-US', { maximumFractionDigits: 2 });

    const formatMoney = (value) =>
        `${round2(value).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })} ${config.currency}`;

    const el = (tag, className = '', text = null) => {
        const node = document.createElement(tag);

        if (className) {
            node.className = className;
        }

        if (text !== null) {
            node.textContent = text;
        }

        return node;
    };

    const findProduct = (id) => products.find((product) => product.id === id) ?? null;

    const findBatch = (productId, batchId) => {
        const product = findProduct(productId);

        return product ? (product.batches.find((batch) => batch.id === batchId) ?? null) : null;
    };

    const cartQuantityFor = (batchId) =>
        cart.filter((line) => line.batchId === batchId).reduce((sum, line) => sum + line.quantity, 0);

    const availableFor = (productId, batchId) => {
        const batch = findBatch(productId, batchId);

        return batch ? round2(batch.balance - cartQuantityFor(batchId)) : 0;
    };

    const showError = (message) => {
        errorBox.textContent = message;
        errorBox.classList.remove('hidden');
    };

    const clearError = () => {
        errorBox.textContent = '';
        errorBox.classList.add('hidden');
    };

    const renderProducts = () => {
        const term = productSearch.value.trim().toLowerCase();
        const filtered = products.filter(
            (product) =>
                product.code.toLowerCase().includes(term) ||
                product.name.toLowerCase().includes(term),
        );

        productList.replaceChildren();

        filtered.forEach((product) => {
            const button = el(
                'button',
                'flex w-full items-center justify-between gap-3 rounded-lg border px-3 py-2.5 text-left transition ' +
                    (product.id === selectedProductId
                        ? 'border-emerald-500 bg-emerald-50 ring-1 ring-emerald-500/30'
                        : 'border-slate-200 bg-white hover:border-slate-300 hover:bg-slate-50'),
            );
            button.type = 'button';

            const left = el('div', 'min-w-0');
            left.append(
                el('div', 'truncate text-sm font-semibold text-slate-900', product.name),
                el('div', 'mt-0.5 text-xs text-slate-500', `${product.code} · ${product.unit}`),
                el('div', 'mt-0.5 text-xs font-medium text-emerald-700', `${formatMoney(product.unit_price)} / ${product.unit}`),
            );

            const right = el('div', 'shrink-0 text-right');
            right.append(
                el('div', 'text-sm font-semibold tabular-nums text-slate-900', formatQty(product.total_balance)),
                el(
                    'div',
                    'text-[11px] text-slate-500',
                    `${product.batches.length} batch${product.batches.length === 1 ? '' : 'es'}`,
                ),
            );

            button.append(left, right);
            button.addEventListener('click', () => selectProduct(product.id));
            productList.append(button);
        });

        productEmpty.classList.toggle('hidden', filtered.length > 0);
    };

    const renderBatches = () => {
        const product = findProduct(selectedProductId);

        batchList.replaceChildren();

        if (!product) {
            batchTitle.textContent = 'Select a product';
            batchPlaceholder.classList.remove('hidden');
            batchList.classList.add('hidden');
            selectedBatchHint.textContent = '';
            qtyInput.disabled = true;
            addButton.disabled = true;

            return;
        }

        batchTitle.textContent = `${product.code} · ${product.name}`;
        batchPlaceholder.classList.add('hidden');
        batchList.classList.remove('hidden');

        product.batches.forEach((batch) => {
            const available = availableFor(product.id, batch.id);
            const isSelected = batch.id === selectedBatchId;
            const isSoldOut = available <= 0;

            const row = el('button');
            row.type = 'button';
            row.disabled = isSoldOut;
            row.className =
                'grid w-full grid-cols-12 items-center gap-2 rounded-lg border px-3 py-2.5 text-left text-sm transition ' +
                (isSelected
                    ? 'border-emerald-500 bg-emerald-50 ring-1 ring-emerald-500/30'
                    : 'border-slate-200 bg-white hover:border-slate-300 hover:bg-slate-50') +
                (isSoldOut ? ' cursor-not-allowed opacity-50' : '');

            const main = el('div', 'col-span-12 sm:col-span-5');
            main.append(
                el('div', 'font-semibold text-slate-900', batch.batch_no),
                el('div', 'mt-0.5 text-xs text-slate-500', `MFG ${batch.mfg_date} · EXP ${batch.exp_date}`),
            );

            const status = el('div', 'col-span-6 sm:col-span-3');
            status.append(el('span', statusBadgeClasses[batch.status] ?? 'badge badge-neutral', batch.status_label));

            const balance = el('div', 'col-span-6 text-right sm:col-span-4');
            balance.append(
                el(
                    'div',
                    'font-semibold tabular-nums ' + (isSoldOut ? 'text-slate-400' : 'text-slate-900'),
                    `${formatQty(available)} ${product.unit}`,
                ),
                el(
                    'div',
                    'text-[11px] text-slate-500',
                    cartQuantityFor(batch.id) > 0 ? `In cart: ${formatQty(cartQuantityFor(batch.id))}` : 'Available',
                ),
            );

            row.append(main, status, balance);
            row.addEventListener('click', () => selectBatch(batch.id));
            batchList.append(row);
        });

        if (product.batches.length === 0) {
            batchList.append(
                el('p', 'rounded-lg border border-dashed border-slate-200 px-3 py-6 text-center text-sm text-slate-500', 'No batches with remaining balance.'),
            );
        }

        const selectedBatch = selectedBatchId ? findBatch(product.id, selectedBatchId) : null;

        if (selectedBatch && availableFor(product.id, selectedBatch.id) > 0) {
            selectedBatchHint.textContent = `Selected: ${selectedBatch.batch_no} · ${formatMoney(product.unit_price)} per ${product.unit} · available ${formatQty(availableFor(product.id, selectedBatch.id))}`;
            qtyInput.disabled = false;
            addButton.disabled = false;
            qtyInput.max = String(availableFor(product.id, selectedBatch.id));
        } else {
            selectedBatchId = null;
            selectedBatchHint.textContent = product.batches.length > 0 ? 'Choose a batch above, then enter a quantity.' : '';
            qtyInput.disabled = true;
            addButton.disabled = true;
        }
    };

    const renderCart = () => {
        cartBody.replaceChildren();

        cart.forEach((line) => {
            const product = findProduct(line.productId);
            const batch = findBatch(line.productId, line.batchId);

            if (!product || !batch) {
                return;
            }

            const row = el('tr');

            const productCell = el('td', 'whitespace-normal');
            productCell.append(
                el('div', 'font-medium text-slate-900', product.name),
                el('div', 'text-xs text-slate-500', `${product.code} · ${product.unit}`),
                el('div', 'mt-1 text-xs font-medium text-slate-700', batch.batch_no),
                el('div', 'text-xs text-slate-500', `MFG ${batch.mfg_date} · EXP ${batch.exp_date}`),
            );

            const priceCell = el('td', 'text-right tabular-nums text-slate-600', formatMoney(product.unit_price));

            const qtyCell = el('td', 'text-right font-semibold tabular-nums text-slate-900', formatQty(line.quantity));

            const amountCell = el('td', 'text-right tabular-nums font-semibold text-slate-900', formatMoney(round2(line.quantity * product.unit_price)));

            const actionCell = el('td', 'text-right');
            const removeButton = el('button', 'rounded-md px-2 py-1 text-xs font-semibold text-rose-600 hover:bg-rose-50', 'Remove');
            removeButton.type = 'button';
            removeButton.addEventListener('click', () => removeLine(line.batchId));
            actionCell.append(removeButton);

            row.append(productCell, priceCell, qtyCell, amountCell, actionCell);
            cartBody.append(row);
        });

        const totalQuantity = round2(cart.reduce((sum, line) => sum + line.quantity, 0));
        const totalAmount = round2(
            cart.reduce((sum, line) => {
                const product = findProduct(line.productId);

                return product ? sum + line.quantity * product.unit_price : sum;
            }, 0),
        );
        const lineCount = cart.length;

        cartEmpty.classList.toggle('hidden', lineCount > 0);
        cartTotal.textContent = formatQty(totalQuantity);
        cartTotalAmount.textContent = formatMoney(totalAmount);
        cartCount.textContent = `${lineCount} line${lineCount === 1 ? '' : 's'}`;
        clearButton.disabled = lineCount === 0 || submitting;
        confirmButton.disabled = lineCount === 0 || submitting;
    };

    const selectProduct = (productId) => {
        selectedProductId = productId;
        selectedBatchId = null;
        clearError();
        renderProducts();
        renderBatches();
    };

    const selectBatch = (batchId) => {
        selectedBatchId = batchId;
        clearError();
        renderBatches();
        qtyInput.focus();
        qtyInput.select();
    };

    const addToCart = () => {
        clearError();

        const product = findProduct(selectedProductId);

        if (!product || !selectedBatchId) {
            showError('Select a product and a batch first.');

            return;
        }

        const batch = findBatch(product.id, selectedBatchId);
        const rawValue = qtyInput.value.trim();
        const quantity = round2(Number(rawValue));

        if (rawValue === '' || !Number.isFinite(quantity) || quantity <= 0) {
            showError('Enter a quantity greater than zero.');

            return;
        }

        if (Math.abs(Number(rawValue) - quantity) > 1e-9) {
            showError('Quantity may have at most 2 decimal places.');

            return;
        }

        const available = availableFor(product.id, batch.id);

        if (quantity > available) {
            showError(`Only ${formatQty(available)} ${product.unit} of batch ${batch.batch_no} is available.`);

            return;
        }

        const existing = cart.find((line) => line.batchId === batch.id);

        if (existing) {
            existing.quantity = round2(existing.quantity + quantity);
        } else {
            cart.push({ productId: product.id, batchId: batch.id, quantity });
        }

        qtyInput.value = '';
        renderBatches();
        renderCart();

        if (selectedBatchId) {
            qtyInput.focus();
        }
    };

    const removeLine = (batchId) => {
        const index = cart.findIndex((line) => line.batchId === batchId);

        if (index >= 0) {
            cart.splice(index, 1);
        }

        clearError();
        renderBatches();
        renderCart();
    };

    const clearCart = () => {
        cart.length = 0;
        clearError();
        renderBatches();
        renderCart();
    };

    const confirmSale = async () => {
        if (cart.length === 0 || submitting) {
            return;
        }

        submitting = true;
        clearError();
        confirmButton.disabled = true;
        confirmButton.textContent = 'Processing…';

        try {
            const response = await fetch(config.storeUrl, {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                },
                body: JSON.stringify({
                    lines: cart.map((line) => ({
                        batch_id: line.batchId,
                        quantity: line.quantity.toFixed(2),
                    })),
                    customer_name: customerNameInput.value.trim() || null,
                    customer_phone: customerPhoneInput.value.trim() || null,
                    remarks: remarksInput.value.trim() || null,
                }),
            });

            const data = await response.json().catch(() => ({}));

            if (response.ok) {
                window.location.assign(data.redirect ?? window.location.href);

                return;
            }

            const firstError =
                (data.errors && Object.values(data.errors).flat()[0]) ||
                data.message ||
                'The sale could not be recorded. Please review the quantities and try again.';

            showError(firstError);
            submitting = false;
            confirmButton.textContent = 'Confirm Sale';
            renderBatches();
            renderCart();
        } catch {
            showError('Network error. Check your connection and try again.');
            submitting = false;
            confirmButton.textContent = 'Confirm Sale';
            renderCart();
        }
    };

    productSearch.addEventListener('input', renderProducts);
    addButton.addEventListener('click', addToCart);
    qtyInput.addEventListener('keydown', (event) => {
        if (event.key === 'Enter') {
            event.preventDefault();
            addToCart();
        }
    });
    clearButton.addEventListener('click', clearCart);
    confirmButton.addEventListener('click', confirmSale);

    renderProducts();
    renderBatches();
    renderCart();
}
