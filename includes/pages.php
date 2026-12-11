<?php
/**
 * Several link pages (Global, Bangkok, …): each with its own address, links, theme, sign-in and dashboard.
 *
 * The list of pages lives in the option `homl_pages`: id => array( name, opt, created, deleted ).
 * The first page ("main") keeps its links in the original option `hom_links_data`, so sites that
 * upgrade from 1.x keep everything. Other pages use `hom_links_data_<id>`.
 * A deleted page goes to the Bin (offline, restorable for 30 days), then its links are removed.
 */

defined( 'ABSPATH' ) || exit;

define( 'HOML_PAGES_OPT', 'homl_pages' );
define( 'HOML_PAGES_CAP', 'hom_manage_link_pages' ); // add, delete and restore pages; edit every page.
define( 'HOML_BIN_DAYS', 30 );

/* ------------------------------------------------------------------ *
 * The list of pages
 * ------------------------------------------------------------------ */

/** All pages, live and in the Bin, in the order they were made. */
function homl_all_pages() {
	$pages = get_option( HOML_PAGES_OPT );
	if ( ! is_array( $pages ) || ! isset( $pages['main'] ) ) {
		$pages = array_merge(
			array( 'main' => array( 'name' => 'Global', 'opt' => HOML_OPT, 'created' => 0, 'deleted' => 0 ) ),
			is_array( $pages ) ? $pages : array()
		);
	}
	foreach ( $pages as $id => $p ) {
		$pages[ $id ] = array_merge( array( 'name' => $id, 'opt' => HOML_OPT . '_' . $id, 'created' => 0, 'deleted' => 0 ), (array) $p );
	}
	return $pages;
}

/** Live pages only (not in the Bin). */
function homl_pages() {
	return array_filter(
		homl_all_pages(),
		function ( $p ) {
			return empty( $p['deleted'] );
		}
	);
}

function homl_bin() {
	return array_filter(
		homl_all_pages(),
		function ( $p ) {
			return ! empty( $p['deleted'] );
		}
	);
}

function homl_save_pages( $pages ) {
	update_option( HOML_PAGES_OPT, $pages, true );
	update_option( 'homl_flush', 1 ); // addresses changed: rebuild the rewrite rules.
}

function homl_page_exists( $id, $live_only = true ) {
	$all = $live_only ? homl_pages() : homl_all_pages();
	return isset( $all[ (string) $id ] );
}

function homl_page_name( $id = null ) {
	$id  = null === $id ? homl_pid() : $id;
	$all = homl_all_pages();
	return isset( $all[ $id ] ) ? $all[ $id ]['name'] : '';
}

/** The option that holds a page's links and look. */
function homl_opt_name( $id = null ) {
	$id  = null === $id ? homl_pid() : $id;
	$all = homl_all_pages();
	return isset( $all[ $id ] ) ? $all[ $id ]['opt'] : HOML_OPT;
}

/* ------------------------------------------------------------------ *
 * The page being shown or edited in this request
 * ------------------------------------------------------------------ */

function homl_pid() {
	return isset( $GLOBALS['homl_pid'] ) ? $GLOBALS['homl_pid'] : 'main';
}

function homl_set_pid( $id ) {
	$GLOBALS['homl_pid'] = homl_page_exists( $id ) ? (string) $id : 'main';
	return $GLOBALS['homl_pid'];
}

/* ------------------------------------------------------------------ *
 * Who can edit what
 *
 * - Administrators: every page, and they can add and delete pages.
 * - "Can add and delete pages" (capability on the person): the same, without other admin rights.
 * - Other Link managers: only the pages ticked for them (user meta `homl_pages`).
 *   Link managers from before 2.0 have no list yet: they keep the Global page.
 * ------------------------------------------------------------------ */

function homl_user( $user = null ) {
	if ( $user instanceof WP_User ) {
		return $user;
	}
	return $user ? new WP_User( (int) $user ) : wp_get_current_user();
}

function homl_can_manage_pages( $user = null ) {
	$user = homl_user( $user );
	return $user && $user->exists() && ( user_can( $user, 'manage_options' ) || ( user_can( $user, HOML_CAP ) && user_can( $user, HOML_PAGES_CAP ) ) );
}

/** The page ids ticked for a Link manager. */
function homl_user_page_ids( $user = null ) {
	$user = homl_user( $user );
	if ( ! $user || ! $user->exists() ) {
		return array();
	}
	$ids = get_user_meta( $user->ID, 'homl_pages', true );
	if ( '' === $ids || false === $ids ) {
		return array( 'main' ); // from before 2.0.
	}
	return array_values( array_filter( array_map( 'strval', (array) $ids ) ) );
}

function homl_can_edit_page( $id = null, $user = null ) {
	$id   = null === $id ? homl_pid() : (string) $id;
	$user = homl_user( $user );
	if ( ! $user || ! $user->exists() || ! user_can( $user, HOML_CAP ) || ! homl_page_exists( $id ) ) {
		return false;
	}
	if ( homl_can_manage_pages( $user ) ) {
		return true;
	}
	return in_array( $id, homl_user_page_ids( $user ), true );
}

/** Live pages this person can edit, in list order. */
function homl_my_pages( $user = null ) {
	$out = array();
	foreach ( homl_pages() as $id => $p ) {
		if ( homl_can_edit_page( $id, $user ) ) {
			$out[ $id ] = $p;
		}
	}
	return $out;
}

