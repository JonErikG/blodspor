    </main><!-- #primary -->

    <footer id="colophon" class="site-footer">
        <div class="container">
            <?php if (is_active_sidebar('footer-1') || is_active_sidebar('footer-2') || is_active_sidebar('footer-3') || is_active_sidebar('footer-4')) : ?>
                <div class="footer-widgets">
                    <?php for ($i = 1; $i <= 4; $i++) : ?>
                        <?php if (is_active_sidebar('footer-' . $i)) : ?>
                            <div class="footer-widget-area">
                                <?php dynamic_sidebar('footer-' . $i); ?>
                            </div>
                        <?php endif; ?>
                    <?php endfor; ?>
                </div>
            <?php endif; ?>

            <div class="footer-bottom">
                <div class="footer-info">
                    <p>
                        &copy; <?php echo date('Y'); ?> 
                        <a href="<?php echo esc_url(home_url('/')); ?>">
                            <?php bloginfo('name'); ?>
                        </a>
                        <?php esc_html_e('- Alle rettigheter reservert', 'blodspor-theme'); ?>
                    </p>
                    
                    <?php if (has_nav_menu('footer')) : ?>
                        <nav class="footer-navigation">
                            <?php
                            wp_nav_menu(array(
                                'theme_location' => 'footer',
                                'menu_class'     => 'footer-menu',
                                'container'      => false,
                                'depth'          => 1,
                            ));
                            ?>
                        </nav>
                    <?php endif; ?>
                </div>
                
                <div class="footer-credits">
                    <p>
                        <?php
                        printf(
                            esc_html__('Design: %s', 'blodspor-theme'),
                            'Jon Erik Grøset'
                        );
                        ?>
                    </p>
                </div>
            </div>
        </div>
    </footer><!-- #colophon -->
</div><!-- #page -->

<!-- Login/Register Modal -->
<?php if (!is_user_logged_in()) : ?>
<div id="login-modal" class="blodspor-modal" style="display:none;">
    <div class="modal-content modal-auth">
        <span class="close" id="close-login-modal">&times;</span>
        <h2><?php esc_html_e('Velkommen til Blodspor', 'blodspor-theme'); ?></h2>
        
        <div class="auth-tabs">
            <button class="auth-tab active" data-tab="login"><?php esc_html_e('Logg inn', 'blodspor-theme'); ?></button>
            <?php if (get_option('users_can_register')) : ?>
            <button class="auth-tab" data-tab="register"><?php esc_html_e('Registrer deg', 'blodspor-theme'); ?></button>
            <?php endif; ?>
        </div>
        
        <div id="login-tab-content" class="auth-tab-content active">
            <p class="auth-intro"><?php esc_html_e('Logg inn for å få tilgang til alle funksjoner', 'blodspor-theme'); ?></p>
            <form action="<?php echo esc_url(wp_login_url()); ?>" method="post" class="auth-form">
                <div class="form-group">
                    <label for="log"><?php esc_html_e('Brukernavn eller e-post', 'blodspor-theme'); ?></label>
                    <input type="text" name="log" id="log" class="form-control" required>
                </div>
                <div class="form-group">
                    <label for="pwd"><?php esc_html_e('Passord', 'blodspor-theme'); ?></label>
                    <input type="password" name="pwd" id="pwd" class="form-control" required>
                </div>
                <div class="form-group form-check">
                    <label>
                        <input type="checkbox" name="rememberme" value="forever">
                        <?php esc_html_e('Husk meg', 'blodspor-theme'); ?>
                    </label>
                </div>
                <input type="hidden" name="redirect_to" value="<?php echo esc_url(home_url()); ?>">
                <button type="submit" class="button button-primary button-large" style="width: 100%;">
                    <?php esc_html_e('Logg inn', 'blodspor-theme'); ?>
                </button>
                <p class="form-footer">
                    <a href="<?php echo esc_url(wp_lostpassword_url()); ?>"><?php esc_html_e('Glemt passord?', 'blodspor-theme'); ?></a>
                </p>
            </form>
        </div>
        
        <?php if (get_option('users_can_register')) : ?>
        <div id="register-tab-content" class="auth-tab-content">
            <p class="auth-intro"><?php esc_html_e('Opprett en gratis konto for å komme i gang', 'blodspor-theme'); ?></p>
            <form action="<?php echo esc_url(wp_registration_url()); ?>" method="post" class="auth-form" id="register-form-modal">
                <div class="form-group">
                    <label for="user_login_reg"><?php esc_html_e('Brukernavn', 'blodspor-theme'); ?> *</label>
                    <input type="text" name="user_login" id="user_login_reg" class="form-control" required>
                </div>
                <div class="form-group">
                    <label for="user_email_reg"><?php esc_html_e('E-post', 'blodspor-theme'); ?> *</label>
                    <input type="email" name="user_email" id="user_email_reg" class="form-control" required>
                </div>
                <div class="form-group">
                    <label for="user_pass_reg"><?php esc_html_e('Passord', 'blodspor-theme'); ?> *</label>
                    <input type="password" name="user_pass" id="user_pass_reg" class="form-control" required>
                </div>
                <div class="form-group">
                    <label for="user_pass_confirm_reg"><?php esc_html_e('Bekreft passord', 'blodspor-theme'); ?> *</label>
                    <input type="password" name="user_pass_confirm" id="user_pass_confirm_reg" class="form-control" required>
                </div>
                <?php wp_nonce_field('blodspor_registration_nonce', 'blodspor_registration_nonce'); ?>
                <button type="submit" name="submit_registration" class="button button-primary button-large" style="width: 100%;">
                    <?php esc_html_e('Registrer deg gratis', 'blodspor-theme'); ?>
                </button>
            </form>
        </div>
        <?php endif; ?>
    </div>
</div>
<?php endif; ?>

<?php wp_footer(); ?>

</body>
</html>
