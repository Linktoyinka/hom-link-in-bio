<?php
/**
 * Data: defaults, reading, cleaning, icons.
 */

defined( 'ABSPATH' ) || exit;

function homl_default_logo() {
	return 'https://houseofom.com/wp-content/uploads/2026/04/hom-logo.svg';
}

function homl_default_photo() {
	return 'https://houseofom.com/wp-content/uploads/2026/11/the-reset-hero-pelaga.jpg';
}

/** Page sections, in their default order. Profile is always at the top and is not listed. */
function homl_sections() {
	return array(
		'promotions' => 'Promotions',
		'tickets'    => 'Tickets & events',
		'trainings'  => 'Trainings',
		'more'       => 'More links',
		'others'     => 'Others',
		'help'       => 'Help button',
		'social'     => 'Social icons',
		'photo'      => 'Photo',
	);
}

/** Colour themes (CSS classes .homl-t-<id> in assets/links.css). */
function homl_themes() {
	return array(
		'sanctuary' => array( 'Sanctuary', 'The houseofom.com look: cream, sage green and an orange Help button.' ),
		'bangkok'   => array( 'Bangkok', 'From the House of Om Bangkok Linktree: terracotta with cream buttons.' ),
		'clay'      => array( 'Clay & Sage', 'Light cream with terracotta accents and a green Help button.' ),
		'forest'    => array( 'Forest', 'Deep green with cream buttons and a terracotta Help button.' ),
		'sand'      => array( 'Sand', 'Warm sand with filled terracotta pill buttons.' ),
		'custom'    => array( 'Your colours', 'Pick a background, a main colour and an accent.' ),
	);
}

function homl_theme( $d ) {
	return isset( $d['theme'] ) && isset( homl_themes()[ $d['theme'] ] ) ? $d['theme'] : 'sanctuary';
}

function homl_list_sections() {
	return array( 'promotions', 'tickets', 'trainings', 'more', 'others' );
}

function homl_networks() {
	return array(
		'instagram' => 'Instagram',
		'youtube'   => 'YouTube',
		'tiktok'    => 'TikTok',
		'facebook'  => 'Facebook',
		'whatsapp'  => 'WhatsApp',
		'website'   => 'Website',
		'mail'      => 'Email',
	);
}

function homl_icons() {
	return array(
		''         => 'Default (House of Om logo)',
		'ticket'   => 'Ticket',
		'star'     => 'Star',
		'gift'     => 'Gift / offer',
		'calendar' => 'Calendar',
		'pin'      => 'Location',
		'play'     => 'Video / online',
		'book'     => 'Book / guide',
		'heart'    => 'Heart',
		'leaf'     => 'Leaf',
		'chat'     => 'Chat',
		'whatsapp' => 'WhatsApp',
		'mail'     => 'Email',
		'globe'    => 'Website',
	);
}

function homl_link( $label, $url, $icon = '', $image = '', $note = '' ) {
	return array( 'type' => 'link', 'label' => $label, 'note' => $note, 'url' => $url, 'icon' => $icon, 'image' => $image, 'auto' => 0, 'on' => 1 );
}

function homl_heading( $label ) {
	return array( 'type' => 'heading', 'label' => $label, 'note' => '', 'url' => '', 'icon' => '', 'image' => '', 'auto' => 0, 'on' => 1 );
}

