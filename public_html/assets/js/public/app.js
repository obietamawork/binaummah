/**
 * Public Frontend JavaScript - BMT Bina Ummah
 * Menggunakan vanilla JS dengan jQuery untuk DOM manipulation
 */

// Tunggu hingga DOM dan jQuery siap
$(document).ready(function() {

    // Initialize public frontend
    initPublicFrontend();

    // Setup smooth scrolling
    setupSmoothScrolling();

    // Setup form enhancements
    setupFormEnhancements();

    // Setup lazy loading untuk gambar
    setupLazyLoading();

    // Setup notification system
    setupNotificationSystem();
});

/**
 * Initialize public frontend functionality
 */
function initPublicFrontend() {
    console.log('Bina Ummah - Public Frontend Initialized');

    // Add loading class to body
    $('body').addClass('loaded');

    // Setup donation form if exists
    if ($('#donation-form').length > 0) {
        setupDonationForm();
    }

    // Setup swiper if exists (exclude documentation swipers)
    if ($('.swiper').not('.docs-carousel, .media-swiper').length > 0) {
        setupSwiper();
    }
}


/**
 * Setup smooth scrolling untuk anchor links
 */
function setupSmoothScrolling() {
    $('a[href^="#"]').on('click', function(e) {
        e.preventDefault();

        const target = $(this.getAttribute('href'));
        if (target.length) {
            $('html, body').animate({
                scrollTop: target.offset().top - 80 // offset untuk sticky navbar
            }, 800);
        }
    });
}

/**
 * Setup form enhancements
 */
function setupFormEnhancements() {
    // Validation untuk input yang required
    $('input[required], textarea[required], select[required]').on('blur', function() {
        const $this = $(this);

        if ($this.val().trim() === '') {
            $this.addClass('form-error');
            showValidationError($this, 'Field ini wajib diisi');
        } else {
            $this.removeClass('form-error');
            hideValidationError($this);
        }
    });

    // Email validation
    $('input[type="email"]').on('blur', function() {
        const $this = $(this);
        const email = $this.val().trim();
        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

        if (email && !emailRegex.test(email)) {
            $this.addClass('form-error');
            showValidationError($this, 'Format email tidak valid');
        } else {
            $this.removeClass('form-error');
            hideValidationError($this);
        }
    });

    // Phone validation untuk Indonesia
    $('input[type="tel"]').on('blur', function() {
        const $this = $(this);
        const phone = $this.val().trim();
        const phoneRegex = /^(\+62|62|0)[2-9][0-9]{7,11}$/;

        if (phone && !phoneRegex.test(phone)) {
            $this.addClass('form-error');
            showValidationError($this, 'Format nomor telepon tidak valid');
        } else {
            $this.removeClass('form-error');
            hideValidationError($this);
        }
    });
}

/**
 * Show validation error
 */
function showValidationError($element, message) {
    const errorId = $element.attr('id') + '-error';

    // Remove existing error
    $('#' + errorId).remove();

    // Add error message
    $element.after('<div id="' + errorId + '" class="text-red-500 text-sm mt-1">' + message + '</div>');
}

/**
 * Hide validation error
 */
function hideValidationError($element) {
    const errorId = $element.attr('id') + '-error';
    $('#' + errorId).remove();
}

/**
 * Setup lazy loading untuk gambar
 */
function setupLazyLoading() {
    if ('IntersectionObserver' in window) {
        const imageObserver = new IntersectionObserver((entries, observer) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    const img = entry.target;
                    img.src = img.dataset.src;
                    img.classList.remove('lazy-load');
                    imageObserver.unobserve(img);
                }
            });
        });

        document.querySelectorAll('img[data-src]').forEach(img => {
            imageObserver.observe(img);
        });
    }
}

/**
 * Setup donation form
 */
function setupDonationForm() {
    // Format currency input
    $('input[data-currency]').on('input', function() {
        let value = this.value.replace(/[^0-9]/g, '');
        if (value) {
            value = parseInt(value).toLocaleString('id-ID');
            this.value = 'Rp ' + value;
        }
    });

    // Donation amount buttons
    $('.donation-amount-btn').on('click', function() {
        const amount = $(this).data('amount');
        const formatted = 'Rp ' + parseInt(amount).toLocaleString('id-ID');
        $('input[data-currency]').val(formatted);

        // Update active state
        $('.donation-amount-btn').removeClass('bg-primary-500 text-white').addClass('bg-gray-100 text-gray-700');
        $(this).removeClass('bg-gray-100 text-gray-700').addClass('bg-primary-500 text-white');
    });
}

