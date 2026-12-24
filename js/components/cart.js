// Cart panel and "Add to Cart" buttons, shared by every public page
let cart = JSON.parse(localStorage.getItem('quolywheels_cart')) || [];

// Clean up any corrupted cart items
cart = cart.filter(item => {
    return item && 
           item.id && 
           item.name && 
           item.name !== 'Unknown Vehicle' && 
           item.price && 
           !isNaN(parseFloat(item.price));
});

// Save the cleaned cart back
localStorage.setItem('quolywheels_cart', JSON.stringify(cart));

document.addEventListener('DOMContentLoaded', function() {
    updateCartCounter();
    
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
    
    const cartButton = document.getElementById('cart');
    if (cartButton) {
        cartButton.addEventListener('click', function(e) {
            e.preventDefault();
            showCartSidebar();
        });
    }
});

function updateCartCounter() {
    const cartBadge = document.getElementById('cartBadge');
    const cartCount = cart ? cart.length : 0;
    
    if (cartBadge) {
        if (cartCount > 0) {
            cartBadge.textContent = cartCount;
            cartBadge.style.display = 'flex';
        } else {
            cartBadge.style.display = 'none';
        }
    }
}

function showCartSidebar() {
    const cartSidebar = document.getElementById('cartCars');
    const cartBody = document.getElementById('selectedCars');
    
    if (!cartSidebar || !cartBody) {
        console.error('Cart elements not found');
        return;
    }
    
    cartBody.innerHTML = '';
    
    if (!cart || cart.length === 0) {
        cartBody.innerHTML = `
            <div class="empty-cart">
                <i class="fa fa-shopping-cart"></i>
                <p data-translate="Your cart is empty">Your cart is empty</p>
            </div>
        `;
    } else {
        const cartItemsHTML = cart.map(item => {
            const itemId = item.id || '';
            const itemName = item.name || 'Unknown Vehicle';
            const itemPrice = parseFloat(item.price) || 0;
            const itemImg = item.img || 'img/cars/default.jpg';
            
            return `
                <div class="selected-car-item" data-id="${itemId}">
                    <div class="selected-car-img">
                        <img src="${itemImg}" alt="${itemName}" onerror="this.src='img/cars/default.jpg'">
                    </div>
                    <div class="selected-car-info">
                        <div class="selected-car-name">${itemName}</div>
                        <div class="selected-car-price">$${itemPrice.toLocaleString()}</div>
                    </div>
                    <button class="selected-car-remove" onclick="removeFromCart('${itemId}')" title="Remove from cart">
                        <i class="fa fa-times"></i>
                    </button>
                </div>
            `;
        }).join('');
        
        cartBody.innerHTML = cartItemsHTML;
    }
    
    cartSidebar.style.display = 'flex';
    
    setTimeout(() => {
        cartSidebar.classList.add('show');
    }, 10);
}

function removeFromCart(vehicleId) {
    if (!vehicleId) {
        showToast('error', 'Invalid item ID');
        return;
    }
    
    const originalLength = cart.length;
    cart = cart.filter(item => item && item.id !== vehicleId);
    
    if (cart.length < originalLength) {
        localStorage.setItem('quolywheels_cart', JSON.stringify(cart));
        updateCartCounter();
        showCartSidebar();
        
        const addButton = document.querySelector(`.add-to-cart-btn[data-id="${vehicleId}"]`);
        if (addButton && !addButton.classList.contains('disabled')) {
            addButton.innerHTML = '<i class="fa fa-cart-plus"></i> <span data-translate="Add to Cart">Add to Cart</span>';
            addButton.classList.remove('btn-success');
            addButton.classList.add('btn-outline-danger');
            addButton.disabled = false;
        }
        
        showToast('success', 'Item removed from cart!');
    } else {
        showToast('error', 'Item not found in cart');
    }
}

function closeCart() {
    const cartSidebar = document.getElementById('cartCars');
    
    if (cartSidebar) {
        cartSidebar.classList.remove('show');
    }
    
    setTimeout(() => {
        if (cartSidebar) {
            cartSidebar.style.display = 'none';
        }
    }, 300);
}

document.addEventListener('click', function(e) {
    if (e.target && (e.target.id === 'closeCartdisplay' || e.target.closest('#closeCartdisplay'))) {
        closeCart();
    }
});

function showToast(type, message) {
    const existingToasts = document.querySelectorAll('.toast-notification');
    existingToasts.forEach(toast => toast.remove());
    
    const toast = document.createElement('div');
    toast.className = `toast-notification ${type}`;
    toast.innerHTML = `
        <i class="fa fa-${type === 'success' ? 'check' : 'exclamation'}-circle me-2"></i>
        ${message || 'Action completed'}
    `;
    document.body.appendChild(toast);
    
    setTimeout(() => {
        if (toast && toast.parentNode) {
            toast.remove();
        }
    }, 3000);
}
