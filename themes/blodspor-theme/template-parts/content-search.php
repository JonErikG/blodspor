<?php
/**
 * Template part for displaying search results
 *
 * @package Blodspor_Theme
 */

?>

<article id="post-<?php the_ID(); ?>" <?php post_class('post-card search-result'); ?>>
    <?php if (has_post_thumbnail()) : ?>
        <div class="post-thumbnail">
            <a href="<?php the_permalink(); ?>">
                <?php the_post_thumbnail('thumbnail', array('class' => 'card-image')); ?>
            </a>
        </div>
    <?php endif; ?>

    <div class="card-content">
        <header class="entry-header">
            <?php the_title('<h2 class="entry-title"><a href="' . esc_url(get_permalink()) . '" rel="bookmark">', '</a></h2>'); ?>

            <div class="entry-meta">
                <?php blodspor_posted_on(); ?>
            </div>
        </header>

        <div class="entry-summary">
            <?php the_excerpt(); ?>
        </div>

        <footer class="entry-footer">
            <a href="<?php the_permalink(); ?>" class="read-more">
                <?php esc_html_e('Les mer', 'blodspor-theme'); ?> &rarr;
            </a>
        </footer>
    </div>
</article><!-- #post-<?php the_ID(); ?> -->
