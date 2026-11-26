<?php
/**
 * Plugin Name: Done List Plugin
 * Description: A Plugin to record completed projects
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly
}

function done_list_register_type() {
    $args = array(
        'labels' => array(
            'name'          => 'Projects',
            'singular_name' => 'Project',
            'add_new'       => 'Add New Project',
            'add_new_item'  => 'Add New Project'
        ),
        'public' => true,
        'show_in_rest' => true,
        'map_meta_cap' => true,
        'supports' => array( 'title', 'editor', 'author', 'custom-fields'),
    );

    register_post_type( 'dl_project', $args);
    //Register the taxonomy
    $args = array(
        'labels' => array(
            'name' => 'Status',
            'edit_item' => 'Edit Status',
            'menu_name' => 'Status',
            'update_item' => 'Change Status',
            'add_new_item' => 'Add New Status'
        ),
        'hierarchical'  => true,
        'rewrite'       => array('slug' => 'status'),
        'show_in_rest'  => true
    );
    register_taxonomy('dl_status', 'dl_project', $args);
}

function dl_add_date_box() {
    $screen = 'dl_project';
    add_meta_box(
        'dl_date_box_id',
        'Abschlussdatum',
        'dl_make_date_form',
        $screen
    );
}

function dl_make_date_form( $post ) {
    $dl_date = get_post_meta($post->ID, 'dl_date', true);
    if ($dl_date === 'missing') {
        //Warn the user that the date is missing
        echo '<div style="color:red;"><p>Your project is missing a completion date!</p><p>Projects with no date are not displayed in the overview!</p></div>';
        error_log('warned about date');
    }
    // If the saved date is not a valid format, dont display it
    if (!preg_match('/^\d\d\d\d-\d\d-\d\d$/', $dl_date ?? "")) {
        $dl_date = '';
    }
    ?>
    <input type="date" name="dl_date" id="date_field" value="<?=$dl_date?>" required>
    <?php
}

function dl_save_project_data($post_data, $post_array) {
    // Only do the check on actual saves
    if ((defined('REST_REQUEST') && REST_REQUEST)) {
        //error_log('rest request');
        //error_log(http_build_query($_POST, '', ' --- '));
        return $post_data;
    }
    //Only published projects are checked
    error_log('ID ' . $post_array['ID']);
    if ($post_array['post_type'] === 'dl_project' && $post_array['post_status'] === 'publish'){
        //Validate Data
        if(!empty($post_array['dl_date']) && preg_match('/^\d\d\d\d-\d\d-\d\d$/', $post_array['dl_date'])) {
            update_post_meta($post_array['ID'], 'dl_date', $post_array['dl_date']);
        }
        else {
            //Set the date value as missing, unless a date already exists!
            add_post_meta($post_array['ID'], 'dl_date', 'missing', true);
            error_log('tried to set date as missing');
        }
    }
    return $post_data;
}

function dl_enqueue_custom_update_notice() {
    $post_type = get_the_ID();
    error_log($post_type);
}

add_action('init', 'done_list_register_type');
add_action('add_meta_boxes', 'dl_add_date_box');
add_filter('wp_insert_post_data', 'dl_save_project_data', 10, 2);
add_action('enqueue_block_editor_assets', 'dl_enqueue_custom_update_notice');