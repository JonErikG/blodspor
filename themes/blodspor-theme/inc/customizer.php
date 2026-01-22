<?php
/**
 * Blodspor Theme Customizer
 *
 * @package Blodspor_Theme
 */

/**
 * Add postMessage support for site title and description for the Theme Customizer.
 *
 * @param WP_Customize_Manager $wp_customize Theme Customizer object.
 */
function blodspor_customize_register($wp_customize)
{
    $wp_customize->get_setting('blogname')->transport         = 'postMessage';
    $wp_customize->get_setting('blogdescription')->transport  = 'postMessage';
    $wp_customize->get_setting('header_textcolor')->transport = 'postMessage';

    if (isset($wp_customize->selective_refresh)) {
        $wp_customize->selective_refresh->add_partial(
            'blogname',
            array(
                'selector'        => '.site-title a',
                'render_callback' => 'blodspor_customize_partial_blogname',
            )
        );
        $wp_customize->selective_refresh->add_partial(
            'blogdescription',
            array(
                'selector'        => '.site-description',
                'render_callback' => 'blodspor_customize_partial_blogdescription',
            )
        );
    }

    // Add Theme Options Panel
    $wp_customize->add_panel('blodspor_options', array(
        'title'       => __('Blodspor Innstillinger', 'blodspor-theme'),
        'description' => __('Tilpass ditt tema', 'blodspor-theme'),
        'priority'    => 30,
    ));

    // Colors Section
    $wp_customize->add_section('blodspor_colors', array(
        'title'    => __('Farger', 'blodspor-theme'),
        'panel'    => 'blodspor_options',
        'priority' => 10,
    ));

    // Primary Color
    $wp_customize->add_setting('blodspor_primary_color', array(
        'default'           => '#2d5016',
        'sanitize_callback' => 'sanitize_hex_color',
        'transport'         => 'postMessage',
        'capability'        => 'edit_theme_options',
    ));

    $wp_customize->add_control(new WP_Customize_Color_Control(
        $wp_customize,
        'blodspor_primary_color',
        array(
            'label'    => __('Primærfarge', 'blodspor-theme'),
            'section'  => 'blodspor_colors',
            'settings' => 'blodspor_primary_color',
        )
    ));

    // Accent Color
    $wp_customize->add_setting('blodspor_accent_color', array(
        'default'           => '#ff6b35',
        'sanitize_callback' => 'sanitize_hex_color',
        'transport'         => 'postMessage',
        'capability'        => 'edit_theme_options',
    ));

    $wp_customize->add_control(new WP_Customize_Color_Control(
        $wp_customize,
        'blodspor_accent_color',
        array(
            'label'    => __('Aksentfarge', 'blodspor-theme'),
            'section'  => 'blodspor_colors',
            'settings' => 'blodspor_accent_color',
        )
    ));

    // Layout Section
    $wp_customize->add_section('blodspor_layout', array(
        'title'    => __('Layout', 'blodspor-theme'),
        'panel'    => 'blodspor_options',
        'priority' => 20,
    ));

    // Container Width
    $wp_customize->add_setting('blodspor_container_width', array(
        'default'           => '1200',
        'sanitize_callback' => 'absint',
        'transport'         => 'postMessage',
        'capability'        => 'edit_theme_options',
    ));

    $wp_customize->add_control('blodspor_container_width', array(
        'label'       => __('Container bredde (px)', 'blodspor-theme'),
        'section'     => 'blodspor_layout',
        'settings'    => 'blodspor_container_width',
        'type'        => 'number',
        'input_attrs' => array(
            'min'  => 960,
            'max'  => 1600,
            'step' => 10,
        ),
    ));

    // Footer Section
    $wp_customize->add_section('blodspor_footer', array(
        'title'    => __('Footer', 'blodspor-theme'),
        'panel'    => 'blodspor_options',
        'priority' => 30,
    ));

    // Footer Text
    $wp_customize->add_setting('blodspor_footer_text', array(
        'default'           => '',
        'sanitize_callback' => 'wp_kses_post',
        'transport'         => 'postMessage',
        'capability'        => 'edit_theme_options',
    ));

    $wp_customize->add_control('blodspor_footer_text', array(
        'label'    => __('Footer tekst', 'blodspor-theme'),
        'section'  => 'blodspor_footer',
        'settings' => 'blodspor_footer_text',
        'type'     => 'textarea',
    ));

    // Social Links Section
    $wp_customize->add_section('blodspor_social', array(
        'title'    => __('Sosiale Medier', 'blodspor-theme'),
        'panel'    => 'blodspor_options',
        'priority' => 40,
    ));

    $social_networks = array(
        'facebook'  => 'Facebook',
        'twitter'   => 'Twitter',
        'instagram' => 'Instagram',
        'youtube'   => 'YouTube',
        'linkedin'  => 'LinkedIn',
    );

    foreach ($social_networks as $network => $label) {
        $wp_customize->add_setting('blodspor_' . $network . '_url', array(
            'default'           => '',
            'sanitize_callback' => 'esc_url_raw',
            'capability'        => 'edit_theme_options',
        ));

        $wp_customize->add_control('blodspor_' . $network . '_url', array(
            'label'    => $label . ' URL',
            'section'  => 'blodspor_social',
            'settings' => 'blodspor_' . $network . '_url',
            'type'     => 'url',
        ));
    }
}
add_action('customize_register', 'blodspor_customize_register');

/**
 * Render the site title for the selective refresh partial.
 *
 * @return void
 */
function blodspor_customize_partial_blogname()
{
    bloginfo('name');
}

/**
 * Render the site tagline for the selective refresh partial.
 *
 * @return void
 */
function blodspor_customize_partial_blogdescription()
{
    bloginfo('description');
}

/**
 * Binds JS handlers to make Theme Customizer preview reload changes asynchronously.
 */
function blodspor_customize_preview_js()
{
    wp_enqueue_script('blodspor-customizer', get_template_directory_uri() . '/js/customizer.js', array('customize-preview'), '1.0', true);
}
add_action('customize_preview_init', 'blodspor_customize_preview_js');

/**
 * Output custom CSS for Customizer settings
 */
function blodspor_customizer_css()
{
    $primary_color = get_theme_mod('blodspor_primary_color', '#2d5016');
    $accent_color = get_theme_mod('blodspor_accent_color', '#ff6b35');
    $container_width = get_theme_mod('blodspor_container_width', 1200);

    ?>
    <style type="text/css">
        :root {
            --color-primary: <?php echo esc_attr($primary_color); ?>;
            --color-accent: <?php echo esc_attr($accent_color); ?>;
        }
        
        .container {
            max-width: <?php echo esc_attr($container_width); ?>px;
        }
    </style>
    <?php
}
add_action('wp_head', 'blodspor_customizer_css');
