<?php
/**
 * Icons (24px line icons) for the page and the dashboard.
 */

defined( 'ABSPATH' ) || exit;

function homl_icon_paths() {
	return array(
		'ticket'    => '<path d="M3 8.5V6.5A1.5 1.5 0 0 1 4.5 5h15A1.5 1.5 0 0 1 21 6.5v2a3.5 3.5 0 0 0 0 7v2a1.5 1.5 0 0 1-1.5 1.5h-15A1.5 1.5 0 0 1 3 17.5v-2a3.5 3.5 0 0 0 0-7z"/><path d="M14 5v14" stroke-dasharray="2 2.5"/>',
		'star'      => '<path d="M12 2.8l2.8 5.8 6.3.9-4.6 4.4 1.1 6.3L12 17.2l-5.6 3 1.1-6.3L2.9 9.5l6.3-.9z"/>',
		'calendar'  => '<rect x="3" y="4.5" width="18" height="16.5" rx="2"/><path d="M16 2.5v4M8 2.5v4M3 10h18"/>',
		'pin'       => '<path d="M12 21.5s-7-6.1-7-11.6a7 7 0 0 1 14 0c0 5.5-7 11.6-7 11.6z"/><circle cx="12" cy="9.8" r="2.6"/>',
		'play'      => '<circle cx="12" cy="12" r="9.5"/><path d="M10 8.3l5.6 3.7-5.6 3.7z"/>',
		'book'      => '<path d="M4 19.5V5.5A2.5 2.5 0 0 1 6.5 3H20v15H6.5A2.5 2.5 0 0 0 4 20.5 2.5 2.5 0 0 0 6.5 23H20v-5"/>',
		'gift'      => '<rect x="3" y="8" width="18" height="4.5" rx="1"/><path d="M12 8v13.5M19.5 12.5v9h-15v-9M7.5 8a2.5 2.5 0 0 1 0-5C10 3 12 8 12 8s2-5 4.5-5a2.5 2.5 0 0 1 0 5"/>',
		'heart'     => '<path d="M12 20.5s-7.6-4.6-9.4-9.3C1.3 7.6 3.6 4 7.1 4c2 0 3.4 1.1 4.9 3 1.5-1.9 2.9-3 4.9-3 3.5 0 5.8 3.6 4.5 7.2-1.8 4.7-9.4 9.3-9.4 9.3z"/>',
		'leaf'      => '<path d="M5 19.5C4 12 8.5 4.5 20 4c.4 11-6.5 16.2-15 15.5z"/><path d="M5 19.5c3-4.5 6.5-7.5 10.5-10"/>',
		'chat'      => '<path d="M7.9 20.2A9 9 0 1 0 3.8 16L2.5 21.5z"/>',
		'whatsapp'  => '<path d="M3.5 20.5l1.2-4.1a8.6 8.6 0 1 1 3.3 3.1z"/><path d="M9 8.3c.2-.5.5-.5.8-.5h.5c.2 0 .4 0 .5.4l.7 1.6c.1.2 0 .4-.1.6l-.5.6c-.1.1-.2.3 0 .5.5.9 1.4 1.9 2.4 2.4.2.1.4.1.5-.1l.6-.7c.2-.2.4-.2.6-.1l1.6.8c.2.1.3.2.3.4 0 .6-.3 1.3-.9 1.6-.6.3-1.5.4-3.1-.3-1.9-.8-3.4-2.6-4-3.6-.6-1-.6-2.4.1-3.3z" fill="currentColor" stroke="none"/>',
		'mail'      => '<rect x="2.5" y="5" width="19" height="14" rx="2"/><path d="M3 6.5l9 6.5 9-6.5"/>',
		'globe'     => '<circle cx="12" cy="12" r="9.5"/><path d="M2.5 12h19M12 2.5c2.6 2.6 3.9 5.8 3.9 9.5s-1.3 6.9-3.9 9.5c-2.6-2.6-3.9-5.8-3.9-9.5S9.4 5.1 12 2.5z"/>',
		'website'   => '<circle cx="12" cy="12" r="9.5"/><path d="M2.5 12h19M12 2.5c2.6 2.6 3.9 5.8 3.9 9.5s-1.3 6.9-3.9 9.5c-2.6-2.6-3.9-5.8-3.9-9.5S9.4 5.1 12 2.5z"/>',
		'instagram' => '<rect x="2.5" y="2.5" width="19" height="19" rx="5.5"/><circle cx="12" cy="12" r="4.3"/><circle cx="17.6" cy="6.4" r=".9" fill="currentColor" stroke="none"/>',
		'youtube'   => '<rect x="2" y="5" width="20" height="14" rx="4"/><path d="M10 9l5 3-5 3z" fill="currentColor" stroke="none"/>',
		'tiktok'    => '<path d="M14 3v11.6a3.6 3.6 0 1 1-3.6-3.6"/><path d="M14 3c.5 2.7 2.4 4.6 5.2 4.8"/>',
		'facebook'  => '<path d="M14.5 21.5v-8h2.8l.5-3.4h-3.3V8c0-1 .4-1.6 1.7-1.6h1.7V3.4c-.6-.1-1.6-.2-2.6-.2-2.6 0-4.3 1.5-4.3 4.4v2.5H8.1v3.4H11v8"/>',
		'share'     => '<path d="M12 15V3M7.5 7.5L12 3l4.5 4.5M5 12.5v6.5a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2v-6.5"/>',
		// Dashboard-only icons.
		'user'      => '<circle cx="12" cy="8" r="4"/><path d="M4 21c1.2-4 4.3-6 8-6s6.8 2 8 6"/>',
		'list'      => '<path d="M9 6h11M9 12h11M9 18h11"/><circle cx="4.5" cy="6" r="1"/><circle cx="4.5" cy="12" r="1"/><circle cx="4.5" cy="18" r="1"/>',
		'link'      => '<path d="M10 14a4.5 4.5 0 0 0 6.4 0l3.2-3.2a4.5 4.5 0 0 0-6.4-6.4L12 5.6"/><path d="M14 10a4.5 4.5 0 0 0-6.4 0l-3.2 3.2a4.5 4.5 0 0 0 6.4 6.4l1.2-1.2"/>',
		'image'     => '<rect x="3" y="3.5" width="18" height="17" rx="2"/><circle cx="9" cy="9.5" r="1.8"/><path d="M21 16l-5-5-9 9.5"/>',
		'layout'    => '<rect x="3.5" y="3.5" width="17" height="5" rx="1.5"/><rect x="3.5" y="10.5" width="17" height="4" rx="1.5"/><rect x="3.5" y="16.5" width="17" height="4" rx="1.5"/>',
		'palette'   => '<path d="M12 2.5a9.5 9.5 0 0 0 0 19c1.3 0 2-.8 2-1.8 0-1.3-1.1-1.6-1.1-2.7 0-.9.7-1.5 1.6-1.5h2.1A4.9 4.9 0 0 0 21.5 10C21.5 5.8 17.3 2.5 12 2.5z"/><circle cx="7.5" cy="11" r="1.2" fill="currentColor" stroke="none"/><circle cx="10" cy="7" r="1.2" fill="currentColor" stroke="none"/><circle cx="15" cy="7" r="1.2" fill="currentColor" stroke="none"/>',
		'logout'    => '<path d="M9 4H6a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h3M15 17l5-5-5-5M20 12H9"/>',
		'dots'      => '<circle cx="12" cy="5.5" r="1.6" fill="currentColor" stroke="none"/><circle cx="12" cy="12" r="1.6" fill="currentColor" stroke="none"/><circle cx="12" cy="18.5" r="1.6" fill="currentColor" stroke="none"/>',
		'x'         => '<path d="M6 6l12 12M18 6L6 18"/>',
		'check'     => '<path d="M5 12.5l4.5 4.5L19 7.5"/>',
		'cog'       => '<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 0 0 .3 1.8l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1.7 1.7 0 0 0-1.8-.3 1.7 1.7 0 0 0-1 1.5V21a2 2 0 1 1-4 0v-.1a1.7 1.7 0 0 0-1.1-1.5 1.7 1.7 0 0 0-1.8.3l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1a1.7 1.7 0 0 0 .3-1.8 1.7 1.7 0 0 0-1.5-1H3a2 2 0 1 1 0-4h.1a1.7 1.7 0 0 0 1.5-1.1 1.7 1.7 0 0 0-.3-1.8l-.1-.1a2 2 0 1 1 2.8-2.8l.1.1a1.7 1.7 0 0 0 1.8.3H9a1.7 1.7 0 0 0 1-1.5V3a2 2 0 1 1 4 0v.1a1.7 1.7 0 0 0 1 1.5 1.7 1.7 0 0 0 1.8-.3l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1a1.7 1.7 0 0 0-.3 1.8V9a1.7 1.7 0 0 0 1.5 1H21a2 2 0 1 1 0 4h-.1a1.7 1.7 0 0 0-1.5 1z"/>',
		'grip'      => '<circle cx="9" cy="6" r="1.3" fill="currentColor" stroke="none"/><circle cx="15" cy="6" r="1.3" fill="currentColor" stroke="none"/><circle cx="9" cy="12" r="1.3" fill="currentColor" stroke="none"/><circle cx="15" cy="12" r="1.3" fill="currentColor" stroke="none"/><circle cx="9" cy="18" r="1.3" fill="currentColor" stroke="none"/><circle cx="15" cy="18" r="1.3" fill="currentColor" stroke="none"/>',
		'chevron'   => '<path d="M6 9l6 6 6-6"/>',
		'eye'       => '<path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/>',
		'trash'     => '<path d="M4 7h16M10 11v6M14 11v6M5.5 7l1 13h11l1-13M9 7V4h6v3"/>',
		'up'        => '<path d="M12 19V5M6 11l6-6 6 6"/>',
		'down'      => '<path d="M12 5v14M6 13l6 6 6-6"/>',
		'plus'      => '<path d="M12 5v14M5 12h14"/>',
		'heading'   => '<path d="M6 4v16M18 4v16M6 12h12"/>',
		'help'      => '<path d="M7.9 20.2A9 9 0 1 0 3.8 16L2.5 21.5z"/><path d="M9.6 9.5a2.5 2.5 0 0 1 4.8.9c0 1.7-2.4 2.1-2.4 3.6M12 17h.01"/>',
		'upload'    => '<path d="M12 16V4M7 9l5-5 5 5M4 16v3a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-3"/>',
	);
}

function homl_icon( $name, $size = 22 ) {
	$p = homl_icon_paths();
	if ( ! isset( $p[ $name ] ) ) {
		return '';
	}
	return '<svg class="homl-ico" width="' . (int) $size . '" height="' . (int) $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $p[ $name ] . '</svg>';
}
