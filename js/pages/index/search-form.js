function handleFormSubmit(formType) {
    const form = document.getElementById(formType === 'rent' ? 'rentalForm' : 'buyForm');
    const formData = new FormData(form);

    // Get price range values
    const priceRange = formType === 'rent' ? 
        document.querySelector('.price-range').noUiSlider.get() :
        document.querySelector('.buy-price-range').noUiSlider.get();

    formData.append('min_price', Math.round(priceRange[0]));
    formData.append('max_price', Math.round(priceRange[1]));

    // Submit via AJAX
    fetch(window.location.href, {
        method: 'GET',
        body: new URLSearchParams(formData)
    })
    .then(response => response.text())
    .then(html => {
        // Update search results
        const parser = new DOMParser();
        const doc = parser.parseFromString(html, 'text/html');
        const newResults = doc.querySelector('.car-filter').innerHTML;

        document.querySelector('.car-filter').innerHTML = newResults;
        $('#searchModal').modal('show');
    })
    .catch(error => console.error('Error:', error));

    return false;
}
