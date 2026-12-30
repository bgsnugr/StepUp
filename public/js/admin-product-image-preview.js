document.querySelectorAll('[data-image-preview-input]').forEach((input) => {
    const preview = document.querySelector(input.dataset.imagePreviewTarget);

    if (!preview) {
        return;
    }

    let previewUrl = null;

    input.addEventListener('change', () => {
        if (previewUrl) {
            URL.revokeObjectURL(previewUrl);
            previewUrl = null;
        }

        const file = input.files && input.files[0];

        if (!file) {
            preview.classList.add('d-none');
            preview.removeAttribute('src');
            return;
        }

        previewUrl = URL.createObjectURL(file);
        preview.src = previewUrl;
        preview.classList.remove('d-none');
    });
});
