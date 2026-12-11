<?php
/**
 * Plugin Name: Link in Bio
 * Description: Link-in-bio pages for your Instagram bios, on your own website: one or more pages (each with its own address, sign-in and dashboard), buttons, tickets, trainings, social icons and themes, a branded sign-in and dashboard for a "Link manager" role, and wp-admin pages. Deactivating removes the pages and the role (its users become Subscribers).
 * Version: 2.0.0
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * Author: Invade Marketing
 * Author URI: https://invademarketing.com/
 * Text Domain: hom-links
 */

defined( 'ABSPATH' ) || exit;

define( 'HOML_VERSION', '2.0.0' );
define( 'HOML_FILE', __FILE__ );
define( 'HOML_OPT', 'hom_links_data' );
define( 'HOML_ROLE', 'hom_link_manager' );
define( 'HOML_CAP', 'hom_manage_links' );
define( 'HOML_MAX_ITEMS', 40 );

require_once __DIR__ . '/includes/pages.php';
require_once __DIR__ . '/includes/data.php';
require_once __DIR__ . '/includes/icons.php';
require_once __DIR__ . '/includes/setup.php';
require_once __DIR__ . '/includes/admin.php';
require_once __DIR__ . '/includes/page.php';
require_once __DIR__ . '/includes/dashboard.php';

/* ------------------------------------------------------------------ *
 * Activation / deactivation
 * ------------------------------------------------------------------ */

register_activation_hook( __FILE__, 'homl_activate' );
function homl_activate() {
	add_role( HOML_ROLE, 'Link manager', array( 'read' => true, HOML_CAP => true ) );
	$admin = get_role( 'administrator' );
	if ( $admin ) {
		$admin->add_cap( HOML_CAP );
		$admin->add_cap( HOML_PAGES_CAP );
	}
	if ( false === get_option( HOML_OPT ) ) {
		add_option( HOML_OPT, homl_defaults() );
		update_option( 'homl_setup', 'pending' ); // first install: admins see the setup screen.
		add_option( 'homl_bangkok_seed', 'skip', '', false ); // the Bangkok page is only added to sites upgrading from 1.x.
	}
	update_option( 'homl_flush', 1 );
}

register_deactivation_hook( __FILE__, 'homl_deactivate' );
function homl_deactivate() {
	// Users with the role become Subscribers (other roles they hold, if any, are kept).
	$ids = get_users( array( 'role' => HOML_ROLE, 'fields' => 'ID' ) );
	foreach ( $ids as $id ) {
		$u = new WP_User( $id );
		$u->remove_role( HOML_ROLE );
		if ( empty( $u->roles ) ) {
			$u->set_role( 'subscriber' );
		}
	}
	remove_role( HOML_ROLE );
	$admin = get_role( 'administrator' );
	if ( $admin ) {
		$admin->remove_cap( HOML_CAP );
		$admin->remove_cap( HOML_PAGES_CAP );
	}
	delete_option( 'homl_flush' );
	// Rebuilt on the next request without this plugin's addresses, so /links/ etc. return 404.
	delete_option( 'rewrite_rules' );
}

/* ------------------------------------------------------------------ *
 * Addresses
 * ------------------------------------------------------------------ */

add_action( 'init', 'homl_rewrite' );
function homl_rewrite() {
	foreach ( array_keys( homl_pages() ) as $id ) {
		foreach ( homl_slugs( $id ) as $key => $slug ) {
			add_rewrite_rule( '^' . preg_quote( $slug, '/' ) . '/?$', 'index.php?homl=' . $key . '&homl_p=' . $id, 'top' );
		}
	}
}

add_action( 'init', function () {
	if ( get_option( 'homl_flush' ) ) {
		delete_option( 'homl_flush' );
		flush_rewrite_rules( false );
	}
}, 99 );

add_filter( 'query_vars', function ( $vars ) {
	$vars[] = 'homl';
	$vars[] = 'homl_p';
	return $vars;
} );

