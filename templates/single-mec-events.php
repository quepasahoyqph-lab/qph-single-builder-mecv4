<?php
if (!defined('ABSPATH')) {
    exit;
}

get_header('mec');
?>

<style>
    @media only screen and (min-width: 1px) {
        .mec-container { width: auto !important; }
    }
</style>

<?php if (!function_exists('elementor_theme_do_location') || !elementor_theme_do_location('single')) : ?>

<section id="main-content" class="mec-container">
    <?php do_action('mec_before_main_content'); ?>

    <?php 
    while (have_posts()) : 
        the_post();
        
        if (class_exists('MEC')) {
            $MEC = MEC::instance();
            echo $MEC->single();
        } else {
            the_content();
        }
    endwhile;
    ?>

    <?php comments_template(); ?>
</section>

<?php do_action('mec_after_main_content'); ?>
<?php endif; ?>

<?php get_footer('mec'); ?>