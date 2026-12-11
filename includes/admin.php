<?php
/**
 * wp-admin pages: Link in Bio › Overview, Links (the links dashboard inside wp-admin), Settings.
 */

defined( 'ABSPATH' ) || exit;

add_action( 'admin_menu', 'homl_admin_menu' );
function homl_admin_menu() {
	add_menu_page( 'Link in Bio', 'Link in Bio', HOML_CAP, 'hom-links', 'homl_admin_pages', 'dashicons-admin-links', 58 );
	add_submenu_page( 'hom-links', 'Link pages · Link in Bio', 'Link pages', HOML_CAP, 'hom-links', 'homl_admin_pages' );
	// The editor for one page: opened from "Edit links" on Link pages (?pid=…), so it has no menu item of its own.
	add_submenu_page( '', 'Links · Link in Bio', 'Links', HOML_CAP, 'hom-links-edit', 'homl_admin_links' );
	add_submenu_page( 'hom-links', 'Settings · Link in Bio', 'Settings', 'manage_options', 'hom-links-settings', 'homl_admin_settings' );
}

// Keep "Link in Bio › Link pages" highlighted while a page is being edited.
add_filter( 'parent_file', function ( $file ) {
	return ( isset( $_GET['page'] ) && 'hom-links-edit' === $_GET['page'] ) ? 'hom-links' : $file;
} );
add_filter( 'submenu_file', function ( $file ) {
	return ( isset( $_GET['page'] ) && 'hom-links-edit' === $_GET['page'] ) ? 'hom-links' : $file;
} );

// wp-admin › Link in Bio pages work on the page named in ?pid= (default: the first page).
add_action( 'admin_init', function () {
	if ( isset( $_GET['page'] ) && 0 === strpos( (string) $_GET['page'], 'hom-links' ) ) {
		$pid = isset( $_GET['pid'] ) ? sanitize_key( $_GET['pid'] ) : 'main';
		if ( 'hom-links-edit' === $_GET['page'] && ! homl_page_exists( $pid ) ) {
			// Deleted or moved to the Bin since this tab was opened: never fall back to (and save over) another page.
			set_transient( 'homl_notice_' . get_current_user_id(), array( 'err', 'That page was deleted or is in the Bin, so nothing was saved.', 'bin' ), 120 );
			wp_safe_redirect( admin_url( 'admin.php?page=hom-links' ) );
			exit;
		}
		homl_set_pid( $pid );
	}
}, 1 );

add_action( 'admin_enqueue_scripts', function ( $hook ) {
	if ( false === strpos( (string) $hook, 'hom-links' ) ) {
		return;
	}
	wp_enqueue_style( 'hom-links-admin', homl_asset_url( 'admin.css' ), array(), null );
	if ( false !== strpos( (string) $hook, 'page_hom-links' ) && false === strpos( (string) $hook, 'hom-links-' ) ) {
		wp_enqueue_style( 'hom-links-page', homl_asset_url( 'links.css' ), array(), null ); // theme colours for the swatches.
		wp_enqueue_style( 'hom-links-pages', homl_asset_url( 'pages.css' ), array( 'hom-links-admin' ), null );
	}
} );

/** Page title with the Invade Marketing credit (no tab bar: the pages are the submenu items). */
function homl_admin_header( $title, $actions = array() ) {
	// Standard WordPress header: notices from WordPress and other plugins are placed after .wp-header-end.
	echo '<h1 class="wp-heading-inline">' . esc_html( $title ) . '</h1>';
	foreach ( $actions as $label => $url ) {
		echo ' <a href="' . esc_url( $url ) . '" class="page-title-action" target="_blank" rel="noopener">' . esc_html( $label ) . '</a>';
	}
	echo '<hr class="wp-header-end">';
}

// "Link in Bio by Invade Marketing" in the wp-admin footer on the plugin's pages.
add_filter( 'admin_footer_text', function ( $text ) {
	$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	if ( ! $screen || false === strpos( (string) $screen->id, 'hom-links' ) ) {
		return $text;
	}
	return 'Link in Bio by <a href="https://invademarketing.com/" target="_blank" rel="noopener" class="homl-admin-credit"><img src="' . esc_url( plugins_url( 'assets/invade-marketing.png', HOML_FILE ) ) . '" alt="" width="18" height="18"> Invade Marketing</a>';
} );

/* ------------------------------------------------------------------ *
 * Link pages: every page, add / rename / delete / Bin, who can edit which page
 * ------------------------------------------------------------------ */

function homl_admin_pages_url() {
	return admin_url( 'admin.php?page=hom-links' );
}

