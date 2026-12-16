// Select the whole number when a numeric input gets focus, so typed digits replace the old value.
document.addEventListener('focusin', (event) => {
    const target = event.target;

    if (target instanceof HTMLInputElement && target.type === 'number') {
        target.select();
    }
});

// Prevent accidental value changes from scrolling over a focused number input.
document.addEventListener(
    'wheel',
    (event) => {
        const target = event.target;

        if (
            target instanceof HTMLInputElement &&
            target.type === 'number' &&
            document.activeElement === target
        ) {
            target.blur();
        }
    },
    { passive: true },
);

// Pressing Enter inside a filter form submits it, just like clicking Apply Filters.
document.querySelectorAll('form.js-enter-submit').forEach((form) => {
    form.addEventListener('keydown', (event) => {
        if (event.key !== 'Enter' || event.isComposing) {
            return;
        }

        const target = event.target;

        if (
            !(target instanceof HTMLElement) ||
            !target.matches('input:not([type="hidden"]):not([type="submit"]):not([type="button"])')
        ) {
            return;
        }

        event.preventDefault();

        if (typeof form.requestSubmit === 'function') {
            form.requestSubmit();
        } else {
            form.submit();
        }
    });
});
