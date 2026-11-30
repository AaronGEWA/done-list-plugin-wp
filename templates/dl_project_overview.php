<!-- wp:template-part {"slug":"header","theme":"dl-theme"} /-->
<?php
global $wpdb;
$projects = $wpdb->get_results("SELECT wp_posts.*, wp_postmeta.meta_key, wp_postmeta.meta_value FROM wp_posts 
    LEFT JOIN wp_postmeta ON wp_posts.ID = wp_postmeta.post_id 
    WHERE wp_posts.post_type='dl_project' AND wp_posts.post_status='publish' AND wp_postmeta.meta_key='dl_date' ORDER BY wp_postmeta.meta_value DESC", 'ARRAY_A');
echo '<!-- wp:group {"style":{"spacing":{"padding":{"top":"var:preset|spacing|60","bottom":"var:preset|spacing|60"}}},"layout":{"type":"constrained"}} --><div class="wp-block-group">';
foreach ($projects as $project) {
    ?>
    <!-- wp:paragraph -->
    <?=$project['post_title'];?>
    <!-- /wp:paragraph -->
    <?php
}
?>
</div><!-- /wp:group -->
<!-- wp:template-part {"slug":"footer","theme":"dl-theme"} /-->