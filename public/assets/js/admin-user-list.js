document.addEventListener('DOMContentLoaded', () => {
    const modal = document.getElementById('user-delete-modal');
    const form = document.getElementById('user-delete-form');
    const name = document.getElementById('user-delete-name');
    const email = document.getElementById('user-delete-email');

    if (!modal || !form || !name || !email) {
        return;
    }

    const closeModal = () => {
        modal.classList.remove('is-open');
        modal.setAttribute('aria-hidden', 'true');
    };

    document.querySelectorAll('.user-delete-trigger').forEach((trigger) => {
        trigger.addEventListener('click', () => {
            form.action = trigger.dataset.action || '';
            name.textContent = trigger.dataset.userName || '-';
            email.textContent = trigger.dataset.userEmail || '-';
            modal.classList.add('is-open');
            modal.setAttribute('aria-hidden', 'false');
        });
    });

    modal.addEventListener('click', (event) => {
        if (event.target === modal || event.target.closest('.modal-close')) {
            closeModal();
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && modal.classList.contains('is-open')) {
            closeModal();
        }
    });
});
