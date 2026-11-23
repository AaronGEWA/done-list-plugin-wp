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
    // If the saved date is not a valid format, dont display it
    if (!preg_match('/^\d\d\d\d-\d\d-\d\d$/', $dl_date ?? "")) {
        $dl_date = '';
    }
    ?>
    <label for="date_field">Abschlussdatum:</label>
    <input type="date" name="dl_date" id="date_field" value="<?=$dl_date?>">
    <?php
}

function dl_save_project_data($post_id) {
    //Validate Data
    if(!empty($_POST['dl_date']) && preg_match('/^\d\d\d\d-\d\d-\d\d$/', $_POST['dl_date'])) {
        update_post_meta($post_id, 'dl_date', $_POST['dl_date']);
    }
    else {
        // Warn User about missing date
        add_action('admin_notices', 'dl_show_save_error_msg');
        //remove_action('admin_notices', 'dl_show_save_error_msg');
    }
}

function dl_show_save_error_msg(){
    echo '<div class=notice notice-warning is dismissible><p>Please enter a completion date! Your project could not be saved</p></div>';
}

add_action('init', 'done_list_register_type');
add_action('add_meta_boxes', 'dl_add_date_box');
add_action('save_post', 'dl_save_project_data');