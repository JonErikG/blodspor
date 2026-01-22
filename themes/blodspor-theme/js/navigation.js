/**
 * Navigation functionality
 * Handles mobile menu, dropdowns, and scroll behavior
 */

document.addEventListener('DOMContentLoaded', function() {
    'use strict';

    // Mobile Menu Toggle
    const mobileMenuToggle = document.querySelector('.mobile-menu-toggle');
    const siteNavigation = document.querySelector('.main-navigation');
    const body = document.body;

    function toggleMobileMenu(evt) {
        if (evt) {
            evt.preventDefault();
        }
        // Krev innlogging for å åpne menyen (vis beskjed for utloggede)
        const isLoggedIn = document.body.classList.contains('logged-in');
        if (!isLoggedIn) {
            // Reset aria-expanded in case den var satt
            mobileMenuToggle.setAttribute('aria-expanded', 'false');
            // Enkel beskjed til bruker
            alert('Du må være innlogget for å bruke menyen.');
            return;
        }
        const isExpanded = mobileMenuToggle.getAttribute('aria-expanded') === 'true';

        mobileMenuToggle.setAttribute('aria-expanded', !isExpanded);
        siteNavigation.classList.toggle('menu-open');
        siteNavigation.classList.toggle('active');
        body.classList.toggle('menu-open');

        // Update button text
        const buttonText = mobileMenuToggle.querySelector('span');
        if (buttonText) {
            buttonText.textContent = isExpanded ? '☰' : '✕';
        }
    }

    if (mobileMenuToggle && siteNavigation) {
        mobileMenuToggle.addEventListener('click', toggleMobileMenu);
        mobileMenuToggle.addEventListener('touchstart', toggleMobileMenu, { passive: false });
    }

    // Close mobile menu when clicking outside
    function closeMobileMenu() {
        if (siteNavigation && (siteNavigation.classList.contains('menu-open') || siteNavigation.classList.contains('active'))) {
            siteNavigation.classList.remove('menu-open');
            siteNavigation.classList.remove('active');
            body.classList.remove('menu-open');

            if (mobileMenuToggle) {
                mobileMenuToggle.setAttribute('aria-expanded', 'false');
                const buttonText = mobileMenuToggle.querySelector('span');
                if (buttonText) {
                    buttonText.textContent = '☰';
                }
            }
        }
    }

    function outsideMenuHandler(event) {
        if (!event.target.closest('.main-navigation') &&
            !event.target.closest('.mobile-menu-toggle')) {
            closeMobileMenu();
        }
    }

    document.addEventListener('click', outsideMenuHandler);
    document.addEventListener('touchstart', outsideMenuHandler);

    // Dropdown Menu Handling
    const menuItemsWithChildren = document.querySelectorAll('.menu-item-has-children');

    menuItemsWithChildren.forEach(function(item) {
        const link = item.querySelector('a');
        const submenu = item.querySelector('.sub-menu');

        if (link && submenu) {
            // Add aria attributes
            link.setAttribute('aria-haspopup', 'true');
            link.setAttribute('aria-expanded', 'false');

            // Toggle on click (for mobile)
            link.addEventListener('click', function(e) {
                if (window.innerWidth <= 768) {
                    e.preventDefault();
                    
                    const isExpanded = this.getAttribute('aria-expanded') === 'true';
                    this.setAttribute('aria-expanded', !isExpanded);
                    item.classList.toggle('menu-open');
                }
            });

            // Hover for desktop
            item.addEventListener('mouseenter', function() {
                if (window.innerWidth > 768) {
                    link.setAttribute('aria-expanded', 'true');
                }
            });

            item.addEventListener('mouseleave', function() {
                if (window.innerWidth > 768) {
                    link.setAttribute('aria-expanded', 'false');
                }
            });
        }
    });

    // Sticky Header on Scroll
    const siteHeader = document.querySelector('.site-header');
    let lastScrollTop = 0;

    if (siteHeader) {
        window.addEventListener('scroll', function() {
            const scrollTop = window.pageYOffset || document.documentElement.scrollTop;

            // Add/remove sticky class
            if (scrollTop > 100) {
                siteHeader.classList.add('sticky');
            } else {
                siteHeader.classList.remove('sticky');
            }

            // Hide header on scroll down, show on scroll up
            if (scrollTop > lastScrollTop && scrollTop > 200) {
                siteHeader.classList.add('header-hidden');
            } else {
                siteHeader.classList.remove('header-hidden');
            }

            lastScrollTop = scrollTop;
        });
    }

    // Smooth Scroll for Anchor Links
    const anchorLinks = document.querySelectorAll('a[href^="#"]');

    anchorLinks.forEach(function(link) {
        link.addEventListener('click', function(e) {
            const targetId = this.getAttribute('href');
            
            if (targetId === '#') {
                return;
            }

            const targetElement = document.querySelector(targetId);

            if (targetElement) {
                e.preventDefault();

                // Close mobile menu if open
                if (siteNavigation && siteNavigation.classList.contains('menu-open')) {
                    siteNavigation.classList.remove('menu-open');
                    body.classList.remove('menu-open');
                    if (mobileMenuToggle) {
                        mobileMenuToggle.setAttribute('aria-expanded', 'false');
                    }
                }

                // Smooth scroll
                targetElement.scrollIntoView({
                    behavior: 'smooth',
                    block: 'start'
                });

                // Update URL
                history.pushState(null, null, targetId);
            }
        });
    });

    // Skip Link Focus Fix
    const skipLink = document.querySelector('.skip-link');

    if (skipLink) {
        skipLink.addEventListener('click', function(e) {
            const target = document.querySelector(this.getAttribute('href'));

            if (target) {
                e.preventDefault();
                target.setAttribute('tabindex', '-1');
                target.focus();
                target.scrollIntoView({ behavior: 'smooth' });
            }
        });
    }

    // Keyboard Navigation
    document.addEventListener('keydown', function(e) {
        // Escape key closes mobile menu
        if (e.key === 'Escape' && siteNavigation && siteNavigation.classList.contains('menu-open')) {
            siteNavigation.classList.remove('menu-open');
            body.classList.remove('menu-open');
            
            if (mobileMenuToggle) {
                mobileMenuToggle.setAttribute('aria-expanded', 'false');
                mobileMenuToggle.focus();
            }
        }
    });

    // Handle window resize
    let resizeTimer;
    window.addEventListener('resize', function() {
        clearTimeout(resizeTimer);
        resizeTimer = setTimeout(function() {
            // Close mobile menu on resize to desktop
            if (window.innerWidth > 768 && siteNavigation && siteNavigation.classList.contains('menu-open')) {
                siteNavigation.classList.remove('menu-open');
                body.classList.remove('menu-open');
                
                if (mobileMenuToggle) {
                    mobileMenuToggle.setAttribute('aria-expanded', 'false');
                }
            }
        }, 250);
    });

    // Login/Register Modal
    const loginModal = document.getElementById('login-modal');
    const openLoginBtn = document.getElementById('open-login-modal');
    const openLoginHeroBtn = document.getElementById('open-login-modal-hero');
    const openRegisterHeroBtn = document.getElementById('open-register-modal-hero');
    const openRegisterHeaderBtn = document.getElementById('open-register-modal-header');
    const closeLoginBtn = document.getElementById('close-login-modal');
    
    console.log('Login modal elements:', {
        loginModal: loginModal,
        openLoginBtn: openLoginBtn,
        openLoginHeroBtn: openLoginHeroBtn,
        openRegisterHeroBtn: openRegisterHeroBtn,
        openRegisterHeaderBtn: openRegisterHeaderBtn,
        closeLoginBtn: closeLoginBtn
    });
    
    function openLoginModal(showRegister) {
        console.log('openLoginModal called with showRegister:', showRegister);
        if (!loginModal) {
            console.error('loginModal not found!');
            return;
        }
        
        console.log('Modal display before:', loginModal.style.display);
        loginModal.style.display = 'block';
        console.log('Modal display after:', loginModal.style.display);
        console.log('Modal computed style:', window.getComputedStyle(loginModal).display);
        document.body.style.overflow = 'hidden';
        console.log('Body overflow set to hidden');
        
        // Switch to correct tab
        if (showRegister) {
            document.querySelectorAll('.auth-tab').forEach(function(t) {
                t.classList.remove('active');
            });
            document.querySelectorAll('.auth-tab-content').forEach(function(c) {
                c.classList.remove('active');
            });
            
            const registerTab = document.querySelector('.auth-tab[data-tab="register"]');
            const registerContent = document.getElementById('register-tab-content');
            if (registerTab) registerTab.classList.add('active');
            if (registerContent) registerContent.classList.add('active');
        } else {
            // Show login tab (default)
            document.querySelectorAll('.auth-tab').forEach(function(t) {
                t.classList.remove('active');
            });
            document.querySelectorAll('.auth-tab-content').forEach(function(c) {
                c.classList.remove('active');
            });
            
            const loginTab = document.querySelector('.auth-tab[data-tab="login"]');
            const loginContent = document.getElementById('login-tab-content');
            if (loginTab) loginTab.classList.add('active');
            if (loginContent) loginContent.classList.add('active');
        }
    }
    
    if (openLoginBtn) {
        console.log('Adding click event to header login button');
        openLoginBtn.addEventListener('click', function(e) {
            console.log('Header login button clicked!');
            e.preventDefault();
            openLoginModal(false);
        });
    } else {
        console.warn('Header login button not found');
    }
    
    if (openLoginHeroBtn) {
        console.log('Adding click event to hero login button');
        openLoginHeroBtn.addEventListener('click', function(e) {
            console.log('Hero login button clicked!');
            e.preventDefault();
            openLoginModal(false);
        });
    } else {
        console.warn('Hero login button not found');
    }
    
    if (openRegisterHeroBtn) {
        console.log('Adding click event to hero register button');
        openRegisterHeroBtn.addEventListener('click', function(e) {
            console.log('Hero register button clicked!');
            e.preventDefault();
            openLoginModal(true);
        });
    } else {
        console.warn('Hero register button not found');
    }
    
    if (openRegisterHeaderBtn) {
        console.log('Adding click event to header register button');
        openRegisterHeaderBtn.addEventListener('click', function(e) {
            console.log('Header register button clicked!');
            e.preventDefault();
            openLoginModal(true);
        });
    } else {
        console.warn('Header register button not found');
    }
    
    if (closeLoginBtn && loginModal) {
        closeLoginBtn.addEventListener('click', function() {
            loginModal.style.display = 'none';
            document.body.style.overflow = '';
        });
    }
    
    // Close modal when clicking outside
    if (loginModal) {
        window.addEventListener('click', function(e) {
            if (e.target === loginModal) {
                loginModal.style.display = 'none';
                document.body.style.overflow = '';
            }
        });
    }
    
    // Auth tabs switching
    const authTabs = document.querySelectorAll('.auth-tab');
    authTabs.forEach(function(tab) {
        tab.addEventListener('click', function() {
            const targetTab = this.getAttribute('data-tab');
            
            // Remove active class from all tabs and contents
            document.querySelectorAll('.auth-tab').forEach(function(t) {
                t.classList.remove('active');
            });
            document.querySelectorAll('.auth-tab-content').forEach(function(c) {
                c.classList.remove('active');
            });
            
            // Add active class to clicked tab and corresponding content
            this.classList.add('active');
            document.getElementById(targetTab + '-tab-content').classList.add('active');
        });
    });
    
    // Validate password confirmation on register form
    const registerForm = document.getElementById('register-form-modal');
    if (registerForm) {
        registerForm.addEventListener('submit', function(e) {
            const password = document.getElementById('user_pass_reg').value;
            const confirmPassword = document.getElementById('user_pass_confirm_reg').value;
            
            if (password !== confirmPassword) {
                e.preventDefault();
                alert('Passordene stemmer ikke overens. Vennligst prøv igjen.');
                return false;
            }
        });
    }

});
