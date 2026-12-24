    // Custom Modal System
    function openModal(modalId) {
        const modal = document.getElementById(modalId);
        if (modal) {
            document.body.classList.add('modal-open');
            modal.classList.add('show');
            
            setTimeout(() => {
                const firstInput = modal.querySelector('input, select, textarea');
                if (firstInput) firstInput.focus();
            }, 100);
        }
    }
    
    function closeModal(modalId) {
        const modal = document.getElementById(modalId);
        if (modal) {
            modal.classList.remove('show');
            document.body.classList.remove('modal-open');
            
            // Reset form and preview
            const form = modal.querySelector('form');
            if (form) form.reset();
            
            const preview = modal.querySelector('.image-preview');
            if (preview) preview.style.display = 'none';
        }
    }
    
    function openEditModal(testimonialData) {
        // Populate form fields
        document.getElementById('edit_testimonial_id').value = testimonialData.id;
        document.getElementById('edit_name').value = testimonialData.name;
        document.getElementById('edit_position').value = testimonialData.position || '';
        document.getElementById('edit_company').value = testimonialData.company || '';
        document.getElementById('edit_rating').value = testimonialData.rating;
        document.getElementById('edit_message').value = testimonialData.message;
        document.getElementById('edit_is_active').checked = testimonialData.is_active == 1;
        
        // Show current image
        const currentImage = document.getElementById('current_image');
        currentImage.src = testimonialData.image_path;
        currentImage.onerror = function() { this.src = 'img/testimonial/default.png'; };
        
        // Hide new image preview
        document.getElementById('edit_image_preview').style.display = 'none';
        
        openModal('editTestimonialModal');
    }
    
    // Image preview function
    function previewImage(input, previewId) {
        const preview = document.getElementById(previewId);
        
        if (input.files && input.files[0]) {
            const reader = new FileReader();
            
            reader.onload = function(e) {
                preview.src = e.target.result;
                preview.style.display = 'block';
            };
            
            reader.readAsDataURL(input.files[0]);
        }
    }
    
    // Close modal when clicking outside
    document.addEventListener('click', function(e) {
        if (e.target.classList.contains('custom-modal')) {
            closeModal(e.target.id);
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
    document.getElementById('editTestimonialForm').addEventListener('submit', async function(e) {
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
            
            closeModal('editTestimonialModal');
            
            // Show success message and reload
            const alertDiv = document.createElement('div');
            alertDiv.className = 'alert alert-success alert-dismissible fade show';
            alertDiv.innerHTML = `
                Testimonial updated successfully! Refreshing page...
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            `;
            document.querySelector('.content').insertBefore(alertDiv, document.querySelector('.card'));
            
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
    
    // Enhanced delete confirmation
    function confirmDelete(event) {
        event.preventDefault();
        
        const form = event.target;
        const testimonialRow = form.closest('tr');
        const name = testimonialRow.cells[1].textContent.trim();
        const company = testimonialRow.cells[3].textContent.trim();
        
        const confirmMessage = `Are you sure you want to delete this testimonial?\\n\\nName: ${name}\\nCompany: ${company}\\n\\nThis action cannot be undone.`;
        
        if (confirm(confirmMessage)) {
            const deleteBtn = form.querySelector('button[name="delete_testimonial"]');
            const originalContent = deleteBtn.innerHTML;
            deleteBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
            deleteBtn.disabled = true;
            
            form.submit();
        }
        
        return false;
    }
    
    // Drag and drop functionality for file uploads
    document.querySelectorAll('.file-upload-area').forEach(area => {
        area.addEventListener('dragover', function(e) {
            e.preventDefault();
            this.classList.add('dragover');
        });
        
        area.addEventListener('dragleave', function(e) {
            e.preventDefault();
            this.classList.remove('dragover');
        });
        
        area.addEventListener('drop', function(e) {
            e.preventDefault();
            this.classList.remove('dragover');
            
            const files = e.dataTransfer.files;
            if (files.length > 0) {
                const input = this.parentElement.querySelector('input[type="file"]');
                input.files = files;
                
                // Trigger preview
                const previewId = input.getAttribute('onchange').match(/'([^']+)'/)[1];
                previewImage(input, previewId);
            }
        });
    });
    
    console.log('Testimonials management system loaded successfully');
