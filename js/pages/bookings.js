    // Utility functions
    function showMessage(type, text) {
        const messageDiv = document.getElementById(type + 'Message');
        const textSpan = document.getElementById(type + 'Text');
        textSpan.textContent = text;
        messageDiv.classList.add('show');
        
        setTimeout(() => {
            messageDiv.classList.remove('show');
        }, 5000);
    }

    function showLoading(show = true) {
        const overlay = document.getElementById('loadingOverlay');
        overlay.style.display = show ? 'flex' : 'none';
    }

    function openModal(modalId) {
        const modal = document.getElementById(modalId);
        modal.classList.add('show');
        document.body.style.overflow = 'hidden';
    }

    function closeModal(modalId) {
        const modal = document.getElementById(modalId);
        modal.classList.remove('show');
        document.body.style.overflow = '';
    }

    // AJAX helper function
    function makeRequest(url, data) {
        return new Promise((resolve, reject) => {
            const formData = new FormData();
            for (const key in data) {
                formData.append(key, data[key]);
            }

            fetch(url, {
                method: 'POST',
                body: formData
            })
            .then(response => {
                if (!response.ok) {
                    throw new Error(`HTTP error! status: ${response.status}`);
                }
                return response.text();
            })
            .then(text => {
                try {
                    return JSON.parse(text);
                } catch (e) {
                    console.error('Failed to parse JSON:', text);
                    throw new Error('Invalid JSON response');
                }
            })
            .then(resolve)
            .catch(reject);
        });
    }

    // View booking details function
    function handleViewDetails(bookingId) {
        showLoading(true);

        makeRequest('get-booking-details.php', { booking_id: bookingId })
            .then(data => {
                if (data.success) {
                    const booking = data.booking;
                    
                    // Build the details HTML
                    const detailsHTML = `
                        <div class="detail-row">
                            <div class="detail-label">
                                <i class="fas fa-hashtag"></i>
                                Booking ID
                            </div>
                            <div class="detail-value">#${booking.id}</div>
                        </div>
                        
                        <div class="detail-row">
                            <div class="detail-label">
                                <i class="fas fa-user"></i>
                                Customer Name
                            </div>
                            <div class="detail-value">${booking.first_name} ${booking.last_name}</div>
                        </div>
                        
                        <div class="detail-row">
                            <div class="detail-label">
                                <i class="fas fa-envelope"></i>
                                Email
                            </div>
                            <div class="detail-value">${booking.email}</div>
                        </div>
                        
                        <div class="detail-row">
                            <div class="detail-label">
                                <i class="fas fa-phone"></i>
                                Phone
                            </div>
                            <div class="detail-value">${booking.phone}</div>
                        </div>
                        
                        <div class="detail-row">
                            <div class="detail-label">
                                <i class="fas fa-car"></i>
                                Vehicle
                            </div>
                            <div class="detail-value">${booking.car_model} (${booking.car_color})</div>
                        </div>
                        
                        <div class="detail-row">
                            <div class="detail-label">
                                <i class="fas fa-calendar"></i>
                                Date & Time
                            </div>
                            <div class="detail-value">${booking.formatted_date} - ${booking.time_range}</div>
                        </div>
                        
                        <div class="detail-row">
                            <div class="detail-label">
                                <i class="fas fa-map-marker-alt"></i>
                                Location
                            </div>
                            <div class="detail-value">${booking.location_full}</div>
                        </div>
                        
                        <div class="detail-row">
                            <div class="detail-label">
                                <i class="fas fa-info-circle"></i>
                                Status
                            </div>
                            <div class="detail-value">
                                <span class="status-badge status-${booking.status}">${booking.status.charAt(0).toUpperCase() + booking.status.slice(1)}</span>
                            </div>
                        </div>
                        
                        <div class="detail-row">
                            <div class="detail-label">
                                <i class="fas fa-envelope-open"></i>
                                Newsletter
                            </div>
                            <div class="detail-value">${booking.newsletter_subscription ? 'Subscribed' : 'Not subscribed'}</div>
                        </div>
                        
                        <div class="detail-row">
                            <div class="detail-label">
                                <i class="fas fa-plus"></i>
                                Booked On
                            </div>
                            <div class="detail-value">${booking.formatted_created}</div>
                        </div>
                        
                        ${booking.formatted_updated ? `
                        <div class="detail-row">
                            <div class="detail-label">
                                <i class="fas fa-edit"></i>
                                Last Updated
                            </div>
                            <div class="detail-value">${booking.formatted_updated}</div>
                        </div>
                        ` : ''}

                        <div style="background: rgba(255, 167, 38, 0.1); border: 1px solid rgba(255, 167, 38, 0.3); border-radius: 10px; padding: 15px; margin-top: 20px; display: flex; align-items: center; gap: 10px; color: #e65100;">
                            <i class="fas fa-phone-alt" style="font-size: 1.2rem;"></i>
                            <div>
                                <strong>Need to make changes?</strong><br>
                                <span style="font-size: 0.9rem;">Call us at (555) 123-CARS or email support@quolywheels.com</span>
                            </div>
                        </div>
                    `;
                    
                    document.getElementById('detailsModalBody').innerHTML = detailsHTML;
                    openModal('detailsModal');
                } else {
                    showMessage('error', data.message || 'Failed to load booking details');
                }
            })
            .catch(error => {
                console.error('Details error:', error);
                showMessage('error', 'An error occurred while loading booking details: ' + error.message);
            })
            .finally(() => {
                showLoading(false);
            });
    }

    // Document ready function
    document.addEventListener('DOMContentLoaded', function() {
        console.log('DOM loaded, setting up event listeners...');
        
        // Event delegation for action buttons
        document.addEventListener('click', function(e) {
            const target = e.target.closest('[data-action]');
            if (!target) return;

            const action = target.getAttribute('data-action');
            const bookingId = target.getAttribute('data-booking-id');

            console.log('Action clicked:', action, 'Booking ID:', bookingId);

            if (action === 'view') {
                handleViewDetails(bookingId);
            }
        });

        // Modal close buttons
        document.addEventListener('click', function(e) {
            const target = e.target.closest('[data-modal]');
            if (!target) return;

            const modalId = target.getAttribute('data-modal');
            closeModal(modalId);
        });

        // Close modals when clicking outside
        document.querySelectorAll('.modal-overlay').forEach(modal => {
            modal.addEventListener('click', function(e) {
                if (e.target === this) {
                    closeModal(this.id);
                }
            });
        });

        // Close modals with Escape key
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                document.querySelectorAll('.modal-overlay.show').forEach(modal => {
                    closeModal(modal.id);
                });
            }
        });

        // Add smooth animations on page load
        const cards = document.querySelectorAll('.booking-card, .stat-card');
        cards.forEach((card, index) => {
            card.style.opacity = '0';
            card.style.transform = 'translateY(20px)';
            
            setTimeout(() => {
                card.style.transition = 'all 0.6s ease';
                card.style.opacity = '1';
                card.style.transform = 'translateY(0)';
            }, index * 100);
        });

        console.log('Event listeners set up successfully');
    });
