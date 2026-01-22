// Blodspor Trening Public JavaScript

jQuery(document).ready(function($) {
    'use strict';
    
    console.log('Blodspor Public JS lastet');
    
    // Initialize tooltips if available
    if (typeof $.fn.tooltip !== 'undefined') {
        $('[data-toggle="tooltip"]').tooltip();
    }
    
    // Smooth scrolling for anchor links
    $('a[href^="#"]').on('click', function(e) {
        const target = $(this.getAttribute('href'));
        if (target.length) {
            e.preventDefault();
            $('html, body').stop().animate({
                scrollTop: target.offset().top - 100
            }, 600);
        }
    });
    
    // Auto-refresh data every 30 seconds if on dashboard
    if ($('.blodspor-dashboard').length > 0) {
        setInterval(function() {
            if (typeof window.blodsporRefreshDashboard === 'function') {
                window.blodsporRefreshDashboard();
            }
        }, 30000);
    }
    
    console.log('Blodspor Public JS initialisert');
});
