<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
    <meta charset="<?php bloginfo('charset'); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <link rel="profile" href="https://gmpg.org/xfn/11">
    <?php wp_head(); ?>
</head>

<body <?php body_class(); ?>>
<?php wp_body_open(); ?>

<div id="page" class="site-container">
    <a class="skip-link screen-reader-text" href="#primary"><?php esc_html_e('Skip to content', 'blodspor-theme'); ?></a>

    <header id="masthead" class="site-header">
        <div class="container">
            <div class="header-container">
                <div class="site-branding">
                    <?php if (has_custom_logo()) : ?>
                        <div class="site-logo">
                            <?php the_custom_logo(); ?>
                        </div>
                    <?php else : ?>
                        <div class="site-logo">🐕</div>
                    <?php endif; ?>
                    
                    <div class="site-identity">
                        <?php if (is_front_page() && is_home()) : ?>
                            <h1 class="site-title">
                                <a href="<?php echo esc_url(home_url('/')); ?>" rel="home">
                                    <?php bloginfo('name'); ?>
                                </a>
                            </h1>
                        <?php else : ?>
                            <p class="site-title">
                                <a href="<?php echo esc_url(home_url('/')); ?>" rel="home">
                                    <?php bloginfo('name'); ?>
                                </a>
                            </p>
                        <?php endif; ?>
                        
                        <?php
                        $description = get_bloginfo('description', 'display');
                        if ($description || is_customize_preview()) :
                            ?>
                            <p class="site-description"><?php echo $description; ?></p>
                        <?php endif; ?>
                    </div>
                </div>

                <nav id="site-navigation" class="main-navigation">
                    <?php
                    wp_nav_menu(array(
                        'theme_location' => 'primary',
                        'menu_id'        => 'primary-menu',
                        'menu_class'     => 'nav-menu',
                        'container'      => false,
                        'fallback_cb'    => 'blodspor_default_menu',
                    ));
                    ?>
                </nav>

                <div class="user-account">
                    <?php if (is_user_logged_in()) : ?>
                        <?php $current_user = wp_get_current_user(); ?>
                        <div class="user-info">
                            <?php echo get_avatar($current_user->ID, 40, '', '', array('class' => 'user-avatar')); ?>
                            <span class="user-name"><?php echo esc_html($current_user->display_name); ?></span>
                        </div>
                        <a href="<?php echo wp_logout_url(home_url()); ?>" class="logout-button">
                            <?php esc_html_e('Logg ut', 'blodspor-theme'); ?>
                        </a>
                    <?php else : ?>
                        <a href="#" id="open-login-modal" class="login-button">
                            <?php esc_html_e('Logg inn', 'blodspor-theme'); ?>
                        </a>
                        <?php if (get_option('users_can_register')) : ?>
                            <a href="#" id="open-register-modal-header" class="btn btn-outline-white">
                                <?php esc_html_e('Registrer', 'blodspor-theme'); ?>
                            </a>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>

                <button class="mobile-menu-toggle" aria-label="<?php esc_attr_e('Toggle menu', 'blodspor-theme'); ?>" aria-controls="site-navigation" aria-expanded="false">
                    <span>☰</span>
                </button>
            </div>
        </div>
    </header>

    <main id="primary" class="site-content">
