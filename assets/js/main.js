/**
 * Glowwell.com — Global Frontend JavaScript
 */

document.addEventListener('DOMContentLoaded', () => {
    // 1. Mobile Menu Toggling
    const hamburger = document.querySelector('.hamburger');
    const navMenu = document.querySelector('.nav-menu');

    if (hamburger && navMenu) {
        hamburger.addEventListener('click', () => {
            navMenu.classList.toggle('active');
            hamburger.classList.toggle('active');
            // Toggle hamburger bars to 'X' shape via style
            const spans = hamburger.querySelectorAll('span');
            if (hamburger.classList.contains('active')) {
                spans[0].style.transform = 'rotate(45deg) translate(5px, 5px)';
                spans[1].style.opacity = '0';
                spans[2].style.transform = 'rotate(-45deg) translate(6px, -6px)';
            } else {
                spans[0].style.transform = 'none';
                spans[1].style.opacity = '1';
                spans[2].style.transform = 'none';
            }
        });
    }

    // 2. Mobile Dropdowns expansion
    const menuItemsWithSub = document.querySelectorAll('.nav-item');
    menuItemsWithSub.forEach(item => {
        const link = item.querySelector('.nav-link');
        const submenu = item.querySelector('.dropdown-menu');
        
        if (submenu && link && window.innerWidth <= 992) {
            link.addEventListener('click', (e) => {
                // If it has a submenu, toggle it
                e.preventDefault();
                item.classList.toggle('active-submenu');
            });
        }
    });

    // 3. Search Bar Toggle
    const searchToggle = document.querySelector('.search-toggle-btn');
    const searchOverlay = document.getElementById('search-overlay-bar');

    if (searchToggle && searchOverlay) {
        searchToggle.addEventListener('click', (e) => {
            e.stopPropagation();
            searchOverlay.classList.toggle('active');
        });

        // Close search when clicking outside
        document.addEventListener('click', (e) => {
            if (!searchOverlay.contains(e.target) && e.target !== searchToggle) {
                searchOverlay.classList.remove('active');
            }
        });
    }

    // 4. Homepage Hero Slider
    const slides = document.querySelectorAll('.hero-slide');
    const prevBtn = document.querySelector('.slider-arrow.prev');
    const nextBtn = document.querySelector('.slider-arrow.next');
    let currentSlide = 0;
    let slideInterval;

    if (slides.length > 0) {
        function showSlide(index) {
            slides.forEach(slide => slide.classList.remove('active'));
            currentSlide = (index + slides.length) % slides.length;
            slides[currentSlide].classList.add('active');
        }

        function nextSlide() {
            showSlide(currentSlide + 1);
        }

        function prevSlide() {
            showSlide(currentSlide - 1);
        }

        // Auto transition
        function startInterval() {
            slideInterval = setInterval(nextSlide, 6000); // 6 seconds per slide
        }

        function stopInterval() {
            clearInterval(slideInterval);
        }

        if (nextBtn && prevBtn) {
            nextBtn.addEventListener('click', () => {
                stopInterval();
                nextSlide();
                startInterval();
            });

            prevBtn.addEventListener('click', () => {
                stopInterval();
                prevSlide();
                startInterval();
            });
        }

        // Initialize slider
        showSlide(0);
        startInterval();
    }

    // 5. Client-Side Form Validations (Contact & Careers)
    const forms = document.querySelectorAll('form[data-validate]');
    forms.forEach(form => {
        form.addEventListener('submit', (e) => {
            let isValid = true;
            const requiredFields = form.querySelectorAll('[required]');

            requiredFields.forEach(field => {
                if (!field.value.trim()) {
                    isValid = false;
                    field.classList.add('is-invalid');
                    field.style.borderColor = '#e53e3e';
                } else {
                    field.classList.remove('is-invalid');
                    field.style.borderColor = '';
                }

                // Email validation helper
                if (field.type === 'email' && field.value.trim()) {
                    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
                    if (!emailRegex.test(field.value.trim())) {
                        isValid = false;
                        field.classList.add('is-invalid');
                        field.style.borderColor = '#e53e3e';
                    }
                }
            });

            if (!isValid) {
                e.preventDefault();
                alert('Please fill out all required fields correctly.');
            }
        });
    });

    // 6. Caution Notice Popup Modal Handling
    const cautionModal = document.getElementById('caution-modal');
    const closeBtnX = document.getElementById('caution-close-x');

    if (cautionModal) {
        const isDismissed = sessionStorage.getItem('caution_notice_dismissed');
        if (!isDismissed) {
            // Display modal after a tiny delay for a polished entry
            setTimeout(() => {
                cautionModal.style.display = 'flex';
                // Trigger transition animation by adding active class on next paint
                requestAnimationFrame(() => {
                    cautionModal.classList.add('active');
                });
            }, 500);
        }

        const dismissModal = () => {
            cautionModal.classList.remove('active');
            // Wait for transitions to finish before setting display none
            setTimeout(() => {
                cautionModal.style.display = 'none';
                sessionStorage.setItem('caution_notice_dismissed', 'true');
            }, 300);
        };

        if (closeBtnX) {
            closeBtnX.addEventListener('click', dismissModal);
        }

        // Close on clicking outside of the modal card
        cautionModal.addEventListener('click', (e) => {
            if (e.target === cautionModal) {
                dismissModal();
            }
        });
    }
});
