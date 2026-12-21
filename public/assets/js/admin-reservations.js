document.addEventListener('DOMContentLoaded', () => {
    const openModal = (modal, trigger) => {
        modal.classList.add('is-open');
        modal.setAttribute('aria-hidden', 'false');
        const id = trigger.dataset.id;

        if (modal.id === 'settle-modal') {
            document.getElementById('settle-form').action = trigger.dataset.action;
            document.getElementById('settle-code').textContent = trigger.dataset.code;
            document.getElementById('settle-customer').textContent = `${trigger.dataset.customer} · ${trigger.dataset.room}`;
            document.getElementById('settle-total').textContent = trigger.dataset.total;
            document.getElementById('settle-dp').textContent = trigger.dataset.dp;
            document.getElementById('settle-remaining').textContent = trigger.dataset.remaining;
        } else {
            document.getElementById('delete-reservation-form').action = trigger.dataset.action;
            document.getElementById('delete-code').textContent = trigger.dataset.code;
            document.getElementById('delete-customer').textContent = trigger.dataset.customer;
            document.getElementById('delete-room').textContent = trigger.dataset.room;
        }
    };

    document.querySelectorAll('[data-modal]').forEach((trigger) => {
        trigger.addEventListener('click', () => {
            const modal = document.getElementById(trigger.dataset.modal);
            if (modal) openModal(modal, trigger);
        });
    });

    document.querySelectorAll('.admin-modal').forEach((modal) => {
        modal.addEventListener('click', (event) => {
            if (event.target === modal || event.target.closest('.modal-close')) {
                modal.classList.remove('is-open');
                modal.setAttribute('aria-hidden', 'true');
            }
        });
    });
});
