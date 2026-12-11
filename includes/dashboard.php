<?php
/**
 * The links dashboard (/links-dashboard/): tabs, drag-to-reorder lists, live preview, image uploads.
 */

defined( 'ABSPATH' ) || exit;

function homl_view_dashboard() {
	if ( ! is_user_logged_in() ) {
		wp_safe_redirect( homl_url( 'login' ) );
		exit;
	}
	if ( ! current_user_can( HOML_CAP ) ) {
		homl_shell_start( 'No access' );
		echo '<div class="homl-auth"><h1>No access</h1><p class="homl-muted">This account cannot edit the links.</p><p><a href="' . esc_url( wp_logout_url( homl_url( 'login' ) ) ) . '">Sign out</a></p></div>';
		homl_shell_end();
		return;
	}

	// "All pages": the list of pages (and, for people who can manage pages, add / delete / Bin / team access).
	if ( isset( $_GET['view'] ) && 'pages' === $_GET['view'] ) {
		homl_view_pages_screen();
		return;
	}

	// Each page has its own dashboard: people only open the pages they were given.
	if ( ! homl_can_edit_page() ) {
		if ( homl_my_pages() ) {
			wp_safe_redirect( homl_home_dash() );
			exit;
		}
		homl_shell_start( 'No access' );
		echo '<div class="homl-auth"><h1>No access</h1><p class="homl-muted">This account cannot edit this link page. Ask an admin to give you access.</p><p><a href="' . esc_url( wp_logout_url( homl_url( 'login' ) ) ) . '">Sign out</a></p></div>';
		homl_shell_end();
		return;
	}

	$admin  = current_user_can( 'manage_options' );
	$notice = '';
	if ( 'POST' === $_SERVER['REQUEST_METHOD'] ) {
		$ok     = isset( $_POST['homl_nonce'] ) && wp_verify_nonce( sanitize_key( $_POST['homl_nonce'] ), 'homl_save' );
		$action = isset( $_POST['homl_action'] ) ? sanitize_key( $_POST['homl_action'] ) : 'save';

		if ( in_array( $action, array( 'slug_check', 'setup' ), true ) && 'main' === homl_pid() ) {
			if ( ! $admin ) {
				wp_send_json_error( array( 'message' => 'Only administrators can do this.' ), 403 );
			}
			$notice = homl_setup_action( $action, $ok ); // redirects on success.
			if ( $notice ) {
				homl_shell_start( 'Set up your link page', true );
				echo homl_setup_html( homl_get(), $notice ); // escaped inside.
				homl_shell_end( array( homl_asset_url( 'setup.js' ) ) );
				return;
			}
		} else {
			$notice = homl_dashboard_post( $ok, $admin, '' ); // saves and redirects, or answers a background request.
		}
	}

	// First run (or "Run setup again"): admins see the setup screen. Only for the first page; others are set up when added.
	if ( $admin && 'main' === homl_pid() && ( ( homl_setup_pending() && ! isset( $_GET['skip_setup'] ) ) || isset( $_GET['setup'] ) ) ) {
		homl_shell_start( 'Set up your link page', true );
		echo homl_setup_html( homl_get(), '' ); // escaped inside.
		homl_shell_end( array( homl_asset_url( 'setup.js' ) ) );
		return;
	}

	homl_shell_start( 'Links dashboard', true );
	echo homl_dashboard_html( homl_get(), $admin, isset( $_GET['saved'] ) ? 'saved' : $notice ); // escaped inside.
	homl_shell_end( array( homl_asset_url( 'dashboard.js' ), homl_asset_url( 'setup.js' ) ) );
}

/** "All pages" in the dashboard (front end): Link managers never see wp-admin, so they manage pages here. */
function homl_view_pages_screen() {
	$back = add_query_arg( 'view', 'pages', homl_url( 'dash' ) );
	if ( 'POST' === $_SERVER['REQUEST_METHOD'] ) {
		$ok = isset( $_POST['homl_nonce'] ) && wp_verify_nonce( sanitize_key( $_POST['homl_nonce'] ), 'homl_save' );
		$n  = homl_pages_post( $ok ); // answers the address check itself.
		set_transient( 'homl_notice_' . get_current_user_id(), $n, 120 );
		// After a page is deleted or its address changes, this dashboard's own address may be gone: go to one that exists.
		$to = homl_page_exists( homl_pid() ) ? add_query_arg( 'view', 'pages', homl_url( 'dash' ) ) : add_query_arg( 'view', 'pages', homl_home_dash() );
		wp_safe_redirect( $to . ( $n[2] ? '#' . $n[2] : '' ) );
		exit;
	}
	if ( ! homl_can_manage_pages() && count( homl_my_pages() ) < 2 && ! homl_can_edit_page() ) {
		wp_safe_redirect( homl_home_dash() );
		exit;
	}
	if ( homl_can_manage_pages() ) {
		homl_clean_bin();
	}
	$notice = get_transient( 'homl_notice_' . get_current_user_id() );
	delete_transient( 'homl_notice_' . get_current_user_id() );
	homl_shell_start( 'Link pages', true );
	?>
	<link rel="stylesheet" href="<?php echo esc_url( homl_asset_url( 'pages.css' ) ); ?>">
	<div class="homl-dash homl-dash--pages">
		<header class="homl-top">
			<div class="homl-brand">
				<span class="homl-brand-mark"><img src="<?php echo esc_url( homl_default_logo() ); ?>" alt=""></span>
				<span><strong>Link pages</strong><small><?php echo esc_html( wp_get_current_user()->display_name ); ?></small></span>
			</div>
			<nav class="homl-top-nav">
				<?php if ( homl_can_edit_page() ) : ?>
					<a class="homl-btn2 homl-btn2--quiet homl-top-link" href="<?php echo esc_url( homl_url( 'dash' ) ); ?>" aria-label="Back to <?php echo esc_attr( homl_page_name() ); ?>" title="Back to <?php echo esc_attr( homl_page_name() ); ?>"><?php echo homl_icon( 'up', 18 ); ?><span>Back to <?php echo esc_html( homl_page_name() ); ?></span></a>
				<?php endif; ?>
				<a class="homl-btn2 homl-btn2--quiet homl-top-link" href="<?php echo esc_url( wp_logout_url( add_query_arg( 'loggedout', '1', homl_url( 'login' ) ) ) ); ?>" aria-label="Sign out" title="Sign out"><?php echo homl_icon( 'logout', 18 ); ?><span>Sign out</span></a>
			</nav>
		</header>
		<main class="homl-pages-shell">
			<h1>Link pages</h1>
			<?php echo homl_pages_html( $back, false, is_array( $notice ) ? $notice : array() ); // escaped inside. ?>
		</main>
	</div>
	<?php
	homl_shell_end();
}