function homl_defaults() {
	$u = 'https://houseofom.com/wp-content/';
	return array(
		'slug'       => 'links',
		'theme'      => 'sanctuary',
		'updated'    => 0,
		'options'    => array( 'keep_data' => 0 ),
		'custom'     => array( 'bg' => '#f4efe6', 'main' => '#556b4d', 'accent' => '#c4622d' ),
		'tracking'   => array(
			'gtm'     => 'GTM-MMFDBHG4', // same container as houseofom.com.
			'hubspot' => '242758998',    // HubSpot tracking (portal).
		),
		'seo'        => array(
			'title'       => 'House of Om · Yoga Teacher Training',
			'description' => 'Yoga Teacher Training in Bali, Koh Phangan, Rishikesh and Online. Find your training, get tickets for our events, or ask us to help you choose.',
			'image'       => '', // empty = the page photo.
		),
		'profile'    => array(
			'logo'     => '', // empty = House of Om logo.
			'title'    => 'House of Om',
			'subtitle' => 'Yoga Teacher Training',
			'location' => 'Bali · Koh Phangan · Rishikesh · Online',
		),
		'layout'     => array_map(
			function ( $k ) {
				return array( 'key' => $k, 'on' => 1 );
			},
			array_keys( homl_sections() )
		),
		'promotions' => array(
			'title' => '',
			'items' => array(
				homl_link( 'Black Friday · 25% off every training', 'https://houseofom.com/the-reset/', 'gift' ),
				homl_link( 'Find your training', 'https://houseofom.com/programs/', 'star' ),
			),
		),
		'tickets'    => array(
			'title' => 'Tickets & events',
			'items' => array(
				homl_link( 'House of Om Grand Opening – Wellness Weekend', 'https://bangkokgrandopening.houseofom.com/', '', 'https://bangkokgrandopening.houseofom.com/wp-content/plugins/om-fest-core/assets/img/og-share.jpg', '14 and 15 November 2026 · Bangkok' ),
				homl_link( 'Floating Sound Journey • November', 'https://www.ticketmelon.com/HouseofOmSanctuary/FloatingSoundJourneyNovember', '', 'https://tm-prod-event-files-v3.ticketmelon.com/7f16cc24a81811f1922201117567899b/poster/aa3970e5a82c11f1915501117567899b.jpeg', 'House of Om Sanctuary Bangkok' ),
				homl_link( 'Floating Sound Journey • December', 'https://www.ticketmelon.com/HouseofOmSanctuary/FloatingSoundJourneyDecember', '', 'https://tm-prod-event-files-v3.ticketmelon.com/cd7e2ee1c2d211f1923401117567899b/poster/1e259e98c2e011f1922201117567899b.jpeg', 'House of Om Sanctuary Bangkok' ),
			),
		),
		'trainings'  => array(
			'title' => '',
			'items' => array(
				homl_heading( 'Teacher training in Bali' ),
				homl_link( '200hr YTT · Amertham, Ubud', '/200ytt/', '', $u . 'uploads/2026/02/wBlock_about_the_sch-1.webp' ),
				homl_link( '200hr YTT · Pelaga', '/200yttpelaga/', '', $u . 'uploads/2026/02/Block_about_the_scho.webp' ),
				homl_link( '200hr YTT · Melati', '/200yttmelati/', '', $u . 'webp-express/webp-images/uploads/2026/06/' . rawurlencode( 'Copy-of-1-вариант-1024x691' ) . '.jpg.webp' ),
				homl_link( '200hr YTT · The Mansion', '/ytt200mansion/', '', $u . 'webp-express/webp-images/uploads/2026/02/SKY00430_1.jpg.webp' ),
				homl_link( 'Hybrid 200hr · Pelaga', '/hybrid200pelaga/', '', $u . 'uploads/2026/03/photo_2026-03-05_19-.jpg.webp' ),
				homl_heading( 'Thailand & India' ),
				homl_link( '200hr YTT · Koh Phangan', '/ytt200thai/', '', $u . 'webp-express/webp-images/uploads/2026/02/ko-phangan-yoga.jpg.webp' ),
				homl_link( '200hr YTT · Rishikesh', '/200yttindia/', '', $u . 'uploads/2026/03/YTT-India-Hero-Image.webp' ),
				homl_heading( 'Online & meditation' ),
				homl_link( 'Online 200hr YTT', '/online200/', 'play' ),
				homl_link( 'Meditation Teacher Training', '/meditation/', 'leaf' ),
			),
		),
		'more'       => array(
			'title' => 'Get to know us',
			'items' => array(
				homl_link( 'Our locations', '/locations/', 'pin' ),
				homl_link( 'Meet our teachers', '/our-teachers/', 'heart' ),
				homl_link( 'Student reviews', '/testimonials/', 'book' ),
			),
		),
		'others'     => array(
			'title' => 'Stay in touch',
			'items' => array(
				homl_link( 'WhatsApp Group', 'https://chat.whatsapp.com/E0uo264TmDG1wXWyXyj50A', 'whatsapp', '', 'WhatsApp Community · Free to join' ),
				homl_link( 'Yoga Jobs & Careers', 'https://houseofom.com/careers/', '', 'https://houseofom.com/wp-content/webp-express/webp-images/uploads/2026/06/photo.jpg.webp', 'Work with House of Om' ),
				homl_link( 'Connect with us', 'https://lin.ee/QdugVpK', 'chat', '', 'LINE OFFICIAL' ),
			),
		),
		'help'       => array(
			'label' => 'Help me choose',
			'url'   => 'https://wa.me/6281139012382',
		),
		'social'     => array(
			array( 'network' => 'instagram', 'url' => 'https://www.instagram.com/houseofom.bali/' ),
			array( 'network' => 'youtube', 'url' => 'https://www.youtube.com/channel/UCYY2l6nyfKOEiqJnJVUloNw' ),
			array( 'network' => 'tiktok', 'url' => 'https://www.tiktok.com/@houseofom.bali' ),
			array( 'network' => 'facebook', 'url' => 'https://www.facebook.com/houseofom.in.bali' ),
			array( 'network' => 'website', 'url' => 'https://houseofom.com/' ),
		),
		'photo'      => array(
			'url' => '', // empty = default photo.
			'alt' => 'House of Om Pelaga, Bali',
		),
	);
}

