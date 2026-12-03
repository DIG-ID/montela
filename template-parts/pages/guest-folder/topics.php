<?php
/**
 * Guest folder — the topics ("Anreise, Abreise & Rezeption", "Unterkunft &
 * Zimmerkomfort"…), one after the other. Each topic is drawn by the FAQ
 * module (template-parts/modules/faq.php) with its content passed in, in
 * the 'guide' variant (more room under the title and wider answers on
 * desktop — the answers are longer than the FAQ's).
 *
 * Fields: tab "Topics" of acf-json/group_page_guest_folder.json — a repeater
 * of topics, each a title and its questions. Figma: desktop 5895:18583 (and
 * the five frames below it), tablet 5895:23067, mobile 5895:22756.
 *
 * @package montela
 * @subpackage Section
 * @since 1.65.0
 */

if ( ! function_exists( 'get_field' ) ) {
	return;
}

$guest_topics = get_field( 'section_guest_topics' );

foreach ( (array) $guest_topics as $guest_topic ) {
	get_template_part(
		'template-parts/modules/faq',
		null,
		array(
			'variant' => 'guide',
			'data'    => array(
				'title' => ! empty( $guest_topic['title'] ) ? $guest_topic['title'] : '',
				'items' => ! empty( $guest_topic['items'] ) ? $guest_topic['items'] : array(),
			),
		)
	);
}