/**
 * Handles a dashboard POST (from /links-dashboard/ or wp-admin › Link in Bio › Links):
 * image upload, link preview, live preview, colours, or saving. $back = where to return after
 * saving ('' = the front-end dashboard). Returns 'err' when the form expired.
 */
function homl_dashboard_post( $ok, $admin, $back ) {
	$action = isset( $_POST['homl_action'] ) ? sanitize_key( $_POST['homl_action'] ) : 'save';
	if ( 'theme_css' === $action ) {
		wp_send_json_success( array( 'css' => homl_custom_style( array( 'custom' => homl_clean_colors( isset( $_POST['custom'] ) ? wp_unslash( (array) $_POST['custom'] ) : array() ) ) ) ) );
	}
	if ( 'upload' === $action ) {
		homl_upload( $ok );
	} elseif ( 'og' === $action ) {
		homl_og( $ok );
	} elseif ( 'preview' === $action ) {
		homl_preview( $ok, $admin );
	}
	if ( ! $ok ) {
		return 'err';
	}
	$old = homl_get();
	$new = homl_sanitize( $_POST, $old, $admin );
	if ( $new['slug'] !== $old['slug'] ) {
		$new['slug'] = $old['slug']; // the address is changed in wp-admin › Link in Bio › Settings only.
	}
	$new['updated'] = time();
	update_option( homl_opt_name(), $new );
	homl_purge_page( array( home_url( '/' . $new['slug'] . '/' ) ) );
	$tab = isset( $_POST['homl_tab'] ) ? sanitize_key( $_POST['homl_tab'] ) : '';
	$to  = add_query_arg( 'saved', '1', $back ? $back : home_url( '/' . $new['slug'] . '-dashboard/' ) );
	wp_safe_redirect( $tab ? $to . '#' . $tab : $to );
	exit;
}

/** Live preview: renders the posted (unsaved) form as the public page. */
function homl_preview( $ok, $admin ) {
	if ( ! $ok ) {
		status_header( 403 );
		exit( 'Expired' );
	}
	$d = homl_sanitize( $_POST, homl_get(), $admin );
	header( 'Content-Type: text/html; charset=utf-8' );
	echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><base target="_blank">';
	echo '<link rel="stylesheet" href="' . esc_url( homl_asset_url( 'links.css' ) ) . '">' . homl_custom_style( $d ) . '</head><body class="homl-body homl-t-' . esc_attr( homl_theme( $d ) ) . '">';
	echo homl_page_html( $d ); // escaped inside.
	echo '</body></html>';
	exit;
}

/** Image upload into the Media Library. Link managers can upload here only (they have no wp-admin access). */
function homl_upload( $ok ) {
	if ( ! $ok ) {
		wp_send_json_error( array( 'message' => 'The page expired. Reload it and try again.' ), 403 );
	}
	if ( empty( $_FILES['file'] ) || ! is_array( $_FILES['file'] ) ) {
		wp_send_json_error( array( 'message' => 'No file received.' ), 400 );
	}
	if ( (int) $_FILES['file']['size'] > 8 * 1024 * 1024 ) {
		wp_send_json_error( array( 'message' => 'The image is larger than 8 MB.' ), 400 );
	}
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/image.php';
	require_once ABSPATH . 'wp-admin/includes/media.php';

	$id = media_handle_upload(
		'file',
		0,
		array(),
		array(
			'test_form' => false,
			'mimes'     => array(
				'jpg|jpeg|jpe' => 'image/jpeg',
				'png'          => 'image/png',
				'webp'         => 'image/webp',
			),
		)
	);
	if ( is_wp_error( $id ) ) {
		wp_send_json_error( array( 'message' => $id->get_error_message() ), 400 );
	}
	$size = ( isset( $_POST['size'] ) && 'thumb' === $_POST['size'] ) ? 'medium' : 'large';
	$url  = wp_get_attachment_image_url( $id, $size );
	wp_send_json_success( array( 'url' => $url ? $url : wp_get_attachment_url( $id ) ) );
}

/**
 * Reads a link's preview (og:image, og:title) and saves the image into the Media Library,
 * so it keeps working when the other site's image link expires (WhatsApp, LINE…).
 */