/**
 * Setup Swiper carousel
 */
function setupSwiper() {
    // Default Swiper untuk umum, KECUALI hero di beranda (diinisialisasi khusus di beranda.js)
    // Exclude hero swipers (now using .hero-clean-swiper) to avoid double init
    $('.swiper').not('.docs-carousel, .media-swiper, .hero-swiper, .hero-clean-swiper').each(function() {
        // Skip if already initialized
        if (this.swiper) return;

        const swiper = new Swiper(this, {
            loop: true,
            autoplay: {
                delay: 5000,
                disableOnInteraction: false,
            },
            pagination: {
                el: this.querySelector('.swiper-pagination'),
                clickable: true,
            },
            navigation: {
                nextEl: this.querySelector('.swiper-button-next'),
                prevEl: this.querySelector('.swiper-button-prev'),
            },
            breakpoints: {
                640: {
                    slidesPerView: 1,
                    spaceBetween: 20,
                },
                768: {
                    slidesPerView: 2,
                    spaceBetween: 30,
                },
                1024: {
                    slidesPerView: 3,
                    spaceBetween: 40,
                },
            }
        });
    });

    // Instagram-style post Swipers untuk dokumentasi
    setupInstagramSwipers();
}

/**
 * Setup Instagram-style Swipers untuk setiap post
 */
function setupInstagramSwipers() {
    // Initialize semua post swipers
    $('.post-swiper').each(function() {
        const swiperContainer = this;
        const swiperClass = '.' + $(this).attr('class').split(' ')[0];

        new Swiper(swiperContainer, {
            pagination: {
                el: swiperContainer.querySelector('.swiper-pagination'),
                clickable: true,
                bulletClass: 'swiper-pagination-bullet',
                bulletActiveClass: 'swiper-pagination-bullet-active',
                renderBullet: function (index, className) {
                    return '<span class="' + className + ' w-2 h-2 bg-white bg-opacity-50 rounded-full mx-1 cursor-pointer transition-all duration-200"></span>';
                },
            },
            navigation: {
                nextEl: swiperContainer.querySelector('.swiper-button-next'),
                prevEl: swiperContainer.querySelector('.swiper-button-prev'),
            },
            loop: false,
            spaceBetween: 0,
            slidesPerView: 1,
            grabCursor: true,
            touchRatio: 1,
            threshold: 10,
            followFinger: true,
            shortSwipes: true,
            longSwipes: true,
            longSwipesRatio: 0.5,
            longSwipesMs: 300,
            on: {
                slideChange: function () {
                    // Styling bullet aktif/inaktif kini dikendalikan via CSS
                    // (.swiper-pagination-bullet & .swiper-pagination-bullet-active)
                }
            }
        });
    });
}

/**
 * Setup notification system
 */
function setupNotificationSystem() {
    window.showNotification = function(message, type = 'success', duration = 5000) {
        const notification = $(`
            <div class="notification ${type}">
                <div class="flex items-center justify-between">
                    <div class="flex items-center">
                        <div class="flex-shrink-0">
                            ${type === 'success' ?
                                '<svg class="h-5 w-5 text-green-400" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path></svg>' :
                                '<svg class="h-5 w-5 text-red-400" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"></path></svg>'
                            }
                        </div>
                        <div class="ml-3">
                            <p class="text-sm font-medium">${message}</p>
                        </div>
                    </div>
                    <button class="notification-close ml-4">
                        <svg class="h-4 w-4" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd"></path>
                        </svg>
                    </button>
                </div>
            </div>
        `);

        $('body').append(notification);

        // Auto remove
        setTimeout(() => {
            notification.fadeOut(300, () => notification.remove());
        }, duration);

        // Manual close
        notification.find('.notification-close').on('click', () => {
            notification.fadeOut(300, () => notification.remove());
        });
    };
}

/**
 * Show loading overlay
 */
function showLoading() {
    const loading = $(`
        <div class="loading-overlay">
            <div class="loading-spinner"></div>
        </div>
    `);
    $('body').append(loading);
}

/**
 * Hide loading overlay
 */
function hideLoading() {
    $('.loading-overlay').fadeOut(300, function() {
        $(this).remove();
    });
}

/**
 * Utility function untuk format currency
 */
function formatCurrency(amount) {
    return 'Rp ' + parseInt(amount).toLocaleString('id-ID');
}

/**
 * Utility function untuk format date Indonesia
 */
function formatDateID(date) {
    const options = {
        weekday: 'long',
        year: 'numeric',
        month: 'long',
        day: 'numeric'
    };
    return new Date(date).toLocaleDateString('id-ID', options);
}
