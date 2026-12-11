<?php
/**
 * The public page (/links/).
 */

defined( 'ABSPATH' ) || exit;

function homl_view_page() {
	$d   = homl_get();
	$seo = homl_seo( $d );

	// A lean, standalone page: it does not load the theme's head and footer (builder styles, site popups,
	// icon fonts, form scripts), which made it slow. It prints its own head, its own CSS inline, and the
	// site's tracking (Google Tag Manager, HubSpot) with the same "after first interaction or 3.5 s" loader.
	$css = (string) @file_get_contents( dirname( HOML_FILE ) . '/assets/links.css' );
	$css = preg_replace( '#@import[^;]+;#', '', $css );
	$css = preg_replace( '#/\*.*?\*/#s', '', $css );
	$css = preg_replace( '#\s+#', ' ', $css );
	$track = homl_tracking( $d );
	?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title><?php echo esc_html( $seo['title'] ); ?></title>
<meta name="robots" content="noindex, nofollow">
<meta name="description" content="<?php echo esc_attr( $seo['description'] ); ?>">
<meta property="og:type" content="website">
<meta property="og:site_name" content="House of Om">
<meta property="og:url" content="<?php echo esc_url( homl_url( 'page' ) ); ?>">
<meta property="og:title" content="<?php echo esc_attr( $seo['title'] ); ?>">
<meta property="og:description" content="<?php echo esc_attr( $seo['description'] ); ?>">
<meta property="og:image" content="<?php echo esc_url( $seo['image'] ); ?>">
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="<?php echo esc_attr( $seo['title'] ); ?>">
<meta name="twitter:description" content="<?php echo esc_attr( $seo['description'] ); ?>">
<meta name="twitter:image" content="<?php echo esc_url( $seo['image'] ); ?>">
<link rel="icon" href="<?php echo esc_url( get_site_icon_url( 64 ) ? get_site_icon_url( 64 ) : homl_default_logo() ); ?>">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="preload" href="https://houseofom.com/wp-content/uploads/2026/02/Bagnard.ttf" as="font" type="font/ttf" crossorigin>
<?php $homl_fonts = 'https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700' . ( 'bangkok' === homl_theme( $d ) ? '&family=DM+Sans:wght@400;500;600;700' : '' ) . '&display=swap'; ?>
<link rel="stylesheet" href="<?php echo esc_url( $homl_fonts ); ?>" media="print" onload="this.media='all'">
<noscript><link rel="stylesheet" href="<?php echo esc_url( $homl_fonts ); ?>"></noscript>
<style id="hom-links-css"><?php echo $css; // our own stylesheet file. ?></style>
<?php echo 'custom' === homl_theme( $d ) ? homl_custom_style( $d ) : ''; // sanitized colours. ?>
<?php echo $track['head']; // built from sanitized IDs. ?>
</head>
<body class="homl-body homl-t-<?php echo esc_attr( homl_theme( $d ) ); ?>">
<?php echo $track['body']; // built from sanitized IDs. ?>
<?php echo homl_page_html( $d ); // escaped inside. ?>
</body>
</html>
	<?php
}

/** Tracking tags for the page: Google Tag Manager and HubSpot, started on first interaction or after 3.5 s. */
function homl_tracking( $d ) {
	$gtm = isset( $d['tracking']['gtm'] ) ? preg_replace( '/[^A-Z0-9-]/', '', strtoupper( $d['tracking']['gtm'] ) ) : '';
	$hs  = isset( $d['tracking']['hubspot'] ) ? preg_replace( '/[^0-9]/', '', $d['tracking']['hubspot'] ) : '';
	if ( ! $gtm && ! $hs ) {
		return array( 'head' => '', 'body' => '' );
	}
	$head = '<script data-no-optimize="1" data-no-defer="1">(function(w,d){var G=' . wp_json_encode( $gtm ) . ',H=' . wp_json_encode( $hs ) . ',done=false,E=["pointerdown","mousemove","keydown","touchstart","scroll","wheel"];w.dataLayer=w.dataLayer||[];'
		. 'function add(s,id){var j=d.createElement("script");j.async=true;j.src=s;if(id)j.id=id;d.head.appendChild(j);}'
		. 'function go(){if(done)return;done=true;E.forEach(function(e){w.removeEventListener(e,go,{passive:true});});'
		. 'if(G){w.dataLayer.push({"gtm.start":new Date().getTime(),event:"gtm.js"});add("https://www.googletagmanager.com/gtm.js?id="+G);}'
		. 'if(H){add("https://js-na2.hs-scripts.com/"+H+".js","hs-script-loader");}}'
		. 'E.forEach(function(e){w.addEventListener(e,go,{passive:true});});function later(){setTimeout(go,3500);}if(d.readyState==="complete")later();else w.addEventListener("load",later);})(window,document);</script>';
	$body = $gtm ? '<noscript><iframe src="https://www.googletagmanager.com/ns.html?id=' . esc_attr( $gtm ) . '" height="0" width="0" style="display:none;visibility:hidden"></iframe></noscript>' : '';
	return array( 'head' => $head, 'body' => $body );
}

