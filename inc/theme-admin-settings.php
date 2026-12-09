<?php
/**
 * Customise the WordPress admin and login pages.
 *
 * @package montela
 * @subpackage Functionality
 * @since 1.0.0
 */

/**
 * Removes default dashboard widgets to keep the admin clean.
 */
function montela_disable_default_dashboard_widgets() {
	global $wp_meta_boxes;
	unset( $wp_meta_boxes['dashboard']['normal']['core']['dashboard_site_health'] );
	unset( $wp_meta_boxes['dashboard']['normal']['core']['dashboard_activity'] );
	unset( $wp_meta_boxes['dashboard']['normal']['core']['dashboard_right_now'] );
	unset( $wp_meta_boxes['dashboard']['normal']['core']['dashboard_recent_comments'] );
	unset( $wp_meta_boxes['dashboard']['normal']['core']['dashboard_incoming_links'] );
	unset( $wp_meta_boxes['dashboard']['normal']['core']['dashboard_plugins'] );
	unset( $wp_meta_boxes['dashboard']['side']['core']['dashboard_primary'] );
	unset( $wp_meta_boxes['dashboard']['side']['core']['dashboard_secondary'] );
	unset( $wp_meta_boxes['dashboard']['side']['core']['dashboard_quick_press'] );
	unset( $wp_meta_boxes['dashboard']['side']['core']['dashboard_recent_drafts'] );

	// Yoast SEO: posts overview and Wincher keyphrases (the site has no blog).
	// remove_meta_box() doesn't depend on the column or priority Yoast uses.
	remove_meta_box( 'wpseo-dashboard-overview', 'dashboard', 'normal' );
	remove_meta_box( 'wpseo-wincher-dashboard-overview', 'dashboard', 'normal' );
}

add_action( 'wp_dashboard_setup', 'montela_disable_default_dashboard_widgets', 999 );

/**
 * Registers the dig.id welcome widget as the first dashboard box.
 *
 * Shown to every role (unlike the core welcome panel, which is
 * admin-only), so clients get onboarding guidance too.
 *
 * @since 1.12.0
 */
function montela_add_welcome_dashboard_widget() {
	wp_add_dashboard_widget(
		'montela_welcome',
		sprintf(
			/* translators: %s: site name. */
			esc_html__( 'Welcome to %s', 'montela' ),
			get_bloginfo( 'name' )
		),
		'montela_render_welcome_widget',
		null,
		null,
		'normal',
		'high'
	);
}

add_action( 'wp_dashboard_setup', 'montela_add_welcome_dashboard_widget' );

/**
 * Renders the dig.id welcome widget content.
 *
 * The support button links to MONTELA_SUPPORT_EMAIL (define it in
 * wp-config.php or functions.php to override per project). The
 * knowledgebase button is a disabled placeholder until the dig.id
 * knowledge base exists.
 *
 * @since 1.12.0
 */
function montela_render_welcome_widget() {
	$user          = wp_get_current_user();
	$support_email = defined( 'MONTELA_SUPPORT_EMAIL' ) && MONTELA_SUPPORT_EMAIL ? MONTELA_SUPPORT_EMAIL : 'hello@dig.id';
	?>
	<div class="montela-welcome">
		<div class="montela-welcome__content">
			<img class="montela-welcome__logo" src="<?php echo esc_url( get_theme_file_uri( '/assets/svg/logo.svg' ) ); ?>" alt="" width="50" height="60" />
			<div class="montela-welcome__text">
				<p class="montela-welcome__greeting">
					<?php
					printf(
						/* translators: %s: current user display name. */
						esc_html__( 'Hi %s, welcome to your website dashboard.', 'montela' ),
						esc_html( $user->display_name )
					);
					?>
				</p>
				<p><?php esc_html_e( 'This website is built and maintained by dig.id. If you need help managing pages, products or translations, our team is one click away.', 'montela' ); ?></p>
			</div>

		</div>
		<p class="montela-welcome__actions">
			<a class="button button-primary" href="<?php echo esc_url( 'mailto:' . $support_email ); ?>">
				<?php esc_html_e( 'Contact support', 'montela' ); ?>
			</a>
			<span class="button button-secondary montela-welcome__soon" aria-disabled="true" data-tooltip="<?php esc_attr_e( 'Coming soon', 'montela' ); ?>">
				<?php esc_html_e( 'Knowledgebase', 'montela' ); ?>
				<span class="screen-reader-text"><?php esc_html_e( '(coming soon)', 'montela' ); ?></span>
			</span>
		</p>
	</div>
	<?php
}

