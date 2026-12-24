// This script handles the price range slider functionality
document.addEventListener("DOMContentLoaded", () => {
  // Declare noUiSlider variable
  const noUiSlider = window.noUiSlider

  // Initialize rent price range slider
  const rentPriceRange = document.getElementById("rentPriceRange")
  if (rentPriceRange && !rentPriceRange.noUiSlider) {
    noUiSlider.create(rentPriceRange, {
      start: [0, 1000000],
      connect: true,
      step: 1000,
      range: {
        min: 0,
        max: 1000000,
      },
      format: {
        to: (value) => Math.round(value),
        from: (value) => Math.round(value),
      },
    })

    // Update hidden inputs and display when slider changes
    rentPriceRange.noUiSlider.on("update", (values, handle) => {
      document.getElementById("rentMinPrice").value = values[0]
      document.getElementById("rentMaxPrice").value = values[1]
      document.getElementById("amount").value = "$" + values[0].toLocaleString() + " - $" + values[1].toLocaleString()
    })
  }

  // Initialize buy price range slider
  const buyPriceRange = document.getElementById("buyPriceRange")
  if (buyPriceRange && !buyPriceRange.noUiSlider) {
    noUiSlider.create(buyPriceRange, {
      start: [0, 1000000],
      connect: true,
      step: 1000,
      range: {
        min: 0,
        max: 1000000,
      },
      format: {
        to: (value) => Math.round(value),
        from: (value) => Math.round(value),
      },
    })

    // Update hidden inputs and display when slider changes
    buyPriceRange.noUiSlider.on("update", (values, handle) => {
      document.getElementById("buyMinPrice").value = values[0]
      document.getElementById("buyMaxPrice").value =
        values[1]
      document.getElementById("buyAmount").value =
        "$" + values[0].toLocaleString() + " - $" + values[1].toLocaleString()
    })
  }

  // Handle form submissions
  const rentalForm = document.getElementById("rentalForm")
  if (rentalForm) {
    rentalForm.addEventListener("submit", function (e) {
      e.preventDefault()
      const formData = new FormData(this)
      const searchParams = new URLSearchParams()

      for (const [key, value] of formData.entries()) {
        searchParams.append(key, value)
      }

      // Fetch search results
      fetch("search-results.php?" + searchParams.toString())
        .then((response) => response.text())
        .then((html) => {
          // Display results in modal
          document.querySelector(".modal-body .row").innerHTML = html
          window.$("#searchModal").modal("show")
        })
        .catch((error) => console.error("Error:", error))
    })
  }

  const buyForm = document.getElementById("buyForm")
  if (buyForm) {
    buyForm.addEventListener("submit", function (e) {
      e.preventDefault()
      const formData = new FormData(this)
      const searchParams = new URLSearchParams()

      for (const [key, value] of formData.entries()) {
        searchParams.append(key, value)
      }

      // Fetch search results
      fetch("search-results.php?" + searchParams.toString())
        .then((response) => response.text())
        .then((html) => {
          // Display results in modal
          document.querySelector(".modal-body .row").innerHTML = html
          window.$("#searchModal").modal("show")
        })
        .catch((error) => console.error("Error:", error))
    })
  }

  // Handle brand selection to load models
  const rentBrand = document.getElementById("rentBrand")
  const rentModel = document.getElementById("rentModel")

  if (rentBrand && rentModel) {
    rentBrand.addEventListener("change", function () {
      const brand = this.value
      if (brand) {
        // Fetch models for the selected brand
        fetch("get_models.php?brand=" + encodeURIComponent(brand))
          .then((response) => response.json())
          .then((models) => {
            // Clear current options
            rentModel.innerHTML = '<option value="">Select Model</option>'

            // Add new options
            models.forEach((model) => {
              const option = document.createElement("option")
              option.value = model
              option.textContent = model
              rentModel.appendChild(option)
            })
          })
          .catch((error) => console.error("Error:", error))
      } else {
        // Reset models dropdown if no brand is selected
        rentModel.innerHTML = '<option value="">Select Model</option>'
      }
    })
  }

  const buyBrand = document.getElementById("buyBrand")
  const buyModel = document.getElementById("buyModel")

  if (buyBrand && buyModel) {
    buyBrand.addEventListener("change", function () {
      const brand = this.value
      if (brand) {
        // Fetch models for the selected brand
        fetch("get_models.php?brand=" + encodeURIComponent(brand))
          .then((response) => response.json())
          .then((models) => {
            // Clear current options
            buyModel.innerHTML = '<option value="">Select Model</option>'

            // Add new options
            models.forEach((model) => {
              const option = document.createElement("option")
              option.value = model
              option.textContent = model
              buyModel.appendChild(option)
            })
          })
          .catch((error) => console.error("Error:", error))
      } else {
        // Reset models dropdown if no brand is selected
        buyModel.innerHTML = '<option value="">Select Model</option>'
      }
    })
  }
})
