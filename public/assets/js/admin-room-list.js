document.addEventListener('DOMContentLoaded', () => {
    const modal = document.getElementById('room-delete-modal');
    const form = document.getElementById('room-delete-form');
    const name = document.getElementById('room-delete-name');

    if (!modal || !form || !name) {
        return;
    }

    const closeModal = () => {
        modal.classList.remove('is-open');
        modal.setAttribute('aria-hidden', 'true');
    };

    document.querySelectorAll('.room-delete-trigger').forEach((trigger) => {
        trigger.addEventListener('click', () => {
            form.action = trigger.dataset.action || '';
            name.textContent = trigger.dataset.roomName || '-';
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