function homl_og( $ok ) {
	if ( ! $ok ) {
		wp_send_json_error( array( 'message' => 'The page expired. Reload it and try again.' ), 403 );
	}
	$url = homl_href( homl_clean_url( isset( $_POST['url'] ) ? wp_unslash( $_POST['url'] ) : '' ) );
	if ( ! preg_match( '#^https?://#i', $url ) ) {
		wp_send_json_error( array( 'message' => 'Not a web link.' ), 400 );
	}
	$key    = 'homl_og_' . md5( $url );
	$cached = get_transient( $key );
	if ( is_array( $cached ) ) {
		wp_send_json_success( $cached );
	}

	$res = wp_safe_remote_get(
		$url,
		array(
			'timeout'             => 10,
			'redirection'         => 4,
			'user-agent'          => 'Mozilla/5.0 (compatible; HouseOfOm-LinkPreview/1.0; +' . home_url( '/' ) . ')',
			'limit_response_size' => 1024 * 1024,
		)
	);
	if ( is_wp_error( $res ) || (int) wp_remote_retrieve_response_code( $res ) >= 400 ) {
		wp_send_json_error( array( 'message' => 'Could not open that link.' ), 400 );
	}
	$html = (string) wp_remote_retrieve_body( $res );
	$meta = homl_parse_og( $html );
	$out  = array( 'image' => '', 'title' => $meta['title'] );

	if ( $meta['image'] ) {
		$img = $meta['image'];
		if ( ! preg_match( '#^https?://#i', $img ) ) { // relative image link.
			$p   = wp_parse_url( $url );
			$img = $p['scheme'] . '://' . $p['host'] . ( 0 === strpos( $img, '/' ) ? '' : '/' ) . ltrim( $img, '/' );
		}
		$out['image'] = $img;
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';
		$saved = media_sideload_image( $img, 0, $meta['title'] ? $meta['title'] : null, 'src' );
		if ( ! is_wp_error( $saved ) && $saved ) {
			$out['image'] = $saved; // our own copy.
		}
	}
	set_transient( $key, $out, DAY_IN_SECONDS );
	wp_send_json_success( $out );
}

function homl_parse_og( $html ) {
	$found = array();
	if ( preg_match_all( '#<meta\s[^>]*>#i', $html, $tags ) ) {
		foreach ( $tags[0] as $tag ) {
			if ( preg_match( '#(?:property|name)\s*=\s*["\']([^"\']+)["\']#i', $tag, $k ) && preg_match( '#content\s*=\s*["\']([^"\']*)["\']#i', $tag, $v ) ) {
				$name = strtolower( $k[1] );
				if ( ! isset( $found[ $name ] ) ) {
					$found[ $name ] = html_entity_decode( $v[1], ENT_QUOTES, 'UTF-8' );
				}
			}
		}
	}
	$title = '';
	foreach ( array( 'og:title', 'twitter:title' ) as $n ) {
		if ( ! empty( $found[ $n ] ) ) {
			$title = $found[ $n ];
			break;
		}
	}
	if ( ! $title && preg_match( '#<title[^>]*>([^<]+)</title>#i', $html, $t ) ) {
		$title = html_entity_decode( trim( $t[1] ), ENT_QUOTES, 'UTF-8' );
	}
	$image = '';
	foreach ( array( 'og:image:secure_url', 'og:image', 'og:image:url', 'twitter:image', 'twitter:image:src' ) as $n ) {
		if ( ! empty( $found[ $n ] ) ) {
			$image = trim( $found[ $n ] );
			break;
		}
	}
	return array( 'image' => esc_url_raw( $image ), 'title' => homl_text( $title, 90 ) );
}

/* ------------------------------------------------------------------ *
 * Building blocks
 * ------------------------------------------------------------------ */

function homl_image_field( $name, $value, $default, $label, $opts = array() ) {
	$opts = array_merge( array( 'round' => false, 'size' => 'large', 'help' => '', 'og' => false ), $opts );
	$show = $value ? $value : $default;
	ob_start();
	?>
	<div class="homl-img" data-img data-default="<?php echo esc_attr( $default ); ?>" data-size="<?php echo esc_attr( $opts['size'] ); ?>">
		<div class="homl-img-prev<?php echo $opts['round'] ? ' is-round' : ''; ?><?php echo $value ? '' : ' is-default'; ?><?php echo $show ? '' : ' is-empty'; ?>">
			<img src="<?php echo esc_url( $show ); ?>" alt=""<?php echo $show ? '' : ' hidden'; ?>>
			<span class="homl-img-none"<?php echo $show ? ' hidden' : ''; ?>><?php echo homl_icon( 'image', 26 ); ?></span>
		</div>
		<div class="homl-img-side">
			<span class="homl-lbl"><?php echo esc_html( $label ); ?></span>
			<input type="hidden" name="<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( $value ); ?>" data-img-value>
			<div class="homl-img-actions">
				<label class="homl-btn2"><?php echo homl_icon( 'upload', 18 ); ?> Upload<input type="file" accept="image/jpeg,image/png,image/webp" data-upload hidden></label>
				<?php if ( ! empty( $opts['og'] ) ) : ?>
					<button type="button" class="homl-btn2 homl-btn2--quiet" data-og><?php echo homl_icon( 'link', 18 ); ?> From link</button>
				<?php endif; ?>
				<button type="button" class="homl-btn2 homl-btn2--quiet" data-img-reset><?php echo $default ? 'Use default' : 'Remove'; ?></button>
			</div>
			<p class="homl-hint" data-img-status><?php echo esc_html( $opts['help'] ? $opts['help'] : 'JPG, PNG or WebP, up to 8 MB.' ); ?></p>
		</div>
	</div>
	<?php
	return ob_get_clean();
}

