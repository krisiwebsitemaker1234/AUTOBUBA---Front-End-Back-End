document.addEventListener('DOMContentLoaded', function() {
    // Handle avatar upload
    const avatarContainer = document.querySelector('.avatar-container');
    const avatarOverlay = document.querySelector('.avatar-overlay');
    const avatarUpload = document.getElementById('avatar-upload');
    const removeAvatarBtn = document.getElementById('remove-avatar-btn');
    const removeAvatarInput = document.getElementById('remove_avatar');

    if (avatarContainer && avatarOverlay && avatarUpload) {
        avatarOverlay.addEventListener('click', function() {
            avatarUpload.click();
        });

        avatarUpload.addEventListener('change', function() {
            if (this.files && this.files[0]) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    let img = avatarContainer.querySelector('img');
                    if (!img) {
                        img = document.createElement('img');
                        avatarContainer.innerHTML = '';
                        avatarContainer.appendChild(img);
                        avatarContainer.appendChild(avatarOverlay);
                    }
                    img.src = e.target.result;

                    // Reset remove avatar flag if user uploads new avatar
                    removeAvatarInput.value = '0';
                }
                reader.readAsDataURL(this.files[0]);

                // Automatically submit the form when file is selected
                const form = avatarUpload.closest('form');
                form.submit();
            }
        });
    }

    // Remove avatar
    if (removeAvatarBtn) {
        removeAvatarBtn.addEventListener('click', function() {
            const avatarContainer = document.querySelector('.avatar-container');
            const img = avatarContainer.querySelector('img');
            if (img) {
                img.remove();
                const firstInitial = document.getElementById('full_name').value.charAt(0) || 'U';
                avatarContainer.innerHTML = firstInitial;
                avatarContainer.appendChild(document.querySelector('.avatar-overlay'));

                // Set the flag to remove avatar in the database
                removeAvatarInput.value = '1';

                // Submit the form
                const form = removeAvatarBtn.closest('form');
                form.submit();
            }
        });
    }

    // Preview avatar from URL (for admin users)
    window.previewAvatar = function(url) {
        const previewImg = document.getElementById('avatar-preview-img');
        if (previewImg) {
            if (url) {
                previewImg.src = url;
            } else {
                previewImg.src = 'img/user-icon.png';
            }
        }
    };

    // Select predefined avatar
    window.selectAvatar = function(src) {
        const avatarUrlInput = document.getElementById('avatar_url');
        const previewImg = document.getElementById('avatar-preview-img');

        if (avatarUrlInput && previewImg) {
            avatarUrlInput.value = src;
            previewImg.src = src;

            // Update selected state
            document.querySelectorAll('.avatar-option').forEach(option => {
                option.classList.remove('selected');
                if (option.src === src) {
                    option.classList.add('selected');
                }
            });
        }
    };
});
