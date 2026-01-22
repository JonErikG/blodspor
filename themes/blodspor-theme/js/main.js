/**
 * Main theme JavaScript
 * General functionality and enhancements
 */

(function($) {
    'use strict';

    // Document ready
    $(document).ready(function() {
        
        // Fade in animations on scroll
        initScrollAnimations();

        // Initialize forms
        initForms();

        // Initialize tooltips
        initTooltips();

        // Initialize image lazy loading
        initLazyLoading();

        // Back to top button
        initBackToTop();
    });

    /**
     * Scroll Animations
     */
    function initScrollAnimations() {
        const animatedElements = document.querySelectorAll('.fade-in, .slide-in, .zoom-in');

        if ('IntersectionObserver' in window) {
            const observer = new IntersectionObserver(function(entries) {
                entries.forEach(function(entry) {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('animated');
                        observer.unobserve(entry.target);
                    }
                });
            }, {
                threshold: 0.1,
                rootMargin: '0px 0px -50px 0px'
            });

            animatedElements.forEach(function(el) {
                observer.observe(el);
            });
        } else {
            // Fallback: just show all elements
            animatedElements.forEach(function(el) {
                el.classList.add('animated');
            });
        }
    }

    /**
     * Form Enhancements
     */
    function initForms() {
        // Registration form
        $('#blodspor-registration-form').on('submit', function(e) {
            e.preventDefault();

            const $form = $(this);
            const $submitBtn = $form.find('button[type="submit"]');
            const $message = $('#registration-message');

            // Disable button
            $submitBtn.prop('disabled', true).text('Registrerer...');

            // Get form data
            const formData = {
                action: 'blodspor_register',
                nonce: blodsporTheme.registrationNonce,
                username: $form.find('#user_login').val(),
                email: $form.find('#user_email').val(),
                password: $form.find('#user_pass').val(),
                password_confirm: $form.find('#user_pass_confirm').val(),
                first_name: $form.find('#first_name').val(),
                last_name: $form.find('#last_name').val()
            };

            // Submit via AJAX
            $.ajax({
                url: blodsporTheme.ajaxUrl,
                type: 'POST',
                data: formData,
                success: function(response) {
                    if (response.success) {
                        $message.removeClass('alert-error').addClass('alert-success')
                            .text(response.data.message).show();
                        
                        // Redirect after delay
                        setTimeout(function() {
                            window.location.href = response.data.redirect;
                        }, 1000);
                    } else {
                        $message.removeClass('alert-success').addClass('alert-error')
                            .text(response.data.message).show();
                        $submitBtn.prop('disabled', false).text('Registrer');
                    }
                },
                error: function() {
                    $message.removeClass('alert-success').addClass('alert-error')
                        .text('Det oppsto en feil. Vennligst prøv igjen.').show();
                    $submitBtn.prop('disabled', false).text('Registrer');
                }
            });
        });

        // Contact form
        $('.contact-form').on('submit', function(e) {
            e.preventDefault();

            const $form = $(this);
            const $submitBtn = $form.find('button[type="submit"]');
            const $message = $form.find('.form-message');

            $submitBtn.prop('disabled', true).text('Sender...');

            const formData = {
                action: 'blodspor_contact',
                nonce: blodsporTheme.contactNonce,
                name: $form.find('input[name="name"]').val(),
                email: $form.find('input[name="email"]').val(),
                subject: $form.find('input[name="subject"]').val(),
                message: $form.find('textarea[name="message"]').val()
            };

            $.ajax({
                url: blodsporTheme.ajaxUrl,
                type: 'POST',
                data: formData,
                success: function(response) {
                    if (response.success) {
                        $message.removeClass('alert-error').addClass('alert-success')
                            .text(response.data.message).show();
                        $form[0].reset();
                    } else {
                        $message.removeClass('alert-success').addClass('alert-error')
                            .text(response.data.message).show();
                    }
                    $submitBtn.prop('disabled', false).text('Send');
                },
                error: function() {
                    $message.removeClass('alert-success').addClass('alert-error')
                        .text('Det oppsto en feil. Vennligst prøv igjen.').show();
                    $submitBtn.prop('disabled', false).text('Send');
                }
            });
        });

        // Password visibility toggle
        $('.password-toggle').on('click', function() {
            const $input = $(this).siblings('input');
            const type = $input.attr('type') === 'password' ? 'text' : 'password';
            $input.attr('type', type);
            $(this).text(type === 'password' ? '👁️' : '🙈');
        });
    }

    /**
     * Tooltips
     */
    function initTooltips() {
        $('[data-tooltip]').each(function() {
            const $el = $(this);
            const tooltipText = $el.data('tooltip');

            $el.on('mouseenter', function() {
                const $tooltip = $('<div class="tooltip">' + tooltipText + '</div>');
                $('body').append($tooltip);

                const offset = $el.offset();
                const elWidth = $el.outerWidth();
                const tooltipWidth = $tooltip.outerWidth();

                $tooltip.css({
                    top: offset.top - $tooltip.outerHeight() - 10,
                    left: offset.left + (elWidth / 2) - (tooltipWidth / 2)
                }).addClass('show');
            });

            $el.on('mouseleave', function() {
                $('.tooltip').remove();
            });
        });
    }

    /**
     * Lazy Loading Images
     */
    function initLazyLoading() {
        if ('loading' in HTMLImageElement.prototype) {
            // Native lazy loading
            const images = document.querySelectorAll('img[loading="lazy"]');
            images.forEach(img => {
                img.src = img.dataset.src || img.src;
            });
        } else {
            // Fallback for older browsers
            const images = document.querySelectorAll('img[data-src]');
            
            const imageObserver = new IntersectionObserver(function(entries) {
                entries.forEach(function(entry) {
                    if (entry.isIntersecting) {
                        const img = entry.target;
                        img.src = img.dataset.src;
                        img.classList.add('loaded');
                        imageObserver.unobserve(img);
                    }
                });
            });

            images.forEach(img => imageObserver.observe(img));
        }
    }

    /**
     * Back to Top Button
     */
    function initBackToTop() {
        // Create button if it doesn't exist
        if ($('.back-to-top').length === 0) {
            $('body').append('<button class="back-to-top" aria-label="Tilbake til toppen">↑</button>');
        }

        const $backToTop = $('.back-to-top');

        $(window).on('scroll', function() {
            if ($(this).scrollTop() > 300) {
                $backToTop.addClass('show');
            } else {
                $backToTop.removeClass('show');
            }
        });

        $backToTop.on('click', function() {
            $('html, body').animate({ scrollTop: 0 }, 600);
        });
    }

    /**
     * Utility: Debounce function
     */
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

    /**
     * Window resize handler
     */
    const handleResize = debounce(function() {
        // Update any size-dependent elements
        console.log('Window resized');
    }, 250);

    $(window).on('resize', handleResize);

})(jQuery);
