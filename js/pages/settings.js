// Password strength checker
document.getElementById('new_password').addEventListener('input', function() {
    const password = this.value;
    const strengthFill = document.getElementById('strengthFill');
    const strengthText = document.getElementById('strengthText');

    let strength = 0;
    let text = '';

    if (password.length >= 6) strength++;
    if (password.match(/[a-z]/)) strength++;
    if (password.match(/[A-Z]/)) strength++;
    if (password.match(/[0-9]/)) strength++;
    if (password.match(/[^a-zA-Z0-9]/)) strength++;

    strengthFill.className = 'strength-fill';

    switch(strength) {
        case 0:
        case 1:
            strengthFill.classList.add('strength-weak');
            text = 'Weak';
            break;
        case 2:
            strengthFill.classList.add('strength-fair');
            text = 'Fair';
            break;
        case 3:
        case 4:
            strengthFill.classList.add('strength-good');
            text = 'Good';
            break;
        case 5:
            strengthFill.classList.add('strength-strong');
            text = 'Strong';
            break;
    }

    strengthText.textContent = text;
});

// Password confirmation
document.getElementById('confirm_password').addEventListener('input', function() {
    const password = document.getElementById('new_password').value;
    const confirm = this.value;

    if (confirm && password !== confirm) {
        this.style.borderColor = '#dc3545';
    } else if (confirm) {
        this.style.borderColor = '#28a745';
    }
});

// File input preview
document.getElementById('profile_image').addEventListener('change', function() {
    const file = this.files[0];
    if (file) {
        const reader = new FileReader();
        reader.onload = function(e) {
            const avatar = document.querySelector('.current-avatar, .avatar-placeholder');
            if (avatar.tagName === 'IMG') {
                avatar.src = e.target.result;
            } else {
                const img = document.createElement('img');
                img.src = e.target.result;
                img.className = 'current-avatar';
                avatar.parentNode.replaceChild(img, avatar);
            }
        };
        reader.readAsDataURL(file);
    }
});
