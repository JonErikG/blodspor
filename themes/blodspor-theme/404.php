<?php
/**
 * The template for displaying 404 pages (not found)
 *
 * @package Blodspor_Theme
 */

get_header();
?>

<div class="container">
    <div class="content-area error-404">
        <section class="error-content">
            <header class="page-header text-center">
                <h1 class="page-title"><?php esc_html_e('404', 'blodspor-theme'); ?></h1>
                <p class="error-message"><?php esc_html_e('Oops! Denne siden finnes ikke.', 'blodspor-theme'); ?></p>
            </header>

            <div class="error-suggestions">
                <div class="error-search">
                    <h2><?php esc_html_e('Prøv å søke', 'blodspor-theme'); ?></h2>
                    <?php get_search_form(); ?>
                </div>

                <div class="error-links">
                    <h2><?php esc_html_e('Hurtiglenker', 'blodspor-theme'); ?></h2>
                    <ul>
                        <li><a href="<?php echo esc_url(home_url('/')); ?>"><?php esc_html_e('Gå til forsiden', 'blodspor-theme'); ?></a></li>
                        <?php if (is_user_logged_in()) : ?>
                            <li><a href="<?php echo esc_url( get_permalink( (int) get_option('blodspor_page_dashboard') ) ?: home_url('/blodspor-dashboard') ); ?>"><?php esc_html_e('Dashboard', 'blodspor-theme'); ?></a></li>
                            <li><a href="<?php 
                                $dogs_id = (int) get_option('blodspor_page_dogs');
                                $dogs_link = $dogs_id ? get_permalink($dogs_id) : home_url('/blodspor-hunder');
                                echo esc_url($dogs_link);
                            ?>"><?php esc_html_e('Mine Hunder', 'blodspor-theme'); ?></a></li>
                            <li><a href="<?php 
                                $trails_id = (int) get_option('blodspor_page_trails');
                                $trails_link = $trails_id ? get_permalink($trails_id) : home_url('/blodspor-spor');
                                echo esc_url($trails_link);
                            ?>"><?php esc_html_e('Sporplanlegging', 'blodspor-theme'); ?></a></li>
                        <?php else : ?>
                            <li><a href="<?php echo wp_login_url(); ?>"><?php esc_html_e('Logg inn', 'blodspor-theme'); ?></a></li>
                            <?php if (get_option('users_can_register')) : ?>
                                <li><a href="<?php echo wp_registration_url(); ?>"><?php esc_html_e('Registrer deg', 'blodspor-theme'); ?></a></li>
                            <?php endif; ?>
                        <?php endif; ?>
                    </ul>
                </div>

                <?php if (is_active_sidebar('sidebar-1')) : ?>
                    <div class="error-widgets">
                        <h2><?php esc_html_e('Populært innhold', 'blodspor-theme'); ?></h2>
                        <?php dynamic_sidebar('sidebar-1'); ?>
                    </div>
                <?php endif; ?>
            </div>
        </section>
    </div>
</div>

<?php
get_footer();
