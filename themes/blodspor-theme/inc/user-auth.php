<?php
/**
 * User authentication and registration functions
 *
 * @package Blodspor_Theme
 */

/**
 * Customize login page
 */
function blodspor_login_logo()
{
    ?>
    <style type="text/css">
        #login h1 a, .login h1 a {
            background-image: url(<?php echo get_stylesheet_directory_uri(); ?>/images/logo.png);
            height: 80px;
            width: 320px;
            background-size: contain;
            background-repeat: no-repeat;
            padding-bottom: 30px;
        }
        
        .login form {
            border-radius: 8px;
        }
        
        .login #backtoblog a, .login #nav a {
            color: var(--color-primary, #2d5016) !important;
        }
        
        .wp-core-ui .button-primary {
            background-color: var(--color-primary, #2d5016) !important;
            border-color: var(--color-primary, #2d5016) !important;
            text-shadow: none !important;
        }
        
        .wp-core-ui .button-primary:hover {
            background-color: var(--color-primary-dark, #1a3009) !important;
        }
    </style>
    <?php
}
add_action('login_enqueue_scripts', 'blodspor_login_logo');

/**
 * Change login logo URL
 */
function blodspor_login_logo_url()
{
    return home_url();
}
add_filter('login_headerurl', 'blodspor_login_logo_url');

/**
 * Change login logo title
 */
function blodspor_login_logo_url_title()
{
    return get_bloginfo('name');
}
add_filter('login_headertext', 'blodspor_login_logo_url_title');

/**
 * Add registration link to login page footer
 */
function blodspor_login_footer()
{
    if (get_option('users_can_register')) {
        echo '<p style="text-align: center; margin-top: 20px; padding-top: 20px; border-top: 1px solid #ddd;">';
        echo '<strong>' . esc_html__('Har du ikke en konto ennå?', 'blodspor-theme') . '</strong><br>';
        echo '<a href="' . esc_url(wp_registration_url()) . '" style="color: var(--color-primary, #2d5016); font-weight: bold; text-decoration: none;">';
        echo esc_html__('Klikk her for å registrere deg gratis', 'blodspor-theme');
        echo '</a>';
        echo '</p>';
    }
}
add_action('login_footer', 'blodspor_login_footer');

/**
 * Redirect after login
 */
function blodspor_login_redirect($redirect_to, $request, $user)
{
    // Always redirect to frontend homepage regardless of role
    return home_url('/');
}
add_filter('login_redirect', 'blodspor_login_redirect', 10, 3);

/**
 * Redirect after logout
 */
function blodspor_logout_redirect()
{
    wp_redirect(home_url());
    exit();
}
add_action('wp_logout', 'blodspor_logout_redirect');

/**
 * Hide admin bar for non-admins
 */
function blodspor_hide_admin_bar()
{
    if (!current_user_can('administrator') && !is_admin()) {
        show_admin_bar(false);
    }
}
add_action('after_setup_theme', 'blodspor_hide_admin_bar');

/**
 * Custom registration form shortcode
 */
function blodspor_registration_form()
{
    if (is_user_logged_in()) {
        return '<p>' . __('Du er allerede innlogget.', 'blodspor-theme') . '</p>';
    }

    if (!get_option('users_can_register')) {
        return '<p>' . __('Registrering er for øyeblikket deaktivert.', 'blodspor-theme') . '</p>';
    }

    ob_start();
    ?>
    <div id="registration-message" class="alert" style="display:none;"></div>
    
    <form id="blodspor-registration-form" class="blodspor-form" method="post">
        <div class="form-group">
            <label for="user_login"><?php _e('Brukernavn', 'blodspor-theme'); ?> <span class="required">*</span></label>
            <input type="text" name="user_login" id="user_login" class="form-control" required>
        </div>

        <div class="form-group">
            <label for="user_email"><?php _e('E-post', 'blodspor-theme'); ?> <span class="required">*</span></label>
            <input type="email" name="user_email" id="user_email" class="form-control" required>
        </div>

        <div class="form-group">
            <label for="user_pass"><?php _e('Passord', 'blodspor-theme'); ?> <span class="required">*</span></label>
            <input type="password" name="user_pass" id="user_pass" class="form-control" required>
        </div>

        <div class="form-group">
            <label for="user_pass_confirm"><?php _e('Bekreft passord', 'blodspor-theme'); ?> <span class="required">*</span></label>
            <input type="password" name="user_pass_confirm" id="user_pass_confirm" class="form-control" required>
        </div>

        <div class="form-group">
            <label for="first_name"><?php _e('Fornavn', 'blodspor-theme'); ?></label>
            <input type="text" name="first_name" id="first_name" class="form-control">
        </div>

        <div class="form-group">
            <label for="last_name"><?php _e('Etternavn', 'blodspor-theme'); ?></label>
            <input type="text" name="last_name" id="last_name" class="form-control">
        </div>

        <?php wp_nonce_field('blodspor_registration_nonce', 'blodspor_registration_nonce'); ?>

        <button type="submit" name="submit_registration" class="btn btn-primary btn-large">
            <?php _e('Registrer', 'blodspor-theme'); ?>
        </button>

        <p class="login-link">
            <?php _e('Har du allerede en konto?', 'blodspor-theme'); ?>
            <a href="<?php echo wp_login_url(); ?>"><?php _e('Logg inn', 'blodspor-theme'); ?></a>
        </p>
    </form>
    <?php
    return ob_get_clean();
}
add_shortcode('blodspor_register', 'blodspor_registration_form');

/**
 * Process registration form
 */
function blodspor_process_registration()
{
    if (isset($_POST['submit_registration'])) {
        
        // Verify nonce
        if (!wp_verify_nonce($_POST['blodspor_registration_nonce'], 'blodspor_registration_nonce')) {
            wp_die(__('Sikkerhetskontroll feilet', 'blodspor-theme'));
        }

        // Sanitize input
        $username = sanitize_user($_POST['user_login']);
        $email = sanitize_email($_POST['user_email']);
        $password = $_POST['user_pass'];
        $password_confirm = $_POST['user_pass_confirm'];
        $first_name = sanitize_text_field($_POST['first_name']);
        $last_name = sanitize_text_field($_POST['last_name']);

        // Validation
        $errors = array();

        if (empty($username) || empty($email) || empty($password)) {
            $errors[] = __('Alle obligatoriske felt må fylles ut.', 'blodspor-theme');
        }

        if ($password !== $password_confirm) {
            $errors[] = __('Passordene stemmer ikke overens.', 'blodspor-theme');
        }

        if (strlen($password) < 8) {
            $errors[] = __('Passordet må være minst 8 tegn langt.', 'blodspor-theme');
        }

        if (username_exists($username)) {
            $errors[] = __('Dette brukernavnet er allerede i bruk.', 'blodspor-theme');
        }

        if (!is_email($email)) {
            $errors[] = __('Ugyldig e-postadresse.', 'blodspor-theme');
        }

        if (email_exists($email)) {
            $errors[] = __('Denne e-postadressen er allerede registrert.', 'blodspor-theme');
        }

        if (!empty($errors)) {
            foreach ($errors as $error) {
                echo '<div class="alert alert-error">' . esc_html($error) . '</div>';
            }
            return;
        }

        // Create user
        $user_id = wp_create_user($username, $password, $email);

        if (is_wp_error($user_id)) {
            echo '<div class="alert alert-error">' . esc_html($user_id->get_error_message()) . '</div>';
        } else {
            // Update user meta
            wp_update_user(array(
                'ID' => $user_id,
                'first_name' => $first_name,
                'last_name' => $last_name,
                'display_name' => $first_name . ' ' . $last_name,
            ));

            // Auto login
            wp_set_current_user($user_id);
            wp_set_auth_cookie($user_id);

            // Redirect to frontend homepage after registration
            wp_redirect(home_url('/'));
            exit;
        }
    }
}
add_action('init', 'blodspor_process_registration');

/**
 * Custom login form shortcode
 */
function blodspor_login_form()
{
    if (is_user_logged_in()) {
        return '<p>' . __('Du er allerede innlogget.', 'blodspor-theme') . ' <a href="' . wp_logout_url(home_url()) . '">' . __('Logg ut', 'blodspor-theme') . '</a></p>';
    }

    ob_start();
    
    wp_login_form(array(
        'echo' => true,
        'redirect' => home_url('/'),
        'form_id' => 'blodspor-loginform',
        'label_username' => __('Brukernavn eller e-post', 'blodspor-theme'),
        'label_password' => __('Passord', 'blodspor-theme'),
        'label_remember' => __('Husk meg', 'blodspor-theme'),
        'label_log_in' => __('Logg inn', 'blodspor-theme'),
        'remember' => true,
    ));

    echo '<p class="register-link">';
    echo __('Har du ikke en konto?', 'blodspor-theme');
    echo ' <a href="' . wp_registration_url() . '">' . __('Registrer deg', 'blodspor-theme') . '</a>';
    echo '</p>';

    return ob_get_clean();
}
add_shortcode('blodspor_login', 'blodspor_login_form');
