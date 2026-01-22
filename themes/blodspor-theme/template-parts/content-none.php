<?php
/**
 * Template part for displaying a message that posts cannot be found
 *
 * @package Blodspor_Theme
 */

?>

<section class="no-results not-found">
    <header class="page-header">
        <h1 class="page-title"><?php esc_html_e('Ingen innhold funnet', 'blodspor-theme'); ?></h1>
    </header>

    <div class="page-content">
        <?php if (is_home() && current_user_can('publish_posts')) : ?>
            <p>
                <?php
                printf(
                    wp_kses(
                        __('Ready to publish your first post? <a href="%1$s">Get started here</a>.', 'blodspor-theme'),
                        array(
                            'a' => array(
                                'href' => array(),
                            ),
                        )
                    ),
                    esc_url(admin_url('post-new.php'))
                );
                ?>
            </p>

        <?php elseif (is_search()) : ?>
            <p><?php esc_html_e('Beklager, ingen resultater matchet søket ditt. Prøv gjerne med andre søkeord.', 'blodspor-theme'); ?></p>
            <?php get_search_form(); ?>

        <?php else : ?>
            <p><?php esc_html_e('Det ser ut til at vi ikke kan finne det du leter etter. Kanskje søk kan hjelpe.', 'blodspor-theme'); ?></p>
            <?php get_search_form(); ?>

        <?php endif; ?>
    </div>
</section><!-- .no-results -->