/** Where to send someone after signing in: their first page's dashboard. */
function homl_home_dash( $user = null, $prefer = '' ) {
	$mine = homl_my_pages( $user );
	if ( $prefer && isset( $mine[ $prefer ] ) ) {
		return homl_url( 'dash', $prefer );
	}
	return $mine ? homl_url( 'dash', key( $mine ) ) : homl_url( 'login', 'main' );
}

/** Link managers that people can be given pages for (administrators see every page anyway). */
function homl_team() {
	return get_users(
		array(
			'role__in' => array( HOML_ROLE ),
			'orderby'  => 'display_name',
		)
	);
}

/* ------------------------------------------------------------------ *
 * Adding, renaming, deleting and restoring pages
 * ------------------------------------------------------------------ */

/** A new page's links: just the name, Instagram icon and nothing else to clear out. */
function homl_blank_page( $name, $slug, $theme ) {
	$d = homl_defaults();
	foreach ( homl_list_sections() as $k ) {
		$d[ $k ] = array( 'title' => '', 'items' => array() );
	}
	$d['slug']    = $slug;
	$d['theme']   = $theme;
	$d['updated'] = time();
	$d['profile'] = array( 'logo' => '', 'title' => $name, 'subtitle' => '', 'location' => '' );
	$d['help']    = array( 'label' => '', 'url' => '' );
	$d['social']  = array();
	$d['seo']     = array( 'title' => $name, 'description' => '', 'image' => '' );
	$d['photo']   = array( 'url' => '', 'alt' => '' );
	$d['layout']  = homl_complete_layout(
		array(
			array( 'key' => 'social', 'on' => 1 ),
			array( 'key' => 'tickets', 'on' => 1 ),
			array( 'key' => 'more', 'on' => 1 ),
			array( 'key' => 'others', 'on' => 1 ),
			array( 'key' => 'promotions', 'on' => 1 ),
			array( 'key' => 'trainings', 'on' => 1 ),
			array( 'key' => 'help', 'on' => 0 ),
			array( 'key' => 'photo', 'on' => 0 ),
		)
	);
	return $d;
}

function homl_new_page_id( $name ) {
	$base = substr( sanitize_key( str_replace( ' ', '-', strtolower( remove_accents( $name ) ) ) ), 0, 24 );
	$base = trim( $base, '-_' );
	$base = $base ? $base : 'page';
	$all  = homl_all_pages();
	$id   = $base;
	for ( $i = 2; isset( $all[ $id ] ); $i++ ) {
		$id = $base . '-' . $i;
	}
	return $id;
}

/**
 * Adds a page. $from = id of a page to copy (its links and look), or '' for a blank page.
 * Returns the new id, or a WP_Error with a message for the person.
 */
function homl_add_page( $name, $slug, $theme = 'sanctuary', $from = '' ) {
	$name = homl_text( $name, 40 );
	$slug = sanitize_title( $slug );
	if ( '' === $name ) {
		return new WP_Error( 'name', 'Give the page a name.' );
	}
	$status = homl_slug_status( $slug, '' );
	if ( ! $status['ok'] ) {
		return new WP_Error( 'slug', $status['message'] );
	}
	if ( $from && homl_page_exists( $from ) ) {
		$d                 = homl_get( $from );
		$d['seo']['title'] = $name;
	} else {
		$d = homl_blank_page( $name, $slug, homl_theme( array( 'theme' => $theme ) ) );
	}
	$d['slug']    = $slug;
	$d['updated'] = time();
	if ( ! $from ) {
		$d['theme'] = homl_theme( array( 'theme' => $theme ) );
	}

	$id           = homl_new_page_id( $name );
	$pages        = homl_all_pages();
	$pages[ $id ] = array( 'name' => $name, 'opt' => HOML_OPT . '_' . $id, 'created' => time(), 'deleted' => 0 );
	update_option( HOML_OPT . '_' . $id, $d, false );
	homl_save_pages( $pages );
	return $id;
}

/** Renames a page and/or changes its address. */
function homl_edit_page( $id, $name, $slug ) {
	if ( ! homl_page_exists( $id ) ) {
		return new WP_Error( 'missing', 'That page no longer exists.' );
	}
	$name = homl_text( $name, 40 );
	$slug = sanitize_title( $slug );
	if ( '' === $name ) {
		return new WP_Error( 'name', 'Give the page a name.' );
	}
	$d   = homl_get( $id );
	$old = $d['slug'];
	if ( $slug !== $old ) {
		$status = homl_slug_status( $slug, $id );
		if ( ! $status['ok'] ) {
			return new WP_Error( 'slug', $status['message'] );
		}
		$d['slug']    = $slug;
		$d['updated'] = time();
		update_option( homl_opt_name( $id ), $d );
		homl_purge_page( array( home_url( '/' . $old . '/' ), home_url( '/' . $slug . '/' ) ) );
	}
	$pages                = homl_all_pages();
	$pages[ $id ]['name'] = $name;
	homl_save_pages( $pages );
	return $id;
}

