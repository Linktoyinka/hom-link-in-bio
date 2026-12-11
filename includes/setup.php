<?php
/**
 * First-run setup (page address, title & description, theme) and custom colours.
 */

defined( 'ABSPATH' ) || exit;

/* ------------------------------------------------------------------ *
 * Page address checks
 * ------------------------------------------------------------------ */

function homl_reserved_slugs() {
	return array( 'wp-admin', 'wp-content', 'wp-includes', 'wp-json', 'wp-login', 'admin', 'login', 'dashboard', 'feed', 'feeds', 'rss', 'page', 'author', 'search', 'tag', 'category', 'comments', 'embed', 'trackback', 'sitemap', 'sitemap_index', 'robots', 'xmlrpc', 'cart', 'checkout', 'my-account', 'shop' );
}

/**
 * Is $slug free on this site? Checks the address and the two it brings along (-login, -dashboard)
 * against pages, posts, programs and other public content, categories/tags, Permalink Manager
 * custom addresses, Rank Math redirects and WordPress' own addresses.
 * Returns array( 'ok' => bool, 'message' => string ).
 */
function homl_slug_status( $slug, $for = null ) {
	global $wpdb;
	$slug = sanitize_title( $slug );
	if ( strlen( $slug ) < 2 || strlen( $slug ) > 40 ) {
		return array( 'ok' => false, 'message' => 'Use 2 to 40 letters, numbers or dashes.' );
	}
	// $for = the page the address is for ('' = a new page): its own addresses are fine, other pages' are taken.
	$for     = null === $for ? homl_pid() : (string) $for;
	$current = '' === $for ? array() : homl_slugs( $for );
	$others  = homl_all_slugs( $for );
	$pages   = homl_all_pages();
	foreach ( array( $slug, $slug . '-login', $slug . '-dashboard' ) as $s ) {
		if ( in_array( $s, $current, true ) ) {
			continue; // already ours.
		}
		$what = $s === $slug ? 'This address' : preg_replace( '#^https?://#', '', home_url( '/' ) ) . $s . ' (used for the sign-in or dashboard)';
		if ( isset( $others[ $s ] ) ) {
			$p = $pages[ $others[ $s ] ];
			return array( 'ok' => false, 'message' => $what . ' is used by the link page "' . $p['name'] . '"' . ( empty( $p['deleted'] ) ? '' : ' (in the Bin)' ) . '.' );
		}
		if ( in_array( $s, homl_reserved_slugs(), true ) ) {
			return array( 'ok' => false, 'message' => $what . ' is reserved by WordPress.' );
		}
		$types = array_values( array_diff( get_post_types( array( 'public' => true ) ), array( 'attachment' ) ) );
		if ( $types ) {
			$in  = implode( ',', array_fill( 0, count( $types ), '%s' ) );
			$row = $wpdb->get_row( $wpdb->prepare( "SELECT ID, post_title, post_type FROM {$wpdb->posts} WHERE post_name = %s AND post_status NOT IN ('trash','auto-draft','inherit') AND post_type IN ($in) LIMIT 1", array_merge( array( $s ), $types ) ) ); // phpcs:ignore
			if ( $row ) {
				$obj  = get_post_type_object( $row->post_type );
				$type = $obj ? strtolower( $obj->labels->singular_name ) : $row->post_type;
				return array( 'ok' => false, 'message' => $what . ' is already used by the ' . $type . ' "' . wp_strip_all_tags( $row->post_title ) . '".' );
			}
		}
		$uris = get_option( 'permalink-manager-uris' );
		if ( is_array( $uris ) ) {
			foreach ( $uris as $uri ) {
				if ( trim( (string) $uri, '/' ) === $s ) {
					return array( 'ok' => false, 'message' => $what . ' is already used by another page on the site (custom address).' );
				}
			}
		}
		$table = $wpdb->prefix . 'rank_math_redirections';
		if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) ) === $table ) { // phpcs:ignore
			$hit = $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$table} WHERE status = 'active' AND sources LIKE %s", '%"' . $wpdb->esc_like( $s ) . '"%' ) ); // phpcs:ignore
			if ( $hit ) {
				return array( 'ok' => false, 'message' => $what . ' is set up as a redirect on the site.' );
			}
		}
		$term = $wpdb->get_row( $wpdb->prepare( "SELECT t.name, tt.taxonomy FROM {$wpdb->terms} t JOIN {$wpdb->term_taxonomy} tt ON tt.term_id = t.term_id WHERE t.slug = %s LIMIT 1", $s ) ); // phpcs:ignore
		if ( $term && taxonomy_exists( $term->taxonomy ) && is_taxonomy_viewable( $term->taxonomy ) ) {
			return array( 'ok' => false, 'message' => $what . ' is the same as the category "' . $term->name . '". Pick another to be safe.' );
		}
	}
	return array( 'ok' => true, 'message' => preg_replace( '#^https?://#', '', home_url( '/' ) ) . $slug . ' is free.' );
}