function homl_switch( $name, $on, $label = 'Show' ) {
	return '<label class="homl-switch" title="' . esc_attr( $label ) . '"><input type="checkbox" name="' . esc_attr( $name ) . '" value="1"' . ( $on ? ' checked' : '' ) . '><span class="homl-switch-ui" aria-hidden="true"></span><span class="homl-sr">' . esc_html( $label ) . '</span></label>';
}

function homl_row_tools() {
	return '<span class="homl-row-tools">'
		. '<button type="button" data-move="-1" aria-label="Move up" title="Move up">' . homl_icon( 'up', 18 ) . '</button>'
		. '<button type="button" data-move="1" aria-label="Move down" title="Move down">' . homl_icon( 'down', 18 ) . '</button>'
		. '<button type="button" data-remove aria-label="Remove" title="Remove" class="homl-del">' . homl_icon( 'trash', 18 ) . '</button>'
		. '</span>';
}

function homl_handle() {
	return '<button type="button" class="homl-handle" data-handle aria-label="Drag to reorder" title="Drag to reorder">' . homl_icon( 'grip', 20 ) . '</button>';
}

/** One row of a link list (button or heading). $p = field prefix with index, e.g. sections[trainings][items][3]. */
function homl_item_row( $p, $it ) {
	$type  = isset( $it['type'] ) && 'heading' === $it['type'] ? 'heading' : 'link';
	$label = isset( $it['label'] ) ? $it['label'] : '';
	ob_start();
	if ( 'heading' === $type ) {
		?>
	<li class="homl-row homl-row--heading" data-row>
		<div class="homl-row-head">
			<?php echo homl_handle(); ?>
			<span class="homl-row-ico" aria-hidden="true"><?php echo homl_icon( 'heading', 18 ); ?></span>
			<input type="hidden" name="<?php echo esc_attr( $p ); ?>[type]" value="heading">
			<input type="text" class="homl-inline" name="<?php echo esc_attr( $p ); ?>[label]" value="<?php echo esc_attr( $label ); ?>" placeholder="Heading, e.g. Teacher training in Bali" maxlength="90" aria-label="Heading text">
			<?php echo homl_switch( $p . '[on]', ! empty( $it['on'] ) ); ?>
			<?php echo homl_row_tools(); ?>
		</div>
	</li>
		<?php
	} else {
		$icon  = isset( $it['icon'] ) ? $it['icon'] : '';
		$image = isset( $it['image'] ) ? $it['image'] : '';
		$url   = isset( $it['url'] ) ? $it['url'] : '';
		?>
	<li class="homl-row" data-row>
		<div class="homl-row-head">
			<?php echo homl_handle(); ?>
			<span class="homl-row-ico" data-sum-ico aria-hidden="true"><?php echo $image ? '<img src="' . esc_url( $image ) . '" alt="">' : ( $icon ? homl_icon( $icon, 18 ) : homl_default_thumb() ); ?></span>
			<button type="button" class="homl-row-sum" data-toggle aria-expanded="false">
				<strong data-sum-label><?php echo esc_html( $label ? $label : 'New button' ); ?></strong>
				<small data-sum-url><?php echo esc_html( $url ? $url : 'No link yet' ); ?></small>
			</button>
			<?php echo homl_switch( $p . '[on]', ! empty( $it['on'] ) ); ?>
			<button type="button" class="homl-chev" data-toggle aria-label="Edit" title="Edit"><?php echo homl_icon( 'chevron', 18 ); ?></button>
			<?php echo homl_row_tools(); ?>
		</div>
		<div class="homl-row-body">
			<input type="hidden" name="<?php echo esc_attr( $p ); ?>[type]" value="link">
			<input type="hidden" name="<?php echo esc_attr( $p ); ?>[auto]" value="<?php echo empty( $it['auto'] ) ? '0' : '1'; ?>" data-auto>
			<div class="homl-grid">
				<label>Link<input type="text" name="<?php echo esc_attr( $p ); ?>[url]" value="<?php echo esc_attr( $url ); ?>" placeholder="Paste a link: /programs/, https://…" inputmode="url" data-bind="url"></label>
				<label>Button text<input type="text" name="<?php echo esc_attr( $p ); ?>[label]" value="<?php echo esc_attr( $label ); ?>" maxlength="90" data-bind="label" placeholder="Filled from the link if empty"></label>
				<label>Small text under it (optional)<input type="text" name="<?php echo esc_attr( $p ); ?>[note]" value="<?php echo esc_attr( isset( $it['note'] ) ? $it['note'] : '' ); ?>" maxlength="80" placeholder="e.g. 14 and 15 November · Free to join"></label>
				<label>Icon (when there is no image)
					<select name="<?php echo esc_attr( $p ); ?>[icon]" data-bind="icon">
						<?php foreach ( homl_icons() as $k => $name ) : ?>
							<option value="<?php echo esc_attr( $k ); ?>"<?php echo $k === $icon ? ' selected' : ''; ?>><?php echo esc_html( $name ); ?></option>
						<?php endforeach; ?>
					</select>
				</label>
			</div>
			<?php echo homl_image_field( $p . '[image]', $image, '', 'Image', array( 'size' => 'thumb', 'og' => true, 'help' => ! empty( $it['auto'] ) ? 'Taken from the link. Upload your own to replace it.' : 'Taken from the link when you paste it, or upload your own. Without one, the icon or the House of Om logo shows.' ) ); ?>
		</div>
	</li>
		<?php
	}
	return ob_get_clean();
}