/** Moves a page to the Bin: offline at once, restorable for HOML_BIN_DAYS days. The last live page stays. */
function homl_delete_page( $id, $typed ) {
	$live = homl_pages();
	if ( ! isset( $live[ $id ] ) ) {
		return new WP_Error( 'missing', 'That page no longer exists.' );
	}
	if ( count( $live ) < 2 ) {
		return new WP_Error( 'last', 'This is the only page, so it can\'t be deleted.' );
	}
	if ( strtolower( trim( (string) $typed ) ) !== strtolower( $live[ $id ]['name'] ) ) {
		return new WP_Error( 'confirm', 'The name you typed doesn\'t match, so the page was not deleted.' );
	}
	$pages                   = homl_all_pages();
	$pages[ $id ]['deleted'] = time();
	homl_save_pages( $pages );
	homl_purge_page( array( homl_url( 'page', $id ) ) );
	return $id;
}

function homl_restore_page( $id ) {
	$bin = homl_bin();
	if ( ! isset( $bin[ $id ] ) ) {
		return new WP_Error( 'missing', 'That page is not in the Bin.' );
	}
	$d      = homl_get( $id );
	$status = homl_slug_status( $d['slug'], $id );
	if ( ! $status['ok'] ) {
		return new WP_Error( 'slug', 'Its address is now taken (' . $status['message'] . ') Restore it after freeing the address, or ask an admin.' );
	}
	$pages                   = homl_all_pages();
	$pages[ $id ]['deleted'] = 0;
	homl_save_pages( $pages );
	return $id;
}

/** Removes a page from the Bin for good, with its links. */
function homl_purge_bin_page( $id ) {
	$bin = homl_bin();
	if ( ! isset( $bin[ $id ] ) ) {
		return new WP_Error( 'missing', 'That page is not in the Bin.' );
	}
	$pages = homl_all_pages();
	delete_option( $pages[ $id ]['opt'] );
	unset( $pages[ $id ] );
	homl_save_pages( $pages );
	foreach ( homl_team() as $u ) { // take it off people's lists too.
		$ids = get_user_meta( $u->ID, 'homl_pages', true );
		if ( is_array( $ids ) && in_array( $id, $ids, true ) ) {
			update_user_meta( $u->ID, 'homl_pages', array_values( array_diff( $ids, array( $id ) ) ) );
		}
	}
	return $id;
}

/** Empties pages that have been in the Bin longer than HOML_BIN_DAYS days. Runs in wp-admin and the dashboard. */
function homl_clean_bin() {
	foreach ( homl_bin() as $id => $p ) {
		if ( time() - (int) $p['deleted'] > HOML_BIN_DAYS * DAY_IN_SECONDS ) {
			homl_purge_bin_page( $id );
		}
	}
}

function homl_bin_days_left( $p ) {
	return max( 0, HOML_BIN_DAYS - (int) floor( ( time() - (int) $p['deleted'] ) / DAY_IN_SECONDS ) );
}

/** Saves who can edit which page, and (admins only) who can add and delete pages. */
function homl_save_team( $post, $by_admin ) {
	$live = homl_pages();
	foreach ( homl_team() as $u ) {
		if ( user_can( $u, 'manage_options' ) ) {
			continue;
		}
		$row  = isset( $post['team'][ $u->ID ] ) && is_array( $post['team'][ $u->ID ] ) ? $post['team'][ $u->ID ] : array();
		$want = array();
		foreach ( isset( $row['pages'] ) ? (array) $row['pages'] : array() as $pid ) {
			$pid = (string) $pid;
			if ( isset( $live[ $pid ] ) ) {
				$want[] = $pid;
			}
		}
		// Keep pages in the Bin on their list, so a restore gives the same people access back.
		$old  = get_user_meta( $u->ID, 'homl_pages', true );
		$keep = is_array( $old ) ? array_values( array_diff( $old, array_keys( $live ) ) ) : array();
		update_user_meta( $u->ID, 'homl_pages', array_values( array_unique( array_merge( $want, $keep ) ) ) );
		if ( $by_admin ) {
			$u = new WP_User( $u->ID );
			if ( ! empty( $row['manage'] ) ) {
				$u->add_cap( HOML_PAGES_CAP );
			} else {
				$u->remove_cap( HOML_PAGES_CAP );
			}
		}
	}
}

/* ------------------------------------------------------------------ *
 * The Link pages screen (wp-admin › Link in Bio › Link pages, and
 * "All pages" in the dashboard for people who can manage pages).
 * ------------------------------------------------------------------ */

/**
 * Handles a POST from the Link pages screen. Returns array( type, message, anchor ).
 * $ok = nonce valid.
 */
