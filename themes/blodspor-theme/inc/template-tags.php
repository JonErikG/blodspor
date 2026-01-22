<?php
/**
 * Custom template tags for this theme
 *
 * @package Blodspor_Theme
 */

if (!function_exists('blodspor_posted_on')) :
    /**
     * Prints HTML with meta information for the current post-date/time.
     */
    function blodspor_posted_on()
    {
        $time_string = '<time class="entry-date published updated" datetime="%1$s">%2$s</time>';
        if (get_the_time('U') !== get_the_modified_time('U')) {
            $time_string = '<time class="entry-date published" datetime="%1$s">%2$s</time><time class="updated" datetime="%3$s">%4$s</time>';
        }

        $time_string = sprintf(
            $time_string,
            esc_attr(get_the_date(DATE_W3C)),
            esc_html(get_the_date()),
            esc_attr(get_the_modified_date(DATE_W3C)),
            esc_html(get_the_modified_date())
        );

        $posted_on = sprintf(
            esc_html_x('%s', 'post date', 'blodspor-theme'),
            '<a href="' . esc_url(get_permalink()) . '" rel="bookmark">' . $time_string . '</a>'
        );

        echo '<span class="posted-on">' . $posted_on . '</span>';
    }
endif;

if (!function_exists('blodspor_posted_by')) :
    /**
     * Prints HTML with meta information for the current author.
     */
    function blodspor_posted_by()
    {
        $byline = sprintf(
            esc_html_x('av %s', 'post author', 'blodspor-theme'),
            '<span class="author vcard"><a class="url fn n" href="' . esc_url(get_author_posts_url(get_the_author_meta('ID'))) . '">' . esc_html(get_the_author()) . '</a></span>'
        );

        echo '<span class="byline"> ' . $byline . '</span>';
    }
endif;

if (!function_exists('blodspor_entry_footer')) :
    /**
     * Prints HTML with meta information for the categories, tags and comments.
     */
    function blodspor_entry_footer()
    {
        // Hide category and tag text for pages.
        if ('post' === get_post_type()) {
            /* translators: used between list items, there is a space after the comma */
            $categories_list = get_the_category_list(esc_html__(', ', 'blodspor-theme'));
            if ($categories_list) {
                printf('<span class="cat-links">' . esc_html__('Kategorier: %1$s', 'blodspor-theme') . '</span>', $categories_list);
            }

            /* translators: used between list items, there is a space after the comma */
            $tags_list = get_the_tag_list('', esc_html_x(', ', 'list item separator', 'blodspor-theme'));
            if ($tags_list) {
                printf('<span class="tags-links">' . esc_html__('Tagger: %1$s', 'blodspor-theme') . '</span>', $tags_list);
            }
        }

        if (!is_single() && !post_password_required() && (comments_open() || get_comments_number())) {
            echo '<span class="comments-link">';
            comments_popup_link(
                sprintf(
                    wp_kses(
                        __('Leave a Comment<span class="screen-reader-text"> on %s</span>', 'blodspor-theme'),
                        array(
                            'span' => array(
                                'class' => array(),
                            ),
                        )
                    ),
                    wp_kses_post(get_the_title())
                )
            );
            echo '</span>';
        }

        // Edit link removed for mobile-first design
    }
endif;

if (!function_exists('blodspor_post_thumbnail')) :
    /**
     * Displays an optional post thumbnail.
     */
    function blodspor_post_thumbnail()
    {
        if (post_password_required() || is_attachment() || !has_post_thumbnail()) {
            return;
        }

        if (is_singular()) :
            ?>
            <div class="post-thumbnail">
                <?php the_post_thumbnail(); ?>
            </div><!-- .post-thumbnail -->
        <?php else : ?>
            <a class="post-thumbnail" href="<?php the_permalink(); ?>" aria-hidden="true" tabindex="-1">
                <?php
                the_post_thumbnail(
                    'post-thumbnail',
                    array(
                        'alt' => the_title_attribute(
                            array(
                                'echo' => false,
                            )
                        ),
                    )
                );
                ?>
            </a>
        <?php
        endif; // End is_singular().
    }
endif;

if (!function_exists('wp_body_open')) :
    /**
     * Shim for wp_body_open, ensuring backward compatibility with versions of WordPress older than 5.2.
     */
    function wp_body_open()
    {
        do_action('wp_body_open');
    }
endif;

if (!function_exists('blodspor_default_menu')) :
    /**
     * Fallback menu for when no menu is set
     */
    function blodspor_default_menu()
    {
        echo '<ul class="nav-menu">';
        echo '<li><a href="' . esc_url(home_url('/')) . '">' . esc_html__('Hjem', 'blodspor-theme') . '</a></li>';
        
        if (is_user_logged_in()) {
            $dashboard = (int) get_option('blodspor_page_dashboard');
            $dogs      = (int) get_option('blodspor_page_dogs');
            $trails    = (int) get_option('blodspor_page_trails');
            
            echo '<li><a href="' . esc_url( $dashboard ? get_permalink($dashboard) : home_url('/blodspor-dashboard') ) . '">' . esc_html__('Dashboard', 'blodspor-theme') . '</a></li>';
            echo '<li><a href="' . esc_url( $dogs ? get_permalink($dogs) : home_url('/blodspor-hunder') ) . '">' . esc_html__('Mine Hunder', 'blodspor-theme') . '</a></li>';
            echo '<li><a href="' . esc_url( $trails ? get_permalink($trails) : home_url('/blodspor-spor') ) . '">' . esc_html__('Spor', 'blodspor-theme') . '</a></li>';
        }
        
        echo '</ul>';
    }
endif;
