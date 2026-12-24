// Floating phone button and contact popup
(function () {
    const phoneLogo = document.getElementById('phoneLogo');
    const contactModal = document.getElementById('contactModal');
    const closeModal = document.getElementById('closeModal');
    const modalCopyButton = document.getElementById('modalCopyButton');
    const modalTooltip = document.getElementById('modalTooltip');

    if (phoneLogo && contactModal && closeModal) {
        // Open modal
        phoneLogo.addEventListener('click', function () {
            contactModal.style.display = 'flex';
        });

        // Close modal
        closeModal.addEventListener('click', function () {
            contactModal.style.display = 'none';
        });

        // Close modal when clicking outside
        window.addEventListener('click', function (e) {
            if (e.target === contactModal) {
                contactModal.style.display = 'none';
            }
        });

        // Copy phone number
        if (modalCopyButton && modalTooltip) {
            modalCopyButton.addEventListener('click', function () {
                const phoneNumber = document.getElementById('phoneNumber').textContent;
                navigator.clipboard.writeText(phoneNumber);

                modalTooltip.style.opacity = '1';
                setTimeout(function () {
                    modalTooltip.style.opacity = '0';
                }, 2000);
            });
        }
    }
})();
