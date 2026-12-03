<?php
/**
 * Template Name: Guest Folder Template
 *
 * Digital guest folder ("Digitale Gästemappe"): the title on the sage band
 * (template-parts/pages/page-header.php), the intro (module, with its
 * subtitle), the "Haben Sie Fragen?" box and the topics — one accordion per
 * topic, each drawn by the FAQ module. Used by two pages with different
 * content (the two "internal use" frames). Fields:
 * acf-json/group_page_guest_folder.json; no editor content.
 *
 * Figma (internal use1): desktop 5895:18575, tablet 5895:23062, mobile
 * 5895:22747. Internal use2: desktop 5895:18653, tablet 5895:23346, mobile
 * 5895:23260.
 *
 * @package montela
 * @subpackage Template
 * @since 1.65.0
 */

get_header();
if ( have_posts() ) :
	while ( have_posts() ) :
		the_post();
		do_action( 'before_main_content' );
			get_template_part( 'template-parts/pages/page-header' );
			get_template_part( 'template-parts/modules/intro' );
			get_template_part( 'template-parts/pages/guest-folder/notice' );
			get_template_part( 'template-parts/pages/guest-folder/topics' );
		do_action( 'after_main_content' );
	endwhile;
endif;
get_footer();
