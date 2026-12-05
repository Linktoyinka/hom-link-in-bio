/* Link in Bio dashboard: tabs, reordering (drag or arrows), live preview, image uploads. */
(function () {
	'use strict';
	var dash = document.querySelector('[data-dash]');
	if (!dash) return;
	var form = document.getElementById('homl-form');
	var MAX = parseInt(dash.getAttribute('data-max'), 10) || 40;
	var icons = {};
	try { icons = JSON.parse(document.getElementById('homl-icons').textContent); } catch (e) {}
	var dirty = false;
	var saveState = dash.querySelector('[data-save-state]');

	function $all(sel, root) { return Array.prototype.slice.call((root || document).querySelectorAll(sel)); }

	/* ---------- Tabs ---------- */
	var tabs = $all('[data-tab]');
	var tabField = form.querySelector('[data-tab-field]');
	function showTab(id, focus) {
		if (!dash.querySelector('[data-panel="' + id + '"]')) id = 'profile';
		tabs.forEach(function (t) {
			var on = t.getAttribute('data-tab') === id;
			t.setAttribute('aria-selected', on ? 'true' : 'false');
			t.classList.toggle('nav-tab-active', on); // wp-admin tabs
			t.tabIndex = on ? 0 : -1;
			if (on) {
				if (focus) t.focus();
				if (t.scrollIntoView && window.matchMedia('(max-width: 900px)').matches) t.scrollIntoView({ block: 'nearest', inline: 'center' });
			}
		});
		$all('[data-panel]').forEach(function (p) { p.hidden = p.getAttribute('data-panel') !== id; });
		tabField.value = id;
		if (history.replaceState) history.replaceState(null, '', '#' + id);
		try { localStorage.setItem('homl_tab', id); } catch (e) {}
	}
	tabs.forEach(function (t, i) {
		t.addEventListener('click', function (e) { e.preventDefault(); showTab(t.getAttribute('data-tab')); });
		t.addEventListener('keydown', function (e) {
			var k = e.key, n = null;
			if (k === 'ArrowDown' || k === 'ArrowRight') n = tabs[(i + 1) % tabs.length];
			if (k === 'ArrowUp' || k === 'ArrowLeft') n = tabs[(i - 1 + tabs.length) % tabs.length];
			if (k === 'Home') n = tabs[0];
			if (k === 'End') n = tabs[tabs.length - 1];
			if (n) { e.preventDefault(); showTab(n.getAttribute('data-tab'), true); }
		});
	});
	var start = location.hash.replace('#', '');
	if (!start) { try { start = localStorage.getItem('homl_tab') || ''; } catch (e) {} }
	showTab(start || 'profile');
	window.addEventListener('hashchange', function () { showTab(location.hash.replace('#', '')); });

	/* ---------- Lists: renumber, counts, empty state ---------- */
	function esc(s) { return s.replace(/[.*+?^${}()|[\]\\]/g, '\\$&'); }
	function renumber(list) {
		var prefix = list.getAttribute('data-list');
		var re = new RegExp('^' + esc(prefix) + '\\[[^\\]]*\\]');
		$all(':scope > [data-row]', list).forEach(function (row, i) {
			$all('[name]', row).forEach(function (el) {
				el.name = el.name.replace('__p__', prefix + '[' + i + ']').replace(re, prefix + '[' + i + ']');
			});
		});
	}
	function refresh(list) {
		var rows = $all(':scope > [data-row]', list);
		var empty = list.parentNode.querySelector('[data-empty]');
		if (empty) empty.hidden = rows.length > 0;
		var panel = list.closest('[data-panel]');
		var badge = panel && dash.querySelector('[data-count="' + panel.getAttribute('data-panel') + '"]');
		if (badge) badge.textContent = rows.filter(function (r) { return !r.classList.contains('homl-row--heading'); }).length;
		rows.forEach(function (r, i) {
			var up = r.querySelector('[data-move="-1"]'), down = r.querySelector('[data-move="1"]');
			if (up) up.disabled = i === 0;
			if (down) down.disabled = i === rows.length - 1;
		});
	}
	function changed(list) {
		if (list) { renumber(list); refresh(list); }
		dirty = true;
		saveState.textContent = 'Unsaved changes';
		saveState.classList.add('is-dirty');
		schedulePreview();
	}
	$all('[data-list]').forEach(refresh);

	/* ---------- Drag to reorder (mouse and touch, via the ⠿ handle) ---------- */
	document.addEventListener('pointerdown', function (e) {
		var h = e.target.closest('[data-handle]');
		if (!h) return;
		var row = h.closest('[data-row]'), list = row && row.parentNode;
		if (!list || !list.hasAttribute('data-list')) return;
		e.preventDefault();
		row.classList.add('is-dragging');
		list.classList.add('is-sorting');
		try { h.setPointerCapture(e.pointerId); } catch (err) {}
		var moved = false;
		function move(ev) {
			var others = $all(':scope > [data-row]', list).filter(function (r) { return r !== row; });
			var before = null;
			for (var i = 0; i < others.length; i++) {
				var b = others[i].getBoundingClientRect();
				if (ev.clientY < b.top + b.height / 2) { before = others[i]; break; }
			}
			if (before !== row.nextElementSibling && before !== row) { list.insertBefore(row, before); moved = true; }
			// Scroll the page when dragging near the edges.
			if (ev.clientY < 70) window.scrollBy(0, -12);
			else if (ev.clientY > window.innerHeight - 90) window.scrollBy(0, 12);
		}
		function end() {
			row.classList.remove('is-dragging');
			list.classList.remove('is-sorting');
			h.removeEventListener('pointermove', move);
			h.removeEventListener('pointerup', end);
			h.removeEventListener('pointercancel', end);
			if (moved) changed(list);
		}
		h.addEventListener('pointermove', move);
		h.addEventListener('pointerup', end);
		h.addEventListener('pointercancel', end);
	});

	/* ---------- Clicks: add, move, remove, expand, go to tab, preview ---------- */
	document.addEventListener('click', function (e) {
		var t = e.target.closest('button, [data-goto]');
		if (!t || !dash.contains(t)) return;
		var row = t.closest('[data-row]'), list = row && row.parentNode;

		if (t.hasAttribute('data-add')) {
			var into = dash.querySelector('[data-list="' + t.getAttribute('data-into') + '"]');
			if ($all(':scope > [data-row]', into).length >= MAX) { alert('That is the maximum (' + MAX + ').'); return; }
			var tpl = dash.querySelector('[data-tpl="' + t.getAttribute('data-add') + '"]');
			into.insertAdjacentHTML('beforeend', tpl.innerHTML);
			var added = into.lastElementChild;
			changed(into);
			if (added.querySelector('.homl-row-body')) toggle(added, true);
			var first = added.querySelector('input[type=text]');
			if (first) first.focus();
			added.classList.add('is-new');
			return;
		}
		if (row && t.hasAttribute('data-move')) {
			var up = t.getAttribute('data-move') === '-1';
			var sib = up ? row.previousElementSibling : row.nextElementSibling;
			if (sib) {
				up ? list.insertBefore(row, sib) : list.insertBefore(sib, row);
				changed(list);
				t.disabled ? row.querySelector('[data-move="' + (up ? '1' : '-1') + '"]').focus() : t.focus();
				row.classList.remove('is-flash'); void row.offsetWidth; row.classList.add('is-flash');
			}
			return;
		}
		if (row && t.hasAttribute('data-remove')) {
			var name = (row.querySelector('[data-bind="label"], .homl-inline') || {}).value || 'this row';
			if (confirm('Remove "' + name + '"?')) { row.remove(); changed(list); }
			return;
		}
		if (row && t.hasAttribute('data-toggle')) { toggle(row); return; }
		if (t.hasAttribute('data-goto')) { showTab(t.getAttribute('data-goto'), true); return; }
		if (t.hasAttribute('data-open-preview')) { document.body.classList.add('homl-show-preview'); renderPreview(); return; }
		if (t.hasAttribute('data-close-preview')) { document.body.classList.remove('homl-show-preview'); return; }
		if (t.hasAttribute('data-img-reset')) { setImage(t.closest('[data-img]'), ''); return; }
		if (t.hasAttribute('data-copy')) {
			var text = t.getAttribute('data-copy'), label = t.textContent;
			var done = function () { t.textContent = 'Copied'; setTimeout(function () { t.textContent = label; }, 1600); };
			if (navigator.clipboard) navigator.clipboard.writeText(text).then(done, done);
			else done();
			return;
		}
	});

	function toggle(row, open) {
		var isOpen = open === undefined ? !row.classList.contains('is-open') : open;
		row.classList.toggle('is-open', isOpen);
		$all('[data-toggle]', row).forEach(function (b) { b.setAttribute('aria-expanded', isOpen ? 'true' : 'false'); });
	}

	/* ---------- Typing: summaries, icons, dirty state ---------- */
	form.addEventListener('input', function (e) { onField(e.target); changed(); });
	form.addEventListener('change', function (e) {
		onField(e.target);
		if (e.target.matches('[name^="layout"]')) syncLayoutTabs();
		changed();
	});
	// Theme: recolour the dashboard accents at once (the preview re-renders on its own).
	form.addEventListener("change", function (e) {
		if (!e.target.hasAttribute("data-theme")) return;
		var scope = document.querySelector("[data-homl-theme-scope]") || document.body; // in wp-admin only the editor area is recoloured.
		scope.className = scope.className.replace(/\bhoml-t-[a-z]+\b/g, "").trim() + " homl-t-" + e.target.value;
	});
	function onField(el) {
		var row = el.closest('[data-row]');
		if (!row) return;
		var bind = el.getAttribute('data-bind');
		if (bind === 'label') row.querySelector('[data-sum-label]').textContent = el.value || 'New button';
		if (bind === 'url') row.querySelector('[data-sum-url]').textContent = el.value || 'No link yet';
		if (bind === 'icon') updateRowIcon(row);
		if (el.hasAttribute('data-net')) row.querySelector('[data-net-ico]').innerHTML = icons[el.value] || '';
	}
	function updateRowIcon(row) {
		var box = row.querySelector('[data-sum-ico]');
		if (!box) return;
		var img = row.querySelector('[data-img-value]'), sel = row.querySelector('[data-bind="icon"]');
		if (img && img.value) box.innerHTML = '<img src="' + img.value.replace(/"/g, '&quot;') + '" alt="">';
		else if (sel && sel.value) box.innerHTML = icons[sel.value] || '';
		else box.innerHTML = dash.getAttribute('data-default-thumb') || '';
	}
	function syncLayoutTabs() {
		$all('[data-list="layout"] > [data-row]').forEach(function (row) {
			var key = row.querySelector('[name$="[key]"]').value;
			var on = row.querySelector('[type=checkbox]').checked;
			var tab = dash.querySelector('[data-tab="' + key + '"]');
			if (!tab) return;
			tab.classList.toggle('is-off', !on);
			var tag = tab.querySelector('.homl-off-tag');
			if (!on && !tag) tab.insertAdjacentHTML('beforeend', '<em class="homl-off-tag">hidden</em>');
			if (on && tag) tag.remove();
		});
	}

	/* ---------- Images ---------- */
	function setImage(box, url, auto) {
		var autoField = box.closest('[data-row]') && box.closest('[data-row]').querySelector('[data-auto]');
		if (autoField) autoField.value = auto ? '1' : '0';
		var input = box.querySelector('[data-img-value]');
		var prev = box.querySelector('.homl-img-prev'), img = prev.querySelector('img'), none = prev.querySelector('.homl-img-none');
		var show = url || box.getAttribute('data-default');
		input.value = url;
		img.hidden = !show; none.hidden = !!show;
		if (show) img.src = show;
		prev.classList.toggle('is-default', !url);
		var row = box.closest('[data-row]');
		if (row) updateRowIcon(row);
		changed();
	}
	/* Link preview: when a link is pasted, take its image (and text, if empty) from the page. */
	function fetchOg(row, force) {
		var urlEl = row.querySelector('[data-bind="url"]'), box = row.querySelector('[data-img]');
		if (!urlEl || !box) return;
		var url = urlEl.value.trim(), imgVal = box.querySelector('[data-img-value]').value;
		var auto = row.querySelector('[data-auto]').value === '1';
		var status = box.querySelector('[data-img-status]');
		if (!url || (!force && imgVal && !auto)) return; // keep an image the person chose.
		var fd = new FormData();
		fd.append('homl_nonce', form.querySelector('[name=homl_nonce]').value);
		fd.append('homl_action', 'og');
		fd.append('url', url);
		status.textContent = 'Looking for the image on that link…';
		box.classList.add('is-busy');
		fetch(form.action, { method: 'POST', body: fd, credentials: 'same-origin' })
			.then(function (r) { return r.json(); })
			.then(function (res) {
				if (!res || !res.success) { status.textContent = (res && res.data && res.data.message) || 'Could not read that link.'; return; }
				var label = row.querySelector('[data-bind="label"]');
				if (label && !label.value.trim() && res.data.title) { label.value = res.data.title; onField(label); }
				if (res.data.image) { setImage(box, res.data.image, true); status.textContent = 'Taken from the link. Upload your own to replace it.'; }
				else { if (auto) setImage(box, '', false); status.textContent = 'That link has no preview image, so the icon or the House of Om logo shows.'; }
				changed();
			})
			.catch(function () { status.textContent = 'Could not read that link.'; })
			.then(function () { box.classList.remove('is-busy'); });
	}
	form.addEventListener('change', function (e) {
		if (e.target.matches('[data-bind="url"]')) fetchOg(e.target.closest('[data-row]'), false);
	});
	document.addEventListener('click', function (e) {
		var b = e.target.closest('[data-og]');
		if (b) fetchOg(b.closest('[data-row]'), true);
	});
	form.addEventListener('change', function (e) {
		if (!e.target.matches('[data-upload]')) return;
		var file = e.target.files && e.target.files[0], box = e.target.closest('[data-img]');
		var status = box.querySelector('[data-img-status]');
		e.target.value = '';
		if (!file) return;
		if (!/^image\/(jpeg|png|webp)$/.test(file.type)) { status.textContent = 'Please choose a JPG, PNG or WebP image.'; return; }
		if (file.size > 8 * 1024 * 1024) { status.textContent = 'That image is larger than 8 MB.'; return; }
		var fd = new FormData();
		fd.append('homl_nonce', form.querySelector('[name=homl_nonce]').value);
		fd.append('homl_action', 'upload');
		fd.append('size', box.getAttribute('data-size') || 'large');
		fd.append('file', file);
		status.textContent = 'Uploading…';
		box.classList.add('is-busy');
		fetch(form.action, { method: 'POST', body: fd, credentials: 'same-origin' })
			.then(function (r) { return r.json(); })
			.then(function (res) {
				if (res && res.success) { setImage(box, res.data.url); status.textContent = 'Uploaded. Press Save to publish it.'; }
				else status.textContent = (res && res.data && res.data.message) || 'Upload failed.';
			})
			.catch(function () { status.textContent = 'Upload failed. Check the connection and try again.'; })
			.then(function () { box.classList.remove('is-busy'); });
	});

	/* ---------- Page title & description: character counts and the share preview ---------- */
	var seo = dash.querySelector('[data-seo]');
	function updateSeo() {
		if (!seo) return;
		var t = seo.querySelector('[data-seo-title]'), dsc = seo.querySelector('[data-seo-desc]');
		var box = seo.querySelector('[data-img]'), img = box.querySelector('[data-img-value]').value || box.getAttribute('data-default');
		seo.querySelector('[data-seo-ptitle]').textContent = t.value || t.placeholder;
		seo.querySelector('[data-seo-pdesc]').textContent = dsc.value || '';
		seo.querySelector('[data-seo-img]').src = img;
		[t, dsc].forEach(function (el) {
			var c = seo.querySelector('[data-chars-for="' + el.id + '"]');
			if (c) c.textContent = el.value.length + ' / ' + el.maxLength;
		});
	}
	form.addEventListener('input', updateSeo);
	form.addEventListener('change', updateSeo);
	updateSeo();

	/* ---------- Live preview (renders the unsaved form on the server) ---------- */
	var frame = dash.querySelector('[data-frame]'), pState = dash.querySelector('[data-preview-state]');
	var timer = null, seq = 0, keepScroll = 0;
	function previewVisible() {
		var aside = dash.querySelector('[data-preview]');
		// offsetParent is null for the fixed overlay on phones, so check the layout box instead.
		return !!aside && aside.getClientRects().length > 0 && getComputedStyle(aside).display !== 'none';
	}
	function schedulePreview() { clearTimeout(timer); timer = setTimeout(renderPreview, 450); }
	function renderPreview() {
		if (!previewVisible()) return;
		$all('[data-list]').forEach(renumber);
		var fd = new FormData(form);
		fd.set('homl_action', 'preview');
		var my = ++seq;
		pState.textContent = 'Updating…';
		try { keepScroll = frame.contentWindow.scrollY || 0; } catch (e) { keepScroll = 0; }
		fetch(form.action, { method: 'POST', body: fd, credentials: 'same-origin' })
			.then(function (r) { if (!r.ok) throw new Error(r.status); return r.text(); })
			.then(function (html) {
				if (my !== seq) return;
				frame.onload = function () { try { frame.contentWindow.scrollTo(0, keepScroll); } catch (e) {} };
				frame.srcdoc = html;
				pState.textContent = dirty ? 'Not saved yet' : 'Same as the live page';
			})
			.catch(function () { if (my === seq) pState.textContent = 'Preview unavailable (reload the page)'; });
	}
	window.addEventListener('resize', function () { clearTimeout(timer); timer = setTimeout(renderPreview, 300); });
	renderPreview();

	/* ---------- Save ---------- */
	form.addEventListener('submit', function () {
		$all('[data-list]').forEach(renumber);
		dirty = false;
		form.querySelector('.homl-primary').textContent = 'Saving…';
	});
	window.addEventListener('beforeunload', function (e) { if (dirty) { e.preventDefault(); e.returnValue = ''; } });
	document.addEventListener('keydown', function (e) {
		if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 's') { e.preventDefault(); form.requestSubmit ? form.requestSubmit() : form.submit(); }
	});
	var flash = dash.querySelector('.homl-flash');
	if (flash) setTimeout(function () { flash.classList.add('is-gone'); }, 3500);
})();
