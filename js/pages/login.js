function switchTab(tab) {
    // Remove active class from all tabs and forms
    document.querySelectorAll('.tab-btn').forEach(btn => btn.classList.remove('active'));
    document.querySelectorAll('.form-tab').forEach(form => form.classList.remove('active'));

    // Add active class to clicked tab and corresponding form
    if (tab === 'login') {
        document.querySelectorAll('.tab-btn')[0].classList.add('active');
    } else {
        document.querySelectorAll('.tab-btn')[1].classList.add('active');
    }
    document.getElementById(tab + '-form').classList.add('active');
}

function togglePassword(inputId) {
    const input = document.getElementById(inputId);
    const icon = event.currentTarget.querySelector('i');

    if (input.type === 'password') {
        input.type = 'text';
        icon.classList.remove('fa-eye');
        icon.classList.add('fa-eye-slash');
    } else {
        input.type = 'password';
        icon.classList.remove('fa-eye-slash');
        icon.classList.add('fa-eye');
    }
}

// Enhanced form validation
document.addEventListener('DOMContentLoaded', function() {
    const registerForm = document.getElementById('registerForm');
    const password = document.getElementById('reg_password');
    const confirmPassword = document.getElementById('reg_confirm_password');
    const email = document.getElementById('reg_email');

    // Gmail validation
    email.addEventListener('input', function() {
        if (this.value && !this.value.endsWith('@gmail.com')) {
            this.setCustomValidity('Please enter a Gmail address (@gmail.com)');
            this.style.borderColor = '#dc3545';
        } else {
            this.setCustomValidity('');
            this.style.borderColor = '#28a745';
        }
    });

    // Password strength validation
    password.addEventListener('input', function() {
        const value = this.value;
        const hasUpper = /[A-Z]/.test(value);
        const hasNumber = /[0-9]/.test(value);
        const hasLength = value.length >= 8;

        if (hasUpper && hasNumber && hasLength) {
            this.style.borderColor = '#28a745';
        } else {
            this.style.borderColor = '#dc3545';
        }
    });

    // Password confirmation
    confirmPassword.addEventListener('input', function() {
        if (this.value !== password.value) {
            this.setCustomValidity('Passwords do not match');
            this.style.borderColor = '#dc3545';
        } else {
            this.setCustomValidity('');
            this.style.borderColor = '#28a745';
        }
    });

    // Form submission validation
    if (registerForm) {
        registerForm.addEventListener('submit', function(e) {
            if (password.value !== confirmPassword.value) {
                e.preventDefault();
                alert('Passwords do not match!');
                confirmPassword.focus();
                return false;
            }

            if (!email.value.endsWith('@gmail.com')) {
                e.preventDefault();
                alert('Please enter a valid Gmail address!');
                email.focus();
                return false;
            }
        });
    }
});
