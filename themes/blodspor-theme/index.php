<?php
/**
 * The main template file
 *
 * @package Blodspor_Theme
 */

get_header();
?>

<?php if (is_front_page() && is_home()) : ?>
    <!-- Hero Section -->
    <section class="hero-section">
        <div class="container">
            <div class="hero-content fade-in">
                <h1 class="hero-title">
                    <?php esc_html_e('Tren din hund i blodspor', 'blodspor-theme'); ?>
                </h1>
                <p class="hero-subtitle">
                    <?php esc_html_e('En komplett app for GPS-tracking, sporplanlegging og treningsanalyse', 'blodspor-theme'); ?>
                </p>
                <div class="hero-buttons">
                    <?php if (is_user_logged_in()) : ?>
                        <a href="<?php echo esc_url( get_permalink( (int) get_option('blodspor_page_dashboard') ) ?: home_url('/blodspor-dashboard') ); ?>" class="btn btn-accent btn-large">
                            <?php esc_html_e('Gå til Dashboard', 'blodspor-theme'); ?>
                        </a>
                        <a href="<?php echo esc_url( get_permalink( (int) get_option('blodspor_page_sessions') ) ?: home_url('/blodspor-okter') ); ?>" class="btn btn-outline btn-large">
                            <?php esc_html_e('Start Treningsøkt', 'blodspor-theme'); ?>
                        </a>
                    <?php else : ?>
                        <a href="#" id="open-login-modal-hero" class="btn btn-accent btn-large">
                            <?php esc_html_e('Logg inn', 'blodspor-theme'); ?>
                        </a>
                        <?php if (get_option('users_can_register')) : ?>
                            <a href="#" id="open-register-modal-hero" class="btn btn-outline-white btn-large">
                                <?php esc_html_e('Registrer deg gratis', 'blodspor-theme'); ?>
                            </a>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </section>

    <!-- Features Section -->
    <section class="features-section">
        <div class="container">
            <div class="section-header text-center mb-5">
                <h2><?php esc_html_e('Funksjoner', 'blodspor-theme'); ?></h2>
                <p class="text-muted"><?php esc_html_e('Alt du trenger for å trene hunden din i blodspor', 'blodspor-theme'); ?></p>
            </div>

            <div class="feature-grid slide-in">
                <div class="feature-card">
                    <div class="feature-icon">🐕</div>
                    <h3 class="feature-title"><?php esc_html_e('Hunderegistrering', 'blodspor-theme'); ?></h3>
                    <p class="feature-description">
                        <?php esc_html_e('Administrer flere hunder med individuelle treningsprofiler og fremgangssporing', 'blodspor-theme'); ?>
                    </p>
                </div>

                <div class="feature-card">
                    <div class="feature-icon">🗺️</div>
                    <h3 class="feature-title"><?php esc_html_e('Sporplanlegging', 'blodspor-theme'); ?></h3>
                    <p class="feature-description">
                        <?php esc_html_e('Tegn blodspor på interaktivt kart og lagre detaljerte ruter', 'blodspor-theme'); ?>
                    </p>
                </div>

                <div class="feature-card">
                    <div class="feature-icon">📍</div>
                    <h3 class="feature-title"><?php esc_html_e('GPS Tracking', 'blodspor-theme'); ?></h3>
                    <p class="feature-description">
                        <?php esc_html_e('Sanntids GPS-tracking under treningsøkter med høy nøyaktighet', 'blodspor-theme'); ?>
                    </p>
                </div>

                <div class="feature-card">
                    <div class="feature-icon">📊</div>
                    <h3 class="feature-title"><?php esc_html_e('Analyse', 'blodspor-theme'); ?></h3>
                    <p class="feature-description">
                        <?php esc_html_e('Sammenlign planlagt vs faktisk spor og få detaljerte analyser', 'blodspor-theme'); ?>
                    </p>
                </div>

                <div class="feature-card">
                    <div class="feature-icon">📋</div>
                    <h3 class="feature-title"><?php esc_html_e('Treningsprogram', 'blodspor-theme'); ?></h3>
                    <p class="feature-description">
                        <?php esc_html_e('Følg strukturerte 12-ukers programmer fra nybegynner til godkjenning', 'blodspor-theme'); ?>
                    </p>
                </div>

                <div class="feature-card">
                    <div class="feature-icon">💾</div>
                    <h3 class="feature-title"><?php esc_html_e('Data Backup', 'blodspor-theme'); ?></h3>
                    <p class="feature-description">
                        <?php esc_html_e('Eksporter og importer alle dine data for sikker lagring', 'blodspor-theme'); ?>
                    </p>
                </div>
            </div>
        </div>
    </section>

    <?php if (is_user_logged_in() && function_exists('blodspor_trening_init')) : ?>
        <!-- Dashboard Stats -->
        <section class="dashboard-preview">
            <div class="container">
                <div class="section-header text-center mb-5">
                    <h2><?php esc_html_e('Din Treningsstatistikk', 'blodspor-theme'); ?></h2>
                </div>
                <?php echo do_shortcode('[blodspor_dashboard]'); ?>
            </div>
        </section>
    <?php endif; ?>

<?php else : ?>
    <!-- Blog Archive -->
    <div class="container">
        <div class="content-area">
            <?php if (have_posts()) : ?>
                <header class="page-header">
                    <?php
                    the_archive_title('<h1 class="page-title">', '</h1>');
                    the_archive_description('<div class="archive-description">', '</div>');
                    ?>
                </header>

                <div class="posts-grid">
                    <?php
                    while (have_posts()) :
                        the_post();
                        get_template_part('template-parts/content', get_post_type());
                    endwhile;
                    ?>
                </div>

                <?php
                the_posts_pagination(array(
                    'mid_size'  => 2,
                    'prev_text' => __('&laquo; Forrige', 'blodspor-theme'),
                    'next_text' => __('Neste &raquo;', 'blodspor-theme'),
                ));
                ?>

            <?php else : ?>
                <?php get_template_part('template-parts/content', 'none'); ?>
            <?php endif; ?>
        </div>

        <?php get_sidebar(); ?>
    </div>
<?php endif; ?>

<?php
get_footer();
