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
            'add_new_item'  => 'Add New Project',
            'item_updated'  => 'Project updated'
        ),
        'public' => true,
        'show_in_rest' => false,
        'map_meta_cap' => true,
        'supports' => array( 'title', 'editor', 'author', 'custom-fields'),
        'template' => array(
            array('core/paragraph', array('placeholder' => 'Beschreibung...'))
        )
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

    register_block_template('done-list-plugin-wp//dl_project_overview', [
        'title' => 'Overview',
        'content' => dl_get_template_content('dl_project_overview.php')
    ]);
}

function dl_add_date_box() {
    $screen = 'dl_project';
    add_meta_box(
        'dl_date_box_id',
        'Abschlussdatum',
        'dl_make_date_form',
        $screen
    );
    // Remove the default meta box
    remove_meta_box('postcustom', 'dl_project', 'normal');
}

function dl_make_date_form( $post ) {
    $dl_date = get_post_meta($post->ID, 'dl_date', true);
    if ($dl_date === 'missing') {
        //Warn the user that the date is missing
        echo '<div style="color:red;"><p>Your project is missing a completion date and was not published</p></div>';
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
        return $post_data;
    }
    //Only published projects are checked
    if ($post_array['post_type'] === 'dl_project' && $post_array['post_status'] === 'publish'){
        //Validate Data
        if(!empty($post_array['dl_date']) && preg_match('/^\d\d\d\d-\d\d-\d\d$/', $post_array['dl_date'])) {
            update_post_meta($post_array['ID'], 'dl_date', $post_array['dl_date']);
        }
        else {
            //Set the date value as missing, unless a date already exists, revert to draft
            add_post_meta($post_array['ID'], 'dl_date', 'missing', true);
            $post_data['post_status'] = 'draft';
            wp_admin_notice('Project is missing a completion date!');
        }
    }
    return $post_data;
}

function dl_warn_missing_date(){
    if (get_current_screen()->id === 'dl_project') {
        $ID = get_the_ID();
        if (get_post_meta($ID, 'dl_date', true) === 'missing'){
            ?>
            <div class="notice notice-error is-dismissible">
                <p>Project is missing a completion date!</p>
            </div>
            <?php
        }
    }
}

function dl_stop_bulk_edit($actions){
    unset($actions['edit']);
    return $actions;
}

function dl_get_template_content($template){
    ob_start();
    include __DIR__ . "/templates/{$template}";
    return ob_get_clean();
}

add_action('init', 'done_list_register_type');
add_action('add_meta_boxes', 'dl_add_date_box');
add_filter('wp_insert_post_data', 'dl_save_project_data', 10, 2);
add_action('admin_notices', 'dl_warn_missing_date');
add_filter('bulk_actions-edit-dl_project', 'dl_stop_bulk_edit', 11);