/** A page's links and look ($id = page id; default: the page of this request). */
function homl_get( $id = null ) {
	$d   = homl_defaults();
	$opt = get_option( homl_opt_name( $id ) );
	if ( ! is_array( $opt ) || ! isset( $opt['profile'] ) ) {
		return $d; // nothing saved yet (or the 1.0 format).
	}
	foreach ( $d as $k => $v ) {
		if ( isset( $opt[ $k ] ) && gettype( $opt[ $k ] ) === gettype( $v ) ) {
			$d[ $k ] = $opt[ $k ];
		}
	}
	$d['layout'] = homl_complete_layout( $d['layout'] );
	return $d;
}

/** Keeps known sections once each, in saved order, and appends any missing ones. */
function homl_complete_layout( $layout ) {
	$known = homl_sections();
	$out   = array();
	foreach ( (array) $layout as $row ) {
		if ( is_array( $row ) && isset( $row['key'], $known[ $row['key'] ] ) && ! isset( $out[ $row['key'] ] ) ) {
			$out[ $row['key'] ] = array( 'key' => $row['key'], 'on' => empty( $row['on'] ) ? 0 : 1 );
		}
	}
	foreach ( array_keys( $known ) as $k ) {
		if ( ! isset( $out[ $k ] ) ) {
			$out[ $k ] = array( 'key' => $k, 'on' => 1 );
		}
	}
	return array_values( $out );
}

/** Title, description and share image for the page head, with fallbacks. */
function homl_seo( $d ) {
	$s     = isset( $d['seo'] ) && is_array( $d['seo'] ) ? $d['seo'] : array();
	$p     = $d['profile'];
	$title = ! empty( $s['title'] ) ? $s['title'] : $p['title'] . ' · Links';
	$desc  = ! empty( $s['description'] ) ? $s['description'] : trim( $p['subtitle'] . ' · ' . $p['location'], ' ·' );
	$image = ! empty( $s['image'] ) ? $s['image'] : ( ! empty( $d['photo']['url'] ) ? $d['photo']['url'] : homl_default_photo() );
	return array( 'title' => $title, 'description' => $desc, 'image' => $image );
}

/** A page's three addresses: the page, its sign-in and its dashboard. */
function homl_slugs( $id = null ) {
	$id   = null === $id ? homl_pid() : (string) $id;
	$opt  = get_option( homl_opt_name( $id ) );
	$fall = 'main' === $id ? 'links' : 'links-' . $id;
	$base = is_array( $opt ) && ! empty( $opt['slug'] ) ? sanitize_title( $opt['slug'] ) : $fall;
	if ( '' === $base ) {
		$base = $fall;
	}
	return array(
		'page'  => $base,
		'login' => $base . '-login',
		'dash'  => $base . '-dashboard',
	);
}

function homl_url( $which = 'page', $id = null ) {
	$s = homl_slugs( $id );
	return home_url( '/' . $s[ $which ] . '/' );
}

/** Every address in use by a page (live or in the Bin): address => page id. */
function homl_all_slugs( $except = '' ) {
	$out = array();
	foreach ( homl_all_pages() as $id => $p ) {
		if ( (string) $id === (string) $except ) {
			continue;
		}
		foreach ( homl_slugs( $id ) as $s ) {
			$out[ $s ] = $id;
		}
	}
	return $out;
}

function homl_asset_url( $file ) {
	return plugins_url( 'assets/' . $file, HOML_FILE ) . '?v=' . HOML_VERSION;
}

function homl_href( $url ) {
	$url = trim( (string) $url );
	if ( '' !== $url && '/' === $url[0] && ( ! isset( $url[1] ) || '/' !== $url[1] ) ) {
		$url = home_url( $url );
	}
	return $url;
}

function homl_is_external( $url ) {
	$host = wp_parse_url( homl_href( $url ), PHP_URL_HOST );
	$home = wp_parse_url( home_url(), PHP_URL_HOST );
	return $host && $home && strtolower( $host ) !== strtolower( $home );
}

/* ------------------------------------------------------------------ *
 * Cleaning what the dashboard sends
 * ------------------------------------------------------------------ */