add_action( 'admin_init', function () {
	if ( ! isset( $_GET['page'] ) || 'hom-links' !== $_GET['page'] || ! current_user_can( HOML_CAP ) ) {
		return;
	}
	if ( homl_can_manage_pages() ) {
		homl_clean_bin();
	}
	if ( 'POST' !== $_SERVER['REQUEST_METHOD'] ) {
		return;
	}
	$ok = isset( $_POST['homl_nonce'] ) && wp_verify_nonce( sanitize_key( $_POST['homl_nonce'] ), 'homl_save' );
	$n  = homl_pages_post( $ok ); // answers the address check itself.
	set_transient( 'homl_notice_' . get_current_user_id(), $n, 120 );
	wp_safe_redirect( homl_admin_pages_url() . ( $n[2] ? '#' . $n[2] : '' ) );
	exit;
} );

function homl_admin_pages() {
	$notice = get_transient( 'homl_notice_' . get_current_user_id() );
	delete_transient( 'homl_notice_' . get_current_user_id() );
	?>
	<div class="wrap homl-admin homl-admin--pages">
		<?php homl_admin_header( 'Link pages' ); ?>
		<?php if ( homl_setup_pending() && current_user_can( 'manage_options' ) ) : ?>
			<div class="notice notice-info"><p>Setup isn't finished yet. <a href="<?php echo esc_url( homl_url( 'dash', 'main' ) ); ?>" target="_blank" rel="noopener">Run the setup</a> to choose the first page's address.</p></div>
		<?php endif; ?>
		<?php echo homl_pages_html( homl_admin_pages_url(), true, is_array( $notice ) ? $notice : array() ); // escaped inside. ?>
	</div>
	<?php
}

/* ------------------------------------------------------------------ *
 * Links: the same dashboard the team uses, inside wp-admin
 * ------------------------------------------------------------------ */

function homl_admin_links_url() {
	return add_query_arg( array( 'page' => 'hom-links-edit', 'pid' => homl_pid() ), admin_url( 'admin.php' ) );
}

// Saving, uploads, link previews and the live preview from wp-admin › Link in Bio › Links.
add_action( 'admin_init', function () {
	if ( ! isset( $_GET['page'] ) || 'hom-links-edit' !== $_GET['page'] || 'POST' !== $_SERVER['REQUEST_METHOD'] || ! homl_can_edit_page() ) {
		return;
	}
	$ok = isset( $_POST['homl_nonce'] ) && wp_verify_nonce( sanitize_key( $_POST['homl_nonce'] ), 'homl_save' );
	$GLOBALS['homl_admin_notice'] = homl_dashboard_post( $ok, current_user_can( 'manage_options' ), homl_admin_links_url() );
} );

add_action( 'admin_enqueue_scripts', function ( $hook ) {
	if ( false === strpos( (string) $hook, 'hom-links-edit' ) ) {
		return;
	}
	wp_enqueue_style( 'hom-links-page', homl_asset_url( 'links.css' ), array(), null );
	wp_enqueue_style( 'hom-links-dash', homl_asset_url( 'dashboard.css' ), array( 'hom-links-page' ), null );
	wp_enqueue_style( 'hom-links-admin-links', homl_asset_url( 'admin-links.css' ), array( 'hom-links-dash' ), null );
	if ( 'bangkok' === homl_theme( homl_get() ) ) {
		wp_enqueue_style( 'hom-links-dmsans', 'https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&display=swap', array(), null ); // the preview uses the page's own font.
	}
	wp_enqueue_script( 'hom-links-dash', homl_asset_url( 'dashboard.js' ), array(), null, true );
	wp_enqueue_script( 'hom-links-setup', homl_asset_url( 'setup.js' ), array(), null, true );
} );

function homl_admin_links() {
	if ( ! homl_can_edit_page() ) {
		echo '<div class="wrap"><h1>Links</h1><p>You can\'t edit this page.</p></div>';
		return;
	}
	$d      = homl_get();
	$notice = isset( $_GET['saved'] ) ? 'saved' : ( isset( $GLOBALS['homl_admin_notice'] ) ? $GLOBALS['homl_admin_notice'] : '' );
	?>
	<div class="wrap homl-admin homl-admin--links">
		<p class="homl-admin-back"><a href="<?php echo esc_url( homl_admin_pages_url() ); ?>">‹ All link pages</a></p>
		<?php homl_admin_header( homl_page_name() . ' page links', array( 'View live page ↗' => homl_url( 'page' ) ) ); ?>
		<?php echo homl_custom_style( $d ); // sanitized colours. ?>
		<div class="homl-app homl-app--dash homl-app--wpadmin homl-t-<?php echo esc_attr( homl_theme( $d ) ); ?>" data-homl-theme-scope>
			<?php
			$GLOBALS['homl_wp'] = true;
			$html               = homl_dashboard_html( $d, current_user_can( 'manage_options' ), $notice, homl_admin_links_url() );
			// Standard WordPress buttons and notices.
			$html = str_replace(
				array( 'class="homl-btn2 ', 'class="homl-btn2"', 'class="homl-primary"', 'class="homl-alert homl-alert--ok', 'class="homl-alert homl-alert--err', 'class="homl-alert"' ),
				array( 'class="button homl-btn2 ', 'class="button homl-btn2"', 'class="button button-primary button-large homl-primary"', 'class="notice notice-success inline homl-alert homl-alert--ok', 'class="notice notice-error inline homl-alert homl-alert--err', 'class="notice notice-info inline homl-alert"' ),
				$html
			);
			echo $html; // escaped inside homl_dashboard_html.
			?>
		</div>
	</div>
	<?php
}

