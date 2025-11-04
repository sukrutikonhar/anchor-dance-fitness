// ===== MOBILE NAVIGATION TOGGLE =====
const navToggle = document.getElementById("nav-toggle");
const navMenu = document.getElementById("nav-menu");

navToggle.addEventListener("click", () => {
  navMenu.classList.toggle("active");

  // Toggle hamburger icon
  const icon = navToggle.querySelector("i");
  if (navMenu.classList.contains("active")) {
    icon.classList.remove("fa-bars");
    icon.classList.add("fa-times");
  } else {
    icon.classList.remove("fa-times");
    icon.classList.add("fa-bars");
  }
});

// Close mobile menu when clicking on a link
document.querySelectorAll(".nav__link").forEach((link) => {
  link.addEventListener("click", () => {
    navMenu.classList.remove("active");
    const icon = navToggle.querySelector("i");
    icon.classList.remove("fa-times");
    icon.classList.add("fa-bars");
  });
});

// ===== STICKY HEADER =====
const header = document.getElementById("header");

window.addEventListener("scroll", () => {
  if (window.scrollY > 100) {
    header.classList.add("scrolled");
  } else {
    header.classList.remove("scrolled");
  }
});

// ===== SMOOTH SCROLLING FOR NAVIGATION LINKS =====
document.querySelectorAll('a[href^="#"]').forEach((anchor) => {
  anchor.addEventListener("click", function (e) {
    e.preventDefault();
    const target = document.querySelector(this.getAttribute("href"));
    if (target) {
      const headerHeight = header.offsetHeight;
      const targetPosition = target.offsetTop - headerHeight;

      window.scrollTo({
        top: targetPosition,
        behavior: "smooth",
      });
    }
  });
});

// ===== ACTIVE NAVIGATION LINK =====
const sections = document.querySelectorAll("section[id]");
const navLinks = document.querySelectorAll(".nav__link");

window.addEventListener("scroll", () => {
  let current = "";

  sections.forEach((section) => {
    const sectionTop = section.offsetTop - header.offsetHeight - 100;
    const sectionHeight = section.offsetHeight;

    if (window.scrollY >= sectionTop && window.scrollY < sectionTop + sectionHeight) {
      current = section.getAttribute("id");
    }
  });

  navLinks.forEach((link) => {
    link.classList.remove("active-link");
    if (link.getAttribute("href") === `#${current}`) {
      link.classList.add("active-link");
    }
  });
});

// ===== TESTIMONIALS SLIDER =====
const testimonialCards = document.querySelectorAll(".testimonial__card");
const prevBtn = document.querySelector(".testimonial__nav--prev");
const nextBtn = document.querySelector(".testimonial__nav--next");
let currentTestimonial = 0;

function showTestimonial(index) {
  testimonialCards.forEach((card, i) => {
    card.classList.remove("active");
    if (i === index) {
      card.classList.add("active");
    }
  });
}

function nextTestimonial() {
  currentTestimonial = (currentTestimonial + 1) % testimonialCards.length;
  showTestimonial(currentTestimonial);
}

function prevTestimonial() {
  currentTestimonial = (currentTestimonial - 1 + testimonialCards.length) % testimonialCards.length;
  showTestimonial(currentTestimonial);
}

if (nextBtn && prevBtn) {
  nextBtn.addEventListener("click", nextTestimonial);
  prevBtn.addEventListener("click", prevTestimonial);
}

// Auto-rotate testimonials every 5 seconds
setInterval(nextTestimonial, 5000);

// ===== SCROLL ANIMATIONS =====
const observerOptions = {
  threshold: 0.1,
  rootMargin: "0px 0px -50px 0px",
};

const observer = new IntersectionObserver((entries) => {
  entries.forEach((entry) => {
    if (entry.isIntersecting) {
      entry.target.classList.add("animate-on-scroll");
    }
  });
}, observerOptions);

// Observe elements for scroll animations
document.querySelectorAll(".class__card, .trainer__card, .program__card, .news__card").forEach((el) => {
  observer.observe(el);
});

// ===== LAZY LOADING FOR IMAGES =====
const images = document.querySelectorAll('img[loading="lazy"]');

if ("IntersectionObserver" in window) {
  const imageObserver = new IntersectionObserver((entries, observer) => {
    entries.forEach((entry) => {
      if (entry.isIntersecting) {
        const img = entry.target;
        img.src = img.src;
        img.classList.remove("loading");
        imageObserver.unobserve(img);
      }
    });
  });

  images.forEach((img) => {
    img.classList.add("loading");
    imageObserver.observe(img);
  });
}