function homl_list_panel( $key, $sec, $intro ) {
	$prefix = 'sections[' . $key . '][items]';
	ob_start();
	?>
	<p class="homl-intro"><?php echo esc_html( $intro ); ?></p>
	<label class="homl-narrow">Section title on the page (optional)<input type="text" name="sections[<?php echo esc_attr( $key ); ?>][title]" value="<?php echo esc_attr( $sec['title'] ); ?>" maxlength="60" placeholder="No title"></label>
	<ol class="homl-rows" data-list="<?php echo esc_attr( $prefix ); ?>">
		<?php
		foreach ( $sec['items'] as $i => $it ) {
			echo homl_item_row( $prefix . '[' . $i . ']', $it ); // escaped inside.
		}
		?>
	</ol>
	<p class="homl-empty" data-empty>Nothing here yet.</p>
	<div class="homl-add">
		<button type="button" class="homl-btn2" data-add="link" data-into="<?php echo esc_attr( $prefix ); ?>"><?php echo homl_icon( 'plus', 18 ); ?> Add button</button>
		<button type="button" class="homl-btn2 homl-btn2--quiet" data-add="heading" data-into="<?php echo esc_attr( $prefix ); ?>"><?php echo homl_icon( 'heading', 18 ); ?> Add heading</button>
	</div>
	<?php
	return ob_get_clean();
}

function homl_social_row( $p, $s ) {
	ob_start();
	?>
	<li class="homl-row" data-row>
		<div class="homl-row-head homl-row-head--wrap">
			<?php echo homl_handle(); ?>
			<span class="homl-row-ico" data-net-ico aria-hidden="true"><?php echo homl_icon( $s['network'] ? $s['network'] : 'link', 18 ); ?></span>
			<select name="<?php echo esc_attr( $p ); ?>[network]" class="homl-net" aria-label="Network" data-net>
				<?php foreach ( homl_networks() as $k => $name ) : ?>
					<option value="<?php echo esc_attr( $k ); ?>"<?php echo $k === $s['network'] ? ' selected' : ''; ?>><?php echo esc_html( $name ); ?></option>
				<?php endforeach; ?>
			</select>
			<input type="text" class="homl-inline" name="<?php echo esc_attr( $p ); ?>[url]" value="<?php echo esc_attr( $s['url'] ); ?>" placeholder="https://…" inputmode="url" aria-label="Link">
			<?php echo homl_row_tools(); ?>
		</div>
	</li>
	<?php
	return ob_get_clean();
}

function homl_tabs( $admin ) {
	$tabs = array(
		'profile'    => array( 'Profile', 'user' ),
		'promotions' => array( 'Promotions', 'gift' ),
		'tickets'    => array( 'Tickets & events', 'ticket' ),
		'trainings'  => array( 'Trainings', 'star' ),
		'more'       => array( 'More links', 'list' ),
		'others'     => array( 'Others', 'chat' ),
		'help'       => array( 'Help button', 'help' ),
		'social'     => array( 'Social icons', 'instagram' ),
		'photo'      => array( 'Photo', 'image' ),
		'layout'     => array( 'Page layout', 'layout' ),
		'theme'      => array( 'Theme', 'palette' ),
	);
	$tabs['settings'] = array( 'Settings', 'cog' ); // everyone: account + bio link; the page address part is admins only.
	return $tabs;
}

/* ------------------------------------------------------------------ *
 * The dashboard
 * ------------------------------------------------------------------ */

