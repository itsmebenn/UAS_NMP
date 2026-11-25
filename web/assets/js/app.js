document.addEventListener('DOMContentLoaded', () => {
    // 1. Mobile navbar toggle
    const navToggle = document.getElementById('navToggle');
    const navLinks = document.getElementById('navLinks');
    if (navToggle && navLinks) {
        navToggle.addEventListener('click', () => {
            navLinks.classList.toggle('open');
        });
    }

    // 2. Interactive Star Picker pada form ulasan
    document.querySelectorAll('.star-picker').forEach((picker) => {
        const radios = picker.querySelectorAll('input[type="radio"]');
        const stars = picker.querySelectorAll('.star-opt span');
        const label = picker.querySelector('.star-picker-label');

        const paint = (val) => {
            stars.forEach((star) => {
                const v = parseInt(star.dataset.value, 10);
                star.classList.toggle('active', v <= val);
            });
            if (label) {
                label.textContent = `${val}/5`;
            }
        };

        const getChecked = () => {
            const checked = picker.querySelector('input[type="radio"]:checked');
            return checked ? parseInt(checked.value, 10) : parseInt(picker.dataset.initial || '5', 10);
        };

        paint(getChecked());

        stars.forEach((star) => {
            star.addEventListener('mouseenter', () => paint(parseInt(star.dataset.value, 10)));
            star.addEventListener('click', () => {
                const v = parseInt(star.dataset.value, 10);
                radios.forEach((r) => { r.checked = parseInt(r.value, 10) === v; });
                paint(v);
            });
        });

        picker.addEventListener('mouseleave', () => paint(getChecked()));
    });

    // 3. Dynamic Metadata Fields pada halaman manage_media.php
    const typeSelect = document.getElementById('m-type');
    const metaGroups = document.querySelectorAll('.meta-type-group');
    if (typeSelect && metaGroups.length > 0) {
        const updateMetaVisibility = () => {
            const selected = typeSelect.value;
            metaGroups.forEach((group) => {
                group.classList.toggle('active', group.dataset.type === selected);
            });
        };
        typeSelect.addEventListener('change', updateMetaVisibility);
        updateMetaVisibility();
    }
});

// 4. Quick Demo Login helper di halaman login.php
function fillDemoLogin(username) {
    const idInput = document.getElementById('l-id');
    const passInput = document.getElementById('l-pass');
    if (idInput && passInput) {
        idInput.value = username;
        passInput.value = 'password';
        idInput.focus();
    }
}
