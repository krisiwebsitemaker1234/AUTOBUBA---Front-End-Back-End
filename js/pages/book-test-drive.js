        // Enhanced booking functionality with search and stock checking
        let selectedCar = null;
        let selectedColor = 'Standard';
        let searchTimeout = null;

        // Utility functions
        function showError(message) {
            const errorDiv = document.getElementById('errorMessage');
            const errorText = document.getElementById('errorText');
            errorText.textContent = message;
            errorDiv.classList.add('show');
            
            setTimeout(() => {
                errorDiv.classList.remove('show');
            }, 5000);
        }

        function showSuccess(message) {
            const successDiv = document.getElementById('successMessageInline');
            const successText = document.getElementById('successText');
            successText.textContent = message;
            successDiv.classList.add('show');
            
            setTimeout(() => {
                successDiv.classList.remove('show');
            }, 5000);
        }

        function showLoading(show = true) {
            const overlay = document.getElementById('loadingOverlay');
            overlay.style.display = show ? 'flex' : 'none';
        }

        function validateForm() {
            const requiredFields = [
                { name: 'firstName', label: 'First Name' },
                { name: 'lastName', label: 'Last Name' },
                { name: 'email', label: 'Email' },
                { name: 'phone', label: 'Phone' },
                { name: 'location', label: 'Location' },
                { name: 'preferredDate', label: 'Date' },
                { name: 'timeSlot', label: 'Time Slot' }
            ];

            let isValid = true;
            const missingFields = [];

            requiredFields.forEach(field => {
                const element = document.querySelector(`[name="${field.name}"]`);
                if (!element || !element.value.trim()) {
                    element?.classList.add('error');
                    missingFields.push(field.label);
                    isValid = false;
                } else {
                    element?.classList.remove('error');
                    element?.classList.add('success');
                }
            });

            // Check file upload
            const fileInput = document.getElementById('fileInput');
            if (!fileInput.files || fileInput.files.length === 0) {
                missingFields.push('Driver License');
                isValid = false;
            }

            // Check car selection
            if (!selectedCar) {
                missingFields.push('Car Selection');
                isValid = false;
            }

            // Check if selected car is available
            if (selectedCar && selectedCar.available === 'false') {
                showError('The selected car is not available for test drives. Please choose another car.');
                isValid = false;
            }

            if (!isValid && missingFields.length > 0) {
                showError('Please fill in all required fields: ' + missingFields.join(', '));
            }

            return isValid;
        }

        // Search functionality
        function searchCars(query) {
            if (!query || query.trim().length < 2) {
                hideSearchResults();
                return;
            }

            showLoading(true);

            fetch('book-test-drive.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `ajax=1&search=${encodeURIComponent(query.trim())}`
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    displaySearchResults(data.cars, query);
                } else {
                    showError('Error searching cars: ' + (data.message || 'Unknown error'));
                    hideSearchResults();
                }
            })
            .catch(error => {
                console.error('Search error:', error);
                showError('Oops! Well things like this happen. Looks like that\'s not possible right now, but no problem. Leave a message or call us at +355 69 311 3209 to book your test drive right now! Drive safe!');
                hideSearchResults();
            })
            .finally(() => {
                showLoading(false);
            });
        }

        function displaySearchResults(cars, query) {
            const searchResults = document.getElementById('searchResults');
            const searchCarCards = document.getElementById('searchCarCards');
            const searchResultsCount = document.getElementById('searchResultsCount');

            if (!cars || cars.length === 0) {
                searchResultsCount.textContent = `No cars found for "${query}"`;
                searchCarCards.innerHTML = `
                    <div style="text-align: center; padding: 40px; color: #666;">
                        <i class="fas fa-search" style="font-size: 3rem; margin-bottom: 20px; opacity: 0.5;"></i>
                        <h4>No cars found</h4>
                        <p>Try searching with different keywords like make, model, or year.</p>
                    </div>
                `;
            } else {
                searchResultsCount.textContent = `Found ${cars.length} car${cars.length !== 1 ? 's' : ''} for "${query}"`;
                
                const carCardsHTML = cars.map(car => {
                    const notInStock = car.not_in_stock;
                    const availabilityClass = notInStock ? 'not-in-stock' : '';
                    const availabilityText = notInStock ? 'Unavailable' : 'Available';
                    
                    return `
                        <div class="car-card ${availabilityClass}" 
                             data-model="${car.make} ${car.model}" 
                             data-id="${car.id}"
                             data-year="${car.year}"
                             data-price="${car.price}"
                             data-status="${car.status}"
                             data-available="${notInStock ? 'false' : 'true'}">
                            <div class="car-image" style="background-image: url('${car.image_path}')">
                                ${notInStock ? `
                                    <div class="not-in-stock-overlay">
                                        <div class="not-in-stock-label">
                                            <i class="fa fa-ban"></i>
                                            <span>NOT IN STOCK</span>
                                            <small>Currently Rented</small>
                                        </div>
                                    </div>
                                ` : ''}
                            </div>
                            <div class="car-info">
                                <div class="car-model">${car.make} ${car.model}</div>
                                <div class="car-description">Experience the ${car.year} ${car.make} ${car.model} with premium features</div>
                                <div class="car-specs">
                                    <div class="car-spec">
                                        <i class="fas fa-calendar"></i>
                                        ${car.year}
                                    </div>
                                    <div class="car-spec">
                                        <i class="fas fa-cog"></i>
                                        Automatic
                                    </div>
                                    <div class="car-spec">
                                        <i class="fas fa-star"></i>
                                        ${availabilityText}
                                    </div>
                                </div>
                                <div class="car-price">$${parseInt(car.price).toLocaleString()}</div>
                                ${notInStock ? `
                                    <div style="text-align: center; margin-top: 15px; padding: 10px; background: #fff3cd; border-radius: 8px; color: #856404; font-weight: 600;">
                                        <i class="fas fa-info-circle"></i>
                                        This car is currently not available for test drives
                                    </div>
                                ` : ''}
                            </div>
                        </div>
                    `;
                }).join('');
                
                searchCarCards.innerHTML = carCardsHTML;
                
                // Add click handlers to search result cards
                addCarCardClickHandlers(searchCarCards);
            }

            searchResults.classList.add('show');
        }

        function hideSearchResults() {
            const searchResults = document.getElementById('searchResults');
            searchResults.classList.remove('show');
        }

        function addCarCardClickHandlers(container) {
            const carCards = container.querySelectorAll('.car-card');
            carCards.forEach(card => {
                card.addEventListener('click', function() {
                    const isAvailable = this.dataset.available === 'true';
                    
                    if (!isAvailable) {
                        showError('This car is not available for test drives. Please choose another car.');
                        return;
                    }

                    // Remove previous selection from all cards (both main and search)
                    document.querySelectorAll('.car-card').forEach(c => {
                        c.classList.remove('selected');
                        if (!c.classList.contains('preselected')) {
                            c.style.border = '';
                            c.style.background = '';
                        }
                    });
                    
                    // Add selection to clicked card
                    this.classList.add('selected');
                    
                    selectedCar = {
                        model: this.dataset.model,
                        id: this.dataset.id,
                        year: this.dataset.year || '',
                        price: '$' + parseInt(this.dataset.price).toLocaleString(),
                        image: this.querySelector('.car-image').style.backgroundImage,
                        available: this.dataset.available,
                        status: this.dataset.status
                    };

                    showSuccess(`Selected: ${selectedCar.model}`);
                });
            });
        }

        document.addEventListener('DOMContentLoaded', function() {
            // Check if car is preselected from URL
            const urlParams = new URLSearchParams(window.location.search);
            const preselectedCarId = urlParams.get('car_id');
            
            if (preselectedCarId) {
                const preselectedCard = document.querySelector(`[data-id="${preselectedCarId}"]`);
                if (preselectedCard) {
                    const isAvailable = preselectedCard.dataset.available === 'true';
                    selectedCar = {
                        model: preselectedCard.dataset.model,
                        id: preselectedCard.dataset.id,
                        year: preselectedCard.dataset.year,
                        price: '$' + parseInt(preselectedCard.dataset.price).toLocaleString(),
                        image: preselectedCard.querySelector('.car-image').style.backgroundImage,
                        available: preselectedCard.dataset.available,
                        status: preselectedCard.dataset.status
                    };
                    preselectedCard.classList.add('selected');
                    
                    if (!isAvailable) {
                        showError('The pre-selected car is currently not available for test drives. Please choose another car.');
                    }
                }
            }

            // Search functionality
            const searchInput = document.getElementById('carSearchInput');
            const searchBtn = document.getElementById('searchBtn');
            const clearSearchBtn = document.getElementById('clearSearchBtn');
            const closeSearchBtn = document.getElementById('closeSearchBtn');

            // Search input with debouncing
            searchInput.addEventListener('input', function() {
                const query = this.value.trim();
                
                // Clear previous timeout
                if (searchTimeout) {
                    clearTimeout(searchTimeout);
                }
                
                // Set new timeout for search
                searchTimeout = setTimeout(() => {
                    if (query.length >= 2) {
                        searchCars(query);
                    } else if (query.length === 0) {
                        hideSearchResults();
                    }
                }, 300);
            });

            // Search button click
            searchBtn.addEventListener('click', function() {
                const query = searchInput.value.trim();
                if (query.length >= 2) {
                    searchCars(query);
                } else {
                    showError('Please enter at least 2 characters to search');
                }
            });

            // Enter key search
            searchInput.addEventListener('keypress', function(e) {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    const query = this.value.trim();
                    if (query.length >= 2) {
                        searchCars(query);
                    }
                }
            });

            // Clear search
            clearSearchBtn.addEventListener('click', function() {
                searchInput.value = '';
                hideSearchResults();
                searchInput.focus();
            });

            // Close search results
            closeSearchBtn.addEventListener('click', function() {
                hideSearchResults();
            });

            // Car selection functionality for main grid
            addCarCardClickHandlers(document.getElementById('carCards'));

            // Continue to test drive
            document.getElementById('continueToTestDrive').addEventListener('click', function() {
                if (!selectedCar) {
                    showError('Please select a car first');
                    return;
                }

                if (selectedCar.available === 'false') {
                    showError('The selected car is not available for test drives. Please choose another car.');
                    return;
                }

                // Update hidden form fields
                document.getElementById('carModel').value = selectedCar.model;
                document.getElementById('carColor').value = selectedColor;
                document.getElementById('carId').value = selectedCar.id;

                // Show selected car summary (removed color display)
                document.getElementById('selectedCarSummary').innerHTML = `
                    <div class="selected-car-display">
                        <div class="selected-car-image" style="${selectedCar.image}"></div>
                        <div class="selected-car-details">
                            <h3><i class="fas fa-car"></i> ${selectedCar.model}</h3>
                            <p><strong><i class="fas fa-dollar-sign"></i> Price:</strong> ${selectedCar.price}</p>
                            ${selectedCar.year ? `<p><strong><i class="fas fa-calendar"></i> Year:</strong> ${selectedCar.year}</p>` : ''}
                            <p style="color: #28a745; font-weight: 600;">
                                <i class="fas fa-check-circle"></i>
                                Available for test drive
                            </p>
                        </div>
                    </div>
                `;

                // Switch pages
                document.getElementById('page1').classList.remove('active');
                document.getElementById('page2').classList.add('active');
                
                // Update breadcrumb
                document.getElementById('step1').classList.remove('active');
                document.getElementById('step2').classList.add('active');
            });

            // Back to car selection
            document.getElementById('backToCarSelection').addEventListener('click', function() {
                document.getElementById('page2').classList.remove('active');
                document.getElementById('page1').classList.add('active');
                
                document.getElementById('step2').classList.remove('active');
                document.getElementById('step1').classList.add('active');
            });

            // File upload functionality
            const fileUpload = document.getElementById('fileUpload');
            const fileInput = document.getElementById('fileInput');
            const fileList = document.getElementById('fileList');

            fileUpload.addEventListener('click', () => fileInput.click());
            
            fileUpload.addEventListener('dragover', (e) => {
                e.preventDefault();
                fileUpload.classList.add('dragover');
            });
            
            fileUpload.addEventListener('dragleave', () => {
                fileUpload.classList.remove('dragover');
            });
            
            fileUpload.addEventListener('drop', (e) => {
                e.preventDefault();
                fileUpload.classList.remove('dragover');
                handleFiles(e.dataTransfer.files);
            });

            fileInput.addEventListener('change', (e) => {
                handleFiles(e.target.files);
            });

            function handleFiles(files) {
                fileList.innerHTML = '';
                Array.from(files).forEach(file => {
                    const fileItem = document.createElement('div');
                    fileItem.className = 'file-item';
                    fileItem.innerHTML = `
                        <span class="file-name"><i class="fas fa-file"></i> ${file.name}</span>
                        <span class="file-size">${(file.size / 1024 / 1024).toFixed(2)} MB</span>
                    `;
                    fileList.appendChild(fileItem);
                });
            }

            // Form submission with enhanced error handling
            document.getElementById('testDriveForm').addEventListener('submit', function(e) {
                e.preventDefault();
                
                // Validate form before submission
                if (!validateForm()) {
                    return;
                }
                
                const formData = new FormData(this);
                const submitButton = document.getElementById('confirmButton');
                
                // Show loading state
                submitButton.disabled = true;
                submitButton.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Scheduling...';
                showLoading(true);
                
                fetch('book-test-drive.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => {
                    if (!response.ok) {
                        throw new Error(`HTTP error! status: ${response.status}`);
                    }
                    return response.json();
                })
                .then(data => {
                    if (data.success) {
                        // Show success message
                        document.getElementById('confirmationEmail').textContent = document.getElementById('email').value;
                        document.getElementById('successMessage').style.display = 'flex';
                        showSuccess('Test drive booking confirmed!');
                    } else {
                        showError(data.message || 'An error occurred while processing your booking');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    // Custom error message as requested
                    showError('Oops! Well things like this happen. Looks like that\'s not possible right now, but no problem. Leave a message or call us at +355 69 311 3209 to book your test drive right now! Drive safe!');
                })
                .finally(() => {
                    submitButton.disabled = false;
                    submitButton.innerHTML = '<i class="fas fa-calendar-check"></i> Schedule Test Drive';
                    showLoading(false);
                });
            });

            // Success button actions
            document.getElementById('viewBookings').addEventListener('click', function() {
                window.location.href = 'bookings.php';
            });

            document.getElementById('backToHome').addEventListener('click', function() {
                window.location.href = 'index.php';
            });

            // Real-time form validation
            document.querySelectorAll('input, select').forEach(element => {
                element.addEventListener('blur', function() {
                    if (this.hasAttribute('required') && !this.value.trim()) {
                        this.classList.add('error');
                        this.classList.remove('success');
                    } else if (this.value.trim()) {
                        this.classList.remove('error');
                        this.classList.add('success');
                    }
                });
            });

            // Email validation
            document.getElementById('email').addEventListener('blur', function() {
                const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
                if (this.value && !emailRegex.test(this.value)) {
                    this.classList.add('error');
                    this.classList.remove('success');
                    showError('Please enter a valid email address');
                } else if (this.value) {
                    this.classList.remove('error');
                    this.classList.add('success');
                }
            });

            // Date validation
            document.getElementById('dateInput').addEventListener('change', function() {
                const selectedDate = new Date(this.value);
                const today = new Date();
                today.setHours(0, 0, 0, 0);
                
                if (selectedDate <= today) {
                    this.classList.add('error');
                    this.classList.remove('success');
                    showError('Please select a future date for your test drive');
                } else {
                    this.classList.remove('error');
                    this.classList.add('success');
                }
            });

            // Modal close functionality
            document.getElementById('modalClose').addEventListener('click', function() {
                document.getElementById('successMessage').style.display = 'none';
            });

            // Close modal when clicking outside
            document.getElementById('successMessage').addEventListener('click', function(e) {
                if (e.target === this) {
                    this.style.display = 'none';
                }
            });

            // Close modal with Escape key
            document.addEventListener('keydown', function(e) {
                if (e.key === 'Escape') {
                    const modal = document.getElementById('successMessage');
                    if (modal.style.display === 'flex') {
                        modal.style.display = 'none';
                    }
                    
                    // Also close search results
                    if (document.getElementById('searchResults').classList.contains('show')) {
                        hideSearchResults();
                    }
                }
            });
        });
