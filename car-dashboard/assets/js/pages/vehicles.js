document.addEventListener('DOMContentLoaded', function() {
    // Edit vehicle modal handler
    document.querySelectorAll('.edit-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            const modal = document.querySelector('#editVehicleModal');

            // Populate all edit form fields
            modal.querySelector('#edit_vehicle_id').value = this.dataset.id;
            modal.querySelector('[name="make"]').value = this.dataset.make;
            modal.querySelector('[name="model"]').value = this.dataset.model;
            modal.querySelector('[name="year"]').value = this.dataset.year;
            modal.querySelector('[name="price"]').value = this.dataset.price;
            modal.querySelector('[name="mileage"]').value = this.dataset.mileage;
            modal.querySelector('[name="color"]').value = this.dataset.color;
            modal.querySelector('[name="vin"]').value = this.dataset.vin;
            modal.querySelector('[name="fuel_type"]').value = this.dataset.fuel_type;
            modal.querySelector('[name="body_style"]').value = this.dataset.body_style;
            modal.querySelector('[name="description"]').value = this.dataset.description;

            // Handle image preview
            const imgPreview = modal.querySelector('#currentImagePreview');
            if(this.dataset.image && this.dataset.image !== 'img/cars/default.jpg') {
                imgPreview.src = '../' + this.dataset.image;
                imgPreview.style.display = 'block';
            } else {
                imgPreview.style.display = 'none';
            }
        });
    });

    // Add vehicle form reset handler
    document.getElementById('addVehicleModal').addEventListener('show.bs.modal', function () {
        this.querySelector('form').reset();
    });

    // Prevent form submission if invalid (for both forms)
    document.querySelectorAll('form').forEach(form => {
        form.addEventListener('submit', function(e) {
            if (!this.checkValidity()) {
                e.preventDefault();
                e.stopPropagation();
            }
            this.classList.add('was-validated');
        }, false);
    });

    // Search functionality
    const searchInput = document.getElementById('searchInput');
    if (searchInput) {
        searchInput.addEventListener('keyup', function() {
            const searchTerm = this.value.toLowerCase();
            const tableRows = document.querySelectorAll('tbody tr');

            tableRows.forEach(row => {
                const text = row.textContent.toLowerCase();
                if (text.includes(searchTerm)) {
                    row.style.display = '';
                } else {
                    row.style.display = 'none';
                }
            });
        });
    }
});