function homl_slug_suggestions( $slug, $max = 3, $for = null ) {
	$base  = sanitize_title( $slug );
	$cands = array( 'links', 'link', 'bio', 'link-in-bio', 'linkinbio', 'ig', 'instagram', 'om-links', 'hom-links', 'connect', 'start-here' );
	if ( $base ) {
		array_unshift( $cands, $base . '-links', $base . '-bio', $base . '-2' );
	}
	$out = array();
	foreach ( array_unique( $cands ) as $c ) {
		if ( $c !== $base && homl_slug_status( $c, $for )['ok'] ) {
			$out[] = $c;
		}
		if ( count( $out ) >= $max ) {
			break;
		}
	}
	return $out;
}

/* ------------------------------------------------------------------ *
 * Custom colours: three picks → the full set of theme colours
 * ------------------------------------------------------------------ */

function homl_custom_defaults() {
	return array( 'bg' => '#f4efe6', 'main' => '#556b4d', 'accent' => '#c4622d' );
}

function homl_hex_rgb( $hex ) {
	$hex = ltrim( (string) $hex, '#' );
	if ( 3 === strlen( $hex ) ) {
		$hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
	}
	return array( hexdec( substr( $hex, 0, 2 ) ), hexdec( substr( $hex, 2, 2 ) ), hexdec( substr( $hex, 4, 2 ) ) );
}

function homl_rgb_hex( $c ) {
	return sprintf( '#%02x%02x%02x', max( 0, min( 255, round( $c[0] ) ) ), max( 0, min( 255, round( $c[1] ) ) ), max( 0, min( 255, round( $c[2] ) ) ) );
}

/** Mixes $a into $b: $t = 0 gives $b, 1 gives $a. */
function homl_mix( $a, $b, $t ) {
	$x = homl_hex_rgb( $a );
	$y = homl_hex_rgb( $b );
	return homl_rgb_hex( array( $x[0] * $t + $y[0] * ( 1 - $t ), $x[1] * $t + $y[1] * ( 1 - $t ), $x[2] * $t + $y[2] * ( 1 - $t ) ) );
}

function homl_luminance( $hex ) {
	$l = 0;
	foreach ( homl_hex_rgb( $hex ) as $i => $v ) {
		$v  = $v / 255;
		$v  = $v <= 0.03928 ? $v / 12.92 : pow( ( $v + 0.055 ) / 1.055, 2.4 );
		$l += $v * array( 0.2126, 0.7152, 0.0722 )[ $i ];
	}
	return $l;
}

function homl_contrast( $a, $b ) {
	$x = homl_luminance( $a );
	$y = homl_luminance( $b );
	return ( max( $x, $y ) + 0.05 ) / ( min( $x, $y ) + 0.05 );
}

/** Dark or light text, whichever reads better on $bg. */
function homl_text_on( $bg, $dark = '#1f1f1f', $light = '#fffaf2' ) {
	return homl_contrast( $bg, $dark ) >= homl_contrast( $bg, $light ) ? $dark : $light;
}

/** Darkens/lightens $c until it reaches $ratio contrast on $bg (for headings and icons). */
function homl_readable( $c, $bg, $ratio = 3.2 ) {
	$towards = homl_luminance( $bg ) > 0.4 ? '#000000' : '#ffffff';
	for ( $i = 0; $i < 10 && homl_contrast( $c, $bg ) < $ratio; $i++ ) {
		$c = homl_mix( $towards, $c, 0.12 );
	}
	return $c;
}

