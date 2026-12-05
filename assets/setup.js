/* House of Om · Link in bio: setup screen steps, live page-address check, "Your colours" pickers.
   Loaded on the setup screen and on the dashboard (Settings › Page address, Theme tab). */
(function () {
	'use strict';
	var form = document.getElementById('homl-setup-form') || document.getElementById('homl-form');
	if (!form) return;
	var nonce = form.querySelector('[name=homl_nonce]').value;
	function post(action, data) {
		var fd = new FormData();
		fd.append('homl_nonce', nonce);
		fd.append('homl_action', action);
		Object.keys(data).forEach(function (k) { fd.append(k, data[k]); });
		return fetch(form.action, { method: 'POST', body: fd, credentials: 'same-origin' }).then(function (r) { return r.json(); });
	}
	function slugify(v) {
		return v.toLowerCase().normalize('NFKD').replace(/[̀-ͯ]/g, '').replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '').slice(0, 40);
	}

	// Setup steps (declared first: the address check updates the buttons).
	var steps = Array.prototype.slice.call(form.querySelectorAll('[data-step]'));
	var stepNow = 1;
	var btnNext = form.querySelector('[data-next]'), btnBack = form.querySelector('[data-back]'), btnSkip = form.querySelector('[data-skip]'), btnFinish = form.querySelector('[data-finish]');

	/* ---------- Page address: live check with suggestions ---------- */
	var slugInput = form.querySelector('[data-slug]');
	var slugOk = false, slugTimer = null, slugSeq = 0;
	var statusEl = form.querySelector('[data-slug-status]'), suggest = form.querySelector('[data-suggest]');
	var host = location.host;
	function showDerived(s) {
		var l = form.querySelector('[data-slug-login]'), d = form.querySelector('[data-slug-dash]');
		if (l) l.textContent = host + '/' + (s || '…') + '-login';
		if (d) d.textContent = host + '/' + (s || '…') + '-dashboard';
	}
	function setStatus(kind, text) {
		if (!statusEl) return;
		statusEl.className = 'homl-slug-status is-' + kind;
		statusEl.textContent = text;
	}
	function checkSlug() {
		if (!slugInput) return;
		var s = slugify(slugInput.value);
		showDerived(s);
		var current = slugInput.getAttribute('data-slug-current');
		if (current !== null && s === current) { slugOk = true; setStatus('neutral', ''); if (suggest) suggest.hidden = true; updateNav(); return; }
		if (s.length < 2) { slugOk = false; setStatus('bad', 'Type an address (letters, numbers and dashes).'); if (suggest) suggest.hidden = true; updateNav(); return; }
		var my = ++slugSeq;
		setStatus('wait', 'Checking ' + host + '/' + s + '…');
		slugOk = false; updateNav();
		post('slug_check', { slug: s }).then(function (res) {
			if (my !== slugSeq) return;
			if (!res || !res.success) { setStatus('bad', (res && res.data && res.data.message) || 'Could not check the address.'); return; }
			slugOk = !!res.data.ok;
			setStatus(slugOk ? 'ok' : 'bad', (slugOk ? '✓ ' : '✕ ') + res.data.message + (slugOk ? '' : ' Please choose another.'));
			if (suggest) {
				var list = suggest.querySelector('[data-suggest-list]');
				list.innerHTML = '';
				(res.data.suggestions || []).forEach(function (sug) {
					var b = document.createElement('button');
					b.type = 'button'; b.className = 'homl-chip'; b.textContent = sug;
					b.addEventListener('click', function () { slugInput.value = sug; checkSlug(); slugInput.focus(); });
					list.appendChild(b);
				});
				suggest.hidden = slugOk || !list.children.length;
			}
			updateNav();
		}).catch(function () { if (my === slugSeq) setStatus('bad', 'Could not check the address. Check the connection.'); });
	}
	if (slugInput) {
		slugInput.addEventListener('input', function () {
			var clean = slugify(slugInput.value);
			if (/[^a-z0-9-]/.test(slugInput.value)) { var pos = clean.length; slugInput.value = clean; slugInput.setSelectionRange(pos, pos); }
			clearTimeout(slugTimer); slugTimer = setTimeout(checkSlug, 350);
		});
		if (form.id === 'homl-setup-form') checkSlug(); else showDerived(slugify(slugInput.value));
	}

	/* ---------- Setup steps ---------- */
	function updateNav() {
		if (!steps.length) return;
		var last = stepNow === steps.length;
		btnBack.hidden = stepNow === 1;
		btnSkip.hidden = stepNow === 1;
		btnNext.hidden = last;
		btnFinish.hidden = !last;
		btnNext.disabled = stepNow === 1 && !slugOk;
		btnSkip.textContent = last ? 'Skip and finish' : 'Skip';
	}
	function go(n) {
		stepNow = Math.max(1, Math.min(steps.length, n));
		steps.forEach(function (s) { s.hidden = +s.getAttribute('data-step') !== stepNow; });
		document.querySelectorAll('[data-step-dot]').forEach(function (d) {
			var k = +d.getAttribute('data-step-dot');
			d.classList.toggle('is-on', k === stepNow);
			d.classList.toggle('is-done', k < stepNow);
		});
		updateNav();
		var h = steps[stepNow - 1].querySelector('h1');
		if (h) { h.tabIndex = -1; h.focus(); }
	}
	if (steps.length) {
		btnNext.addEventListener('click', function () { if (stepNow === 1 && !slugOk) return; go(stepNow + 1); });
		btnBack.addEventListener('click', function () { go(stepNow - 1); });
		btnSkip.addEventListener('click', function () { if (stepNow === steps.length) form.requestSubmit ? form.requestSubmit() : form.submit(); else go(stepNow + 1); });
		form.addEventListener('keydown', function (e) {
			if (e.key === 'Enter' && e.target.tagName === 'INPUT' && stepNow < steps.length) { e.preventDefault(); if (!btnNext.disabled) btnNext.click(); }
		});
		form.addEventListener('submit', function (e) {
			if (!slugOk) { e.preventDefault(); go(1); setStatus('bad', 'Choose a free page address first.'); return; }
			btnFinish.textContent = 'Saving…';
		});
		go(1);
	}

	/* ---------- "Your colours": show the pickers and recolour live ---------- */
	var colorsBox = form.querySelector('[data-custom-colors]'), cssTimer = null;
	function toggleColors() {
		if (!colorsBox) return;
		var r = form.querySelector('input[data-theme]:checked');
		colorsBox.hidden = !(r && r.value === 'custom');
	}
	form.addEventListener('change', function (e) {
		if (!e.target.matches('input[data-theme]')) return;
		toggleColors();
		if (e.target.value === 'custom' && colorsBox) colorsBox.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
	});
	form.addEventListener('input', function (e) {
		if (!e.target.matches('[data-custom]')) return;
		clearTimeout(cssTimer);
		cssTimer = setTimeout(function () {
			var data = {};
			form.querySelectorAll('[data-custom]').forEach(function (i) { data['custom[' + i.getAttribute('data-custom') + ']'] = i.value; });
			post('theme_css', data).then(function (res) {
				if (!res || !res.success) return;
				var old = document.getElementById('homl-custom-theme');
				var tmp = document.createElement('div'); tmp.innerHTML = res.data.css;
				if (old && tmp.firstChild) old.replaceWith(tmp.firstChild);
			});
		}, 150);
	});
	toggleColors();
})();