function homl_button( $it, $pos, $class = '' ) {
	$href = homl_href( $it['url'] );
	if ( ! empty( $it['image'] ) ) {
		$lead = '<img class="homl-thumb" src="' . esc_url( homl_sized( $it['image'], 'thumbnail' ) ) . '" alt="" width="56" height="56" loading="lazy" decoding="async">';
	} elseif ( ! empty( $it['icon'] ) ) {
		$lead = homl_icon( $it['icon'] );
	} else {
		$lead = homl_default_thumb(); // no image and no icon: the House of Om mark.
	}
	$note = isset( $it['note'] ) && '' !== $it['note'] ? $it['note'] : '';
	// The ⋮ button sits on top of the right-hand spacer and opens the "Share link" popup for this link.
	$more = sprintf(
		'<button type="button" class="homl-more" data-share-url="%1$s" data-share-title="%2$s" data-share-img="%3$s" data-share-note="%4$s" aria-label="%5$s">%6$s</button>',
		esc_url( $href ),
		esc_attr( $it['label'] ),
		esc_url( ! empty( $it['image'] ) ? homl_sized( $it['image'], 'medium' ) : '' ),
		esc_attr( $note ),
		esc_attr( 'Share link: ' . $it['label'] ),
		homl_icon( 'dots', 20 )
	);
	$wrap = $class ? ' ' . str_replace( array( 'homl-btn--', 'homl-help' ), array( 'homl-item--', 'homl-item--help' ), $class ) : '';
	return sprintf(
		'<div class="homl-item%9$s"><a class="homl-btn has-lead%1$s" href="%2$s"%3$s data-homl-pos="%4$s"><span class="homl-lead">%5$s</span><span class="homl-label"><span class="homl-label-text">%6$s</span>%7$s</span><span class="homl-lead" aria-hidden="true"></span></a>%8$s</div>',
		$class ? ' ' . esc_attr( $class ) : '',
		esc_url( $href ),
		' target="_blank" rel="noopener"', // every link opens in a new tab.
		esc_attr( $pos ),
		$lead, // built from escaped parts above.
		esc_html( $it['label'] ),
		$note ? '<small class="homl-note">' . esc_html( $note ) . '</small>' : '',
		$more,
		esc_attr( $wrap )
	);
}

/** Default button image: the House of Om logo on the theme's logo colour. */
function homl_default_thumb() {
	return '<span class="homl-thumb homl-thumb--default"><img src="' . esc_url( homl_default_logo() ) . '" alt="" width="96" height="40"></span>';
}

function homl_section_html( $key, $d ) {
	$out = '';
	if ( in_array( $key, homl_list_sections(), true ) ) {
		$sec  = $d[ $key ];
		$html = '';
		$n    = 0;
		foreach ( $sec['items'] as $it ) {
			if ( empty( $it['on'] ) || '' === trim( (string) $it['label'] ) ) {
				continue;
			}
			if ( 'heading' === $it['type'] ) {
				$html .= '<h2 class="homl-heading">' . esc_html( $it['label'] ) . '</h2>';
			} elseif ( '' !== trim( (string) $it['url'] ) ) {
				$n++;
				$html .= homl_button( $it, $key . '-' . $n, 'promotions' === $key ? 'homl-btn--promo' : ( 'tickets' === $key ? 'homl-btn--ticket' : '' ) );
			}
		}
		if ( $n ) {
			$out = '<section class="homl-sec homl-sec--' . esc_attr( $key ) . '">' . ( $sec['title'] ? '<h2 class="homl-heading">' . esc_html( $sec['title'] ) . '</h2>' : '' ) . $html . '</section>';
		}
	} elseif ( 'help' === $key ) {
		if ( $d['help']['url'] && $d['help']['label'] ) {
			$out = '<section class="homl-sec homl-sec--help">' . homl_button(
				array( 'url' => $d['help']['url'], 'label' => $d['help']['label'], 'icon' => 'chat' ),
				'help',
				'homl-help'
			) . '</section>';
		}
	} elseif ( 'social' === $key ) {
		$nets = homl_networks();
		$html = '';
		foreach ( $d['social'] as $s ) {
			if ( empty( $s['url'] ) || ! isset( $nets[ $s['network'] ] ) ) {
				continue;
			}
			$href  = homl_href( $s['url'] );
			$html .= '<a class="homl-soc" href="' . esc_url( $href ) . '"' . ' target="_blank" rel="noopener"' . ' aria-label="' . esc_attr( $nets[ $s['network'] ] ) . '" data-homl-pos="social-' . esc_attr( $s['network'] ) . '">' . homl_icon( $s['network'] ) . '</a>';
		}
		if ( $html ) {
			$out = '<section class="homl-sec homl-social">' . $html . '</section>';
		}
	} elseif ( 'photo' === $key ) {
		$src = $d['photo']['url'] ? $d['photo']['url'] : homl_default_photo();
		$out = '<figure class="homl-sec homl-photo"><img src="' . esc_url( homl_sized( $src, 'medium_large' ) ) . '" alt="' . esc_attr( $d['photo']['alt'] ) . '" width="768" height="576" loading="lazy" decoding="async"></figure>';
	}
	return $out;
}

