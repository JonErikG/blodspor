<?php
/**
 * AJAX handlers for theme functionality
 *
 * @package Blodspor_Theme
 */

// Security check
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Handle AJAX user registration
 */
function blodspor_ajax_register()
{
    // Check if nonce is set
    if (!isset($_POST['nonce']) || empty($_POST['nonce'])) {
        wp_send_json_error(array('message' => __('Nonce mangler. Vennligst last siden på nytt.', 'blodspor-theme')));
    }
    
    // Verify nonce
    if (!wp_verify_nonce($_POST['nonce'], 'blodspor_registration_nonce')) {
        wp_send_json_error(array('message' => __('Sikkerhetskontroll feilet. Vennligst last siden på nytt og prøv igjen.', 'blodspor-theme')));
    }

    // Sanitize input
    $username = sanitize_user($_POST['username']);
    $email = sanitize_email($_POST['email']);
    $password = $_POST['password'];
    $password_confirm = $_POST['password_confirm'];

    // Validation
    if (empty($username) || empty($email) || empty($password)) {
        wp_send_json_error(array('message' => __('Alle felt må fylles ut.', 'blodspor-theme')));
    }

    if ($password !== $password_confirm) {
        wp_send_json_error(array('message' => __('Passordene stemmer ikke overens.', 'blodspor-theme')));
    }

    if (strlen($password) < 8) {
        wp_send_json_error(array('message' => __('Passordet må være minst 8 tegn langt.', 'blodspor-theme')));
    }

    if (username_exists($username)) {
        wp_send_json_error(array('message' => __('Dette brukernavnet er allerede i bruk.', 'blodspor-theme')));
    }

    if (!is_email($email)) {
        wp_send_json_error(array('message' => __('Ugyldig e-postadresse.', 'blodspor-theme')));
    }

    if (email_exists($email)) {
        wp_send_json_error(array('message' => __('Denne e-postadressen er allerede registrert.', 'blodspor-theme')));
    }

    // Create user
    $user_id = wp_create_user($username, $password, $email);

    if (is_wp_error($user_id)) {
        wp_send_json_error(array('message' => $user_id->get_error_message()));
    }

    // Auto login
    wp_set_current_user($user_id);
    wp_set_auth_cookie($user_id);

    wp_send_json_success(array(
        'message' => __('Registrering vellykket!', 'blodspor-theme'),
        'redirect' => admin_url('admin.php?page=blodspor-trening')
    ));
}
add_action('wp_ajax_nopriv_blodspor_register', 'blodspor_ajax_register');

/**
 * Handle AJAX login
 */
function blodspor_ajax_login()
{
    // Check if nonce is set
    if (!isset($_POST['nonce']) || empty($_POST['nonce'])) {
        wp_send_json_error(array('message' => __('Nonce mangler. Vennligst last siden på nytt.', 'blodspor-theme')));
    }
    
    // Verify nonce
    if (!wp_verify_nonce($_POST['nonce'], 'blodspor_login_nonce')) {
        wp_send_json_error(array('message' => __('Sikkerhetskontroll feilet. Vennligst last siden på nytt og prøv igjen.', 'blodspor-theme')));
    }

    $credentials = array(
        'user_login'    => sanitize_user($_POST['username']),
        'user_password' => $_POST['password'],
        'remember'      => isset($_POST['remember']) ? true : false,
    );

    $user = wp_signon($credentials, false);

    if (is_wp_error($user)) {
        wp_send_json_error(array('message' => __('Ugyldig brukernavn eller passord.', 'blodspor-theme')));
    }

    wp_send_json_success(array(
        'message' => __('Innlogging vellykket!', 'blodspor-theme'),
        'redirect' => admin_url('admin.php?page=blodspor-trening')
    ));
}
add_action('wp_ajax_nopriv_blodspor_login', 'blodspor_ajax_login');

/**
 * Handle contact form submission
 */
function blodspor_ajax_contact_form()
{
    // Check if nonce is set
    if (!isset($_POST['nonce']) || empty($_POST['nonce'])) {
        wp_send_json_error(array('message' => __('Nonce mangler. Vennligst last siden på nytt.', 'blodspor-theme')));
    }
    
    // Verify nonce
    if (!wp_verify_nonce($_POST['nonce'], 'blodspor_contact_nonce')) {
        wp_send_json_error(array('message' => __('Sikkerhetskontroll feilet. Vennligst last siden på nytt og prøv igjen.', 'blodspor-theme')));
    }

    // Sanitize input
    $name = sanitize_text_field($_POST['name']);
    $email = sanitize_email($_POST['email']);
    $subject = sanitize_text_field($_POST['subject']);
    $message = sanitize_textarea_field($_POST['message']);

    // Validation
    if (empty($name) || empty($email) || empty($message)) {
        wp_send_json_error(array('message' => __('Alle felt må fylles ut.', 'blodspor-theme')));
    }

    if (!is_email($email)) {
        wp_send_json_error(array('message' => __('Ugyldig e-postadresse.', 'blodspor-theme')));
    }

    // Send email
    $to = get_option('admin_email');
    $subject = !empty($subject) ? $subject : __('Ny kontaktmelding', 'blodspor-theme');
    $body = sprintf(
        __('Navn: %s%sE-post: %s%sMelding:%s%s', 'blodspor-theme'),
        $name,
        "\n\n",
        $email,
        "\n\n",
        "\n",
        $message
    );
    $headers = array('Content-Type: text/plain; charset=UTF-8', 'From: ' . $name . ' <' . $email . '>');

    $sent = wp_mail($to, $subject, $body, $headers);

    if ($sent) {
        wp_send_json_success(array('message' => __('Takk for din henvendelse! Vi vil svare deg så snart som mulig.', 'blodspor-theme')));
    } else {
        wp_send_json_error(array('message' => __('Det oppsto en feil ved sending av meldingen. Vennligst prøv igjen.', 'blodspor-theme')));
    }
}
add_action('wp_ajax_nopriv_blodspor_contact', 'blodspor_ajax_contact_form');
add_action('wp_ajax_blodspor_contact', 'blodspor_ajax_contact_form');

/**
 * Get user stats for dashboard
 */
function blodspor_ajax_get_user_stats()
{
    if (!is_user_logged_in()) {
        wp_send_json_error(array('message' => __('Du må være innlogget.', 'blodspor-theme')));
    }

    // Get stats from plugin
    if (class_exists('Blodspor_Training')) {
        $training = new Blodspor_Training();
        $stats = array(
            'total_sessions' => $training->get_user_session_count(),
            'total_distance' => $training->get_total_distance_tracked(),
            'active_dogs' => $training->get_active_dog_count(),
        );

        wp_send_json_success($stats);
    } else {
        wp_send_json_error(array('message' => __('Plugin er ikke aktiv.', 'blodspor-theme')));
    }
}
add_action('wp_ajax_blodspor_get_stats', 'blodspor_ajax_get_user_stats');

/**
 * AJAX test endpoint for debugging
 */
function blodspor_ajax_test_connection()
{
    wp_send_json_success(array(
        'message' => 'AJAX connection test successful',
        'timestamp' => current_time('Y-m-d H:i:s'),
        'wordpress_version' => get_bloginfo('version'),
        'ajax_url' => admin_url('admin-ajax.php')
    ));
}
add_action('wp_ajax_nopriv_blodspor_test', 'blodspor_ajax_test_connection');
add_action('wp_ajax_blodspor_test', 'blodspor_ajax_test_connection');
