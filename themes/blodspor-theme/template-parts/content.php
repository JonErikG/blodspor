<?php
/**
 * Template part for displaying posts in archive/blog
 *
 * @package Blodspor_Theme
 */

?>

<article id="post-<?php the_ID(); ?>" <?php post_class('post-card'); ?>>
    <?php if (has_post_thumbnail()) : ?>
        <div class="post-thumbnail">
            <a href="<?php the_permalink(); ?>">
                <?php the_post_thumbnail('medium', array('class' => 'card-image')); ?>
            </a>
        </div>
    <?php endif; ?>

    <div class="card-content">
        <header class="entry-header">
            <?php
            if (is_singular()) :
                the_title('<h1 class="entry-title">', '</h1>');
            else :
                the_title('<h2 class="entry-title"><a href="' . esc_url(get_permalink()) . '" rel="bookmark">', '</a></h2>');
            endif;
            ?>

            <div class="entry-meta">
                <?php
                blodspor_posted_on();
                blodspor_posted_by();
                ?>
            </div>
        </header>

        <div class="entry-content">
            <?php
            the_excerpt();
            ?>
        </div>

        <footer class="entry-footer">
            <a href="<?php the_permalink(); ?>" class="read-more">
                <?php esc_html_e('Les mer', 'blodspor-theme'); ?> &rarr;
            </a>
            
            <?php if ('post' === get_post_type()) : ?>
                <div class="entry-meta-footer">
                    <?php blodspor_entry_footer(); ?>
                </div>
            <?php endif; ?>
        </footer>
    </div>
</article><!-- #post-<?php the_ID(); ?> -->
