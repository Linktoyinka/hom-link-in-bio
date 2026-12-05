<?php
/**
 * wp-admin pages: Link in Bio › Overview, Links (the links dashboard inside wp-admin), Settings.
 */

defined( 'ABSPATH' ) || exit;

add_action( 'admin_menu', 'homl_admin_menu' );
function homl_admin_menu() {
	add_menu_page( 'Link in Bio', 'Link in Bio', HOML_CAP, 'hom-links', 'homl_admin_overview', 'dashicons-admin-links', 58 );
	add_submenu_page( 'hom-links', 'Link in Bio', 'Overview', HOML_CAP, 'hom-links', 'homl_admin_overview' );
	add_submenu_page( 'hom-links', 'Links · Link in Bio', 'Links', HOML_CAP, 'hom-links-edit', 'homl_admin_links' );
	add_submenu_page( 'hom-links', 'Settings · Link in Bio', 'Settings', 'manage_options', 'hom-links-settings', 'homl_admin_settings' );
}

add_action( 'admin_enqueue_scripts', function ( $hook ) {
	if ( false === strpos( (string) $hook, 'hom-links' ) ) {
		return;
	}
	wp_enqueue_style( 'hom-links-admin', homl_asset_url( 'admin.css' ), array(), null );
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
 * Overview
 * ------------------------------------------------------------------ */

function homl_admin_overview() {
	$d      = homl_get();
	$page   = homl_url( 'page' );
	$themes = homl_themes();
	$theme  = homl_theme( $d );
	$count  = function ( $items ) {
		return count( array_filter( $items, function ( $i ) { return 'link' === $i['type'] && ! empty( $i['on'] ); } ) );
	};
	$hidden = array();
	foreach ( $d['layout'] as $row ) {
		if ( empty( $row['on'] ) ) {
			$hidden[] = homl_sections()[ $row['key'] ];
		}
	}
	$managers = get_users( array( 'role' => HOML_ROLE, 'fields' => array( 'ID', 'display_name', 'user_email' ) ) );
	$bio      = add_query_arg( array( 'utm_source' => 'instagram', 'utm_medium' => 'social', 'utm_campaign' => 'link_in_bio' ), $page );
	?>
	<div class="wrap homl-admin">
		<?php homl_admin_header( 'Link in Bio', array( 'View live page ↗' => homl_url( 'page' ) ) ); ?>
		<?php if ( homl_setup_pending() ) : ?>
			<div class="notice notice-info"><p>Setup isn't finished yet. <a href="<?php echo esc_url( homl_url( 'dash' ) ); ?>" target="_blank" rel="noopener">Run the setup</a> to choose the page address.</p></div>
		<?php endif; ?>

		<div class="homl-admin-hero">
			<div>
				<p class="homl-admin-label">Live page</p>
				<p class="homl-admin-url"><a href="<?php echo esc_url( $page ); ?>" target="_blank" rel="noopener"><?php echo esc_html( preg_replace( '#^https?://#', '', $page ) ); ?></a></p>
				<p class="description">Theme: <strong><?php echo esc_html( $themes[ $theme ][0] ); ?></strong><?php echo ! empty( $d['updated'] ) ? ' · Last saved ' . esc_html( human_time_diff( (int) $d['updated'] ) ) . ' ago' : ''; ?></p>
			</div>
			<div class="homl-admin-actions">
				<a class="button button-primary button-hero" href="<?php echo esc_url( admin_url( 'admin.php?page=hom-links-edit' ) ); ?>">Edit links</a>
				<a class="button button-hero" href="<?php echo esc_url( $page ); ?>" target="_blank" rel="noopener">View live page ↗</a>
			</div>
		</div>

		<div class="homl-admin-grid">
			<div class="homl-admin-card">
				<h2>On the page</h2>
				<ul class="homl-admin-stats">
					<li><strong><?php echo (int) $count( $d['promotions']['items'] ); ?></strong> promotions</li>
					<li><strong><?php echo (int) $count( $d['tickets']['items'] ); ?></strong> tickets &amp; events</li>
					<li><strong><?php echo (int) $count( $d['trainings']['items'] ); ?></strong> trainings</li>
					<li><strong><?php echo (int) ( $count( $d['more']['items'] ) + $count( $d['others']['items'] ) ); ?></strong> other links</li>
					<li><strong><?php echo (int) count( $d['social'] ); ?></strong> social icons</li>
				</ul>
				<?php if ( $hidden ) : ?><p class="description">Hidden sections: <?php echo esc_html( implode( ', ', $hidden ) ); ?>.</p><?php endif; ?>
			</div>

			<div class="homl-admin-card">
				<h2>Shortcuts</h2>
				<p class="homl-admin-links">
					<a class="button" href="<?php echo esc_url( homl_url( 'dash' ) ); ?>" target="_blank" rel="noopener">Open the links dashboard ↗</a>
					<a class="button" href="<?php echo esc_url( homl_url( 'login' ) ); ?>" target="_blank" rel="noopener">Link manager sign-in page ↗</a>
					<?php if ( current_user_can( 'manage_options' ) ) : ?>
						<a class="button" href="<?php echo esc_url( add_query_arg( 'setup', '1', homl_url( 'dash' ) ) ); ?>" target="_blank" rel="noopener">Run the setup again ↗</a>
					<?php endif; ?>
				</p>
				<label class="homl-admin-copy">Link for the Instagram bio (counts visits as Instagram in Google Analytics)
					<span><input type="text" readonly value="<?php echo esc_attr( $bio ); ?>" onclick="this.select()"><button type="button" class="button" onclick="var i=this.previousElementSibling;i.select();navigator.clipboard&&navigator.clipboard.writeText(i.value);this.textContent='Copied';">Copy</button></span>
				</label>
			</div>

			<div class="homl-admin-card">
				<h2>Link managers</h2>
				<?php if ( $managers ) : ?>
					<ul class="homl-admin-people">
						<?php foreach ( $managers as $u ) : ?>
							<li><span><?php echo esc_html( $u->display_name ); ?></span> <span class="description"><?php echo esc_html( $u->user_email ); ?></span></li>
						<?php endforeach; ?>
					</ul>
				<?php else : ?>
					<p class="description">No Link managers yet.</p>
				<?php endif; ?>
				<?php if ( current_user_can( 'create_users' ) ) : ?>
					<p><a class="button" href="<?php echo esc_url( admin_url( 'user-new.php' ) ); ?>">Add a Link manager</a></p>
					<p class="description">Choose the role <strong>Link manager</strong>. They sign in at <?php echo esc_html( preg_replace( '#^https?://#', '', homl_url( 'login' ) ) ); ?> and only see the links dashboard.</p>
				<?php endif; ?>
			</div>
		</div>
	</div>
	<?php
}

/* ------------------------------------------------------------------ *
 * Links: the same dashboard the team uses, inside wp-admin
 * ------------------------------------------------------------------ */

function homl_admin_links_url() {
	return admin_url( 'admin.php?page=hom-links-edit' );
}

// Saving, uploads, link previews and the live preview from wp-admin › Link in Bio › Links.
add_action( 'admin_init', function () {
	if ( ! isset( $_GET['page'] ) || 'hom-links-edit' !== $_GET['page'] || 'POST' !== $_SERVER['REQUEST_METHOD'] || ! current_user_can( HOML_CAP ) ) {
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
	wp_enqueue_script( 'hom-links-dash', homl_asset_url( 'dashboard.js' ), array(), null, true );
	wp_enqueue_script( 'hom-links-setup', homl_asset_url( 'setup.js' ), array(), null, true );
} );

function homl_admin_links() {
	$d      = homl_get();
	$notice = isset( $_GET['saved'] ) ? 'saved' : ( isset( $GLOBALS['homl_admin_notice'] ) ? $GLOBALS['homl_admin_notice'] : '' );
	?>
	<div class="wrap homl-admin homl-admin--links">
		<?php homl_admin_header( 'Links', array( 'View live page ↗' => homl_url( 'page' ) ) ); ?>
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
	$post = wp_unslash( $_POST );
	$d    = homl_get();
	$old  = $d['slug'];
	$msg  = 'saved';

	$slug = sanitize_title( isset( $post['slug'] ) ? $post['slug'] : '' );
	if ( $slug && $slug !== $old ) {
		if ( homl_slug_status( $slug )['ok'] ) {
			$d['slug'] = $slug;
			update_option( 'homl_flush', 1 );
		} else {
			$msg = 'slug_taken';
		}
	}
	$d['tracking'] = array(
		'gtm'     => preg_replace( '/[^A-Z0-9-]/', '', strtoupper( (string) ( isset( $post['tracking']['gtm'] ) ? $post['tracking']['gtm'] : '' ) ) ),
		'hubspot' => preg_replace( '/[^0-9]/', '', (string) ( isset( $post['tracking']['hubspot'] ) ? $post['tracking']['hubspot'] : '' ) ),
	);
	$d['options'] = array(
		'keep_data' => empty( $post['options']['keep_data'] ) ? 0 : 1,
	);
	$d['updated'] = time();
	update_option( HOML_OPT, $d );
	homl_purge_page( array( home_url( '/' . $old . '/' ), home_url( '/' . $d['slug'] . '/' ) ) );
	wp_safe_redirect( add_query_arg( array( 'page' => 'hom-links-settings', 'homl' => $msg ), admin_url( 'admin.php' ) ) );
	exit;
}

function homl_admin_settings() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$d    = homl_get();
	$msg  = isset( $_GET['homl'] ) ? sanitize_key( $_GET['homl'] ) : '';
	$keep = ! empty( $d['options']['keep_data'] );
	?>
	<div class="wrap homl-admin">
		<?php homl_admin_header( 'Link in Bio Settings' ); ?>
		<?php if ( 'saved' === $msg ) : ?><div class="notice notice-success is-dismissible"><p>Settings saved.</p></div><?php endif; ?>
		<?php if ( 'slug_taken' === $msg ) : ?><div class="notice notice-error is-dismissible"><p>The other settings are saved, but that page address is already in use, so the address was not changed.</p></div><?php endif; ?>

		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="homl-admin-form" id="homl-admin-settings">
			<input type="hidden" name="action" value="homl_settings">
			<?php wp_nonce_field( 'homl_settings' ); ?>

			<div class="homl-admin-card">
				<h2>Page address</h2>
				<p class="homl-admin-prefix"><span><?php echo esc_html( preg_replace( '#^https?://#', '', home_url( '/' ) ) ); ?></span><input type="text" name="slug" value="<?php echo esc_attr( $d['slug'] ); ?>" data-current="<?php echo esc_attr( $d['slug'] ); ?>" autocomplete="off" spellcheck="false" id="homl-slug"></p>
				<p class="homl-admin-status" id="homl-slug-status" aria-live="polite"></p>
				<p class="homl-admin-suggest" id="homl-slug-suggest" hidden></p>
				<p class="description">The sign-in and dashboard move with it (address-login, address-dashboard). If you change it, update the Instagram bio link too.</p>
			</div>

			<div class="homl-admin-card">
				<h2>Tracking</h2>
				<table class="form-table" role="presentation">
					<tr><th scope="row"><label for="homl-gtm">Google Tag Manager ID</label></th><td><input type="text" class="regular-text" id="homl-gtm" name="tracking[gtm]" value="<?php echo esc_attr( $d['tracking']['gtm'] ); ?>" placeholder="GTM-XXXXXXX"></td></tr>
					<tr><th scope="row"><label for="homl-hs">HubSpot portal ID</label></th><td><input type="text" class="regular-text" id="homl-hs" name="tracking[hubspot]" value="<?php echo esc_attr( $d['tracking']['hubspot'] ); ?>" inputmode="numeric"></td></tr>
				</table>
			</div>

			<div class="homl-admin-card">
				<h2>Team access</h2>
				<p>People with the <strong>Link manager</strong> role can edit the links and the page look, and nothing else on the site.</p>
				<p><a class="button" href="<?php echo esc_url( admin_url( 'user-new.php' ) ); ?>">Add a Link manager</a> <a class="button" href="<?php echo esc_url( admin_url( 'users.php?role=' . HOML_ROLE ) ); ?>">See Link managers</a></p>
				<p class="description">Deactivating the plugin removes the page, the sign-in, the dashboard and the role; Link managers become Subscribers.</p>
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
	<script>
	(function () {
		var input = document.getElementById('homl-slug'), status = document.getElementById('homl-slug-status'), sug = document.getElementById('homl-slug-suggest');
		var url = <?php echo wp_json_encode( homl_url( 'dash' ) ); ?>, nonce = <?php echo wp_json_encode( wp_create_nonce( 'homl_save' ) ); ?>, t = null, seq = 0;
		function slugify(v) { return v.toLowerCase().normalize('NFKD').replace(/[̀-ͯ]/g, '').replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '').slice(0, 40); }
		function check() {
			var s = slugify(input.value), my = ++seq;
			if (s === input.getAttribute('data-current')) { status.textContent = ''; sug.hidden = true; return; }
			if (s.length < 2) { status.className = 'homl-admin-status is-bad'; status.textContent = 'Type an address (letters, numbers and dashes).'; return; }
			status.className = 'homl-admin-status'; status.textContent = 'Checking…';
			var fd = new FormData(); fd.append('homl_nonce', nonce); fd.append('homl_action', 'slug_check'); fd.append('slug', s);
			fetch(url, { method: 'POST', body: fd, credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (res) {
				if (my !== seq || !res || !res.success) return;
				status.className = 'homl-admin-status ' + (res.data.ok ? 'is-ok' : 'is-bad');
				status.textContent = (res.data.ok ? '✓ ' : '✕ ') + res.data.message;
				sug.innerHTML = '';
				(res.data.suggestions || []).forEach(function (x) { var b = document.createElement('button'); b.type = 'button'; b.className = 'button button-small'; b.textContent = x; b.onclick = function () { input.value = x; check(); }; sug.appendChild(b); });
				sug.hidden = res.data.ok || !sug.children.length;
			});
		}
		input.addEventListener('input', function () {
			if (/[^a-z0-9-]/.test(input.value)) input.value = slugify(input.value);
			clearTimeout(t); t = setTimeout(check, 350);
		});
	})();
	</script>
	<?php
}
