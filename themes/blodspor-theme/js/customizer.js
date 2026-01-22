/**
 * Theme Customizer enhancements for a better user experience.
 */

(function($) {
    'use strict';

    // Site title
    wp.customize('blogname', function(value) {
        value.bind(function(newval) {
            $('.site-title a').text(newval);
        });
    });

    // Site description
    wp.customize('blogdescription', function(value) {
        value.bind(function(newval) {
            $('.site-description').text(newval);
        });
    });

    // Header text color
    wp.customize('header_textcolor', function(value) {
        value.bind(function(newval) {
            if ('blank' === newval) {
                $('.site-title, .site-description').css({
                    'clip': 'rect(1px, 1px, 1px, 1px)',
                    'position': 'absolute'
                });
            } else {
                $('.site-title, .site-description').css({
                    'clip': 'auto',
                    'position': 'relative'
                });
                $('.site-title a, .site-description').css({
                    'color': newval
                });
            }
        });
    });

    // Primary color
    wp.customize('blodspor_primary_color', function(value) {
        value.bind(function(newval) {
            $('body').get(0).style.setProperty('--color-primary', newval);
        });
    });

    // Accent color
    wp.customize('blodspor_accent_color', function(value) {
        value.bind(function(newval) {
            $('body').get(0).style.setProperty('--color-accent', newval);
        });
    });

    // Container width
    wp.customize('blodspor_container_width', function(value) {
        value.bind(function(newval) {
            $('.container').css('max-width', newval + 'px');
        });
    });

    // Footer text
    wp.customize('blodspor_footer_text', function(value) {
        value.bind(function(newval) {
            $('.footer-custom-text').html(newval);
        });
    });

})(jQuery);
