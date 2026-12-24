    let currentPage = 1;
    let currentFilters = {};

    $(document).ready(function() {
        // Initialize price slider
        const priceSlider = document.getElementById("priceSlider");
        const priceValue = document.getElementById("priceValue");
        
        if (priceSlider && priceValue) {
            // Update on input
            priceSlider.addEventListener("input", function() {
                priceValue.textContent = new Intl.NumberFormat().format(this.value);
                updateSliderBackground(this);
            });
            
            // Set initial background
            updateSliderBackground(priceSlider);
        }

        // Handle show on page and sort by changes
        $('#showOnPage, #sortBy').on('change', function() {
            applyFilters();
        });

        // Load initial data
        loadInitialData();
    });

    // Update slider background to show filled portion
    function updateSliderBackground(slider) {
        const value = ((slider.value - slider.min) / (slider.max - slider.min)) * 100;
        slider.style.background = `linear-gradient(to right, #dc3545 0%, #dc3545 ${value}%, #e9ecef ${value}%, #e9ecef 100%)`;
    }

    // Apply filters function
    function applyFilters(page = 1) {
        currentPage = page;
        
        // Show loading overlay
        $('#loadingOverlay').show();
        
        // Get filter values
        const search = $('#searchInput').val();
        const maxPrice = $('#priceSlider').val();
        const selectedBrands = [];
        $('.brand-checkbox:checked').each(function() {
            selectedBrands.push($(this).val());
        });
        const show = Math.min(parseInt($('#showOnPage').val()), 25); // Ensure max 25 cars per page
        const sort = $('#sortBy').val();

        // Store current filters
        currentFilters = {
            search: search,
            max_price: maxPrice,
            brands: selectedBrands,
            show: show,
            sort: sort,
            page: page,
            ajax: '1'
        };

        // Make AJAX request
        $.ajax({
            url: 'car.php',
            type: 'POST',
            data: currentFilters,
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    // Update car grid
                    $('#carGrid').html(response.cars);
                    
                    // Update pagination
                    $('#paginationContainer').html(response.pagination);
                    
                    // Update results info
                    $('#showingCount').text(response.showing);
                    $('#totalCount').text(response.total);
                    $('#currentPage').text(response.page);
                    $('#totalPages').text(response.totalPages);
                    
                    // Re-initialize cart buttons for new content
                    initializeCartButtons();
                    
                    // Scroll to top of results
                    $('html, body').animate({
                        scrollTop: $('#resultsInfo').offset().top - 100
                    }, 500);
                }
            },
            error: function(xhr, status, error) {
                console.error('AJAX Error:', error);
                showToast('error', 'An error occurred while filtering. Please try again.');
            },
            complete: function() {
                // Hide loading overlay
                $('#loadingOverlay').hide();
            }
        });
    }

    // Re-initialize cart buttons after AJAX load
    function initializeCartButtons() {
        document.querySelectorAll('.add-to-cart-btn').forEach(button => {
            // Remove existing event listeners
            button.replaceWith(button.cloneNode(true));
        });
        
        // Re-add event listeners
        document.querySelectorAll('.add-to-cart-btn').forEach(button => {
            button.addEventListener('click', function(e) {
                e.preventDefault();
                
                // Check if button is disabled
                if (this.classList.contains('disabled')) {
                    showToast('error', 'This vehicle is not available!');
                    return;
                }
                
                const vehicleId = this.dataset.id || '';
                const vehicleName = this.dataset.name || 'Unknown Vehicle';
                const vehiclePrice = this.dataset.price || '0';
                const vehicleImg = this.dataset.img || 'img/cars/default.jpg';
                const cartType = this.dataset.type || 'purchase';
                
                if (!vehicleId || !vehicleName || !vehiclePrice) {
                    showToast('error', 'Missing vehicle information!');
                    return;
                }
                
                const existingItem = cart.find(item => item.id === vehicleId);
                
                if (existingItem) {
                    showToast('error', 'Item is already in cart!');
                    return;
                }
                
                const originalText = this.innerHTML;
                this.innerHTML = '<i class="fa fa-spinner fa-spin"></i>';
                this.disabled = true;
                
                const cartItem = {
                    id: vehicleId,
                    name: vehicleName,
                    price: parseFloat(vehiclePrice) || 0,
                    img: vehicleImg,
                    type: cartType
                };
                
                cart.push(cartItem);
                localStorage.setItem('quolywheels_cart', JSON.stringify(cart));
                
                updateCartCounter();
                showToast('success', 'Item added to cart!');
                
                this.innerHTML = '<i class="fa fa-check"></i> Added';
                this.classList.remove('btn-outline-danger');
                this.classList.add('btn-success');
            });
        });
    }

    // Change page function
    function changePage(page) {
        applyFilters(page);
    }

    // Clear filters function
    function clearFilters() {
        $('#searchInput').val('');
        $('#priceSlider').val($('#priceSlider').attr('max'));
        $('#priceValue').text(new Intl.NumberFormat().format($('#priceSlider').attr('max')));
        $('.brand-checkbox').prop('checked', false);
        $('#showOnPage').val('25');
        $('#sortBy').val('newest');
        updateSliderBackground(document.getElementById('priceSlider'));
        applyFilters(1);
    }

    // Load initial data
    function loadInitialData() {
        // Get total count for initial display
        $.ajax({
            url: 'car.php',
            type: 'POST',
            data: { ajax: '1', show: 25, sort: 'newest', page: 1 },
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    $('#totalCount').text(response.total);
                    $('#showingCount').text(response.showing);
                    $('#totalPages').text(response.totalPages);
                }
            }
        });
    }
