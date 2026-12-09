<?php
/**
 * Theme setup: theme supports, nav menus, sidebars, and plugin integrations.
 *
 * @package montela
 * @subpackage Functionality
 * @since 1.0.0
 */

/**
 * Registers nav menus and theme supports.
 */
function montela_theme_setup() {

	register_nav_menus(
		array(
			'main-menu'   => __( 'Main Menu', 'montela' ),
			'mega-menu'   => __( 'Mega Menu', 'montela' ),
			'footer-menu' => __( 'Footer Menu', 'montela' ),
			'legal-menu'  => __( 'Legal Menu', 'montela' ),
		)
	);

	add_theme_support( 'menus' );
	add_theme_support( 'custom-logo' );
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support(
		'html5',
		array( 'comment-list', 'comment-form', 'search-form', 'gallery', 'caption', 'style', 'script' )
	);
}

add_action( 'after_setup_theme', 'montela_theme_setup' );

/**
 * Registers widgetized areas.
 */
function montela_register_sidebars() {

	register_sidebar(
		array(
			'name'          => __( 'Footer', 'montela' ),
			'id'            => 'footer',
			'before_widget' => '<div id="%1$s" class="widget %2$s">',
			'after_widget'  => '</div>',
			'before_title'  => '<h3 class="widget-title">',
			'after_title'   => '</h3>',
		)
	);

	register_sidebar(
		array(
			'name'          => __( 'Header Language Switcher', 'montela' ),
			'id'            => 'header_ls',
			'before_widget' => '<div id="%1$s" class="%2$s">',
			'after_widget'  => '</div>',
			'before_title'  => '',
			'after_title'   => '',
		)
	);
}

add_action( 'widgets_init', 'montela_register_sidebars' );

/**
 * Removes auto <p> wrapping from Contact Form 7 fields.
 */
add_filter( 'wpcf7_autop_or_not', '__return_false' );

/**
 * Lowers Yoast SEO metabox priority so ACF fields appear above it.
 *
 * @return string
 */
function montela_lower_yoast_metabox_priority() {
	return 'core';
}

add_filter( 'wpseo_metabox_prio', 'montela_lower_yoast_metabox_priority' );

if ( ! function_exists( 'montela_header_dark' ) ) :
	/**
	 * Whether the header is drawn dark (walnut on cream) — for pages with no
	 * hero image under it. For now only the 404 page.
	 *
	 * @since 1.30.0
	 *
	 * @return bool
	 */
	function montela_header_dark() {
		return (bool) apply_filters( 'montela_header_dark', is_404() );
	}
endif;

/**
 * Adds the `header-dark` body class where the header is drawn dark
 * (montela_header_dark(); styles in _layout/_header.sass).
 *
 * @since 1.30.0
 *
 * @param string[] $classes Body classes.
 * @return string[]
 */
function montela_header_dark_body_class( $classes ) {
	if ( montela_header_dark() ) {
		$classes[] = 'header-dark';
	}

	return $classes;
}

add_filter( 'body_class', 'montela_header_dark_body_class' );

/**
 * Mailchimp for WP: the hidden honeypot label in formal German ("Sie").
 *
 * The site's German is de_DE, WordPress's informal variant ("du"), and the
 * plugin has no de_CH translation (only de_DE and de_DE_formal), so switching
 * the locale would leave the newsletter form in English. This one string is
 * replaced instead. The label is hidden (display: none), but it is in the
 * page source. Only for German: English and French stay as translated.
 *
 * Runs on gettext_mailchimp-for-wp, which only fires for that plugin's
 * strings — not on every string of the page, as gettext does.
 *
 * @since 1.64.4
 *
 * @param string $translation Translated text.
 * @param string $text        Original (English) text.
 * @return string
 */
function montela_mc4wp_formal_honeypot( $translation, $text ) {
	if ( "Leave this field empty if you're human:" === $text && str_starts_with( determine_locale(), 'de' ) ) {
		return 'Wenn Sie ein Mensch sind, lassen Sie das Feld leer:';
	}

	return $translation;
}

add_filter( 'gettext_mailchimp-for-wp', 'montela_mc4wp_formal_honeypot', 10, 2 );

/**
 * Uses the alt text of the translated attachment on EN / FR pages.
 *
 * Image fields are copied between languages (WPML), so translated pages hold
 * the German attachment ID and would print its German alt. WPML keeps a
 * translated copy of each attachment; when that copy has its own alt text,
 * it replaces the original's. An empty alt passed on purpose (decorative
 * icons) is left alone.
 *
 * @since 1.65.2
 *
 * @param array   $attr       Image attributes.
 * @param WP_Post $attachment The attachment.
 * @return array
 */
function montela_translated_image_alt( $attr, $attachment ) {
	if ( empty( $attr['alt'] ) || ! $attachment instanceof WP_Post ) {
		return $attr;
	}

	$alt_lang = apply_filters( 'wpml_current_language', null );
	if ( ! $alt_lang ) {
		return $attr;
	}

	$alt_id = (int) apply_filters( 'wpml_object_id', $attachment->ID, 'attachment', false, $alt_lang );
	if ( $alt_id && $alt_id !== $attachment->ID ) {
		$alt_text = trim( wp_strip_all_tags( (string) get_post_meta( $alt_id, '_wp_attachment_image_alt', true ) ) );
		if ( '' !== $alt_text ) {
			$attr['alt'] = $alt_text;
		}
	}

	return $attr;
}
add_filter( 'wp_get_attachment_image_attributes', 'montela_translated_image_alt', 10, 2 );