/* ------------------------------------------------------------------ *
 * Settings (administrators)
 * ------------------------------------------------------------------ */

add_action( 'admin_post_homl_settings', 'homl_admin_settings_save' );
function homl_admin_settings_save() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Not allowed.' );
	}
	check_admin_referer( 'homl_settings' );
	$post     = wp_unslash( $_POST );
	$tracking = array(
		'gtm'     => preg_replace( '/[^A-Z0-9-]/', '', strtoupper( (string) ( isset( $post['tracking']['gtm'] ) ? $post['tracking']['gtm'] : '' ) ) ),
		'hubspot' => preg_replace( '/[^0-9]/', '', (string) ( isset( $post['tracking']['hubspot'] ) ? $post['tracking']['hubspot'] : '' ) ),
	);
	$urls = array();
	// Tracking is the same on every page (live and in the Bin); "keep data" is read from the first page.
	foreach ( homl_all_pages() as $id => $p ) {
		$d             = homl_get( $id );
		$d['tracking'] = $tracking;
		if ( 'main' === $id ) {
			$d['options'] = array( 'keep_data' => empty( $post['options']['keep_data'] ) ? 0 : 1 );
		}
		update_option( $p['opt'], $d );
		$urls[] = homl_url( 'page', $id );
	}
	homl_purge_page( $urls );
	wp_safe_redirect( add_query_arg( array( 'page' => 'hom-links-settings', 'homl' => 'saved' ), admin_url( 'admin.php' ) ) );
	exit;
}

function homl_admin_settings() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$d    = homl_get( 'main' );
	$msg  = isset( $_GET['homl'] ) ? sanitize_key( $_GET['homl'] ) : '';
	$keep = ! empty( $d['options']['keep_data'] );
	?>
	<div class="wrap homl-admin">
		<?php homl_admin_header( 'Link in Bio Settings' ); ?>
		<?php if ( 'saved' === $msg ) : ?><div class="notice notice-success is-dismissible"><p>Settings saved.</p></div><?php endif; ?>

		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="homl-admin-form" id="homl-admin-settings">
			<input type="hidden" name="action" value="homl_settings">
			<?php wp_nonce_field( 'homl_settings' ); ?>

			<div class="homl-admin-card">
				<h2>Page addresses</h2>
				<p>Each page's address is changed on <a href="<?php echo esc_url( homl_admin_pages_url() ); ?>">Link pages</a> (Rename or move). The sign-in and dashboard move with it (address-login, address-dashboard).</p>
			</div>

			<div class="homl-admin-card">
				<h2>Tracking</h2>
				<p class="description">Used on every link page.</p>
				<table class="form-table" role="presentation">
					<tr><th scope="row"><label for="homl-gtm">Google Tag Manager ID</label></th><td><input type="text" class="regular-text" id="homl-gtm" name="tracking[gtm]" value="<?php echo esc_attr( $d['tracking']['gtm'] ); ?>" placeholder="GTM-XXXXXXX"></td></tr>
					<tr><th scope="row"><label for="homl-hs">HubSpot portal ID</label></th><td><input type="text" class="regular-text" id="homl-hs" name="tracking[hubspot]" value="<?php echo esc_attr( $d['tracking']['hubspot'] ); ?>" inputmode="numeric"></td></tr>
				</table>
			</div>

			<div class="homl-admin-card">
				<h2>Team access</h2>
				<p>People with the <strong>Link manager</strong> role can edit the links and look of the pages ticked for them on <a href="<?php echo esc_url( admin_url( 'admin.php?page=hom-links#team' ) ); ?>">Link pages</a>, and nothing else on the site.</p>
				<p><a class="button" href="<?php echo esc_url( admin_url( 'user-new.php' ) ); ?>">Add a Link manager</a> <a class="button" href="<?php echo esc_url( admin_url( 'users.php?role=' . HOML_ROLE ) ); ?>">See Link managers</a></p>
				<p class="description">Deactivating the plugin takes the pages, sign-ins and dashboards offline and removes the role; Link managers become Subscribers.</p>
			</div>

			<div class="homl-admin-card">
				<h2>Setup &amp; data</h2>
				<p><a class="button" href="<?php echo esc_url( add_query_arg( 'setup', '1', homl_url( 'dash' ) ) ); ?>" target="_blank" rel="noopener">Run the setup again ↗</a></p>
				<label><input type="checkbox" name="options[keep_data]" value="1"<?php checked( $keep ); ?>> Keep the links and settings if the plugin is deleted</label>
				<p class="description">Untick to remove everything when the plugin is deleted (not when it's only deactivated).</p>
			</div>

			<?php submit_button( 'Save settings' ); ?>
		</form>
	</div>
	<?php
}