function homl_custom_vars( $colors ) {
	$c      = array_merge( homl_custom_defaults(), is_array( $colors ) ? array_filter( $colors ) : array() );
	$bg     = $c['bg'];
	$main   = $c['main'];
	$accent = $c['accent'];
	$light  = homl_luminance( $bg ) > 0.35;
	$card   = $light ? homl_mix( '#ffffff', $bg, 0.6 ) : homl_mix( '#ffffff', $bg, 0.07 );
	$ink    = homl_text_on( $card );
	$btn_bg = $light ? '#ffffff' : homl_mix( '#ffffff', $bg, 0.94 );
	$btn_ink = homl_text_on( $btn_bg );
	$promo  = homl_mix( $main, $btn_bg, 0.14 );
	return array(
		'--page'       => $bg,
		'--card'       => $card,
		'--card-line'  => homl_mix( $ink, $card, 0.12 ),
		'--shadow'     => 'rgba(0,0,0,.1)',
		'--ink'        => $ink,
		'--text2'      => homl_mix( $ink, $card, 0.72 ),
		'--accent'     => homl_readable( $light ? $main : homl_mix( '#ffffff', $accent, 0.35 ), $card, 3.2 ),
		'--btn-bg'     => $btn_bg,
		'--btn-ink'    => $btn_ink,
		'--btn-line'   => $light ? homl_mix( $ink, $card, 0.12 ) : $btn_bg,
		'--btn-icon'   => homl_readable( $main, $btn_bg, 3 ),
		'--btn-hover'  => $main,
		'--promo-bg'   => $promo,
		'--promo-ink'  => homl_text_on( $promo ),
		'--promo-line' => $main,
		'--promo-icon' => homl_readable( $main, $promo, 3 ),
		'--cta'        => $accent,
		'--cta-ink'    => homl_text_on( $accent, '#1f1f1f', '#ffffff' ),
		'--cta-hover'  => homl_mix( '#000000', $accent, 0.12 ),
		'--logo-bg'    => $main,
		'--soc-bg'     => $light ? '#ffffff' : 'transparent',
		'--soc-ink'    => $light ? homl_readable( $main, '#ffffff', 3 ) : $ink,
		'--soc-line'   => homl_mix( $ink, $card, 0.25 ),
		'--ui'         => homl_readable( $main, '#fffdf9', 3 ),
		'--radius'     => '16px',
	);
}

/** <style> with the custom theme's colours (also used by the theme card and the dashboard). */
function homl_custom_style( $d ) {
	$css = '';
	foreach ( homl_custom_vars( isset( $d['custom'] ) ? $d['custom'] : array() ) as $k => $v ) {
		$css .= $k . ':' . $v . ';';
	}
	return '<style id="homl-custom-theme">.homl-t-custom{' . esc_html( $css ) . '}</style>';
}

function homl_clean_colors( $in ) {
	$out = array();
	foreach ( array_keys( homl_custom_defaults() ) as $k ) {
		$v         = isset( $in[ $k ] ) ? sanitize_hex_color( (string) $in[ $k ] ) : '';
		$out[ $k ] = $v ? $v : homl_custom_defaults()[ $k ];
	}
	return $out;
}

/* ------------------------------------------------------------------ *
 * Setup screen
 * ------------------------------------------------------------------ */

function homl_setup_pending() {
	return 'pending' === get_option( 'homl_setup' );
}