function homl_clean_url( $url ) {
	$url = trim( (string) $url );
	if ( '' === $url ) {
		return '';
	}
	if ( '/' === $url[0] && ( ! isset( $url[1] ) || '/' !== $url[1] ) ) {
		return esc_url_raw( $url ); // keep site paths relative, e.g. /programs/.
	}
	if ( 0 === strpos( $url, '@' ) || ( false !== strpos( $url, '@' ) && false === strpos( $url, '/' ) && ! preg_match( '#^[a-z][a-z0-9+.-]*:#i', $url ) ) ) {
		$url = 'mailto:' . ltrim( $url, '@' ); // an email address typed on its own.
	} elseif ( ! preg_match( '#^[a-z][a-z0-9+.-]*:#i', $url ) ) {
		$url = 'https://' . $url; // 'wa.me/…' → 'https://wa.me/…'.
	}
	return esc_url_raw( $url, array( 'http', 'https', 'mailto', 'tel' ) );
}

function homl_text( $value, $max = 120 ) {
	$value = sanitize_text_field( (string) $value );
	return function_exists( 'mb_substr' ) ? mb_substr( $value, 0, $max ) : substr( $value, 0, $max );
}

function homl_clean_items( $rows ) {
	$items = array();
	$icons = homl_icons();
	foreach ( (array) $rows as $row ) {
		if ( ! is_array( $row ) || count( $items ) >= HOML_MAX_ITEMS ) {
			continue;
		}
		$type  = ( isset( $row['type'] ) && 'heading' === $row['type'] ) ? 'heading' : 'link';
		$label = homl_text( isset( $row['label'] ) ? $row['label'] : '', 90 );
		$url   = 'link' === $type ? homl_clean_url( isset( $row['url'] ) ? $row['url'] : '' ) : '';
		if ( '' === $label && '' === $url ) {
			continue; // empty row.
		}
		$items[] = array(
			'type'  => $type,
			'label' => $label,
			'url'   => $url,
			'icon'  => ( 'link' === $type && isset( $row['icon'] ) && isset( $icons[ $row['icon'] ] ) ) ? $row['icon'] : '',
			'image' => 'link' === $type ? homl_clean_url( isset( $row['image'] ) ? $row['image'] : '' ) : '',
			'auto'  => ( 'link' === $type && ! empty( $row['auto'] ) ) ? 1 : 0,
			'note'  => 'link' === $type ? homl_text( isset( $row['note'] ) ? $row['note'] : '', 80 ) : '',
			'on'    => empty( $row['on'] ) ? 0 : 1,
		);
	}
	return $items;
}

/**
 * Turns the dashboard form into saved data. $admin unlocks the page address.
 */
