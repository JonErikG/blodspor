<?php
/**
 * The template for displaying all single posts
 *
 * @package Blodspor_Theme
 */

get_header();
?>

<div class="container">
    <div class="content-area">
        <?php
        while (have_posts()) :
            the_post();
            get_template_part('template-parts/content', 'single');

            // If comments are open or we have at least one comment, load up the comment template.
            if (comments_open() || get_comments_number()) :
                comments_template();
            endif;

            // Previous/next post navigation.
            the_post_navigation(array(
                'prev_text' => '<span class="nav-subtitle">' . esc_html__('Forrige:', 'blodspor-theme') . '</span> <span class="nav-title">%title</span>',
                'next_text' => '<span class="nav-subtitle">' . esc_html__('Neste:', 'blodspor-theme') . '</span> <span class="nav-title">%title</span>',
            ));

        endwhile; // End of the loop.
        ?>
    </div>

    <?php get_sidebar(); ?>
</div>

<?php
get_footer();
