document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-password-toggle]').forEach((toggle) => {
        const input = toggle.closest('.input-group')?.querySelector('input[name="password"]');
        if (!input) return;

        const icon = toggle.querySelector('i');
        toggle.addEventListener('click', () => {
            const showPassword = input.type === 'password';
            input.type = showPassword ? 'text' : 'password';
            toggle.setAttribute('aria-pressed', String(showPassword));
            toggle.setAttribute('aria-label', showPassword ? 'Sembunyikan password' : 'Tampilkan password');
            toggle.setAttribute('title', showPassword ? 'Sembunyikan password' : 'Tampilkan password');
            if (icon) icon.className = showPassword ? 'bi bi-eye-slash' : 'bi bi-eye';
        });
    });

    document.querySelectorAll('form[data-client-validation]').forEach((form) => {
        form.noValidate = true;
        form.addEventListener('submit', (event) => {
            form.classList.add('was-validated');
            if (!form.checkValidity()) event.preventDefault();
        });
    });

    document.querySelectorAll('[data-file-validation]').forEach((input) => {
        input.addEventListener('change', () => {
            const file = input.files[0];
            if (!file) {
                input.setCustomValidity('');
                return;
            }

            const extension = file.name.split('.').pop().toLowerCase();
            const allowedTypes = ['pdf', 'jpg', 'jpeg', 'png'];
            const tooLarge = file.size > 2 * 1024 * 1024;
            const invalidType = !allowedTypes.includes(extension);

            input.setCustomValidity(
                tooLarge
                    ? 'Ukuran lampiran maksimal 2 MB.'
                    : invalidType
                        ? 'Lampiran harus berupa PDF, JPG, atau PNG.'
                        : '',
            );
        });
    });

    document.querySelectorAll('[data-user-form]').forEach((form) => {
        const role = form.querySelector('[name="peran"]');
        const device = form.querySelector('[data-device-select]');
        const requiredMarker = form.querySelector('.perangkat-required-marker');
        const updateDeviceRequirement = () => {
            device.required = role.value === 'operator';
            if (requiredMarker) requiredMarker.hidden = !device.required;
        };

        role.addEventListener('change', updateDeviceRequirement);
        updateDeviceRequirement();
    });
});