// ===== FORM VALIDATION (if forms are added later) =====
function validateEmail(email) {
  const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
  return re.test(email);
}

function validatePhone(phone) {
  const re = /^[\+]?[1-9][\d]{0,15}$/;
  return re.test(phone.replace(/\s/g, ""));
}

// ===== PERFORMANCE OPTIMIZATION =====
// Debounce function for scroll events
function debounce(func, wait) {
  let timeout;
  return function executedFunction(...args) {
    const later = () => {
      clearTimeout(timeout);
      func(...args);
    };
    clearTimeout(timeout);
    timeout = setTimeout(later, wait);
  };
}

// Apply debouncing to scroll events
const debouncedScrollHandler = debounce(() => {
  // Header scroll effect
  if (window.scrollY > 100) {
    header.classList.add("scrolled");
  } else {
    header.classList.remove("scrolled");
  }

  // Active navigation link
  let current = "";
  sections.forEach((section) => {
    const sectionTop = section.offsetTop - header.offsetHeight - 100;
    const sectionHeight = section.offsetHeight;

    if (window.scrollY >= sectionTop && window.scrollY < sectionTop + sectionHeight) {
      current = section.getAttribute("id");
    }
  });

  navLinks.forEach((link) => {
    link.classList.remove("active-link");
    if (link.getAttribute("href") === `#${current}`) {
      link.classList.add("active-link");
    }
  });
}, 10);

window.addEventListener("scroll", debouncedScrollHandler);

// ===== ACCESSIBILITY IMPROVEMENTS =====
// Skip to main content link
const skipLink = document.createElement("a");
skipLink.href = "#main";
skipLink.textContent = "Skip to main content";
skipLink.className = "skip-link";
skipLink.style.cssText = `
    position: absolute;
    top: -40px;
    left: 6px;
    background: var(--primary-color);
    color: white;
    padding: 8px;
    text-decoration: none;
    z-index: 10000;
    transition: top 0.3s;
`;
skipLink.addEventListener("focus", () => {
  skipLink.style.top = "6px";
});
skipLink.addEventListener("blur", () => {
  skipLink.style.top = "-40px";
});
document.body.insertBefore(skipLink, document.body.firstChild);

// Add main landmark
const heroSection = document.querySelector(".hero");
if (heroSection) {
  heroSection.id = "main";
  heroSection.setAttribute("role", "main");
}

// ===== ERROR HANDLING =====
window.addEventListener("error", (e) => {
  console.error("JavaScript error:", e.error);
});

// ===== INITIALIZATION =====
document.addEventListener("DOMContentLoaded", () => {
  // Initialize any components that need setup
  console.log("Anchor Dance & Fitness website loaded successfully!");

  // Show first testimonial
  if (testimonialCards.length > 0) {
    showTestimonial(0);
  }

  // Add loading states
  document.body.classList.remove("loading");
});

// ===== UTILITY FUNCTIONS =====
// Check if element is in viewport
function isInViewport(element) {
  const rect = element.getBoundingClientRect();
  return rect.top >= 0 && rect.left >= 0 && rect.bottom <= (window.innerHeight || document.documentElement.clientHeight) && rect.right <= (window.innerWidth || document.documentElement.clientWidth);
}

// Format phone number
function formatPhoneNumber(phoneNumber) {
  const cleaned = phoneNumber.replace(/\D/g, "");
  const match = cleaned.match(/^(\d{3})(\d{3})(\d{4})$/);
  if (match) {
    return "(" + match[1] + ") " + match[2] + "-" + match[3];
  }
  return phoneNumber;
}

// ===== ANALYTICS TRACKING (placeholder) =====
function trackEvent(eventName, eventData = {}) {
  // Placeholder for analytics tracking
  console.log("Event tracked:", eventName, eventData);

  // Example: Google Analytics 4
  // gtag('event', eventName, eventData);
}

// Track button clicks
document.querySelectorAll(".btn").forEach((btn) => {
  btn.addEventListener("click", (e) => {
    const buttonText = e.target.textContent.trim();
    trackEvent("button_click", {
      button_text: buttonText,
      button_location: e.target.closest("section")?.className || "unknown",
    });
  });
});

// Track navigation clicks
document.querySelectorAll(".nav__link").forEach((link) => {
  link.addEventListener("click", (e) => {
    const linkText = e.target.textContent.trim();
    trackEvent("navigation_click", {
      link_text: linkText,
      link_href: e.target.getAttribute("href"),
    });
  });
});