/**
 * Removes the default WordPress welcome panel from the dashboard.
 *
 * Unhooking wp_welcome_panel() removes the panel content and frees the
 * welcome_panel hook for a future dig.id branded welcome widget.
 *
 * @since 1.12.0
 */
function montela_remove_welcome_panel() {
	remove_action( 'welcome_panel', 'wp_welcome_panel' );
}

add_action( 'admin_init', 'montela_remove_welcome_panel' );

/**
 * Keeps the welcome panel dismissed so its empty container never renders.
 *
 * Core prints the #welcome-panel wrapper whenever the show_welcome_panel
 * user meta is 1 (the default for new users), even with the content
 * unhooked — forcing it to 0 on the dashboard hides the empty shell.
 *
 * @since 1.12.0
 */
function montela_dismiss_welcome_panel() {
	$user_id = get_current_user_id();

	if ( 1 === (int) get_user_meta( $user_id, 'show_welcome_panel', true ) ) {
		update_user_meta( $user_id, 'show_welcome_panel', 0 );
	}
}

add_action( 'load-index.php', 'montela_dismiss_welcome_panel' );

/**
 * Enqueues the custom login page stylesheet (wp-login.php screens only).
 *
 * After core's login styles (dependency): our rules have the same weight as
 * core's, and on a tie the later stylesheet wins. WordPress 7.1 also loads
 * the admin colour schemes here, which take over otherwise.
 */
function montela_login_css() {
	montela_vite_enqueue_style( 'admin-login-css', 'assets/sass/admin-login.sass', array( 'login' ) );
}

add_action( 'login_enqueue_scripts', 'montela_login_css', 10 );

/**
 * Routes wp_die() pages through montela_wp_die_handler(), so they get the
 * login stylesheet. Only the default HTML handler is replaced: AJAX, JSON
 * and XML-RPC answers, and any other plugin's handler, are left alone.
 *
 * @since 1.57.1
 *
 * @param callable $handler The wp_die() handler.
 * @return callable
 */
function montela_wp_die_handler_filter( $handler ) {
	return '_default_wp_die_handler' === $handler ? 'montela_wp_die_handler' : $handler;
}
add_filter( 'wp_die_handler', 'montela_wp_die_handler_filter' );

/**
 * The default wp_die() page with the login stylesheet added before </head>.
 *
 * The wp_die() page is printed at once — no enqueue, no hook in its
 * <head> — and wp-login.php calls it before login_enqueue_scripts on some
 * screens (?action=confirmaction, ?action=logout). Core's handler draws the
 * page unchanged; an output buffer only adds the <link>. Inside wp-admin,
 * where the page is already open, there's no </head> and nothing changes.
 *
 * @since 1.57.1
 *
 * @param string|WP_Error $message Error message or WP_Error object.
 * @param string|int      $title   Optional. Error title or response code.
 * @param string|array    $args    Optional. Arguments to control behavior.
 * @return void
 */
function montela_wp_die_handler( $message, $title = '', $args = array() ) {
	$href = function_exists( 'montela_vite_style_url' ) ? montela_vite_style_url( 'assets/sass/admin-login.sass' ) : '';

	if ( $href ) {
		ob_start(
			static function ( $html ) use ( $href ) {
				// The page bypasses the enqueue, so the tag is written here.
				$link = '<link rel="stylesheet" id="admin-login-css" href="' . esc_url( $href ) . '" media="all" />'; // phpcs:ignore WordPress.WP.EnqueuedResources.NonEnqueuedStylesheet
				return preg_replace( '#</head>#i', $link . '</head>', $html, 1 );
			}
		);
	}

	_default_wp_die_handler( $message, $title, $args );
}