function homl_pages_post( $ok ) {
	$action = isset( $_POST['homl_action'] ) ? sanitize_key( $_POST['homl_action'] ) : '';
	$post   = wp_unslash( $_POST );
	if ( 'slug_check' === $action ) {
		if ( ! $ok ) {
			wp_send_json_error( array( 'message' => 'The page expired. Reload it and try again.' ), 403 );
		}
		if ( ! homl_can_manage_pages() ) {
			wp_send_json_error( array( 'message' => 'Not allowed.' ), 403 );
		}
		$slug   = sanitize_title( isset( $post['slug'] ) ? $post['slug'] : '' );
		$for    = isset( $post['for'] ) ? sanitize_key( $post['for'] ) : '';
		$status = homl_slug_status( $slug, $for );
		$status['slug']        = $slug;
		$status['suggestions'] = $status['ok'] ? array() : homl_slug_suggestions( $slug, 3, $for );
		wp_send_json_success( $status );
	}
	if ( ! $ok ) {
		return array( 'err', 'The page expired, nothing was changed. Please try again.', '' );
	}
	if ( ! homl_can_manage_pages() ) {
		return array( 'err', 'Your account can\'t add or delete pages. Ask an admin.', '' );
	}
	$id = isset( $post['page_id'] ) ? sanitize_key( $post['page_id'] ) : '';
	switch ( $action ) {
		case 'page_add':
			$r = homl_add_page( isset( $post['name'] ) ? $post['name'] : '', isset( $post['slug'] ) ? $post['slug'] : '', isset( $post['theme'] ) ? (string) $post['theme'] : 'sanctuary', isset( $post['from'] ) ? sanitize_key( $post['from'] ) : '' );
			if ( is_wp_error( $r ) ) {
				return array( 'err', $r->get_error_message(), 'add' );
			}
			return array( 'ok', '"' . homl_page_name( $r ) . '" is live at ' . preg_replace( '#^https?://#', '', homl_url( 'page', $r ) ) . '. ' . ( ! empty( $post['from'] ) ? 'It starts with a copy of the links; change them in its dashboard.' : 'Open its dashboard to add the links.' ), 'page-' . $r );
		case 'page_edit':
			$r = homl_edit_page( $id, isset( $post['name'] ) ? $post['name'] : '', isset( $post['slug'] ) ? $post['slug'] : '' );
			return is_wp_error( $r ) ? array( 'err', $r->get_error_message(), 'page-' . $id ) : array( 'ok', 'Saved "' . homl_page_name( $r ) . '".', 'page-' . $r );
		case 'page_delete':
			$name = homl_page_name( $id );
			$r    = homl_delete_page( $id, isset( $post['confirm'] ) ? $post['confirm'] : '' );
			return is_wp_error( $r ) ? array( 'err', $r->get_error_message(), 'page-' . $id ) : array( 'ok', '"' . $name . '" is offline and in the Bin. You can restore it for ' . HOML_BIN_DAYS . ' days.', 'bin' );
		case 'page_restore':
			$r = homl_restore_page( $id );
			return is_wp_error( $r ) ? array( 'err', $r->get_error_message(), 'bin' ) : array( 'ok', '"' . homl_page_name( $r ) . '" is back online at ' . preg_replace( '#^https?://#', '', homl_url( 'page', $r ) ) . '.', 'page-' . $r );
		case 'page_purge':
			$name = homl_page_name( $id );
			$r    = homl_purge_bin_page( $id );
			return is_wp_error( $r ) ? array( 'err', $r->get_error_message(), 'bin' ) : array( 'ok', '"' . $name . '" was deleted for good.', 'bin' );
		case 'team_save':
			homl_save_team( $post, current_user_can( 'manage_options' ) );
			return array( 'ok', 'Team access saved.', 'team' );
	}
	return array( 'err', 'Unknown action.', '' );
}

/** Address of a page's editor: wp-admin for admins in wp-admin, the dashboard otherwise. */
function homl_edit_url( $id, $wp ) {
	return $wp ? add_query_arg( array( 'page' => 'hom-links-edit', 'pid' => $id ), admin_url( 'admin.php' ) ) : homl_url( 'dash', $id );
}

/**
 * The Link pages screen. $action_url = where its forms post; $wp = inside wp-admin (WordPress styles).
 * $notice = array( type, message, anchor ) from homl_pages_post().
 */