add_action( 'template_redirect', 'homl_route', 0 );
function homl_route() {
	$view = get_query_var( 'homl' );
	if ( ! in_array( $view, array( 'page', 'login', 'dash' ), true ) ) {
		return;
	}
	$pid = (string) get_query_var( 'homl_p' );
	if ( ! homl_page_exists( '' === $pid ? 'main' : $pid ) ) {
		global $wp_query; // a page in the Bin whose address rules are not rebuilt yet: not found.
		$wp_query->set_404();
		status_header( 404 );
		nocache_headers();
		return;
	}
	homl_set_pid( '' === $pid ? 'main' : $pid );
	status_header( 200 );
	if ( 'page' === $view ) {
		// The public page may be cached by LiteSpeed (fast for visitors); saving in the dashboard purges it.
		header( 'X-Robots-Tag: noindex, nofollow' );
		homl_view_page();
		exit;
	}
	homl_nocache(); // login page and dashboard: never cached.
	if ( 'login' === $view ) {
		homl_view_login();
	} else {
		homl_view_dashboard();
	}
	exit;
}

// Login page and dashboard are never cached (LiteSpeed, Cloudflare, browsers).
/** Clears the cached public page (old and new address) after a save. */
function homl_purge_page( $urls ) {
	foreach ( array_unique( (array) $urls ) as $url ) {
		do_action( 'litespeed_purge_url', $url );
	}
}

function homl_nocache() {
	if ( ! defined( 'DONOTCACHEPAGE' ) ) {
		define( 'DONOTCACHEPAGE', true );
	}
	do_action( 'litespeed_control_set_nocache', 'hom-links page' );
	nocache_headers();
	header( 'X-Robots-Tag: noindex, nofollow' );
}

/* ------------------------------------------------------------------ *
 * Keep link managers out of wp-admin
 * ------------------------------------------------------------------ */

function homl_is_link_manager_only( $user = null ) {
	$user = $user ? $user : wp_get_current_user();
	return $user && $user->exists() && in_array( HOML_ROLE, (array) $user->roles, true ) && ! user_can( $user, 'edit_posts' );
}

add_action( 'admin_init', function () {
	if ( wp_doing_ajax() || ! homl_is_link_manager_only() ) {
		return;
	}
	wp_safe_redirect( homl_home_dash() );
	exit;
} );

add_filter( 'show_admin_bar', function ( $show ) {
	return homl_is_link_manager_only() ? false : $show;
} );

add_filter( 'login_redirect', function ( $to, $requested, $user ) {
	return ( $user instanceof WP_User && homl_is_link_manager_only( $user ) ) ? homl_home_dash( $user ) : $to;
}, 10, 3 );

// wp-admin pages (Overview, Links, Settings): includes/admin.php.

/* ------------------------------------------------------------------ *
 * Login page
 * ------------------------------------------------------------------ */

function homl_client_key() {
	$ip = isset( $_SERVER['HTTP_CF_CONNECTING_IP'] ) ? $_SERVER['HTTP_CF_CONNECTING_IP'] : ( isset( $_SERVER['REMOTE_ADDR'] ) ? $_SERVER['REMOTE_ADDR'] : '' );
	return 'homl_fail_' . md5( sanitize_text_field( wp_unslash( $ip ) ) );
}