function homl_page_html( $d ) {
	$p    = $d['profile'];
	$logo = $p['logo'] ? $p['logo'] : homl_default_logo();
	ob_start();
	?>
<main class="homl">
	<div class="homl-card">
		<button type="button" class="homl-share" data-homl-share data-share-title="<?php echo esc_attr( $p['title'] ); ?>" data-share-img="<?php echo esc_url( $p['logo'] ); ?>" data-share-note="<?php echo esc_attr( trim( $p['subtitle'] . ' · ' . $p['location'], ' ·' ) ); ?>" aria-label="Share this page"><?php echo homl_icon( 'share', 20 ); ?></button>

		<header class="homl-head">
			<div class="homl-logo<?php echo $p['logo'] ? ' is-photo' : ''; ?>">
				<img src="<?php echo esc_url( $p['logo'] ? homl_sized( $logo, 'medium' ) : $logo ); ?>" alt="<?php echo esc_attr( $p['title'] ); ?>" width="124" height="124" fetchpriority="high">
			</div>
			<?php if ( $p['title'] ) : ?><h1 class="homl-title"><?php echo esc_html( $p['title'] ); ?></h1><?php endif; ?>
			<?php if ( $p['subtitle'] ) : ?><p class="homl-sub"><?php echo esc_html( $p['subtitle'] ); ?></p><?php endif; ?>
			<?php if ( $p['location'] ) : ?><p class="homl-loc"><?php echo esc_html( $p['location'] ); ?></p><?php endif; ?>
		</header>

		<div class="homl-body-secs">
			<?php
			foreach ( $d['layout'] as $row ) {
				if ( ! empty( $row['on'] ) ) {
					echo homl_section_html( $row['key'], $d ); // escaped inside.
				}
			}
			?>
		</div>

		<p class="homl-foot">© <?php echo esc_html( gmdate( 'Y' ) ); ?> House of Om</p>
	</div>
	<div class="homl-sheet" data-sheet hidden>
		<div class="homl-sheet-backdrop" data-sheet-close></div>
		<div class="homl-sheet-panel" role="dialog" aria-modal="true" aria-labelledby="homl-sheet-title">
			<div class="homl-sheet-head">
				<p class="homl-sheet-title" id="homl-sheet-title" data-sheet-heading>Share link</p>
				<button type="button" class="homl-sheet-x" data-sheet-close aria-label="Close"><?php echo homl_icon( 'x', 20 ); ?></button>
			</div>
			<div class="homl-share-card">
				<div class="homl-share-img" data-sheet-img></div>
				<p class="homl-share-name" data-sheet-name></p>
				<p class="homl-share-host" data-sheet-host></p>
				<p class="homl-share-note" data-sheet-note></p>
			</div>
			<div class="homl-copy-row">
				<input type="text" readonly data-sheet-url aria-label="Link to share">
				<button type="button" class="homl-copy-btn" data-sheet-copy><?php echo homl_icon( 'link', 18 ); ?><span>Copy link</span></button>
			</div>
		</div>
	</div>
	<template data-default-thumb><?php echo homl_default_thumb(); ?></template>
</main>
<script data-no-optimize="1" data-no-defer="1">
(function () {
	window.dataLayer = window.dataLayer || [];
	document.addEventListener('click', function (e) {
		var a = e.target.closest && e.target.closest('a[data-homl-pos]');
		if (!a) return;
		var label = a.getAttribute('aria-label') || (a.querySelector('.homl-label-text') || a).textContent.trim();
		window.dataLayer.push({ event: 'link_in_bio_click', link_text: label, link_url: a.href, link_position: a.getAttribute('data-homl-pos') });
	});

	/* Share popup: the page (top-right button) or one link (its ⋮ button). Shows a preview card, the link and Copy. */
	var sheet = document.querySelector('[data-sheet]');
	if (!sheet) return;
	var q = function (s) { return sheet.querySelector(s); };
	var urlInput = q('[data-sheet-url]'), copyBtn = q('[data-sheet-copy]'), copyText = copyBtn.querySelector('span');
	var lastFocus = null, current = null;
	function shortHost(u) {
		try { var x = new URL(u); var s = x.host.replace(/^www\./, '') + (x.pathname === '/' ? '' : x.pathname.replace(/\/$/, '')); return s.length > 42 ? s.slice(0, 40) + '…' : s; } catch (e) { return u; }
	}
	function open(d, trigger) {
		current = d;
		q('[data-sheet-heading]').textContent = d.page ? 'Share this page' : 'Share link';
		var img = q('[data-sheet-img]');
		img.className = 'homl-share-img' + (d.page ? ' is-round' : '');
		if (d.img) { img.innerHTML = ''; var i = new Image(); i.alt = ''; i.src = d.img; img.appendChild(i); }
		else img.innerHTML = document.querySelector('template[data-default-thumb]').innerHTML;
		q('[data-sheet-name]').textContent = d.title;
		q('[data-sheet-host]').textContent = shortHost(d.url);
		var note = q('[data-sheet-note]'); note.textContent = d.note || ''; note.hidden = !d.note;
		urlInput.value = d.url;
		copyText.textContent = 'Copy link';
		copyBtn.classList.remove('is-done');
		lastFocus = trigger;
		sheet.hidden = false;
		document.documentElement.classList.add('homl-locked');
		requestAnimationFrame(function () { sheet.classList.add('is-open'); });
		q('.homl-sheet-x').focus();
	}
	function close() {
		sheet.classList.remove('is-open');
		document.documentElement.classList.remove('homl-locked');
		setTimeout(function () { sheet.hidden = true; }, 200);
		if (lastFocus) lastFocus.focus();
	}
	document.addEventListener('click', function (e) {
		var more = e.target.closest('.homl-more');
		if (more) {
			e.preventDefault();
			open({ url: more.getAttribute('data-share-url'), title: more.getAttribute('data-share-title'), img: more.getAttribute('data-share-img'), note: more.getAttribute('data-share-note') }, more);
			return;
		}
		var pageBtn = e.target.closest('[data-homl-share]');
		if (pageBtn) {
			open({ page: true, url: location.origin + location.pathname, title: pageBtn.getAttribute('data-share-title'), img: pageBtn.getAttribute('data-share-img'), note: pageBtn.getAttribute('data-share-note') }, pageBtn);
			return;
		}
		if (e.target.closest('[data-sheet-close]')) close();
	});
	document.addEventListener('keydown', function (e) {
		if (sheet.hidden) return;
		if (e.key === 'Escape') { close(); return; }
		if (e.key === 'Tab') { // keep focus inside the popup
			var f = Array.prototype.slice.call(sheet.querySelectorAll('button, input')), first = f[0], last = f[f.length - 1];
			if (e.shiftKey && document.activeElement === first) { e.preventDefault(); last.focus(); }
			else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus(); }
		}
	});
	urlInput.addEventListener('focus', function () { urlInput.select(); });
	copyBtn.addEventListener('click', function () {
		var done = function () {
			copyText.textContent = 'Copied';
			copyBtn.classList.add('is-done');
			window.dataLayer.push({ event: 'link_in_bio_share', link_text: current && current.title, link_url: urlInput.value, share_type: current && current.page ? 'page' : 'link' });
			setTimeout(function () { copyText.textContent = 'Copy link'; copyBtn.classList.remove('is-done'); }, 2000);
		};
		var fallback = function () { urlInput.focus(); urlInput.select(); try { document.execCommand('copy'); } catch (err) {} done(); };
		if (navigator.clipboard && window.isSecureContext) navigator.clipboard.writeText(urlInput.value).then(done, fallback); else fallback();
	});
})();
</script>
	<?php
	return ob_get_clean();
}