/** Dashboard actions for the setup screen: live address check and finishing setup. */
function homl_setup_action( $action, $ok ) {
	if ( 'slug_check' === $action ) {
		if ( ! $ok ) {
			wp_send_json_error( array( 'message' => 'The page expired. Reload it and try again.' ), 403 );
		}
		$slug   = sanitize_title( isset( $_POST['slug'] ) ? wp_unslash( $_POST['slug'] ) : '' );
		$status = homl_slug_status( $slug );
		$status['slug']        = $slug;
		$status['suggestions'] = $status['ok'] ? array() : homl_slug_suggestions( $slug );
		wp_send_json_success( $status );
	}
	if ( 'setup' === $action ) {
		if ( ! $ok ) {
			return 'err';
		}
		$post   = wp_unslash( $_POST );
		$slug   = sanitize_title( isset( $post['slug'] ) ? $post['slug'] : '' );
		$status = homl_slug_status( $slug );
		if ( ! $status['ok'] ) {
			return 'slug';
		}
		$d    = homl_get();
		$old  = $d['slug'];
		$seo  = isset( $post['seo'] ) && is_array( $post['seo'] ) ? $post['seo'] : array();
		$d['slug'] = $slug;
		if ( ! empty( $seo['title'] ) ) {
			$d['seo']['title'] = homl_text( $seo['title'], 70 );
		}
		if ( ! empty( $seo['description'] ) ) {
			$d['seo']['description'] = homl_text( $seo['description'], 200 );
		}
		if ( ! empty( $post['theme'] ) ) {
			$d['theme'] = homl_theme( array( 'theme' => (string) $post['theme'] ) );
		}
		if ( isset( $post['custom'] ) && is_array( $post['custom'] ) ) {
			$d['custom'] = homl_clean_colors( $post['custom'] );
		}
		$d['updated'] = time();
		update_option( homl_opt_name(), $d );
		delete_option( 'homl_setup' );
		update_option( 'homl_flush', 1 );
		homl_purge_page( array( home_url( '/' . $old . '/' ), home_url( '/' . $slug . '/' ) ) );
		wp_safe_redirect( add_query_arg( 'welcome', '1', home_url( '/' . $slug . '-dashboard/' ) ) );
		exit;
	}
	return '';
}

function homl_theme_cards( $current, $d ) {
	ob_start();
	?>
	<div class="homl-themes" role="radiogroup" aria-label="Theme">
		<?php foreach ( homl_themes() as $id => $t ) : ?>
			<label class="homl-theme-card homl-t-<?php echo esc_attr( $id ); ?>">
				<input type="radio" name="theme" value="<?php echo esc_attr( $id ); ?>"<?php echo $id === $current ? ' checked' : ''; ?> data-theme>
				<span class="homl-mini" aria-hidden="true">
					<span class="homl-mini-card">
						<span class="homl-mini-logo"></span>
						<span class="homl-mini-title"></span>
						<span class="homl-mini-sub"></span>
						<span class="homl-mini-btn is-promo"></span>
						<span class="homl-mini-btn"></span>
						<span class="homl-mini-btn"></span>
						<span class="homl-mini-btn is-cta"></span>
					</span>
				</span>
				<span class="homl-theme-text">
					<strong><?php echo esc_html( $t[0] ); ?><span class="homl-theme-check"><?php echo homl_icon( 'check', 16 ); ?></span></strong>
					<small><?php echo esc_html( $t[1] ); ?></small>
				</span>
			</label>
		<?php endforeach; ?>
	</div>
	<?php $c = array_merge( homl_custom_defaults(), isset( $d['custom'] ) && is_array( $d['custom'] ) ? $d['custom'] : array() ); ?>
	<div class="homl-custom-colors" data-custom-colors<?php echo 'custom' === $current ? '' : ' hidden'; ?>>
		<p class="homl-hint">Pick your three colours. Text colours are worked out for you so everything stays easy to read.</p>
		<div class="homl-color-row">
			<label class="homl-color"><input type="color" name="custom[bg]" value="<?php echo esc_attr( $c['bg'] ); ?>" data-custom="bg"><span><strong>Background</strong><small>The page behind everything</small></span></label>
			<label class="homl-color"><input type="color" name="custom[main]" value="<?php echo esc_attr( $c['main'] ); ?>" data-custom="main"><span><strong>Main colour</strong><small>Logo circle, icons, headings</small></span></label>
			<label class="homl-color"><input type="color" name="custom[accent]" value="<?php echo esc_attr( $c['accent'] ); ?>" data-custom="accent"><span><strong>Accent</strong><small>The "Help me choose" button</small></span></label>
		</div>
	</div>
	<?php
	return ob_get_clean();
}