function homl_dashboard_html( $d, $admin, $notice, $action_url = '' ) {
	$action_url = $action_url ? $action_url : homl_url( 'dash' );
	$page = homl_url( 'page' );
	$bio  = add_query_arg( array( 'utm_source' => 'instagram', 'utm_medium' => 'social', 'utm_campaign' => 'link_in_bio' ), $page );
	$tabs = homl_tabs( $admin );
	$secs = homl_sections();
	$off  = array();
	foreach ( $d['layout'] as $row ) {
		if ( empty( $row['on'] ) ) {
			$off[ $row['key'] ] = true;
		}
	}
	$count = array(
		'promotions' => count( $d['promotions']['items'] ),
		'tickets'    => count( array_filter( $d['tickets']['items'], function ( $i ) { return 'link' === $i['type']; } ) ),
		'trainings'  => count( array_filter( $d['trainings']['items'], function ( $i ) { return 'link' === $i['type']; } ) ),
		'more'       => count( $d['more']['items'] ),
		'others'     => count( array_filter( $d['others']['items'], function ( $i ) { return 'link' === $i['type']; } ) ),
		'social'     => count( $d['social'] ),
	);
	ob_start();
	?>
<div class="homl-dash" data-dash data-max="<?php echo (int) HOML_MAX_ITEMS; ?>" data-default-thumb="<?php echo esc_attr( homl_default_thumb() ); ?>">
	<header class="homl-top">
		<div class="homl-brand">
			<span class="homl-brand-mark"><img src="<?php echo esc_url( homl_default_logo() ); ?>" alt=""></span>
			<span><strong><?php echo esc_html( count( homl_pages() ) > 1 ? homl_page_name() . ' page' : 'Link in Bio' ); ?></strong><small><?php echo esc_html( wp_get_current_user()->display_name ); ?></small></span>
		</div>
		<nav class="homl-top-nav">
			<?php if ( empty( $GLOBALS['homl_wp'] ) && ( homl_can_manage_pages() || count( homl_my_pages() ) > 1 ) ) : ?>
				<a class="homl-btn2 homl-btn2--quiet homl-top-link" href="<?php echo esc_url( add_query_arg( 'view', 'pages', homl_url( 'dash' ) ) ); ?>" aria-label="All pages" title="All pages"><?php echo homl_icon( 'layout', 18 ); ?><span>All pages</span></a>
			<?php endif; ?>
			<button type="button" class="homl-btn2 homl-only-narrow" data-open-preview><?php echo homl_icon( 'eye', 18 ); ?> Preview</button>
			<a class="homl-btn2 homl-btn2--quiet homl-top-link" href="<?php echo esc_url( $page ); ?>" target="_blank" rel="noopener" aria-label="View page" title="View page"><?php echo homl_icon( 'link', 18 ); ?><span>View page</span></a>
			<a class="homl-btn2 homl-btn2--quiet homl-top-link" href="<?php echo esc_url( wp_logout_url( add_query_arg( 'loggedout', '1', homl_url( 'login' ) ) ) ); ?>" aria-label="Sign out" title="Sign out"><?php echo homl_icon( 'logout', 18 ); ?><span>Sign out</span></a>
		</nav>
	</header>

	<?php if ( isset( $_GET['welcome'] ) ) : ?><p class="homl-alert homl-alert--ok" role="status">Setup done. Your page is live at <a href="<?php echo esc_url( $page ); ?>" target="_blank" rel="noopener"><?php echo esc_html( preg_replace( '#^https?://#', '', $page ) ); ?></a>. Add your links in the tabs below.</p><?php endif; ?>
	<?php if ( isset( $_GET['slug_taken'] ) ) : ?><p class="homl-alert homl-alert--err" role="alert">The other changes are saved, but that page address is already in use, so the address was not changed.</p><?php endif; ?>
	<?php if ( 'saved' === $notice ) : ?><p class="homl-alert homl-alert--ok homl-flash" role="status">Saved. The page is updated.</p><?php endif; ?>
	<?php if ( 'err' === $notice ) : ?><p class="homl-alert homl-alert--err" role="alert">The page expired, nothing was saved. Please try again.</p><?php endif; ?>

	<form method="post" action="<?php echo esc_url( $action_url ); ?>" id="homl-form" class="homl-shell" novalidate>
		<?php wp_nonce_field( 'homl_save', 'homl_nonce' ); ?>
		<input type="hidden" name="homl_tab" value="profile" data-tab-field>

		<?php if ( ! empty( $GLOBALS['homl_wp'] ) ) : // wp-admin: standard WordPress tabs. ?>
		<nav class="nav-tab-wrapper homl-tabs homl-wp-tabs" role="tablist" aria-label="Sections">
			<?php foreach ( $tabs as $id => $t ) : ?>
				<a href="#<?php echo esc_attr( $id ); ?>" role="tab" id="tab-<?php echo esc_attr( $id ); ?>" aria-controls="panel-<?php echo esc_attr( $id ); ?>" aria-selected="false" data-tab="<?php echo esc_attr( $id ); ?>" class="nav-tab<?php echo isset( $off[ $id ] ) ? ' is-off' : ''; ?>"><?php echo esc_html( $t[0] ); ?><?php if ( isset( $count[ $id ] ) ) : ?> <span class="homl-wp-count">(<span data-count="<?php echo esc_attr( $id ); ?>"><?php echo (int) $count[ $id ]; ?></span>)</span><?php endif; ?></a>
			<?php endforeach; ?>
		</nav>
		<?php else : ?>
		<nav class="homl-tabs" role="tablist" aria-label="Sections">
			<?php foreach ( $tabs as $id => $t ) : ?>
				<button type="button" role="tab" id="tab-<?php echo esc_attr( $id ); ?>" aria-controls="panel-<?php echo esc_attr( $id ); ?>" aria-selected="false" data-tab="<?php echo esc_attr( $id ); ?>" class="homl-tab<?php echo isset( $off[ $id ] ) ? ' is-off' : ''; ?>">
					<?php echo homl_icon( $t[1], 19 ); ?>
					<span><?php echo esc_html( $t[0] ); ?></span>
					<?php if ( isset( $count[ $id ] ) ) : ?><em class="homl-count" data-count="<?php echo esc_attr( $id ); ?>"><?php echo (int) $count[ $id ]; ?></em><?php endif; ?>
					<?php if ( isset( $off[ $id ] ) ) : ?><em class="homl-off-tag">hidden</em><?php endif; ?>
				</button>
			<?php endforeach; ?>
		</nav>
		<?php endif; ?>

		<div class="homl-panels">

			<section class="homl-panel" id="panel-profile" role="tabpanel" aria-labelledby="tab-profile" data-panel="profile">
				<h2>Profile</h2>
				<p class="homl-intro">The top of the page: the round image, the name and the two lines under it.</p>
				<?php echo homl_image_field( 'profile[logo]', $d['profile']['logo'], homl_default_logo(), 'Profile image', array( 'round' => true, 'help' => 'Default: the House of Om logo on green. Uploads fill the circle; square photos work best.' ) ); ?>
				<div class="homl-grid">
					<label>Name<input type="text" name="profile[title]" value="<?php echo esc_attr( $d['profile']['title'] ); ?>" maxlength="60"></label>
					<label>Line under the name<input type="text" name="profile[subtitle]" value="<?php echo esc_attr( $d['profile']['subtitle'] ); ?>" maxlength="80"></label>
				</div>
				<label>Locations<input type="text" name="profile[location]" value="<?php echo esc_attr( $d['profile']['location'] ); ?>" maxlength="120"></label>
			</section>

			<section class="homl-panel" id="panel-promotions" role="tabpanel" aria-labelledby="tab-promotions" data-panel="promotions" hidden>
				<h2>Promotions</h2>
				<?php echo homl_list_panel( 'promotions', $d['promotions'], 'Offers and featured links, shown with a green highlight. Drag ⠿ to reorder, switch off to hide one without deleting it.' ); ?>
			</section>

			<section class="homl-panel" id="panel-tickets" role="tabpanel" aria-labelledby="tab-tickets" data-panel="tickets" hidden>
				<h2>Tickets &amp; events</h2>
				<?php echo homl_list_panel( 'tickets', $d['tickets'], 'Ticket and event links (Ticketmelon, Luma, the Grand Opening site…). Paste the link: the button text and image are filled in from it. You can change both.' ); ?>
			</section>

			<section class="homl-panel" id="panel-trainings" role="tabpanel" aria-labelledby="tab-trainings" data-panel="trainings" hidden>
				<h2>Trainings</h2>
				<?php echo homl_list_panel( 'trainings', $d['trainings'], 'Program buttons. Use headings to group them (Bali, Thailand…). Links to houseofom.com can be short, like /ytt200thai/.' ); ?>
			</section>

			<section class="homl-panel" id="panel-more" role="tabpanel" aria-labelledby="tab-more" data-panel="more" hidden>
				<h2>More links</h2>
				<?php echo homl_list_panel( 'more', $d['more'], 'Any other links: locations, teachers, reviews, blog, events…' ); ?>
			</section>

			<section class="homl-panel" id="panel-others" role="tabpanel" aria-labelledby="tab-others" data-panel="others" hidden>
				<h2>Others</h2>
				<?php echo homl_list_panel( 'others', $d['others'], 'Community and contact links: WhatsApp group, LINE Official, careers… Paste a link and its image and text are filled in.' ); ?>
			</section>

			<section class="homl-panel" id="panel-help" role="tabpanel" aria-labelledby="tab-help" data-panel="help" hidden>
				<h2>Help button</h2>
				<p class="homl-intro">The orange button. Leave the link empty to hide it.</p>
				<div class="homl-grid">
					<label>Button text<input type="text" name="help[label]" value="<?php echo esc_attr( $d['help']['label'] ); ?>" maxlength="60"></label>
					<label>Link<input type="text" name="help[url]" value="<?php echo esc_attr( $d['help']['url'] ); ?>" inputmode="url" placeholder="https://wa.me/…"></label>
				</div>
			</section>

			<section class="homl-panel" id="panel-social" role="tabpanel" aria-labelledby="tab-social" data-panel="social" hidden>
				<h2>Social icons</h2>
				<p class="homl-intro">The round icons. Drag to change their order.</p>
				<ol class="homl-rows" data-list="social">
					<?php
					foreach ( $d['social'] as $i => $s ) {
						echo homl_social_row( 'social[' . $i . ']', $s ); // escaped inside.
					}
					?>
				</ol>
				<p class="homl-empty" data-empty>No icons yet.</p>
				<div class="homl-add"><button type="button" class="homl-btn2" data-add="social" data-into="social"><?php echo homl_icon( 'plus', 18 ); ?> Add icon</button></div>
			</section>

			<section class="homl-panel" id="panel-photo" role="tabpanel" aria-labelledby="tab-photo" data-panel="photo" hidden>
				<h2>Photo</h2>
				<p class="homl-intro">The large photo near the bottom. To hide it, switch it off in Page layout.</p>
				<?php echo homl_image_field( 'photo[url]', $d['photo']['url'], homl_default_photo(), 'Photo', array( 'help' => 'Landscape photos look best (about 4:3).' ) ); ?>
				<label>Photo description (read out to blind visitors)<input type="text" name="photo[alt]" value="<?php echo esc_attr( $d['photo']['alt'] ); ?>" maxlength="120"></label>
			</section>

			<section class="homl-panel" id="panel-theme" role="tabpanel" aria-labelledby="tab-theme" data-panel="theme" hidden>
				<h2>Theme</h2>
				<p class="homl-intro">The colours of the page. The dashboard's buttons and switches follow the theme too. Pick one to see it in the preview, then press Save.</p>
				<?php echo homl_theme_cards( homl_theme( $d ), $d ); // escaped inside. ?>
			</section>

			<section class="homl-panel" id="panel-layout" role="tabpanel" aria-labelledby="tab-layout" data-panel="layout" hidden>
				<h2>Page layout</h2>
				<p class="homl-intro">The order of the sections on the page. The profile always stays at the top. Switch a section off to hide it.</p>
				<ol class="homl-rows" data-list="layout">
					<?php foreach ( $d['layout'] as $i => $row ) : ?>
						<li class="homl-row" data-row>
							<div class="homl-row-head">
								<?php echo homl_handle(); ?>
								<span class="homl-row-ico" aria-hidden="true"><?php echo homl_icon( $tabs[ $row['key'] ][1], 18 ); ?></span>
								<input type="hidden" name="layout[<?php echo (int) $i; ?>][key]" value="<?php echo esc_attr( $row['key'] ); ?>">
								<button type="button" class="homl-row-sum" data-goto="<?php echo esc_attr( $row['key'] ); ?>"><strong><?php echo esc_html( $secs[ $row['key'] ] ); ?></strong><small>Edit ›</small></button>
								<?php echo homl_switch( 'layout[' . $i . '][on]', ! empty( $row['on'] ) ); ?>
								<span class="homl-row-tools">
									<button type="button" data-move="-1" aria-label="Move up" title="Move up"><?php echo homl_icon( 'up', 18 ); ?></button>
									<button type="button" data-move="1" aria-label="Move down" title="Move down"><?php echo homl_icon( 'down', 18 ); ?></button>
								</span>
							</div>
						</li>
					<?php endforeach; ?>
				</ol>
			</section>

			<section class="homl-panel" id="panel-settings" role="tabpanel" aria-labelledby="tab-settings" data-panel="settings" hidden>
				<h2>Settings</h2>

				<?php $seo = homl_seo( $d ); ?>
				<div class="homl-setting" data-seo>
					<h3>Page title &amp; description</h3>
					<p class="homl-hint">Shown in the browser tab and when someone shares the page link on WhatsApp, Instagram, Facebook or iMessage. (The page is hidden from Google on purpose.)</p>
					<div class="homl-seo-grid">
						<div class="homl-seo-fields">
							<label>Page title <span class="homl-count-chars" data-chars-for="seo-title"></span>
								<input type="text" id="seo-title" name="seo[title]" value="<?php echo esc_attr( $d['seo']['title'] ); ?>" maxlength="70" placeholder="<?php echo esc_attr( $d['profile']['title'] . ' · Links' ); ?>" data-seo-title>
							</label>
							<label>Description <span class="homl-count-chars" data-chars-for="seo-desc"></span>
								<textarea id="seo-desc" name="seo[description]" rows="3" maxlength="200" placeholder="One or two sentences about the page" data-seo-desc><?php echo esc_textarea( $d['seo']['description'] ); ?></textarea>
							</label>
							<?php echo homl_image_field( 'seo[image]', $d['seo']['image'], $d['photo']['url'] ? $d['photo']['url'] : homl_default_photo(), 'Share image', array( 'help' => 'Default: the page photo. Wide images work best (1200 × 630).' ) ); ?>
						</div>
						<div class="homl-seo-preview" aria-hidden="true">
							<span class="homl-hint">How the link looks when shared</span>
							<div class="homl-seo-card">
								<div class="homl-seo-img"><img src="<?php echo esc_url( $seo['image'] ); ?>" alt="" data-seo-img></div>
								<div class="homl-seo-text">
									<small><?php echo esc_html( preg_replace( '#^https?://(www\.)?#', '', untrailingslashit( homl_url( 'page' ) ) ) ); ?></small>
									<strong data-seo-ptitle><?php echo esc_html( $seo['title'] ); ?></strong>
									<span data-seo-pdesc><?php echo esc_html( $seo['description'] ); ?></span>
								</div>
							</div>
						</div>
					</div>
				</div>

				<div class="homl-setting homl-setting--account">
					<h3>Your account</h3>
					<p class="homl-hint">Signed in as <strong><?php echo esc_html( wp_get_current_user()->display_name ); ?></strong>.</p>
					<div class="homl-img-actions">
						<a class="homl-btn2" href="<?php echo esc_url( wp_logout_url( add_query_arg( 'loggedout', '1', homl_url( 'login' ) ) ) ); ?>"><?php echo homl_icon( 'logout', 18 ); ?> Sign out</a>
						<a class="homl-btn2 homl-btn2--quiet" href="<?php echo esc_url( wp_lostpassword_url( homl_url( 'dash' ) ) ); ?>">Change password</a>
					</div>
					<p class="homl-hint">"Change password" emails you a link to set a new one.</p>
				</div>

				<div class="homl-setting">
					<h3>Instagram bio link</h3>
					<label><span class="homl-hint">Put this in the Instagram bio, so visits are counted as Instagram in Google Analytics.</span><input type="text" readonly value="<?php echo esc_attr( $bio ); ?>" onclick="this.select()" class="homl-copy"></label>
					<div class="homl-img-actions"><button type="button" class="homl-btn2" data-copy="<?php echo esc_attr( $bio ); ?>">Copy link</button></div>
				</div>

				<?php if ( homl_can_manage_pages() ) : ?>
				<p class="homl-hint homl-only-front">Page addresses, new pages and who can edit each page: <a href="<?php echo esc_url( add_query_arg( 'view', 'pages', homl_url( 'dash' ) ) ); ?>">All pages</a>.<?php echo $admin ? ' Tracking: wp-admin › Link in Bio › Settings.' : ''; ?></p>
				<?php endif; ?>
			</section>
		</div>

		<aside class="homl-preview" data-preview aria-label="Preview">
			<div class="homl-preview-head">
				<strong>Preview</strong>
				<span class="homl-hint" data-preview-state>Updates as you type</span>
				<span class="homl-preview-actions homl-only-narrow">
					<a class="homl-btn2 homl-btn2--quiet" href="<?php echo esc_url( $page ); ?>" target="_blank" rel="noopener">Live page ↗</a>
					<button type="button" class="homl-btn2 homl-btn2--quiet" data-close-preview>Close</button>
				</span>
			</div>
			<div class="homl-phone"><iframe title="Page preview" data-frame></iframe></div>
		</aside>

		<div class="homl-savebar">
			<span class="homl-save-state" data-save-state>All changes saved</span>
			<button type="submit" class="homl-primary">Save changes</button>
			<?php if ( ! empty( $GLOBALS['homl_wp'] ) ) : ?><button type="button" class="homl-btn2 homl-btn2--quiet homl-only-narrow" data-open-preview>Preview</button><?php endif; ?>
		</div>
	</form>

	<template data-tpl="link"><?php echo homl_item_row( '__p__', homl_link( '', '' ) ); ?></template>
	<template data-tpl="heading"><?php echo homl_item_row( '__p__', homl_heading( '' ) ); ?></template>
	<template data-tpl="social"><?php echo homl_social_row( '__p__', array( 'network' => 'instagram', 'url' => '' ) ); ?></template>
	<script type="application/json" id="homl-icons"><?php echo wp_json_encode( array_map( 'homl_icon_inline', array_combine( array_keys( homl_icon_paths() ), array_keys( homl_icon_paths() ) ) ) ); ?></script>
</div>
	<?php
	return ob_get_clean();
}

function homl_icon_inline( $name ) {
	return homl_icon( $name, 18 );
}
