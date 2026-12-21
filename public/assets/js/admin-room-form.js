document.addEventListener('DOMContentLoaded', () => {
    const input = document.getElementById('foto');
    const preview = document.getElementById('room-photo-preview');
    const placeholder = document.getElementById('room-photo-placeholder');
    const title = document.getElementById('room-photo-title');
    const feedback = document.getElementById('room-photo-feedback');

    if (!input || !preview || !title || !feedback) {
        return;
    }

    input.addEventListener('change', () => {
        const file = input.files?.[0];
        if (!file) {
            return;
        }

        if (!['image/jpeg', 'image/png'].includes(file.type)) {
            input.value = '';
            feedback.textContent = 'Format tidak valid. Pilih gambar JPG atau PNG.';
            return;
        }

        const reader = new FileReader();
        reader.addEventListener('load', () => {
            preview.src = reader.result;
            preview.classList.remove('is-hidden');
            placeholder?.classList.add('is-hidden');
            title.textContent = 'Preview gambar baru';
            feedback.textContent = `${file.name} siap diunggah saat disimpan.`;
        });
        reader.readAsDataURL(file);
    });
});