function homl_view_login() {
	if ( is_user_logged_in() && current_user_can( HOML_CAP ) && homl_my_pages() ) {
		wp_safe_redirect( homl_home_dash( null, homl_pid() ) );
		exit;
	}

	$error = '';
	$login = '';
	if ( 'POST' === $_SERVER['REQUEST_METHOD'] ) {
		$login = isset( $_POST['log'] ) ? sanitize_user( wp_unslash( $_POST['log'] ) ) : '';
		$key   = homl_client_key();
		$fails = (int) get_transient( $key );

		if ( ! isset( $_POST['homl_login_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['homl_login_nonce'] ), 'homl_login' ) ) {
			$error = 'The form expired. Please try again.';
		} elseif ( $fails >= 5 ) {
			$error = 'Too many attempts. Please wait 15 minutes and try again.';
		} else {
			$user = wp_signon(
				array(
					'user_login'    => $login,
					'user_password' => isset( $_POST['pwd'] ) ? (string) wp_unslash( $_POST['pwd'] ) : '', // phpcs:ignore -- passwords are not sanitized.
					'remember'      => ! empty( $_POST['rememberme'] ),
				),
				is_ssl()
			);
			if ( is_wp_error( $user ) ) {
				set_transient( $key, $fails + 1, 15 * MINUTE_IN_SECONDS );
				$error = 'Wrong username/email or password.';
			} elseif ( ! user_can( $user, HOML_CAP ) || ! homl_my_pages( $user ) ) {
				wp_logout();
				$error = 'This account does not have access to the links dashboard.';
			} else {
				delete_transient( $key );
				wp_safe_redirect( homl_home_dash( $user, homl_pid() ) );
				exit;
			}
		}
	}

	homl_shell_start( 'Sign in · Link manager' );
	?>
	<div class="homl-auth">
		<div class="homl-logo homl-logo--sm"><img src="<?php echo esc_url( homl_default_logo() ); ?>" alt="House of Om" width="96" height="40"></div>
		<h1>Link manager</h1>
		<p class="homl-muted">Sign in to edit the <?php echo esc_html( homl_page_name() ); ?> link page.</p>
		<?php if ( $error ) : ?><p class="homl-alert homl-alert--err" role="alert"><?php echo esc_html( $error ); ?></p><?php endif; ?>
		<?php if ( isset( $_GET['loggedout'] ) ) : ?><p class="homl-alert">You are signed out.</p><?php endif; ?>
		<form method="post" action="<?php echo esc_url( homl_url( 'login' ) ); ?>" class="homl-form">
			<?php wp_nonce_field( 'homl_login', 'homl_login_nonce' ); ?>
			<label>Username or email<input type="text" name="log" value="<?php echo esc_attr( $login ); ?>" autocomplete="username" required autofocus></label>
			<label>Password<input type="password" name="pwd" autocomplete="current-password" required></label>
			<label class="homl-check"><input type="checkbox" name="rememberme" value="1"> Keep me signed in</label>
			<button type="submit" class="homl-primary">Sign in</button>
		</form>
		<p class="homl-muted homl-small"><a href="<?php echo esc_url( wp_lostpassword_url( homl_url( 'dash' ) ) ); ?>">Forgot your password?</a></p>
	</div>
	<?php
	homl_shell_end();
}

/* ------------------------------------------------------------------ *
 * Minimal page shell for the login page and the dashboard
 * (no theme, no tracking, no popups).
 * ------------------------------------------------------------------ */

function homl_shell_start( $title, $app = false ) {
	?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title><?php echo esc_html( $title . ( count( homl_pages() ) > 1 ? ' · ' . homl_page_name() : '' ) ); ?> · House of Om</title>
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700<?php echo 'bangkok' === homl_theme( homl_get() ) ? '&family=DM+Sans:wght@400;500;600;700' : ''; ?>&display=swap">
<link rel="stylesheet" href="<?php echo esc_url( homl_asset_url( 'links.css' ) ); ?>">
<link rel="stylesheet" href="<?php echo esc_url( homl_asset_url( 'dashboard.css' ) ); ?>">
<?php echo homl_custom_style( homl_get() ); // sanitized colours. ?>
</head>
<body class="homl-body homl-app homl-t-<?php echo esc_attr( homl_theme( homl_get() ) ); ?><?php echo $app ? ' homl-app--dash' : ''; ?><?php echo isset( $_GET['embed'] ) ? ' homl-app--embed' : ''; ?>">
	<?php
}

function homl_shell_end( $scripts = array() ) {
	foreach ( $scripts as $src ) {
		echo '<script src="' . esc_url( $src ) . '"></script>';
	}
	echo "\n</body>\n</html>";
}
