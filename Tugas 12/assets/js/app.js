document.querySelector('.menu-toggle')?.addEventListener('click', () => {
    document.querySelector('.sidebar')?.classList.toggle('open');
});

document.querySelectorAll('[data-edit]').forEach((button) => {
    button.addEventListener('click', () => {
        const data = JSON.parse(button.dataset.edit || '{}');
        Object.entries(data).forEach(([key, value]) => {
            const field = document.querySelector(`[name="${key}"], #${key}`);
            if (field && field.type !== 'file') {
                field.value = value ?? '';
            }
        });
        window.scrollTo({ top: 0, behavior: 'smooth' });
    });
});

const photoInput = document.querySelector('input[name="photo"]');
photoInput?.addEventListener('change', () => {
    const file = photoInput.files?.[0];
    if (!file) return;
    if (!['image/jpeg', 'image/png'].includes(file.type) || file.size > 2 * 1024 * 1024) {
        alert('Foto harus JPG/PNG maksimal 2MB.');
        photoInput.value = '';
    }
});
