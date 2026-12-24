document.addEventListener('DOMContentLoaded', function() {
    // Edit modal functionality
    document.querySelectorAll('.edit-btn').forEach(button => {
        button.addEventListener('click', () => {
            document.getElementById('editCustomerId').value = button.dataset.id;
            document.getElementById('editName').value = button.dataset.name;
            document.getElementById('editEmail').value = button.dataset.email;
            document.getElementById('editPhone').value = button.dataset.phone;
            document.getElementById('editAddress').value = button.dataset.address;
        });
    });

    // Auto-dismiss alerts after 5 seconds
    const alerts = document.querySelectorAll('.alert');
    alerts.forEach(alert => {
        setTimeout(() => {
            const bsAlert = new bootstrap.Alert(alert);
            bsAlert.close();
        }, 5000);
    });
});
