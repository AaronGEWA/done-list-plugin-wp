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
        'has_archive' => true,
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

function dl_add_meta_boxes() {
    $screen = 'dl_project';
    add_meta_box(
        'dl_date_box_id',
        'Abschlussdatum',
        'dl_make_date_form',
        $screen,
        'side'
    );
    add_meta_box(
        'dl_project_status_box_id',
        'Project Status',
        'dl_make_status_form',
        $screen,
        'side'
    );
    // Remove the default meta box
    remove_meta_box('postcustom', 'dl_project', 'normal');
    remove_meta_box('dl_statusdiv', 'dl_project', 'side');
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

function dl_make_status_form( $post ){
    $all_terms = get_terms(array('taxonomy' => 'dl_status', 'fields' => 'names', 'hide_empty' => false));
    $term = wp_get_post_terms($post->ID, 'dl_status', array('fields' => 'names'));
    //Project mmust have exactly one state
    if (count($term) !== 1) {
        $term = '';
    } else {
        $term = implode('', $term);
    }
    //Create a dropdown menu with a placeholder option for new projects
    echo '<select name="dl_status" id="dl_status" required>';
    if(!in_array($term, $all_terms) || $term === 'no status'){
        echo ('<option value="" disabled selected hidden>Current state</option>');
    }
    foreach ($all_terms as $single_term) {
        if ($single_term !== 'no status'){
            ?>
            <option value="<?=esc_attr($single_term)?>" <?= ($single_term === $term) ? 'selected' : '' ?>><?=esc_attr($single_term)?></option>
            <?php
        }
    }
    echo '</select>';
}

function dl_save_project_data($post_data, $post_array) {
    // Only do the check on actual saves
    if ((defined('REST_REQUEST') && REST_REQUEST)) {
        return $post_data;
    }
    //Only published projects are checked
    if ($post_array['post_type'] === 'dl_project' && $post_array['post_status'] === 'publish'){
        //Validate date Data
        if(!empty($post_array['dl_date']) && preg_match('/^\d\d\d\d-\d\d-\d\d$/', $post_array['dl_date'])) {
            update_post_meta($post_array['ID'], 'dl_date', $post_array['dl_date']);
        }
        else {
            //Set the date value as missing, unless a date already exists, revert to draft
            add_post_meta($post_array['ID'], 'dl_date', 'missing', true);
            $post_data['post_status'] = 'draft';
        }
        //Check the status
        $all_terms = get_terms(array('taxonomy' => 'dl_status', 'fields' => 'names', 'hide_empty' => false));
        if (!empty($post_array['dl_status']) && in_array($post_array['dl_status'], $all_terms, true)) {
            $term_id = (int) term_exists($post_array['dl_status'], 'dl_status')['term_id'];
            wp_set_object_terms($post_array['ID'], $term_id, 'dl_status');
        } else {
            $post_data['post_status'] = 'draft';
            wp_set_object_terms($post_array['ID'], 'no status', 'dl_status');
        }
    }
    return $post_data;
}

function dl_warn_missing_data(){
    if (get_current_screen()->id === 'dl_project') {
        $ID = get_the_ID();
        if (get_post_meta($ID, 'dl_date', true) === 'missing'){
            ?>
            <div class="notice notice-error is-dismissible">
                <p>Project is missing a completion date!</p>
            </div>
            <?php
        }
        $term = wp_get_post_terms($ID, 'dl_status', array('fields' => 'names'));
        if (count($term) <= 1) {
            if ((implode('', $term) === 'no status')) {
                ?>
                <div class="notice notice-error is-dismissible">
                    <p>Project is missing a status!</p>
                </div>
                <?php
            }
        } elseif (count($term) > 1) {
            ?>
            <div class="notice notice-error is-dismissible">
                <p>Project has more than one status!</p>
            </div>
            <?php
        }
    }
}

function dl_change_bulk_actions($actions){
    unset($actions['edit']);
    $actions['dl_export_json'] = 'Export as json';
    return $actions;
}

function dl_bulk_action_handler($redirect, $doaction, $project_ids) {
    $redirect = remove_query_arg(
        array('bulk_export_json'),
        $redirect
    );

    if ($doaction === 'dl_export_json') {
        $export = '{"exported_at": "' . date("Y-m-d") . '", "entries": [';
        foreach($project_ids as $project_id){
            $project = get_post($project_id, 'ARRAY_A');
            if($project['post_status'] !== 'publish') {
                //Only allow exporting published projects
                continue;
            }
            $export .= '{"id": ' . (int) $project_id . ', "title": "';
            $export .= json_encode($project['post_title']) . '", "description": "' . json_encode($project['post_content']) . '", "date_completed": "';
        }
        error_log($export);
    }
    return $redirect;
}

function dl_get_template_content($template){
    ob_start();
    include __DIR__ . "/templates/{$template}";
    return ob_get_clean();
}

add_action('init', 'done_list_register_type');
add_action('add_meta_boxes', 'dl_add_meta_boxes');
add_filter('wp_insert_post_data', 'dl_save_project_data', 10, 2);
add_action('admin_notices', 'dl_warn_missing_data');
add_filter('bulk_actions-edit-dl_project', 'dl_change_bulk_actions', 11);
add_filter('handle_bulk_actions-edit-dl_project', 'dl_bulk_action_handler', 10, 3);