function homl_sanitize( $post, $current, $admin ) {
	$post = wp_unslash( (array) $post );
	$d    = $current;

	$p            = isset( $post['profile'] ) && is_array( $post['profile'] ) ? $post['profile'] : array();
	$d['profile'] = array(
		'logo'     => homl_clean_url( isset( $p['logo'] ) ? $p['logo'] : '' ),
		'title'    => homl_text( isset( $p['title'] ) ? $p['title'] : '', 60 ),
		'subtitle' => homl_text( isset( $p['subtitle'] ) ? $p['subtitle'] : '', 80 ),
		'location' => homl_text( isset( $p['location'] ) ? $p['location'] : '', 120 ),
	);

	foreach ( homl_list_sections() as $k ) {
		$s       = isset( $post['sections'][ $k ] ) && is_array( $post['sections'][ $k ] ) ? $post['sections'][ $k ] : array();
		$d[ $k ] = array(
			'title' => homl_text( isset( $s['title'] ) ? $s['title'] : '', 60 ),
			'items' => homl_clean_items( isset( $s['items'] ) ? $s['items'] : array() ),
		);
	}

	$h         = isset( $post['help'] ) && is_array( $post['help'] ) ? $post['help'] : array();
	$d['help'] = array(
		'label' => homl_text( isset( $h['label'] ) ? $h['label'] : '', 60 ),
		'url'   => homl_clean_url( isset( $h['url'] ) ? $h['url'] : '' ),
	);

	$nets        = homl_networks();
	$d['social'] = array();
	foreach ( isset( $post['social'] ) && is_array( $post['social'] ) ? $post['social'] : array() as $row ) {
		if ( ! is_array( $row ) || count( $d['social'] ) >= 12 ) {
			continue;
		}
		$net = isset( $row['network'] ) && isset( $nets[ $row['network'] ] ) ? $row['network'] : '';
		$url = homl_clean_url( isset( $row['url'] ) ? $row['url'] : '' );
		if ( $net && $url ) {
			$d['social'][] = array( 'network' => $net, 'url' => $url );
		}
	}

	$ph         = isset( $post['photo'] ) && is_array( $post['photo'] ) ? $post['photo'] : array();
	$d['photo'] = array(
		'url' => homl_clean_url( isset( $ph['url'] ) ? $ph['url'] : '' ),
		'alt' => homl_text( isset( $ph['alt'] ) ? $ph['alt'] : '', 120 ),
	);

	$d['layout'] = homl_complete_layout( isset( $post['layout'] ) ? $post['layout'] : array() );
	$s         = isset( $post['seo'] ) && is_array( $post['seo'] ) ? $post['seo'] : array();
	$d['seo']  = array(
		'title'       => homl_text( isset( $s['title'] ) ? $s['title'] : '', 70 ),
		'description' => homl_text( isset( $s['description'] ) ? $s['description'] : '', 200 ),
		'image'       => homl_clean_url( isset( $s['image'] ) ? $s['image'] : '' ),
	);
	if ( isset( $post['custom'] ) && is_array( $post['custom'] ) ) {
		$d['custom'] = homl_clean_colors( $post['custom'] );
	}
	$d['theme']  = homl_theme( array( 'theme' => isset( $post['theme'] ) ? (string) $post['theme'] : '' ) );

	if ( $admin && isset( $post['tracking'] ) && is_array( $post['tracking'] ) ) {
		$d['tracking'] = array(
			'gtm'     => preg_replace( '/[^A-Z0-9-]/', '', strtoupper( (string) ( isset( $post['tracking']['gtm'] ) ? $post['tracking']['gtm'] : '' ) ) ),
			'hubspot' => preg_replace( '/[^0-9]/', '', (string) ( isset( $post['tracking']['hubspot'] ) ? $post['tracking']['hubspot'] : '' ) ),
		);
	}
	if ( $admin && isset( $post['slug'] ) ) {
		$slug = sanitize_title( $post['slug'] );
		if ( $slug ) {
			$d['slug'] = $slug;
		}
	}
	return $d;
}

/* ------------------------------------------------------------------ *
 * Image sizes: buttons show 44–56 px pictures, so serve the small
 * WordPress size of our own uploads instead of the full photo.
 * ------------------------------------------------------------------ */

/**
 * Returns a smaller size of an image from this site's Media Library ($size = thumbnail, medium, large…),
 * or the URL unchanged for other sites' images. Results are remembered in an option, so this costs
 * one lookup per image ever, not one per visit.
 */
function homl_sized( $url, $size = 'thumbnail' ) {
	$url = (string) $url;
	if ( '' === $url ) {
		return '';
	}
	$home = wp_parse_url( home_url(), PHP_URL_HOST );
	$host = wp_parse_url( $url, PHP_URL_HOST );
	if ( ! $host || strtolower( $host ) !== strtolower( $home ) || false === strpos( $url, '/wp-content/' ) ) {
		return $url;
	}
	$cache = get_option( 'homl_img_sizes', array() );
	$key   = md5( $url . '|' . $size . '|3' ); // '|3': re-check after the file name fixes.
	if ( is_array( $cache ) && isset( $cache[ $key ] ) ) {
		return $cache[ $key ];
	}
	// WebP Express copies (…/webp-express/webp-images/uploads/x.jpg.webp) and sized copies (x-1024x691.jpg) → the original upload.
	$orig = preg_replace( '#/wp-content/webp-express/webp-images/uploads/(.+)\.webp$#', '/wp-content/uploads/$1', rawurldecode( strtok( $url, '?' ) ) ); // decoded: file names may have non-Latin letters.
	$id   = attachment_url_to_postid( $orig );
	if ( ! $id ) {
		$id = attachment_url_to_postid( preg_replace( '#-\d+x\d+(\.[a-z0-9]+)$#i', '$1', $orig ) );
	}
	if ( ! $id ) {
		$id = attachment_url_to_postid( preg_replace( '#(-\d+x\d+)?(\.[a-z0-9]+)$#i', '-scaled$2', $orig ) ); // big uploads are stored as x-scaled.jpg.
	}
	$out = $url;
	if ( $id ) {
		$small = wp_get_attachment_image_url( $id, $size );
		if ( $small ) {
			$out = $small;
		}
	}
	$cache         = is_array( $cache ) ? array_slice( $cache, -300, null, true ) : array();
	$cache[ $key ] = $out;
	update_option( 'homl_img_sizes', $cache, false );
	return $out;
}
