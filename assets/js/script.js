// ===== ANCHOR DANCE & FITNESS - CUSTOM JAVASCRIPT =====
// Bootstrap 5.3+ Integration with Enhanced Functionality
// Cache-busting version: 20250922121724

document.addEventListener("DOMContentLoaded", function () {
  console.log("Anchor Dance & Fitness website loaded successfully! Version: 20250922121724");

  // Test Bootstrap modal functionality
  const modal = document.getElementById("contactModal");
  if (modal) {
    console.log("Contact modal found:", modal);
    // Test if Bootstrap modal is available
    if (typeof bootstrap !== "undefined" && bootstrap.Modal) {
      console.log("Bootstrap Modal is available");
    } else {
      console.error("Bootstrap Modal is not available");
    }
  } else {
    console.error("Contact modal not found");
  }

  // Debug hero buttons specifically
  const heroButtons = document.querySelectorAll(".hero-buttons button");
  console.log(`Found ${heroButtons.length} hero buttons:`, heroButtons);

  heroButtons.forEach((button, index) => {
    console.log(`Hero button ${index + 1}:`, button);
    console.log(`- Classes:`, button.className);
    console.log(`- Data attributes:`, button.dataset);
    console.log(`- Visible:`, button.offsetParent !== null);
    console.log(`- Computed style pointer-events:`, window.getComputedStyle(button).pointerEvents);
    console.log(`- Computed style cursor:`, window.getComputedStyle(button).cursor);
    console.log(`- Computed style z-index:`, window.getComputedStyle(button).zIndex);

    // Test if button is clickable
    button.addEventListener("mouseenter", function () {
      console.log(`Mouse entered button ${index + 1}`);
    });

    button.addEventListener("click", function (e) {
      console.log(`Button ${index + 1} clicked!`, e);
    });
  });

  // Initialize all components
  initNavbar();
  initScrollAnimations();
  initTestimonials();
  initContactForm();
  initLazyLoading();
  initSmoothScrolling();
  initHeroCarousel();
  initContactModal();
  initTrainerModals();
  initNewsletterForm();

  // Fallback modal trigger for buttons
  initModalFallback();
});

// ===== NAVBAR FUNCTIONALITY =====
function initNavbar() {
  const navbar = document.querySelector(".navbar-custom");
  const navToggler = document.querySelector(".navbar-toggler");
  const navCollapse = document.querySelector(".navbar-collapse");

  // Sticky navbar on scroll
  window.addEventListener("scroll", function () {
    if (window.scrollY > 100) {
      navbar.classList.add("scrolled");
    } else {
      navbar.classList.remove("scrolled");
    }
  });

  // Close mobile menu when clicking on a link
  document.querySelectorAll(".nav-link").forEach((link) => {
    link.addEventListener("click", () => {
      if (navCollapse.classList.contains("show")) {
        navToggler.click();
      }
    });
  });

  // Active navigation link highlighting
  const sections = document.querySelectorAll("section[id]");
  const navLinks = document.querySelectorAll(".nav-link");

  window.addEventListener("scroll", function () {
    let current = "";

    sections.forEach((section) => {
      const sectionTop = section.offsetTop - navbar.offsetHeight - 100;
      const sectionHeight = section.offsetHeight;

      if (window.scrollY >= sectionTop && window.scrollY < sectionTop + sectionHeight) {
        current = section.getAttribute("id");
      }
    });

    navLinks.forEach((link) => {
      link.classList.remove("active");
      if (link.getAttribute("href") === `#${current}`) {
        link.classList.add("active");
      }
    });
  });
}

// ===== SMOOTH SCROLLING =====
function initSmoothScrolling() {
  document.querySelectorAll('a[href^="#"]').forEach((anchor) => {
    anchor.addEventListener("click", function (e) {
      e.preventDefault();
      const target = document.querySelector(this.getAttribute("href"));
      if (target) {
        const navbar = document.querySelector(".navbar-custom");
        const headerHeight = navbar.offsetHeight;
        const targetPosition = target.offsetTop - headerHeight;

        window.scrollTo({
          top: targetPosition,
          behavior: "smooth",
        });
      }
    });
  });
}

// ===== SCROLL ANIMATIONS =====
function initScrollAnimations() {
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
  document.querySelectorAll(".class-card, .trainer-card, .program-card, .news-card, .testimonial-card").forEach((el) => {
    observer.observe(el);
  });
}