function homl_pages_html( $action_url, $wp, $notice = array() ) {
	$manage = homl_can_manage_pages();
	$admin  = current_user_can( 'manage_options' );
	$all    = $manage ? homl_pages() : homl_my_pages();
	$themes = homl_themes();
	$team   = $manage ? homl_team() : array();
	$host   = preg_replace( '#^https?://#', '', home_url( '/' ) );
	$btn    = $wp ? 'button' : 'homl-btn2';
	$btnq   = $wp ? 'button' : 'homl-btn2 homl-btn2--quiet';
	$prim   = $wp ? 'button button-primary' : 'homl-primary';
	$nonce  = wp_create_nonce( 'homl_save' );
	$field  = function () use ( $nonce ) {
		return '<input type="hidden" name="homl_nonce" value="' . esc_attr( $nonce ) . '">';
	};
	ob_start();
	?>
	<div class="homl-pages<?php echo $wp ? ' homl-pages--wp' : ''; ?>" data-pages data-check-url="<?php echo esc_url( $action_url ); ?>" data-nonce="<?php echo esc_attr( $nonce ); ?>">
		<?php if ( ! empty( $notice ) ) : ?>
			<p class="<?php echo 'ok' === $notice[0] ? ( $wp ? 'notice notice-success inline' : 'homl-alert homl-alert--ok' ) : ( $wp ? 'notice notice-error inline' : 'homl-alert homl-alert--err' ); ?> homl-pages-notice" role="<?php echo 'ok' === $notice[0] ? 'status' : 'alert'; ?>"><?php echo esc_html( $notice[1] ); ?></p>
		<?php endif; ?>

		<p class="homl-intro">Each page has its own address, links, look and dashboard. <?php echo $manage ? 'Add a page for a new location or campaign, or delete one you no longer need.' : 'These are the pages you can edit.'; ?></p>

		<div class="homl-page-list">
			<?php foreach ( $all as $id => $p ) : ?>
				<?php
				$d     = homl_get( $id );
				$url   = homl_url( 'page', $id );
				$bio   = add_query_arg( array( 'utm_source' => 'instagram', 'utm_medium' => 'social', 'utm_campaign' => 'link_in_bio' ), $url );
				$who   = array();
				foreach ( $team as $u ) {
					if ( homl_can_edit_page( $id, $u ) && ! user_can( $u, 'manage_options' ) ) {
						$who[] = $u->display_name;
					}
				}
				$theme = homl_theme( $d );
				?>
				<section class="homl-page-card" id="page-<?php echo esc_attr( $id ); ?>">
					<div class="homl-page-main">
						<span class="homl-page-swatch homl-t-<?php echo esc_attr( $theme ); ?>" aria-hidden="true"><span></span></span>
						<div class="homl-page-text">
							<h3><?php echo esc_html( $p['name'] ); ?></h3>
							<p><a href="<?php echo esc_url( $url ); ?>" target="_blank" rel="noopener"><?php echo esc_html( $host . $d['slug'] ); ?></a></p>
							<p class="homl-hint"><?php echo esc_html( $themes[ $theme ][0] ); ?> theme<?php echo ! empty( $d['updated'] ) ? ' · saved ' . esc_html( human_time_diff( (int) $d['updated'] ) ) . ' ago' : ''; ?><?php echo $manage ? ' · ' . esc_html( $who ? 'Edited by ' . implode( ', ', $who ) : 'Admins only' ) : ''; ?></p>
						</div>
					</div>
					<div class="homl-page-actions">
						<a class="<?php echo esc_attr( $prim ); ?>" href="<?php echo esc_url( homl_edit_url( $id, $wp ) ); ?>">Edit links</a>
						<a class="<?php echo esc_attr( $btnq ); ?>" href="<?php echo esc_url( $url ); ?>" target="_blank" rel="noopener">View page ↗</a>
						<button type="button" class="<?php echo esc_attr( $btnq ); ?>" data-copy="<?php echo esc_attr( $bio ); ?>" title="Link for the Instagram bio (counts visits as Instagram)">Copy bio link</button>
						<?php if ( $manage ) : ?>
							<button type="button" class="<?php echo esc_attr( $btnq ); ?>" data-reveal="edit-<?php echo esc_attr( $id ); ?>" aria-expanded="false">Rename or move</button>
							<button type="button" class="<?php echo esc_attr( $btnq ); ?> homl-danger" data-reveal="del-<?php echo esc_attr( $id ); ?>" aria-expanded="false"<?php echo count( $all ) < 2 ? ' disabled title="The only page can\'t be deleted"' : ''; ?>>Delete</button>
						<?php endif; ?>
					</div>
					<?php if ( $manage ) : ?>
						<form method="post" action="<?php echo esc_url( $action_url ); ?>" class="homl-page-form" id="edit-<?php echo esc_attr( $id ); ?>" hidden>
							<?php echo $field(); // phpcs:ignore ?>
							<input type="hidden" name="homl_action" value="page_edit">
							<input type="hidden" name="page_id" value="<?php echo esc_attr( $id ); ?>">
							<div class="homl-grid">
								<label>Page name<input type="text" name="name" value="<?php echo esc_attr( $p['name'] ); ?>" maxlength="40" required></label>
								<label>Address
									<span class="homl-prefix"><span><?php echo esc_html( $host ); ?></span><input type="text" name="slug" value="<?php echo esc_attr( $d['slug'] ); ?>" data-current="<?php echo esc_attr( $d['slug'] ); ?>" data-slug-for="<?php echo esc_attr( $id ); ?>" autocomplete="off" spellcheck="false" required></span>
								</label>
							</div>
							<p class="homl-hint" data-slug-status aria-live="polite"></p>
							<p class="homl-hint">The name is for the team only. Changing the address breaks the old link: update the Instagram bio and anything else that points to it.</p>
							<p><button type="submit" class="<?php echo esc_attr( $prim ); ?>">Save</button></p>
						</form>
						<?php if ( count( $all ) > 1 ) : ?>
						<form method="post" action="<?php echo esc_url( $action_url ); ?>" class="homl-page-form homl-page-form--danger" id="del-<?php echo esc_attr( $id ); ?>" hidden data-delete-form>
							<?php echo $field(); // phpcs:ignore ?>
							<input type="hidden" name="homl_action" value="page_delete">
							<input type="hidden" name="page_id" value="<?php echo esc_attr( $id ); ?>">
							<p><strong>Delete "<?php echo esc_html( $p['name'] ); ?>"?</strong> The page goes offline straight away and moves to the Bin, where it can be restored with all its links for <?php echo (int) HOML_BIN_DAYS; ?> days.</p>
							<label>Type <strong><?php echo esc_html( $p['name'] ); ?></strong> to confirm<input type="text" name="confirm" autocomplete="off" data-confirm="<?php echo esc_attr( strtolower( $p['name'] ) ); ?>"></label>
							<p><button type="submit" class="<?php echo esc_attr( $btn ); ?> homl-danger-btn" disabled data-confirm-btn>Delete page</button></p>
						</form>
						<?php endif; ?>
					<?php endif; ?>
				</section>
			<?php endforeach; ?>
			<?php if ( ! $all ) : ?><p class="homl-hint">No pages yet.</p><?php endif; ?>
		</div>

		<?php if ( $manage ) : ?>
			<div class="homl-setting homl-pages-block" id="add">
				<h3>Add a page</h3>
				<form method="post" action="<?php echo esc_url( $action_url ); ?>" class="homl-page-form">
					<?php echo $field(); // phpcs:ignore ?>
					<input type="hidden" name="homl_action" value="page_add">
					<div class="homl-grid">
						<label>Page name<input type="text" name="name" maxlength="40" placeholder="e.g. Bali" required data-name-to-slug></label>
						<label>Address
							<span class="homl-prefix"><span><?php echo esc_html( $host ); ?></span><input type="text" name="slug" placeholder="links-bali" autocomplete="off" spellcheck="false" required data-slug-for=""></span>
						</label>
						<label>Start from
							<select name="from" data-from>
								<option value="">A blank page</option>
								<?php foreach ( homl_pages() as $id => $p ) : ?>
									<option value="<?php echo esc_attr( $id ); ?>">A copy of <?php echo esc_html( $p['name'] ); ?></option>
								<?php endforeach; ?>
							</select>
						</label>
						<label data-theme-field>Theme
							<select name="theme">
								<?php foreach ( $themes as $k => $t ) : ?>
									<?php if ( 'custom' !== $k ) : ?><option value="<?php echo esc_attr( $k ); ?>"><?php echo esc_html( $t[0] ); ?></option><?php endif; ?>
								<?php endforeach; ?>
							</select>
						</label>
					</div>
					<p class="homl-hint" data-slug-status aria-live="polite"></p>
					<p class="homl-hint">The page gets its own sign-in and dashboard (address-login, address-dashboard). A copy takes the links and look of the page you pick; you can change everything after.</p>
					<p><button type="submit" class="<?php echo esc_attr( $prim ); ?>">Add page</button></p>
				</form>
			</div>

			<div class="homl-setting homl-pages-block" id="team">
				<h3>Who can edit which page</h3>
				<?php if ( $team ) : ?>
					<form method="post" action="<?php echo esc_url( $action_url ); ?>">
						<?php echo $field(); // phpcs:ignore ?>
						<input type="hidden" name="homl_action" value="team_save">
						<div class="homl-team-wrap">
						<table class="homl-team<?php echo $wp ? ' widefat striped' : ''; ?>">
							<thead><tr><th scope="col">Person</th><?php foreach ( homl_pages() as $p ) : ?><th scope="col"><?php echo esc_html( $p['name'] ); ?></th><?php endforeach; ?><th scope="col">Can add and delete pages</th></tr></thead>
							<tbody>
							<?php foreach ( $team as $u ) : ?>
								<?php $mine = homl_user_page_ids( $u ); $pm = user_can( $u, HOML_PAGES_CAP ); ?>
								<tr>
									<th scope="row"><?php echo esc_html( $u->display_name ); ?><small><?php echo esc_html( $u->user_email ); ?></small></th>
									<?php foreach ( homl_pages() as $id => $p ) : ?>
										<td><label class="homl-tick"><input type="checkbox" name="team[<?php echo (int) $u->ID; ?>][pages][]" value="<?php echo esc_attr( $id ); ?>"<?php echo ( in_array( $id, $mine, true ) || $pm ) ? ' checked' : ''; ?><?php echo $pm ? ' disabled' : ''; ?>><span class="homl-sr"><?php echo esc_html( $u->display_name . ' can edit ' . $p['name'] ); ?></span></label></td>
									<?php endforeach; ?>
									<td><label class="homl-tick"><input type="checkbox" name="team[<?php echo (int) $u->ID; ?>][manage]" value="1"<?php echo $pm ? ' checked' : ''; ?><?php echo $admin ? '' : ' disabled'; ?> data-manage><span class="homl-sr"><?php echo esc_html( $u->display_name . ' can add and delete pages' ); ?></span></label><?php if ( $pm && ! $admin ) : ?><input type="hidden" name="team[<?php echo (int) $u->ID; ?>][manage]" value="1"><?php endif; ?></td>
								</tr>
							<?php endforeach; ?>
							</tbody>
						</table>
						</div>
						<p class="homl-hint">People who can add and delete pages can edit every page. <?php echo $admin ? 'Only admins can change that column.' : 'Only admins can change the last column.'; ?> Admins can always edit every page.</p>
						<p><button type="submit" class="<?php echo esc_attr( $prim ); ?>">Save access</button></p>
					</form>
				<?php else : ?>
					<p class="homl-hint">No Link managers yet.</p>
				<?php endif; ?>
				<?php if ( current_user_can( 'create_users' ) ) : ?>
					<p class="homl-hint">To add someone: <a href="<?php echo esc_url( admin_url( 'user-new.php' ) ); ?>">Users › Add New</a> with the role <strong>Link manager</strong>, then tick their pages here.</p>
				<?php endif; ?>
			</div>

			<?php $bin = homl_bin(); ?>
			<div class="homl-setting homl-pages-block" id="bin">
				<h3>Bin</h3>
				<?php if ( $bin ) : ?>
					<ul class="homl-bin">
						<?php foreach ( $bin as $id => $p ) : ?>
							<?php $bd = homl_get( $id ); ?>
							<li>
								<span><strong><?php echo esc_html( $p['name'] ); ?></strong> <span class="homl-hint"><?php echo esc_html( $host . $bd['slug'] ); ?> · deleted <?php echo esc_html( human_time_diff( (int) $p['deleted'] ) ); ?> ago · removed for good in <?php echo (int) homl_bin_days_left( $p ); ?> days</span></span>
								<span class="homl-bin-actions">
									<form method="post" action="<?php echo esc_url( $action_url ); ?>"><?php echo $field(); // phpcs:ignore ?><input type="hidden" name="homl_action" value="page_restore"><input type="hidden" name="page_id" value="<?php echo esc_attr( $id ); ?>"><button type="submit" class="<?php echo esc_attr( $btn ); ?>">Restore</button></form>
									<form method="post" action="<?php echo esc_url( $action_url ); ?>" data-purge="<?php echo esc_attr( $p['name'] ); ?>"><?php echo $field(); // phpcs:ignore ?><input type="hidden" name="homl_action" value="page_purge"><input type="hidden" name="page_id" value="<?php echo esc_attr( $id ); ?>"><button type="submit" class="<?php echo esc_attr( $btnq ); ?> homl-danger">Delete for good</button></form>
								</span>
							</li>
						<?php endforeach; ?>
					</ul>
				<?php else : ?>
					<p class="homl-hint">Empty. Deleted pages stay here for <?php echo (int) HOML_BIN_DAYS; ?> days and can be restored with all their links.</p>
				<?php endif; ?>
			</div>
		<?php endif; ?>
	</div>
	<script>
	(function () {
		var root = document.querySelector('[data-pages]');
		if (!root) return;
		var url = root.getAttribute('data-check-url'), nonce = root.getAttribute('data-nonce');
		function slugify(v) { return v.toLowerCase().normalize('NFKD').replace(/[̀-ͯ]/g, '').replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '').slice(0, 40); }
		root.addEventListener('click', function (e) {
			var r = e.target.closest('[data-reveal]');
			if (r) {
				var f = document.getElementById(r.getAttribute('data-reveal')), open = f.hidden;
				f.hidden = !open; r.setAttribute('aria-expanded', open ? 'true' : 'false');
				if (open) { var i = f.querySelector('input[type=text]'); if (i) i.focus(); }
				return;
			}
			var c = e.target.closest('[data-copy]');
			if (c) {
				var v = c.getAttribute('data-copy'), t = c.textContent;
				var done = function () { c.textContent = 'Copied'; setTimeout(function () { c.textContent = t; }, 1800); };
				if (navigator.clipboard && window.isSecureContext) navigator.clipboard.writeText(v).then(done, function () { window.prompt('Copy this link', v); });
				else window.prompt('Copy this link', v);
			}
		});
		root.querySelectorAll('[data-purge]').forEach(function (f) {
			f.addEventListener('submit', function (e) { if (!window.confirm('Delete "' + f.getAttribute('data-purge') + '" for good? Its links can\'t be brought back.')) e.preventDefault(); });
		});
		root.querySelectorAll('[data-delete-form]').forEach(function (f) {
			var i = f.querySelector('[data-confirm]'), b = f.querySelector('[data-confirm-btn]');
			i.addEventListener('input', function () { b.disabled = i.value.trim().toLowerCase() !== i.getAttribute('data-confirm'); });
		});
		root.querySelectorAll('[data-from]').forEach(function (s) {
			var t = s.closest('form').querySelector('[data-theme-field]');
			s.addEventListener('change', function () { t.hidden = !!s.value; });
		});
		root.querySelectorAll('input[data-slug-for]').forEach(function (input) {
			var form = input.closest('form'), status = form.querySelector('[data-slug-status]'), seq = 0, timer = null, touched = false;
			var name = form.querySelector('[data-name-to-slug]');
			function check() {
				var s = slugify(input.value), my = ++seq;
				if (s && s === input.getAttribute('data-current')) { status.textContent = ''; return; }
				if (s.length < 2) { status.className = 'homl-hint is-bad'; status.textContent = 'Use letters, numbers and dashes.'; return; }
				status.className = 'homl-hint'; status.textContent = 'Checking…';
				var fd = new FormData(); fd.append('homl_nonce', nonce); fd.append('homl_action', 'slug_check'); fd.append('slug', s); fd.append('for', input.getAttribute('data-slug-for'));
				fetch(url, { method: 'POST', body: fd, credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (res) {
					if (my !== seq || !res || !res.success) return;
					status.className = 'homl-hint ' + (res.data.ok ? 'is-ok' : 'is-bad');
					status.textContent = (res.data.ok ? '✓ ' : '✕ ') + res.data.message + (res.data.suggestions && res.data.suggestions.length ? ' Free: ' + res.data.suggestions.join(', ') : '');
				}).catch(function () { status.textContent = ''; });
			}
			input.addEventListener('input', function () {
				touched = true;
				if (/[^a-z0-9-]/.test(input.value)) input.value = slugify(input.value);
				clearTimeout(timer); timer = setTimeout(check, 350);
			});
			if (name) name.addEventListener('input', function () {
				if (touched && input.value) return;
				input.value = name.value ? 'links-' + slugify(name.value) : '';
				clearTimeout(timer); timer = setTimeout(check, 350);
			});
		});
	})();
	</script>
	<?php
	return ob_get_clean();
}

