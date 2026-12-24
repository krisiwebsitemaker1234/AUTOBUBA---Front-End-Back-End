// Language switcher used by the shared header on every public page.
// A page can add its own words by setting window.PAGE_TRANSLATIONS = { en: {...}, sq: {...} }
// in a script loaded before this one.
const commonTranslations = {
  sq: {
    // Header and footer
    Home: "Kryefaqja",
    Cars: "Makinat",
    Blog: "Blog",
    About: "Rreth Nesh",
    Work: "Puna",
    "Log In": "Hyr",
    Navigation: "Navigimi",
    Learn: "Mësoni",
    "Contact Us": "Na Kontaktoni",
    "About Us": "Rreth Nesh",
    "Why Us?": "Pse Ne?",
    "Who are we?": "Kush jemi ne?",
    Copyright: "© E drejta e autorit 2025 QUOLYTECH. Të gjitha të drejtat e rezervuara.",

    // Cart panel and contact popup
    "Your Cart": "Shporta Juaj",
    "Your cart is empty": "Shporta juaj është bosh",
    "Contact Information": "Informacioni i Kontaktit",
    "Please call us at:": "Ju lutemi na telefononi në:",
    Close: "Mbyll",

    // Page titles
    "Car Listing": "Lista e Makinave",
    "Work With Us": "Puno me Ne",
    "My Profile": "Profili Im",
    "My Bookings": "Rezervimet e Mia",
    "Account Settings": "Cilësimet e Llogarisë",
    "Book a Test Drive": "Rezervo një Provë",
    "Report a Problem": "Raporto një Problem",
    "Email Verification": "Verifikimi i Email-it",
    "Job Applications": "Aplikimet për Punë",
    "Log In or Register": "Hyr ose Regjistrohu",
  },
}

// The keys above are the English texts, except this one
commonTranslations.en = Object.fromEntries(Object.keys(commonTranslations.sq).map((key) => [key, key]))
commonTranslations.en.Copyright = "© Copyright 2025 QUOLYTECH. All Rights Reserved."

const pageTranslations = window.PAGE_TRANSLATIONS || {}
const translations = {
  en: { ...commonTranslations.en, ...pageTranslations.en },
  sq: { ...commonTranslations.sq, ...pageTranslations.sq },
}

class LanguageManager {
  constructor() {
    const stored = this.getStoredLanguage()
    this.currentLanguage = translations[stored] ? stored : "en"
    this.init()
  }

  init() {
    this.setupEventListeners()
    this.updateLanguageDisplay()
    this.translatePage()
  }

  getStoredLanguage() {
    // "language" is the name the blog and work pages used to save it under
    return localStorage.getItem("quolywheels_language") || localStorage.getItem("language")
  }

  setStoredLanguage(lang) {
    localStorage.setItem("quolywheels_language", lang)
  }

  setupEventListeners() {
    // Language dropdown options
    const languageOptions = document.querySelectorAll(".language-option")
    languageOptions.forEach((option) => {
      option.addEventListener("click", (e) => {
        e.preventDefault()
        const selectedLang = option.getAttribute("data-lang")
        this.changeLanguage(selectedLang)
      })
    })

    // Also handle direct dropdown button clicks
    const dropdownButton = document.getElementById("languageDropdown")
    if (dropdownButton) {
      dropdownButton.addEventListener("click", () => {
        this.updateLanguageDisplay()
      })
    }
  }

  changeLanguage(lang) {
    if (translations[lang]) {
      this.currentLanguage = lang
      this.setStoredLanguage(lang)
      this.updateLanguageDisplay()
      this.translatePage()
      this.showLanguageChangeNotification(lang)
    }
  }

  updateLanguageDisplay() {
    // Update dropdown button
    const dropdownButton = document.getElementById("languageDropdown")
    const languageOptions = document.querySelectorAll(".language-option")

    if (dropdownButton) {
      // Update flag in dropdown button - only show flag, no text
      const flagClass = this.currentLanguage === "en" ? "flag-icon-gb" : "flag-icon-al"
      dropdownButton.innerHTML = `<span class="flag-icon ${flagClass}"></span>`
    }

    // Update active state in dropdown options
    languageOptions.forEach((option) => {
      const optionLang = option.getAttribute("data-lang")
      if (optionLang === this.currentLanguage) {
        option.classList.add("active")
      } else {
        option.classList.remove("active")
      }
    })
  }