// ===== TESTIMONIALS SLIDER =====
function initTestimonials() {
  const testimonialCards = document.querySelectorAll(".testimonial-card");
  const prevBtn = document.querySelector(".testimonial-prev");
  const nextBtn = document.querySelector(".testimonial-next");
  let currentTestimonial = 0;

  if (testimonialCards.length === 0) return;

  function showTestimonial(index) {
    testimonialCards.forEach((card, i) => {
      card.style.display = i === index ? "block" : "none";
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

  if (nextBtn) nextBtn.addEventListener("click", nextTestimonial);
  if (prevBtn) prevBtn.addEventListener("click", prevTestimonial);

  // Auto-rotate testimonials every 5 seconds
  setInterval(nextTestimonial, 5000);

  // Show first testimonial
  showTestimonial(0);
}

// ===== CONTACT FORM =====
function initContactForm() {
  const contactForm = document.getElementById("contactForm");

  if (contactForm) {
    contactForm.addEventListener("submit", function (e) {
      e.preventDefault();

      // Get form data
      const formData = new FormData(contactForm);

      // Validate form
      const formObject = {};
      formData.forEach((value, key) => {
        formObject[key] = value;
      });

      if (validateForm(formObject)) {
        // Show loading state
        const submitBtn = contactForm.querySelector('button[type="submit"]');
        const originalText = submitBtn.textContent;
        submitBtn.textContent = "Sending...";
        submitBtn.disabled = true;

        // Submit form to PHP handler
        fetch("form-handler.php", {
          method: "POST",
          body: formData,
        })
          .then((response) => response.json())
          .then((data) => {
            if (data.success) {
              // Redirect to thank you page
              window.location.href = "thank-you.html";
            } else {
              // Show error message
              showAlert(data.message, "danger");
            }
          })
          .catch((error) => {
            console.error("Error:", error);
            showAlert("Sorry, there was an error sending your message. Please try again.", "danger");
          })
          .finally(() => {
            // Reset button
            submitBtn.textContent = originalText;
            submitBtn.disabled = false;
          });
      }
    });
  }
}

// ===== FORM VALIDATION =====
function validateForm(data) {
  const errors = [];

  // Name validation
  if (!data.name || data.name.trim().length < 2) {
    errors.push("Please enter a valid name");
  }

  // Email validation
  const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
  if (!data.email || !emailRegex.test(data.email)) {
    errors.push("Please enter a valid email address");
  }

  // Phone validation (optional)
  if (data.phone && data.phone.trim().length > 0) {
    const phoneRegex = /^[\+]?[1-9][\d]{0,15}$/;
    if (!phoneRegex.test(data.phone.replace(/\s/g, ""))) {
      errors.push("Please enter a valid phone number");
    }
  }

  // Message validation
  if (!data.message || data.message.trim().length < 10) {
    errors.push("Please enter a message with at least 10 characters");
  }

  if (errors.length > 0) {
    showAlert(errors.join("<br>"), "danger");
    return false;
  }

  return true;
}

// ===== ALERT SYSTEM =====
function showAlert(message, type = "info") {
  // Remove existing alerts
  const existingAlerts = document.querySelectorAll(".alert");
  existingAlerts.forEach((alert) => alert.remove());

  // Create new alert
  const alertDiv = document.createElement("div");
  alertDiv.className = `alert alert-${type} alert-dismissible fade show`;
  alertDiv.innerHTML = `
        ${message}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    `;

  // Insert at top of page
  const container = document.querySelector(".container");
  if (container) {
    container.insertBefore(alertDiv, container.firstChild);
  }

  // Auto-dismiss after 5 seconds
  setTimeout(() => {
    if (alertDiv.parentNode) {
      alertDiv.remove();
    }
  }, 5000);
}

// ===== LAZY LOADING =====
function initLazyLoading() {
  const images = document.querySelectorAll('img[loading="lazy"]');

  if ("IntersectionObserver" in window) {
    const imageObserver = new IntersectionObserver((entries, observer) => {
      entries.forEach((entry) => {
        if (entry.isIntersecting) {
          const img = entry.target;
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
}

// ===== UTILITY FUNCTIONS =====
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

function isInViewport(element) {
  const rect = element.getBoundingClientRect();
  return rect.top >= 0 && rect.left >= 0 && rect.bottom <= (window.innerHeight || document.documentElement.clientHeight) && rect.right <= (window.innerWidth || document.documentElement.clientWidth);
}

// ===== ANALYTICS TRACKING =====
function trackEvent(eventName, eventData = {}) {
  console.log("Event tracked:", eventName, eventData);

  // Google Analytics 4 integration
  if (typeof gtag !== "undefined") {
    gtag("event", eventName, eventData);
  }
}

// Track button clicks
document.addEventListener("click", function (e) {
  if (e.target.matches(".btn")) {
    const buttonText = e.target.textContent.trim();
    trackEvent("button_click", {
      button_text: buttonText,
      button_location: e.target.closest("section")?.className || "unknown",
    });
  }
});

// Track navigation clicks
document.addEventListener("click", function (e) {
  if (e.target.matches(".nav-link")) {
    const linkText = e.target.textContent.trim();
    trackEvent("navigation_click", {
      link_text: linkText,
      link_href: e.target.getAttribute("href"),
    });
  }
});

// ===== ERROR HANDLING =====
window.addEventListener("error", function (e) {
  console.error("JavaScript error:", e.error);
});

// ===== PERFORMANCE OPTIMIZATION =====
// Debounce scroll events
const debouncedScrollHandler = debounce(() => {
  // Any scroll-based functionality can be added here
}, 10);

window.addEventListener("scroll", debouncedScrollHandler);

// ===== HERO CAROUSEL FUNCTIONALITY =====
function initHeroCarousel() {
  const images = document.querySelectorAll(".hero-image");
  const indicators = document.querySelectorAll(".indicator");
  let currentSlide = 0;
  let slideInterval;

  // Auto-rotate images every 4 seconds
  function startCarousel() {
    slideInterval = setInterval(() => {
      nextSlide();
    }, 3000);
  }

  // Stop auto-rotation
  function stopCarousel() {
    clearInterval(slideInterval);
  }

  // Go to next slide
  function nextSlide() {
    images[currentSlide].classList.remove("active");
    indicators[currentSlide].classList.remove("active");

    currentSlide = (currentSlide + 1) % images.length;

    images[currentSlide].classList.add("active");
    indicators[currentSlide].classList.add("active");
  }

  // Go to specific slide
  function goToSlide(slideIndex) {
    images[currentSlide].classList.remove("active");
    indicators[currentSlide].classList.remove("active");

    currentSlide = slideIndex;

    images[currentSlide].classList.add("active");
    indicators[currentSlide].classList.add("active");
  }

  // Add click event listeners to indicators
  indicators.forEach((indicator, index) => {
    indicator.addEventListener("click", () => {
      goToSlide(index);
      stopCarousel();
      startCarousel(); // Restart auto-rotation
    });
  });

  // Pause carousel on hover
  const carousel = document.querySelector(".hero-image-carousel");
  if (carousel) {
    carousel.addEventListener("mouseenter", stopCarousel);
    carousel.addEventListener("mouseleave", startCarousel);
  }

  // Start the carousel
  startCarousel();
}

// ===== CONTACT MODAL FUNCTIONALITY =====
function initContactModal() {
  const contactForm = document.getElementById("contactForm");
  const modal = document.getElementById("contactModal");

  if (!contactForm || !modal) return;

  // Form submission handler
  contactForm.addEventListener("submit", function (e) {
    e.preventDefault();

    // Get form data
    const formData = new FormData(contactForm);
    const data = {
      name: formData.get("name"),
      phone: formData.get("phone"),
      email: formData.get("email"),
      interest: formData.get("interest"),
      message: formData.get("message"),
    };

    // Validate form
    if (!validateContactForm(data)) {
      return;
    }

    // Show loading state
    const submitBtn = contactForm.querySelector('button[type="submit"]');
    const originalText = submitBtn.textContent;
    submitBtn.textContent = "Sending...";
    submitBtn.disabled = true;

    // Simulate form submission (replace with actual API call)
    setTimeout(() => {
      // Reset form
      contactForm.reset();

      // Show success message
      showModalMessage("Thank you for your interest! We'll get back to you soon.", "success");

      // Reset button
      submitBtn.textContent = originalText;
      submitBtn.disabled = false;

      // Close modal after delay
      setTimeout(() => {
        const modalInstance = bootstrap.Modal.getInstance(modal);
        if (modalInstance) {
          modalInstance.hide();
        }
      }, 2000);
    }, 1500);
  });

  // Form validation
  function validateContactForm(data) {
    let isValid = true;
    const errors = [];

    if (!data.name || data.name.trim().length < 2) {
      errors.push("Please enter a valid name");
      isValid = false;
    }

    if (!data.phone || data.phone.trim().length < 10) {
      errors.push("Please enter a valid phone number");
      isValid = false;
    }

    if (!data.email || !isValidEmail(data.email)) {
      errors.push("Please enter a valid email address");
      isValid = false;
    }

    if (!data.interest) {
      errors.push("Please select an area of interest");
      isValid = false;
    }

    if (!isValid) {
      showModalMessage(errors.join("<br>"), "error");
    }

    return isValid;
  }

  // Email validation
  function isValidEmail(email) {
    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    return emailRegex.test(email);
  }

  // Show modal message
  function showModalMessage(message, type) {
    // Remove existing alerts
    const existingAlert = modal.querySelector(".alert");
    if (existingAlert) {
      existingAlert.remove();
    }

    // Create new alert
    const alert = document.createElement("div");
    alert.className = `alert alert-${type === "success" ? "success" : "danger"} alert-dismissible fade show`;
    alert.innerHTML = `
      ${message}
      <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    `;

    // Insert alert at the top of modal body
    const modalBody = modal.querySelector(".modal-body");
    modalBody.insertBefore(alert, modalBody.firstChild);

    // Auto-dismiss after 5 seconds
    setTimeout(() => {
      if (alert.parentNode) {
        alert.remove();
      }
    }, 5000);
  }

  // Clear form when modal is hidden
  modal.addEventListener("hidden.bs.modal", function () {
    contactForm.reset();
    const existingAlert = modal.querySelector(".alert");
    if (existingAlert) {
      existingAlert.remove();
    }
  });
}

// ===== NEWSLETTER SUBSCRIPTION =====
function initNewsletterForm() {
  const newsletterForm = document.getElementById("newsletterForm");

  if (!newsletterForm) return;

  newsletterForm.addEventListener("submit", function (e) {
    e.preventDefault();

    const emailInput = newsletterForm.querySelector('input[type="email"]');
    const submitBtn = newsletterForm.querySelector('button[type="submit"]');
    const messageDiv = newsletterForm.querySelector(".newsletter-message");

    const email = emailInput.value.trim();

    // Validate email
    if (!isValidEmail(email)) {
      showNewsletterMessage("Please enter a valid email address.", "error");
      return;
    }

    // Show loading state
    const originalText = submitBtn.innerHTML;
    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
    submitBtn.disabled = true;

    // Simulate API call (replace with actual newsletter service)
    setTimeout(() => {
      // Reset button
      submitBtn.innerHTML = originalText;
      submitBtn.disabled = false;

      // Show success message
      showNewsletterMessage("Thank you for subscribing! You'll receive our latest updates soon.", "success");

      // Clear form
      emailInput.value = "";

      // Hide message after 5 seconds
      setTimeout(() => {
        messageDiv.innerHTML = "";
        messageDiv.className = "newsletter-message";
      }, 5000);
    }, 1500);
  });

  function showNewsletterMessage(message, type) {
    const messageDiv = newsletterForm.querySelector(".newsletter-message");
    messageDiv.innerHTML = message;
    messageDiv.className = `newsletter-message ${type === "success" ? "text-success" : "text-danger"}`;
  }

  function isValidEmail(email) {
    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    return emailRegex.test(email);
  }
}

// ===== MODAL FALLBACK FUNCTIONALITY =====
function initModalFallback() {
  // Only add fallback if Bootstrap is not available
  if (typeof bootstrap !== "undefined" && bootstrap.Modal) {
    console.log("Bootstrap Modal is available, skipping fallback");
    return;
  }

  console.log("Bootstrap Modal not available, using fallback");

  // Add click handlers to all buttons that should open the contact modal
  const modalButtons = document.querySelectorAll('[data-bs-target="#contactModal"]');
  const modal = document.getElementById("contactModal");

  if (!modal) {
    console.error("Contact modal not found for fallback");
    return;
  }

  console.log(`Found ${modalButtons.length} modal buttons to add handlers to:`, modalButtons);

  modalButtons.forEach((button, index) => {
    console.log(`Adding fallback click handler to button ${index + 1}:`, button);

    button.addEventListener("click", function (e) {
      e.preventDefault();
      e.stopPropagation();
      console.log(`Modal button ${index + 1} clicked!`, this);

      // Fallback: manually show modal
      modal.style.display = "block";
      modal.classList.add("show");
      document.body.classList.add("modal-open");

      // Add backdrop
      const backdrop = document.createElement("div");
      backdrop.className = "modal-backdrop fade show";
      backdrop.id = "modalBackdrop";
      document.body.appendChild(backdrop);

      // Close modal when clicking backdrop
      backdrop.addEventListener("click", function () {
        closeModal();
      });

      // Close modal when clicking close button
      const closeButtons = modal.querySelectorAll('[data-bs-dismiss="modal"], .btn-close');
      closeButtons.forEach((closeBtn) => {
        closeBtn.addEventListener("click", closeModal);
      });

      function closeModal() {
        modal.style.display = "none";
        modal.classList.remove("show");
        document.body.classList.remove("modal-open");
        const backdrop = document.getElementById("modalBackdrop");
        if (backdrop) {
          backdrop.remove();
        }
      }
    });

    console.log(`Fallback event listener added to button ${index + 1}`);
  });

  console.log(`Added fallback handlers to ${modalButtons.length} modal buttons`);
}

// ===== TRAINER MODAL FUNCTIONALITY =====
function initTrainerModals() {
  const trainerData = {
    akash: {
      name: "Akash More",
      image: "assets/images/trainers/akash-01.webp",
      tags: ["Bollywood", "Zumba"],
      description: `
        <p>For Akash, dance has never just been about steps, it's been a way of life for more than 14 years. From the vibrant beats of Bollywood to the soulful depth of classical forms, his journey has taken him across stages in India and abroad, collaborating with celebrated choreographers and performing in films like Padmavat and Tum Bin 2.</p>
        
        <p>He's also left his mark on popular reality shows such as Dance India Dance and Nach Baliye, sharing his artistry with audiences that number in the millions. Every performance, whether on a global stage or in an intimate workshop, carries his signature blend of passion, precision, and storytelling.</p>
        
        <p>But beyond the spotlight, Akash is a mentor who believes that dance is for everyone, not just performers. His classes are an invitation to let go of hesitation, discover rhythm, and celebrate the joy of movement. Students admire his infectious energy, his ability to make even the toughest choreography feel natural, and his genuine care for each dancer's growth.</p>
        
        <p>At Anchor Dance & Fitness, Akash brings not only his professional mastery but also his belief that dance can transform fitness into freedom, and exercise into pure fun.</p>
      `,
      gallery: ["assets/images/gallery/akash (1).webp", "assets/images/gallery/akash (2).webp", "assets/images/gallery/akash (3).webp", "assets/images/gallery/akash (4).webp", "assets/images/gallery/akash (5).webp"],
    },
    nikita: {
      name: "Nikita Solanki",
      image: "assets/images/trainers/nikitaa.webp",
      tags: ["Yoga", "Sound Therapy"],
      description: `
        <p>A certified Yoga Therapist with advanced training from SVYASA and Sivananda, she has spent nearly a decade guiding people through practices that nurture both body and mind. Her journey has taken her from teaching employees at ISRO and ICICI Bank to appearing on TataSky Fitness and Disney+ Hotstar.</p>
        
        <p>Along the way, she has trained thousands of professionals, guided Indian celebrities like Shraddha Das and Khushali Kumar, and been featured in New Woman magazine and on NatGeo for her unique approach to yoga and cycling. Her work blends the traditional depth of yoga with modern applications for stress relief, body awareness, and overall well-being.</p>
        
        <p>What truly sets her apart is a compassionate approach that makes every session feel safe, personal, and transformative. Whether working with children, neurodivergent adults, or busy professionals seeking balance, she designs practices that are mindful, trauma-informed, and deeply enriching.</p>
        
        <p>At Anchor Dance & Fitness, she brings not only her expertise but also her calm presence and creative energy, helping students meet their fitness goals while discovering yoga as a lifelong companion for resilience and joy.</p>
      `,
      gallery: ["assets/images/gallery/nikita (1).webp", "assets/images/gallery/nikita (2).webp", "assets/images/gallery/nikita (3).webp", "assets/images/gallery/nikita (4).webp", "assets/images/gallery/nikita (5).webp"],
    },
    vinayak: {
      name: "Vinayak Morvekar",
      image: "assets/images/trainers/vinayakaa.webp",
      tags: ["Bollywood", "Zumba"],
      description: `
        <p>From the grand stages of Bollywood award nights to cultural performances across 15+ countries, Vinayak has lived and breathed dance for more than two decades. Trained across a spectrum of styles, including Bollywood, Indian folk, hip-hop, freestyle, and contemporary, he has shared stages with stars like Himesh Reshammiya, Anjana Sukhani, and Sanober Kabir.</p>
        
        <p>His journey includes performing at global events such as the World Military Games in Hyderabad, Star Parivaar Awards, Nach Baliye, and international shows in Dubai, Indonesia, Africa, and beyond.</p>
        
        <p>Beyond the spotlight, he is an inspiring instructor who has led workshops in India and abroad, bringing the joy of dance to countless students. Known for his infectious energy and adaptability, he makes every class feel like a celebration while still focusing on discipline and technique.</p>
        
        <p>At Anchor Dance & Fitness, he blends his vast stage experience with his passion for teaching, ensuring students not only master choreography but also build confidence, expression, and a lifelong love for dance.</p>
      `,
      gallery: ["assets/images/gallery/vinayak (1).webp", "assets/images/gallery/vinayak (2).webp", "assets/images/gallery/vinayak (3).webp", "assets/images/gallery/vinayak (4).webp", "assets/images/gallery/vinayak (5).webp"],
    },
    sachinthi: {
      name: "Sachinthi Bandaranayake",
      image: "assets/images/trainers/sachinthi-bandaranayakeii.webp",
      tags: ["Kathak", "Semi-Classical"],
      description: `
        <p>From the vibrant shores of Sri Lanka to the serene landscapes of Sweden, Sachinthi Bandaranayake carries with her a tapestry of cultural richness. Her dance embodies the disciplined elegance of Indian classical forms while embracing the soulful spirit of Sri Lankan heritage, creating a seamless blend of precision and emotion.</p>
        
        <p>With over a decade of rigorous training under revered gurus, Sachinthi's craft transcends technique alone. Each performance becomes a living narrative — where intricate footwork, expressive gestures, and nuanced storytelling intertwine to reflect centuries of culture and the personal voice of a modern artist.</p>
        
        <p>Her teaching philosophy centers on connecting students not just to movement, but to the rich cultural stories that dance can tell. She believes that classical dance forms are living traditions that can speak to contemporary hearts and minds.</p>
        
        <p>At Anchor Dance & Fitness, Sachinthi brings this unique blend of traditional mastery and modern sensibility, helping students discover the profound joy and discipline of classical dance while honoring its cultural roots.</p>
      `,
      gallery: ["assets/images/gallery/Sachi (1).webp", "assets/images/gallery/Sachi (2).webp", "assets/images/gallery/Sachi (3).webp", "assets/images/gallery/Sachi (4).webp", "assets/images/gallery/Sachi (5).webp"],
    },
  };

  // Add click event listeners to know more buttons
  document.querySelectorAll(".know-more-btn").forEach((button) => {
    button.addEventListener("click", function () {
      const trainerId = this.getAttribute("data-trainer");
      const trainer = trainerData[trainerId];

      if (trainer) {
        // Populate modal content
        document.getElementById("trainerModalName").textContent = trainer.name;
        document.getElementById("trainerModalImage").src = trainer.image;
        document.getElementById("trainerModalImage").alt = trainer.name;
        document.getElementById("trainerModalDescription").innerHTML = trainer.description;

        // Populate tags
        const tagsContainer = document.getElementById("trainerModalTags");
        tagsContainer.innerHTML = "";
        trainer.tags.forEach((tag) => {
          const tagSpan = document.createElement("span");
          tagSpan.className = "instructor-tag me-2";
          tagSpan.textContent = tag;
          tagsContainer.appendChild(tagSpan);
        });

        // Populate gallery
        const galleryContainer = document.getElementById("trainerModalGallery");
        galleryContainer.innerHTML = "";
        trainer.gallery.forEach((imageSrc, index) => {
          const colDiv = document.createElement("div");
          colDiv.className = "col-6 col-md-4 col-lg-3";

          const img = document.createElement("img");
          img.src = imageSrc;
          img.alt = `${trainer.name} - Gallery Image ${index + 1}`;
          img.className = "img-fluid rounded gallery-thumb";
          img.style.cursor = "pointer";
          img.loading = "lazy";

          // Add click event for image preview
          img.addEventListener("click", function () {
            // Create a larger preview modal or lightbox here if desired
            window.open(imageSrc, "_blank");
          });

          colDiv.appendChild(img);
          galleryContainer.appendChild(colDiv);
        });

        // Show the modal
        const modal = new bootstrap.Modal(document.getElementById("trainerModal"));
        modal.show();
      }
    });
  });
}
