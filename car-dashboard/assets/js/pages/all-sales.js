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
            
            // Show success message and reload
            const alertDiv = document.createElement('div');
            alertDiv.className = 'alert alert-success alert-dismissible fade show';
            alertDiv.innerHTML = `
                Sale updated successfully! Refreshing page...
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            `;
            document.querySelector('.content').insertBefore(alertDiv, document.querySelector('.card'));
            
            // Reload page after short delay
            setTimeout(() => {
                window.location.reload();
            }, 1500);
            
        } catch (error) {
            console.error('Error:', error);
            alert(`Operation failed: ${error.message}`);
        } finally {
            submitBtn.disabled = false;
            submitBtn.innerHTML = originalText;
        }
    });
    
    // Table search functionality
    document.getElementById('tableSearch').addEventListener('keyup', function() {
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
    
    // Export table to CSV
    function exportTableToCSV(filename) {
        const table = document.querySelector('table');
        const rows = table.querySelectorAll('tr');
        
        // CSV content
        let csv = [];
        
        // Get headers
        const headers = [];
        table.querySelectorAll('thead th').forEach(th => {
            headers.push(th.textContent.trim());
        });
        csv.push(headers.join(','));
        
        // Get data rows
        table.querySelectorAll('tbody tr').forEach(row => {
            const data = [];
            row.querySelectorAll('td').forEach((cell, index) => {
                // Skip the actions column
                if (index < headers.length - 1) {
                    data.push('"' + cell.textContent.trim().replace(/"/g, '""') + '"');
                }
            });
            csv.push(data.join(','));
        });
        
        // Download CSV file
        const csvContent = csv.join('\n');
        const blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' });
        
        // Create download link
        const link = document.createElement('a');
        const url = URL.createObjectURL(blob);
        link.setAttribute('href', url);
        link.setAttribute('download', filename);
        link.style.visibility = 'hidden';
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
    }
    
    console.log('Custom modal system loaded successfully');

    // Enhanced delete confirmation
    function confirmDelete(event) {
        event.preventDefault();
        
        const form = event.target;
        const saleRow = form.closest('tr');
        const customerName = saleRow.cells[1].textContent.trim();
        const vehicleName = saleRow.cells[2].textContent.trim();
        
        const confirmMessage = `Are you sure you want to delete this sale?\\n\\nCustomer: ${customerName}\\nVehicle: ${vehicleName}\\n\\nThis action cannot be undone and will mark the vehicle as available again.`;
        
        if (confirm(confirmMessage)) {
            // Show loading state
            const deleteBtn = form.querySelector('button[name="delete_sale"]');
            const originalContent = deleteBtn.innerHTML;
            deleteBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
            deleteBtn.disabled = true;
            
            // Submit the form
            form.submit();
        }
        
        return false;
    }
