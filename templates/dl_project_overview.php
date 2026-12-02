<!-- wp:template-part {"slug":"header","theme":"dl-theme"} /-->
<?php
global $wpdb;
$user_id = (int) get_current_user_id();
$projects = $wpdb->get_results("SELECT wp_posts.*, wp_postmeta.meta_key, wp_postmeta.meta_value FROM wp_posts 
    LEFT JOIN wp_postmeta ON wp_posts.ID = wp_postmeta.post_id 
    WHERE wp_posts.post_type='dl_project' AND wp_posts.post_status='publish' AND wp_posts.post_author='$user_id' AND wp_postmeta.meta_key='dl_date' AND NOT wp_postmeta.meta_value='missing' 
    ORDER BY wp_postmeta.meta_value DESC", 'ARRAY_A');
echo '<!-- wp:group {"style":{"spacing":{"padding":{"top":"var:preset|spacing|60"}}},"layout":{"type":"constrained"}} -->' . 
    '<div class="wp-block-group" style="padding-top:var(--wp--preset--spacing--60)">' .
    ' <!-- wp:post-title {"level":1} /-->';
$date_format = "j F Y";
foreach ($projects as $project) {
    $terms = wp_get_post_terms($project["ID"], 'dl_status');
    if(count($terms) !==1) continue;
    $term = $terms[0];
    ?>
    <!-- wp:heading {"level":2} -->
    <h2><a href="<?=get_permalink($project["ID"])?>"><?=esc_attr($project['post_title'])?></a></h2>
    <!-- /wp:heading -->
    <!-- wp:paragraph -->
    <p><?=esc_attr($project['post_content'])?></p>
    <!-- /wp:paragraph -->
    <!-- wp:paragraph {"className":"is-style-default","fontSize":"small"} -->
    <p>Status: <a href="<?= get_term_link($term, 'dl_status') ?>"><?= esc_attr($term->name) ?></a> on <?= esc_attr(date($date_format, strtotime($project['meta_value']))) ?></p>
    <!-- /wp:paragraph -->
    <?php
}
?>
</div><!-- /wp:group -->

<!-- wp:template-part {"slug":"footer","theme":"dl-theme"} /-->