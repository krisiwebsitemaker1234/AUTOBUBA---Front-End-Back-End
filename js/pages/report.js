document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('reportForm');
    const submitBtn = document.getElementById('submitBtn');

    // Form validation
    function validateForm() {
        let isValid = true;

        // Name validation
        const name = document.getElementById('name');
        const nameGroup = name.closest('.form-group');
        if (name.value.trim().length < 2) {
            nameGroup.classList.add('error');
            isValid = false;
        } else {
            nameGroup.classList.remove('error');
        }

        // Email validation
        const email = document.getElementById('email');
        const emailGroup = email.closest('.form-group');
        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        if (!emailRegex.test(email.value.trim())) {
            emailGroup.classList.add('error');
            isValid = false;
        } else {
            emailGroup.classList.remove('error');
        }

        // Category validation
        const category = document.getElementById('category');
        const categoryGroup = category.closest('.form-group');
        if (!category.value) {
            categoryGroup.classList.add('error');
            isValid = false;
        } else {
            categoryGroup.classList.remove('error');
        }

        // Description validation
        const description = document.getElementById('description');
        const descriptionGroup = description.closest('.form-group');
        if (description.value.trim().length < 10) {
            descriptionGroup.classList.add('error');
            isValid = false;
        } else {
            descriptionGroup.classList.remove('error');
        }

        return isValid;
    }

    // Real-time validation
    document.getElementById('name').addEventListener('blur', validateForm);
    document.getElementById('email').addEventListener('blur', validateForm);
    document.getElementById('category').addEventListener('change', validateForm);
    document.getElementById('description').addEventListener('blur', validateForm);

    // Form submission
    if (form) {
        form.addEventListener('submit', function(e) {
            if (!validateForm()) {
                e.preventDefault();
                return;
            }

            // Add loading state to submit button
            submitBtn.innerHTML = '<div class="spinner"></div> <span>Submitting...</span>';
            submitBtn.disabled = true;
        });
    }

    // Auto-hide success/error messages
    const successMessage = document.querySelector('.success-message');
    const errorMessage = document.querySelector('.error-message');

    if (successMessage) {
        setTimeout(() => {
            successMessage.style.opacity = '0';
            setTimeout(() => {
                successMessage.style.display = 'none';
            }, 500);
        }, 5000);
    }

    if (errorMessage) {
        setTimeout(() => {
            errorMessage.style.opacity = '0';
            setTimeout(() => {
                errorMessage.style.display = 'none';
            }, 500);
        }, 8000);
    }
});
