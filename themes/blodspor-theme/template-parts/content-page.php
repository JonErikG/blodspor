<?php
/**
 * Template part for displaying page content
 *
 * @package Blodspor_Theme
 */

?>

<article id="post-<?php the_ID(); ?>" <?php post_class('page-content'); ?>>
    <?php if (has_post_thumbnail() && !is_front_page()) : ?>
        <div class="post-thumbnail">
            <?php the_post_thumbnail('large'); ?>
        </div>
    <?php endif; ?>

    <?php 
    // Skjul tittel for Blodspor-sider (de har egne titler i shortcodes)
    $hide_title = false;
    $content = get_the_content();
    if (strpos($content, '[blodspor_') !== false) {
        $hide_title = true;
    }
    ?>
    
    <?php if (!$hide_title) : ?>
    <header class="entry-header">
        <?php the_title('<h1 class="entry-title">', '</h1>'); ?>
    </header>
    <?php endif; ?>

    <div class="entry-content">
        <?php
        the_content();

        wp_link_pages(
            array(
                'before' => '<div class="page-links">' . esc_html__('Sider:', 'blodspor-theme'),
                'after'  => '</div>',
            )
        );
        ?>
    </div>
</article><!-- #post-<?php the_ID(); ?> -->
