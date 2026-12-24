    // Custom Modal System - No Bootstrap Dependencies
    
    function openModal(modalId) {
        console.log('Opening modal:', modalId);
        const modal = document.getElementById(modalId);
        if (modal) {
            document.body.classList.add('modal-open');
            modal.classList.add('show');
            
            // Focus first input
            setTimeout(() => {
                const firstInput = modal.querySelector('input, select, textarea');
                if (firstInput) firstInput.focus();
            }, 100);
        }
    }
    
    function closeModal(modalId) {
        console.log('Closing modal:', modalId);
        const modal = document.getElementById(modalId);
        if (modal) {
            modal.classList.remove('show');
            document.body.classList.remove('modal-open');
        }
    }
    
    function openEditModal(saleData) {
        console.log('Opening edit modal with data:', saleData);
        
        // Populate form fields
        document.getElementById('edit_sale_id').value = saleData.id;
        document.getElementById('edit_customer_id').value = saleData.customer_id;
        document.getElementById('edit_vehicle_id').value = saleData.vehicle_id;
        document.getElementById('edit_sale_date').value = saleData.sale_date;
        document.getElementById('edit_sale_price').value = parseFloat(saleData.sale_price).toFixed(2);
        document.getElementById('edit_city').value = saleData.city || '';
        document.getElementById('edit_state').value = saleData.state || '';
        document.getElementById('edit_zip').value = saleData.zip || '';
        document.getElementById('edit_payment_method').value = saleData.payment_method;

        // Handle vehicle dropdown
        const vehicleSelect = document.getElementById('edit_vehicle_id');
        Array.from(vehicleSelect.options).forEach(option => {
            if (option.value == saleData.vehicle_id) {
                option.selected = true;
                option.disabled = false;
            } else if (option.dataset.sold === 'true') {
                option.disabled = true;
            } else {
                option.disabled = false;
            }
        });
        
        openModal('editSaleModal');
    }
    
    // Close modal when clicking outside
    document.addEventListener('click', function(e) {
        if (e.target.classList.contains('custom-modal')) {
            const modalId = e.target.id;
            closeModal(modalId);
        }
    });
    
    // Close modal with Escape key
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            const openModal = document.querySelector('.custom-modal.show');
            if (openModal) {
                closeModal(openModal.id);
            }
        }
    });
    
    // Handle edit form submission
    document.getElementById('editSaleForm').addEventListener('submit', async function(e) {
        e.preventDefault();
        
        const submitBtn = document.getElementById('editSubmitBtn');
        const originalText = submitBtn.innerHTML;
        
        try {
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Updating...';
            
            const formData = new FormData(this);
            
            const response = await fetch(window.location.href, {
                method: 'POST',
                body: formData,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                }
            });

            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }
            
            const data = await response.json();
            
            if (!data.success) {
                throw new Error(data.error || 'Unknown error occurred');
            }
            
            // Close modal
            closeModal('editSaleModal');
            
            // Show success message
            const alertDiv = document.createElement('div');
            alertDiv.className = 'alert alert-success alert-dismissible fade show';
            alertDiv.innerHTML = `
                Sale updated successfully!
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            `;
            document.querySelector('.content').insertBefore(alertDiv, document.querySelector('.card'));
            
            // Update table row
            const row = document.querySelector(`tr[data-id="${data.sale.id}"]`);
            if (row) {
                row.cells[0].textContent = new Date(data.sale.sale_date).toLocaleDateString('en-US', { 
                    month: 'short', day: 'numeric', year: 'numeric' 
                });
                row.cells[1].textContent = data.sale.customer_name;
                row.cells[2].textContent = data.vehicle;
                row.cells[3].textContent = data.sale.city || 'N/A';
                row.cells[4].textContent = data.sale.state || 'N/A';
                row.cells[5].textContent = data.sale.zip || 'N/A';
                row.cells[6].textContent = `$${parseFloat(data.sale.sale_price).toLocaleString('en-US', {minimumFractionDigits: 2})}`;
                row.cells[7].textContent = data.sale.payment_method.charAt(0).toUpperCase() + 
                                        data.sale.payment_method.slice(1);
            }
            
            // Auto-dismiss alert after 3 seconds
            setTimeout(() => {
                if (alertDiv.parentNode) {
                    alertDiv.remove();
                }
            }, 3000);
            
        } catch (error) {
            console.error('Error:', error);
            alert(`Operation failed: ${error.message}`);
        } finally {
            submitBtn.disabled = false;
            submitBtn.innerHTML = originalText;
        }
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
    
    console.log('Custom modal system loaded successfully');