  translatePage() {
    const elementsToTranslate = document.querySelectorAll("[data-translate]")
    const currentTranslations = translations[this.currentLanguage]

    elementsToTranslate.forEach((element) => {
      const key = element.getAttribute("data-translate")
      if (currentTranslations[key]) {
        // Handle different element types
        if (element.tagName === "INPUT" && (element.type === "submit" || element.type === "button")) {
          element.value = currentTranslations[key]
        } else if ((element.tagName === "INPUT" || element.tagName === "TEXTAREA") && element.placeholder) {
          element.placeholder = currentTranslations[key]
        } else if (element.tagName === "OPTION") {
          element.textContent = currentTranslations[key]
        } else {
          // For regular elements, preserve HTML structure but translate text
          const innerHTML = element.innerHTML
          const hasHTML = innerHTML !== element.textContent

          if (hasHTML) {
            // If element contains HTML, only replace the text nodes
            this.translateElementWithHTML(element, currentTranslations[key])
          } else {
            // Simple text replacement
            element.textContent = currentTranslations[key]
          }
        }
      }
    })

    // Update HTML lang attribute
    document.documentElement.lang = this.currentLanguage === "en" ? "en" : "sq"
  }

  translateElementWithHTML(element, translation) {
    // For elements that contain HTML (like spans, icons), we need to be more careful
    const childNodes = Array.from(element.childNodes)
    const textNodes = childNodes.filter((node) => node.nodeType === Node.TEXT_NODE)

    if (textNodes.length === 1 && textNodes[0].textContent.trim()) {
      // If there's only one text node, replace it
      textNodes[0].textContent = translation
    } else {
      // For more complex cases, replace the entire content but preserve structure
      const tempDiv = document.createElement("div")
      tempDiv.innerHTML = element.innerHTML

      // Try to find and replace text content
      const walker = document.createTreeWalker(tempDiv, NodeFilter.SHOW_TEXT, null, false)

      let textNode
      while ((textNode = walker.nextNode())) {
        if (textNode.textContent.trim()) {
          textNode.textContent = translation
          break // Replace only the first significant text node
        }
      }

      element.innerHTML = tempDiv.innerHTML
    }
  }

  showLanguageChangeNotification(lang) {
    const langName = lang === "en" ? "English" : "Albanian"
    const message =
      lang === "en"
        ? `Language changed to ${langName}`
        : `Gjuha u ndryshua në ${langName === "English" ? "Anglisht" : "Shqip"}`

    // Remove existing notifications
    const existingNotifications = document.querySelectorAll(".language-notification")
    existingNotifications.forEach((notification) => notification.remove())

    // Create notification
    const notification = document.createElement("div")
    notification.className = "language-notification"
    notification.innerHTML = `
            <i class="fa fa-language me-2"></i>
            ${message}
        `

    // Style the notification
    Object.assign(notification.style, {
      position: "fixed",
      top: "20px",
      right: "20px",
      background: "#28a745",
      color: "white",
      padding: "12px 20px",
      borderRadius: "8px",
      boxShadow: "0 4px 12px rgba(0,0,0,0.15)",
      zIndex: "9999",
      fontSize: "14px",
      fontWeight: "500",
      animation: "slideInRight 0.3s ease",
      maxWidth: "300px",
    })

    document.body.appendChild(notification)

    // Remove notification after 3 seconds
    setTimeout(() => {
      if (notification && notification.parentNode) {
        notification.style.animation = "slideOutRight 0.3s ease"
        setTimeout(() => {
          if (notification && notification.parentNode) {
            notification.remove()
          }
        }, 300)
      }
    }, 3000)
  }

  // Method to get current language
  getCurrentLanguage() {
    return this.currentLanguage
  }

  // Method to get translation for a specific key
  getTranslation(key) {
    return translations[this.currentLanguage][key] || key
  }
}

// Initialize language manager when DOM is loaded
document.addEventListener("DOMContentLoaded", () => {
  window.languageManager = new LanguageManager()
})

// Add CSS animations for notifications
const style = document.createElement("style")
style.textContent = `
    @keyframes slideInRight {
        from {
            transform: translateX(100%);
            opacity: 0;
        }
        to {
            transform: translateX(0);
            opacity: 1;
        }
    }
    
    @keyframes slideOutRight {
        from {
            transform: translateX(0);
            opacity: 1;
        }
        to {
            transform: translateX(100%);
            opacity: 0;
        }
    }
    
    .language-notification {
        transition: all 0.3s ease;
    }
`
document.head.appendChild(style)