/**
 * Enqueues the custom admin stylesheet (wp-admin screens only).
 *
 * @since 1.9.0
 */
function montela_admin_css() {
	// After core's admin styles and colour scheme, so ours win the ties.
	montela_vite_enqueue_style( 'admin-dashboard-css', 'assets/sass/admin-dashboard.sass', array( 'wp-admin', 'colors' ) );
}

add_action( 'admin_enqueue_scripts', 'montela_admin_css', 10 );

/**
 * Enqueues the admin bar stylesheet wherever the bar is rendered.
 *
 * The admin bar markup is identical on wp-admin and on the front end,
 * so a single small bundle is loaded in both contexts (only when the
 * bar is actually showing).
 *
 * @since 1.13.0
 */
function montela_admin_bar_css() {
	if ( ! is_admin_bar_showing() ) {
		return;
	}

	montela_vite_enqueue_style( 'montela-admin-bar-css', 'assets/sass/admin-bar.sass', array( 'admin-bar' ) );
}

add_action( 'admin_enqueue_scripts', 'montela_admin_bar_css', 10 );
add_action( 'wp_enqueue_scripts', 'montela_admin_bar_css', 10 );

/**
 * Changes the login logo link to point to the site homepage.
 *
 * @return string
 */
function montela_login_url() {
	return home_url();
}

add_filter( 'login_headerurl', 'montela_login_url' );

/**
 * Changes the login logo alt text to the site name.
 *
 * @return string
 */
function montela_login_title() {
	return get_option( 'blogname' );
}

add_filter( 'login_headertext', 'montela_login_title' );

/**
 * Replaces the admin footer text with the agency credit.
 */
function montela_custom_admin_footer() {
	echo wp_kses_post( __( '<span id="footer-thankyou">Developed by <a href="https://dig.id" target="_blank">dig.id</a></span>.', 'montela' ) );
}

add_filter( 'admin_footer_text', 'montela_custom_admin_footer' );

/**
 * Removes the WordPress logo from the admin toolbar.
 *
 * @param WP_Admin_Bar $wp_admin_bar Admin bar instance.
 */
function montela_remove_wp_logo( $wp_admin_bar ) {
	$wp_admin_bar->remove_node( 'wp-logo' );
}

add_action( 'admin_bar_menu', 'montela_remove_wp_logo', 999 );

/**
 * Allows SVG uploads for administrator and editor users.
 *
 * @param array $upload_mimes Allowed mime types.
 * @return array
 */
add_filter(
	'upload_mimes',
	function ( $upload_mimes ) {
		if ( ! current_user_can( 'edit_others_posts' ) ) {
			return $upload_mimes;
		}

		$upload_mimes['svg']  = 'image/svg+xml';
		$upload_mimes['svgz'] = 'image/svg+xml';

		return $upload_mimes;
	}
);

/**
 * Fixes SVG mime type detection on upload.
 *
 * @param array        $wp_check_filetype_and_ext Filetype check result.
 * @param string       $file                      Full path to the file.
 * @param string       $filename                  The file name.
 * @param string[]     $mimes                     Allowed mime types.
 * @return array
 */
add_filter(
	'wp_check_filetype_and_ext',
	function ( $wp_check_filetype_and_ext, $file, $filename, $mimes ) {

		if ( ! $wp_check_filetype_and_ext['type'] ) {
			$check_filetype  = wp_check_filetype( $filename, $mimes );
			$ext             = $check_filetype['ext'];
			$type            = $check_filetype['type'];
			$proper_filename = $filename;

			if ( $type && str_starts_with( $type, 'image/' ) && 'svg' !== $ext ) {
				$ext  = false;
				$type = false;
			}

			$wp_check_filetype_and_ext = compact( 'ext', 'type', 'proper_filename' );
		}

		return $wp_check_filetype_and_ext;
	},
	10,
	4
);