/* ------------------------------------------------------------------ *
 * Upgrade from 1.x: register the page list, add the Bangkok page,
 * give the admin role the new capability.
 * ------------------------------------------------------------------ */

add_action( 'init', 'homl_maybe_upgrade', 5 );
function homl_maybe_upgrade() {
	$have = get_option( 'homl_db' );
	if ( version_compare( (string) $have, '2.0', '>=' ) ) {
		return;
	}
	if ( ! is_array( get_option( HOML_PAGES_OPT ) ) ) {
		update_option( HOML_PAGES_OPT, homl_all_pages(), true );
	}
	$admin = get_role( 'administrator' );
	if ( $admin ) {
		$admin->add_cap( HOML_PAGES_CAP );
	}
	update_option( 'homl_db', '2.0', true );
	if ( get_option( HOML_OPT ) && false === get_option( 'homl_bangkok_seed' ) ) {
		update_option( 'homl_bangkok_seed', 'pending', false ); // added on the next wp-admin visit (it downloads pictures).
	}
	update_option( 'homl_flush', 1 );
}

add_action( 'admin_init', function () {
	if ( 'pending' !== get_option( 'homl_bangkok_seed' ) || ! current_user_can( 'manage_options' ) ) {
		return;
	}
	update_option( 'homl_bangkok_seed', 'done', false ); // first, so two requests at once don't both add it.
	if ( ! homl_page_exists( 'bangkok', false ) ) {
		homl_seed_bangkok();
	}
} );

