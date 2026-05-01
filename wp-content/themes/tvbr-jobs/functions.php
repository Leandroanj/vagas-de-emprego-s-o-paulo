<?php

if (!defined('ABSPATH')) {
    exit;
}

add_action('after_setup_theme', function () {
    add_theme_support('title-tag');
    add_theme_support('post-thumbnails');
});

add_action('wp_enqueue_scripts', function () {
    wp_enqueue_style('tvbr-jobs-style', get_stylesheet_uri(), [], '1.0.0');
});

add_action('pre_get_posts', function ($query) {
    if (is_admin() || !$query->is_main_query() || !is_home()) {
        return;
    }

    $query->set('post_type', ['vaga']);
    $query->set('posts_per_page', 12);
});