// Disable comments completely.
add_action(
	'admin_init',
	function () {
		global $pagenow;

		if ( 'edit-comments.php' === $pagenow ) {
			wp_safe_redirect( admin_url() );
			exit;
		}

		remove_meta_box( 'dashboard_recent_comments', 'dashboard', 'normal' );

		foreach ( get_post_types() as $post_type ) {
			if ( post_type_supports( $post_type, 'comments' ) ) {
				remove_post_type_support( $post_type, 'comments' );
				remove_post_type_support( $post_type, 'trackbacks' );
			}
		}
	}
);

add_filter( 'comments_open', '__return_false', 20, 2 );
add_filter( 'pings_open', '__return_false', 20, 2 );
add_filter( 'comments_array', '__return_empty_array', 10, 2 );

add_action(
	'admin_menu',
	function () {
		remove_menu_page( 'edit-comments.php' );
	}
);

add_action(
	'init',
	function () {
		if ( is_admin_bar_showing() ) {
			remove_action( 'admin_bar_menu', 'wp_admin_bar_comments_menu', 60 );
		}
	}
);

// Redirect attachment pages to the parent post or homepage.
add_action(
	'template_redirect',
	function () {
		global $post;
		if ( ! is_attachment() || ! isset( $post->post_parent ) || ! is_numeric( $post->post_parent ) ) {
			return;
		}

		if ( 0 !== $post->post_parent && 'trash' !== get_post_status( $post->post_parent ) ) {
			wp_safe_redirect( get_permalink( $post->post_parent ), 301 );
		} else {
			wp_safe_redirect( get_bloginfo( 'wpurl' ), 302 );
		}
		exit;
	},
	1
);

/**
 * Apartments, tab "Included": the section is always the cream band, so the
 * Style field is hidden and set to cream — which also shows the button and
 * the list, otherwise hidden by their conditional logic (bands only).
 *
 * @since 1.51.0
 *
 * @param array $field ACF field.
 * @return array
 */
function montela_apartment_box_text_style( $field ) {
	$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	if ( ! $screen || 'apartment' !== $screen->post_type ) {
		return $field;
	}

	$field['value']            = 'cream';
	$field['wrapper']['class'] = trim( $field['wrapper']['class'] . ' acf-hidden' );
	return $field;
}
add_filter( 'acf/prepare_field/name=section_box_text_style', 'montela_apartment_box_text_style' );

/**
 * Page templates edited only through ACF that hold WYSIWYG fields.
 *
 * On these pages the block editor is switched off: TinyMCE editors inside
 * ACF meta boxes can come up blank under the block editor (it moves the
 * meta box area around after load, which reloads the editor iframes).
 * None of these templates prints the post content.
 *
 * @since 1.65.1
 *
 * @return string[] Template file names, relative to the theme.
 */
function montela_classic_editor_templates() {
	return apply_filters(
		'montela_classic_editor_templates',
		array(
			'page-templates/page-arrival.php',
			'page-templates/page-guest-folder.php',
		)
	);
}

/**
 * Checks whether a post uses one of the classic-editor templates.
 *
 * @since 1.65.1
 *
 * @param WP_Post $post The post being edited.
 * @return bool
 */
function montela_uses_classic_editor_template( $post ) {
	return $post instanceof WP_Post && in_array( get_page_template_slug( $post ), montela_classic_editor_templates(), true );
}

/**
 * Opens the classic edit screen for pages with a classic-editor template.
 *
 * @since 1.65.1
 *
 * @param bool    $use_block_editor Whether the block editor is used.
 * @param WP_Post $post             The post being edited.
 * @return bool
 */
function montela_disable_block_editor_for_templates( $use_block_editor, $post ) {
	return montela_uses_classic_editor_template( $post ) ? false : $use_block_editor;
}

add_filter( 'use_block_editor_for_post', 'montela_disable_block_editor_for_templates', 10, 2 );

/**
 * Hides the (unused) content editor on those pages' classic edit screen.
 *
 * @since 1.65.1
 *
 * @param WP_Post $post The page being edited.
 */
function montela_hide_content_editor_for_templates( $post ) {
	if ( montela_uses_classic_editor_template( $post ) ) {
		remove_post_type_support( 'page', 'editor' );
	}
}

add_action( 'add_meta_boxes_page', 'montela_hide_content_editor_for_templates' );