function homl_setup_html( $d, $error ) {
	$slug = $d['slug'];
	ob_start();
	?>
<div class="homl-setup" data-setup>
	<header class="homl-setup-top">
		<div class="homl-brand">
			<span class="homl-brand-mark"><img src="<?php echo esc_url( homl_default_logo() ); ?>" alt=""></span>
			<span><strong>Set up your link page</strong><small>Takes a minute. Only the address is required.</small></span>
		</div>
		<ol class="homl-steps" aria-label="Steps">
			<li data-step-dot="1" class="is-on"><span>1</span> Address</li>
			<li data-step-dot="2"><span>2</span> Title</li>
			<li data-step-dot="3"><span>3</span> Theme</li>
		</ol>
	</header>

	<?php if ( 'slug' === $error ) : ?><p class="homl-alert homl-alert--err" role="alert">That address is in use. Please choose another.</p><?php endif; ?>
	<?php if ( 'err' === $error ) : ?><p class="homl-alert homl-alert--err" role="alert">The page expired. Please try again.</p><?php endif; ?>

	<form method="post" action="<?php echo esc_url( homl_url( 'dash' ) ); ?>" class="homl-setup-card" id="homl-setup-form" novalidate>
		<?php wp_nonce_field( 'homl_save', 'homl_nonce' ); ?>
		<input type="hidden" name="homl_action" value="setup">

		<section data-step="1">
			<p class="homl-step-label">Step 1 of 3 · Required</p>
			<h1>Choose the page address</h1>
			<p class="homl-intro">This is the link you put in the Instagram bio.</p>
			<label class="homl-slug-field">
				<span class="homl-prefix"><span><?php echo esc_html( preg_replace( '#^https?://#', '', home_url( '/' ) ) ); ?></span><input type="text" name="slug" value="<?php echo esc_attr( $slug ); ?>" autocomplete="off" spellcheck="false" required data-slug aria-describedby="homl-slug-status"></span>
			</label>
			<p class="homl-slug-status" id="homl-slug-status" data-slug-status aria-live="polite"></p>
			<div class="homl-suggest" data-suggest hidden><span class="homl-hint">Free addresses:</span> <span data-suggest-list></span></div>
			<p class="homl-hint">The team signs in at <strong data-slug-login></strong> and edits at <strong data-slug-dash></strong>.</p>
		</section>

		<section data-step="2" hidden>
			<p class="homl-step-label">Step 2 of 3 · Optional</p>
			<h1>Page title &amp; description</h1>
			<p class="homl-intro">Shown in the browser tab and when the link is shared on WhatsApp, Instagram or Facebook. You can change these later in Settings.</p>
			<label>Page title<input type="text" name="seo[title]" value="<?php echo esc_attr( $d['seo']['title'] ); ?>" maxlength="70"></label>
			<label>Description<textarea name="seo[description]" rows="3" maxlength="200"><?php echo esc_textarea( $d['seo']['description'] ); ?></textarea></label>
		</section>

		<section data-step="3" hidden>
			<p class="homl-step-label">Step 3 of 3 · Optional</p>
			<h1>Pick a look</h1>
			<p class="homl-intro">Choose a theme, or "Your colours" to use your own. You can change it any time in the Theme tab.</p>
			<?php echo homl_theme_cards( homl_theme( $d ), $d ); // escaped inside. ?>
		</section>

		<footer class="homl-setup-nav">
			<button type="button" class="homl-btn2 homl-btn2--quiet" data-back hidden>Back</button>
			<span class="homl-setup-spacer"></span>
			<button type="button" class="homl-btn2 homl-btn2--quiet" data-skip hidden>Skip</button>
			<button type="button" class="homl-primary" data-next>Continue</button>
			<button type="submit" class="homl-primary" data-finish hidden>Finish setup</button>
		</footer>
	</form>
	<p class="homl-setup-later"><a href="<?php echo esc_url( add_query_arg( 'skip_setup', '1', homl_url( 'dash' ) ) ); ?>">Skip setup for now</a> (the page stays at houseofom.com/<?php echo esc_html( $d['slug'] ); ?>)</p>
</div>
	<?php
	return ob_get_clean();
}