/**
 * The Bangkok page, copied from linktr.ee/hombangkok (Dec 2026): Bangkok theme, the Linktree profile
 * photo and button pictures, and the four links the team asked for, grouped under the Linktree headings.
 */
function homl_seed_bangkok() {
	if ( ! homl_slug_status( 'links-bangkok', '' )['ok'] ) {
		return;
	}
	$lt  = 'https://ugc.production.linktr.ee/';
	$img = function ( $url, $title ) {
		return homl_keep_image( $url, $title );
	};
	$d = homl_blank_page( 'Bangkok', 'links-bangkok', 'bangkok' );

	$d['profile'] = array(
		'logo'     => $img( $lt . '65a84bcc-e0df-459d-8562-c01868377600_IMG-5313.jpeg', 'House of Om Sanctuary Bangkok' ),
		'title'    => 'Welcome to House of Om',
		'subtitle' => 'Sanctuary Bangkok',
		'location' => '',
	);
	$d['social']  = array( array( 'network' => 'instagram', 'url' => 'https://www.instagram.com/hombangkok/' ) );
	$d['tickets'] = array(
		'title' => 'Schedule & Booking',
		'items' => array(
			homl_link( 'Floating Sound Journey • December', 'https://www.ticketmelon.com/HouseofOmSanctuary/FloatingSoundJourneyDecember', '', $img( $lt . '565af2be-fece-476f-9c99-9f13f4f858f2_1e259e98c2e011f1922201117567899b.jpeg', 'Floating Sound Journey December' ) ),
		),
	);
	$d['others'] = array(
		'title' => '',
		'items' => array(
			homl_heading( 'Join Us' ),
			homl_link( 'Yoga Jobs & Careers | House of Om', 'https://houseofom.com/careers/', '', $img( $lt . 'ab0fec34-2dd7-4eb1-8203-de17a35eeda6_photo.jpeg', 'Yoga Jobs and Careers' ) ),
			homl_heading( 'Connect with us' ),
			homl_link( 'WhatsApp Group', 'https://chat.whatsapp.com/E0uo264TmDG1wXWyXyj50A', '', $img( $lt . 'c3ec26b2-d78d-4e8f-8e31-7f7637112e52_Screenshot-2569-06-26-at-10.50.03.png', 'House of Om WhatsApp Group' ), 'WhatsApp Community • Free to join' ),
			homl_link( 'LINE OFFICIAL', 'https://lin.ee/QdugVpK', '', $img( $lt . '1e83fc8b-8f50-40af-b44c-c3c6b76b8627_Screenshot-2569-06-26-at-10.47.09.png', 'House of Om LINE Official' ) ),
		),
	);
	$d['layout'] = homl_complete_layout(
		array(
			array( 'key' => 'social', 'on' => 1 ),
			array( 'key' => 'tickets', 'on' => 1 ),
			array( 'key' => 'others', 'on' => 1 ),
			array( 'key' => 'more', 'on' => 1 ),
			array( 'key' => 'promotions', 'on' => 1 ),
			array( 'key' => 'trainings', 'on' => 1 ),
			array( 'key' => 'help', 'on' => 0 ),
			array( 'key' => 'photo', 'on' => 0 ),
		)
	);
	$main          = homl_get( 'main' );
	$d['tracking'] = $main['tracking'];
	$d['seo']      = array(
		'title'       => 'House of Om Sanctuary Bangkok',
		'description' => 'Book classes and events, join the community and get in touch with House of Om Sanctuary Bangkok.',
		'image'       => $d['profile']['logo'],
	);

	$pages            = homl_all_pages();
	$pages['bangkok'] = array( 'name' => 'Bangkok', 'opt' => HOML_OPT . '_bangkok', 'created' => time(), 'deleted' => 0 );
	update_option( HOML_OPT . '_bangkok', $d, false );
	homl_save_pages( $pages );
}

/** Copies an image into the Media Library (other sites' image links can expire). Falls back to the original link. */
function homl_keep_image( $url, $title ) {
	if ( ! function_exists( 'media_sideload_image' ) ) {
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';
	}
	$saved = media_sideload_image( $url, 0, $title, 'src' );
	return ( ! is_wp_error( $saved ) && $saved ) ? $saved : $url;
}
