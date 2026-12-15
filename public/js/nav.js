document.addEventListener('DOMContentLoaded', function () {
    // 1. Mobile navigation drawer toggle
    const toggle = document.querySelector('[data-nav-toggle]');
    const collapse = document.querySelector('[data-nav-collapse]');
    if (toggle && collapse) {
        toggle.addEventListener('click', function () {
            const expanded = toggle.getAttribute('aria-expanded') === 'true';
            toggle.setAttribute('aria-expanded', expanded ? 'false' : 'true');
            collapse.classList.toggle('is-open', !expanded);
        });
    }

    // 2. Live subtotal preview on order creation page
    const orderForm = document.querySelector('[data-order-create-form]');
    if (orderForm) {
        const qtyInputs = orderForm.querySelectorAll('input[data-unit-price]');
        const countEl = document.querySelector('[data-order-count]');
        const totalEl = document.querySelector('[data-order-total]');

        const updateSummary = function () {
            let totalBooks = 0;
            let totalAmount = 0;
            qtyInputs.forEach(function (input) {
                const qty = Math.max(0, parseInt(input.value || '0', 10) || 0);
                const price = parseFloat(input.dataset.unitPrice || '0') || 0;
                if (qty > 0) {
                    totalBooks += qty;
                    totalAmount += qty * price;
                }
            });
            if (countEl) countEl.textContent = String(totalBooks);
            if (totalEl) {
                totalEl.textContent = String(Math.round(totalAmount)).replace(/\B(?=(\d{3})+(?!\d))/g, ' ') + ' Ar';
            }
        };

        qtyInputs.forEach(function (input) {
            input.addEventListener('input', updateSummary);
            input.addEventListener('change', updateSummary);
        });
        updateSummary();
    }
});
