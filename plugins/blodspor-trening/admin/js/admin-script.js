// Blodspor Trening Admin JavaScript
// Dette scriptet håndterer generell funksjonalitet som er felles for alle admin-sider

jQuery(document).ready(function($) {
    'use strict';
    
    console.log('Blodspor Trening Admin JS lastet');
    
    // Global error handler for AJAX
    $(document).ajaxError(function(event, jqxhr, settings, thrownError) {
        if (jqxhr.status === 403) {
            alert('Tilgang nektet. Logg inn på nytt.');
        } else if (jqxhr.status === 0) {
            console.error('Nettverksfeil - sjekk internettforbindelsen');
        } else {
            console.error('AJAX-feil:', thrownError);
        }
    });
    
    // Modal window click outside to close
    $(window).on('click', function(event) {
        if ($(event.target).hasClass('blodspor-modal')) {
            $(event.target).hide();
        }
    });
    
    // Escape key closes modal
    $(document).on('keyup', function(e) {
        if (e.key === 'Escape') {
            $('.blodspor-modal').hide();
        }
    });
    
    // Confirm before leaving page with unsaved changes
    let formChanged = false;
    
    $('form input, form textarea, form select').on('change', function() {
        formChanged = true;
    });
    
    $('form').on('submit', function() {
        formChanged = false;
    });
    
    $(window).on('beforeunload', function() {
        if (formChanged) {
            return 'Du har ulagrede endringer. Er du sikker på at du vil forlate siden?';
        }
    });
    
    // Helper: Format date
    window.blodsporFormatDate = function(dateString) {
        const date = new Date(dateString);
        const options = { 
            year: 'numeric', 
            month: 'long', 
            day: 'numeric',
            hour: '2-digit',
            minute: '2-digit'
        };
        return date.toLocaleDateString('nb-NO', options);
    };
    
    // Helper: Format duration
    window.blodsporFormatDuration = function(minutes) {
        if (minutes < 60) {
            return minutes + ' minutter';
        }
        const hours = Math.floor(minutes / 60);
        const mins = minutes % 60;
        return hours + ' timer' + (mins > 0 ? ' ' + mins + ' minutter' : '');
    };
    
    // Helper: Get difficulty text
    window.blodsporGetDifficultyText = function(difficulty) {
        const difficultyMap = {
            'easy': 'Lett',
            'medium': 'Middels',
            'hard': 'Vanskelig'
        };
        return difficultyMap[difficulty] || difficulty;
    };
    
    // Helper: Get level text
    window.blodsporGetLevelText = function(level) {
        const levelMap = {
            'beginner': 'Nybegynner',
            'intermediate': 'Viderekommen',
            'advanced': 'Avansert'
        };
        return levelMap[level] || level;
    };
    
    // Toast notification system
    window.blodsporShowToast = function(message, type = 'success') {
        const toast = $('<div>')
            .addClass('blodspor-toast blodspor-toast-' + type)
            .text(message)
            .appendTo('body');
        
        setTimeout(function() {
            toast.addClass('show');
        }, 100);
        
        setTimeout(function() {
            toast.removeClass('show');
            setTimeout(function() {
                toast.remove();
            }, 300);
        }, 3000);
    };
    
    // Add toast CSS if not exists
    if ($('#blodspor-toast-css').length === 0) {
        $('<style id="blodspor-toast-css">')
            .text(`
                .blodspor-toast {
                    position: fixed;
                    bottom: 20px;
                    right: 20px;
                    padding: 15px 20px;
                    background: #fff;
                    border-radius: 8px;
                    box-shadow: 0 4px 12px rgba(0,0,0,0.15);
                    z-index: 100001;
                    opacity: 0;
                    transform: translateY(20px);
                    transition: all 0.3s ease;
                }
                .blodspor-toast.show {
                    opacity: 1;
                    transform: translateY(0);
                }
                .blodspor-toast-success {
                    border-left: 4px solid #46b450;
                }
                .blodspor-toast-error {
                    border-left: 4px solid #dc3232;
                }
                .blodspor-toast-info {
                    border-left: 4px solid #2271b1;
                }
            `)
            .appendTo('head');
    }
    
    // Loading spinner
    window.blodsporShowLoading = function(element) {
        $(element).addClass('blodspor-loading').prop('disabled', true);
    };
    
    window.blodsporHideLoading = function(element) {
        $(element).removeClass('blodspor-loading').prop('disabled', false);
    };
    
    console.log('Blodspor Admin JS initialisert');
});
