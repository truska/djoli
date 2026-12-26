document.addEventListener('DOMContentLoaded', function () {
    const type = document.querySelector('select[name="announcement_type"]');
    if (!type) return;
    function updateFields() {
        const isSuper = type.value === 'super';
        ['heading', 'shortheading', 'image', 'iconopencolor', 'iconcolsecolor'].forEach(function (name) {
            const field = document.querySelector('[name="' + name + '"]');
            if (field && field.closest('.form-group')) field.closest('.form-group').hidden = isSuper;
        });
    }
    type.addEventListener('change', updateFields);
    updateFields();
});
