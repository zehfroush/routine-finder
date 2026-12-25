/* Routine Finder — settings screen. Vanilla JS; jQuery only for WooCommerce's product search field. */
(function ($) {
	'use strict';

	var data = window.RTF_ADMIN || {};
	var state = JSON.parse(JSON.stringify(data.settings || {}));
	var names = data.products || {};
	var app = document.getElementById('rtf-app');
	var form = document.getElementById('rtf-form');
	if (!app || !form) return;

	var dirty = false;
	var openRoutines = {};
	var tabs = [
		['questions', 'Questions & answers'],
		['routines', 'Routines & products'],
		['coverage', 'Check combinations'],
		['look', 'Appearance & texts'],
		['backup', 'Backup']
	];
	var current = (new URLSearchParams(location.search).get('tab')) || 'questions';
	if (!tabs.some(function (t) { return t[0] === current; })) current = 'questions';

	/* ---------------------------------------------------------------- helpers */

	function esc(v) {
		return String(v == null ? '' : v).replace(/[&<>"']/g, function (c) {
			return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
		});
	}
	function uid(prefix) {
		return prefix + Math.random().toString(36).slice(2, 7);
	}
	function getPath(path) {
		return path.split('.').reduce(function (o, k) { return o == null ? undefined : o[k]; }, state);
	}
	function setPath(path, value) {
		var keys = path.split('.');
		var last = keys.pop();
		var obj = keys.reduce(function (o, k) {
			if (o[k] == null || typeof o[k] !== 'object') o[k] = {};
			return o[k];
		}, state);
		obj[last] = value;
	}
	function move(arr, i, d) {
		var j = i + d;
		if (j < 0 || j >= arr.length) return;
		var t = arr[i]; arr[i] = arr[j]; arr[j] = t;
	}
	function markDirty() { dirty = true; }

	function field(label, path, opts) {
		opts = opts || {};
		var v = getPath(path);
		var id = 'f-' + path.replace(/\./g, '-');
		var input;
		if (opts.type === 'textarea') {
			input = '<textarea id="' + id + '" data-bind="' + path + '" rows="' + (opts.rows || 2) + '" placeholder="' + esc(opts.placeholder || '') + '">' + esc(v) + '</textarea>';
		} else if (opts.type === 'checkbox') {
			return '<label class="rtf-check"><input type="checkbox" data-bind="' + path + '"' + (Number(v) ? ' checked' : '') + '> ' + esc(label) + '</label>';
		} else if (opts.type === 'select') {
			input = '<select id="' + id + '" data-bind="' + path + '">' + opts.choices.map(function (c) {
				return '<option value="' + esc(c[0]) + '"' + (String(v) === String(c[0]) ? ' selected' : '') + '>' + esc(c[1]) + '</option>';
			}).join('') + '</select>';
		} else {
			input = '<input id="' + id + '" type="' + (opts.type || 'text') + '" data-bind="' + path + '" value="' + esc(v) + '"' +
				(opts.placeholder ? ' placeholder="' + esc(opts.placeholder) + '"' : '') +
				(opts.ltr ? ' dir="ltr"' : '') +
				(opts.min != null ? ' min="' + opts.min + '"' : '') + (opts.max != null ? ' max="' + opts.max + '"' : '') +
				(opts.step != null ? ' step="' + opts.step + '"' : '') + '>';
		}
		return '<div class="rtf-field' + (opts.cls ? ' ' + opts.cls : '') + '"><label for="' + id + '">' + esc(label) + '</label>' + input +
			(opts.help ? '<p class="description">' + opts.help + '</p>' : '') + '</div>';
	}

	function btn(act, path, text, cls, title) {
		return '<button type="button" class="button ' + (cls || '') + '" data-act="' + act + '" data-path="' + (path || '') + '"' +
			(title ? ' title="' + esc(title) + '" aria-label="' + esc(title) + '"' : '') + '>' + text + '</button>';
	}
	function tools(prefix, path, i, len) {
		return '<span class="rtf-tools">' +
			btn(prefix + '-up', path, '↑', 'button-small', 'Move up') +
			btn(prefix + '-down', path, '↓', 'button-small', 'Move down') +
			btn(prefix + '-del', path, '✕', 'button-small rtf-danger', 'Delete') +
			'</span>';
	}

	function questionLabel(q, i) {
		return (i + 1) + '. ' + (q.label || 'Untitled question');
	}

	function condSummary(r) {
		var parts = [];
		(state.questions || []).forEach(function (q) {
			var picked = (r.conditions && r.conditions[q.id]) || [];
			if (!picked.length) return;
			var labels = q.options.filter(function (o) { return picked.indexOf(o.id) > -1; }).map(function (o) { return o.label; });
			if (labels.length) parts.push(labels.join(' or '));
		});
		return parts.length ? parts.join(' + ') : 'All answers';
	}

	/* ---------------------------------------------------------------- tabs */

	function renderQuestions() {
		var qs = state.questions || [];
		var html = '<p class="rtf-intro">The questions customers answer. Set a default answer for every question so a ready-made routine is shown as soon as the page opens.</p>';
		qs.forEach(function (q, qi) {
			var p = 'questions.' + qi;
			html += '<div class="rtf-card"><div class="rtf-card__head"><h2>Question ' + (qi + 1) + '</h2>' + tools('q', p, qi, qs.length) + '</div>';
			html += '<div class="rtf-grid rtf-grid--q">' +
				field('Question text', p + '.label', { placeholder: 'e.g. Who is it for?' }) +
				field('ID', p + '.id', { ltr: true, cls: 'rtf-field--id', help: 'Only English letters, numbers, hyphens and underscores.' }) +
				'</div>';
			html += '<table class="widefat rtf-table"><thead><tr><th>Answer</th><th class="rtf-col-id">ID</th><th class="rtf-col-def">Default</th><th class="rtf-col-tools"></th></tr></thead><tbody>';
			(q.options || []).forEach(function (o, oi) {
				var op = p + '.options.' + oi;
				html += '<tr>' +
					'<td><input type="text" data-bind="' + op + '.label" value="' + esc(o.label) + '" placeholder="Answer text" aria-label="Answer text"></td>' +
					'<td class="rtf-col-id"><input type="text" dir="ltr" data-bind="' + op + '.id" data-rename="option" data-q="' + qi + '" value="' + esc(o.id) + '" aria-label="Answer ID"></td>' +
					'<td class="rtf-col-def"><input type="radio" name="def-' + qi + '" data-act="q-default" data-path="' + p + '" value="' + esc(o.id) + '"' + (q.default === o.id ? ' checked' : '') + ' aria-label="Default"></td>' +
					'<td class="rtf-col-tools">' + tools('o', op, oi, q.options.length) + '</td></tr>';
			});
			html += '</tbody></table>';
			html += '<p class="rtf-row">' + btn('o-add', p, '+ Add answer', 'button-secondary') +
				(q.default ? btn('q-nodefault', p, 'No default', 'button-link') : '') + '</p></div>';
		});
		html += '<p>' + btn('q-add', '', '+ Add question', 'button-secondary') + '</p>';
		return html;
	}

	function productRow(path, item, idx) {
		var pid = item.product_id ? String(item.product_id) : '';
		var opt = pid ? '<option value="' + esc(pid) + '" selected>' + esc(names[pid] || ('#' + pid)) + '</option>' : '';
		return '<tr>' +
			'<td class="rtf-col-num">' + (idx + 1) + '</td>' +
			'<td class="rtf-col-product"><select class="rtf-product-search" style="width:100%" data-bind-product="' + path + '.product_id">' + opt + '</select></td>' +
			'<td><input type="text" data-bind="' + path + '.label" value="' + esc(item.label) + '" placeholder="Automatic: product category" aria-label="Small label above the name"></td>' +
			'<td class="rtf-col-tools">' + tools('i', path, idx) + '</td></tr>';
	}

	function renderRoutines() {
		var rs = state.routines || [];
		var html = '<div class="rtf-card rtf-card--flat"><div class="rtf-grid">' +
			field('Default bundle discount (percent)', 'discount', { type: 'number', min: 0, max: 100, step: 'any', help: 'You can set a different value for each routine. 0 means no discount.' }) +
			'</div><p class="rtf-intro" style="margin:8px 0 0">' +
			'When a customer answers, the <b>first routine from the top</b> that matches the answers is shown. So place more specific routines (e.g. Braces + Gum care) above more general ones (e.g. Braces). ' +
			'The discount only applies while every product of the routine is in the cart.</p></div>';

		rs.forEach(function (r, ri) {
			var p = 'routines.' + ri;
			var count = (r.items || []).filter(function (it) { return it.product_id; }).length;
			html += '<details class="rtf-card rtf-routine' + (Number(r.enabled) ? '' : ' is-off') + '" data-ri="' + ri + '"' + (openRoutines[r.id] ? ' open' : '') + '>' +
				'<summary><span class="rtf-routine__title">' + esc(r.title || 'Untitled routine') + '</span>' +
				'<span class="rtf-pill">' + esc(condSummary(r)) + '</span>' +
				'<span class="rtf-pill' + (count ? '' : ' rtf-pill--warn') + '">' + (count ? count + (count === 1 ? ' product' : ' products') : 'No products') + '</span>' +
				(Number(r.enabled) ? '' : '<span class="rtf-pill rtf-pill--off">Disabled</span>') +
				'<span class="rtf-routine__tools">' +
				btn('r-up', p, '↑', 'button-small', 'Move up') + btn('r-down', p, '↓', 'button-small', 'Move down') +
				btn('r-dup', p, 'Copy', 'button-small', 'Duplicate') + btn('r-del', p, '✕', 'button-small rtf-danger', 'Delete') +
				'</span></summary><div class="rtf-routine__body">';

			html += '<div class="rtf-grid">' +
				field('Routine title', p + '.title') +
				field('Subtitle (empty = default text)', p + '.subtitle', { placeholder: state.texts.subtitle }) +
				field('ID', p + '.id', { ltr: true, cls: 'rtf-field--id' }) +
				field('Discount for this routine (percent)', p + '.discount', { type: 'number', min: 0, max: 100, step: 'any', placeholder: 'Default: ' + state.discount }) +
				field('Button text (empty = default)', p + '.button', { placeholder: state.texts.button }) +
				'<div class="rtf-field rtf-field--check">' + field('This routine is enabled', p + '.enabled', { type: 'checkbox' }) + '</div>' +
				'</div>';

			html += '<h3>When should it be shown?</h3><p class="description">For each question, tick the answers that lead to this routine. If you tick nothing for a question, any answer to it is accepted.</p><div class="rtf-conds">';
			(state.questions || []).forEach(function (q, qi) {
				var picked = (r.conditions && r.conditions[q.id]) || [];
				html += '<fieldset class="rtf-cond"><legend>' + esc(questionLabel(q, qi)) + '</legend>' +
					q.options.map(function (o) {
						return '<label class="rtf-check"><input type="checkbox" data-act="cond" data-path="' + p + '" data-q="' + esc(q.id) + '" value="' + esc(o.id) + '"' + (picked.indexOf(o.id) > -1 ? ' checked' : '') + '> ' + esc(o.label) + '</label>';
					}).join('') + '</fieldset>';
			});
			html += '</div>';

			html += '<h3>Products</h3><table class="widefat rtf-table"><thead><tr><th class="rtf-col-num">#</th><th>Product</th><th>Small label (e.g. Toothbrush)</th><th class="rtf-col-tools"></th></tr></thead><tbody>';
			(r.items || []).forEach(function (it, ii) { html += productRow(p + '.items.' + ii, it, ii); });
			html += '</tbody></table><p class="rtf-row">' + ((r.items || []).length < 6 ? btn('i-add', p, '+ Add product', 'button-secondary') : '') +
				'<span class="description">A simple product, or one specific variation of a variable product. Up to 6 products; the layout looks best with 3.</span></p>';

			html += field('Note or warning below the products (optional)', p + '.note', { type: 'textarea', rows: 2, placeholder: 'e.g. Use the medicated mouthwash for a short course, on the advice of your dentist.' });
			html += '</div></details>';
		});
		html += '<p>' + btn('r-add', '', '+ Add routine', 'button-secondary') + '</p>';
		return html;
	}

	function renderCoverage() {
		var qs = (state.questions || []).filter(function (q) { return q.options && q.options.length; });
		if (!qs.length) return '<p>No questions have been defined yet.</p>';
		var combos = [[]];
		qs.forEach(function (q) {
			var next = [];
			combos.forEach(function (c) { q.options.forEach(function (o) { next.push(c.concat([o])); }); });
			combos = next.slice(0, 500);
		});
		var missing = 0;
		var rows = combos.map(function (c) {
			var answers = {};
			c.forEach(function (o, i) { answers[qs[i].id] = o.id; });
			var found = null;
			(state.routines || []).some(function (r) {
				if (!Number(r.enabled)) return false;
				var ok = Object.keys(r.conditions || {}).every(function (k) {
					var allowed = r.conditions[k];
					return !allowed || !allowed.length || allowed.indexOf(answers[k]) > -1;
				});
				if (ok) found = r;
				return ok;
			});
			if (!found) missing++;
			var count = found ? (found.items || []).filter(function (it) { return it.product_id; }).length : 0;
			return '<tr' + (found ? '' : ' class="is-missing"') + '>' + c.map(function (o) { return '<td>' + esc(o.label) + '</td>'; }).join('') +
				'<td>' + (found ? esc(found.title) + (count ? '' : ' <span class="rtf-pill rtf-pill--warn">No products</span>') : '<b>No routine</b>') + '</td></tr>';
		});
		return '<p class="rtf-intro">Every possible combination of answers and the routine customers see for it. ' +
			(missing ? '<b class="rtf-bad">' + missing + (missing === 1 ? ' combination' : ' combinations') + ' without a routine.</b> Create a routine with matching conditions, or put a general routine (with no conditions) at the end of the list.' : '<b class="rtf-good">Every combination has a routine.</b>') +
			'</p><table class="widefat striped rtf-table rtf-coverage"><thead><tr>' + qs.map(function (q, i) { return '<th>' + esc(questionLabel(q, i)) + '</th>'; }).join('') + '<th>Routine shown</th></tr></thead><tbody>' + rows.join('') + '</tbody></table>';
	}

	function renderLook() {
		var t = 'texts.', c = 'colors.', l = 'layout.';
		var colors = [
			['primary', 'Primary color (button, selected answer, price)'],
			['accent', 'Accent color (progress bar, success message)'],
			['highlight', 'Discount badge color'],
			['warn', 'Warning box color'],
			['text', 'Text color'],
			['muted', 'Muted text color'],
			['surface', 'Card background'],
			['border', 'Border color'],
			['tint1', 'Background of product 1'],
			['tint2', 'Background of product 2'],
			['tint3', 'Background of product 3'],
			['tint4', 'Background of product 4']
		];
		var html = '<div class="rtf-card"><h2>Texts</h2><div class="rtf-grid">' +
			field('Section title', t + 'title') +
			field('Description below the title', t + 'description', { type: 'textarea' }) +
			field('Routine card subtitle', t + 'subtitle') +
			field('Discount badge', t + 'badge', { help: '<code>{percent}</code> = discount percent' }) +
			field('Button text', t + 'button', { help: '<code>{count}</code> = number of products in words (two, three, …)' }) +
			field('Button text for a single-product routine', t + 'button_one') +
			field('Message after adding to cart', t + 'added') +
			field('Cart link text', t + 'view_cart') +
			field('Out-of-stock message', t + 'unavailable') +
			field('Message before the questions are answered', t + 'prompt') +
			field('Message when no routine matches', t + 'no_match') +
			field('Error message', t + 'error') +
			field('Discount name in the cart', t + 'fee_label', { help: '<code>{routine}</code> = routine name' }) +
			field('Label next to products in the cart', t + 'cart_meta') +
			'</div></div>';

		html += '<div class="rtf-card"><h2>Colors</h2><p class="description">Fonts come from your theme, so there is no font setting here.</p><div class="rtf-colors">' +
			colors.map(function (x) {
				var v = getPath(c + x[0]);
				return '<div class="rtf-color"><input type="color" data-bind="' + c + x[0] + '" value="' + esc(v) + '" aria-label="' + esc(x[1]) + '"><input type="text" dir="ltr" class="rtf-hex" data-bind="' + c + x[0] + '" value="' + esc(v) + '" maxlength="7" aria-label="' + esc(x[1]) + '"><span>' + esc(x[1]) + '</span></div>';
			}).join('') + '</div><p>' + btn('colors-reset', '', 'Restore default colors', 'button-link') + '</p></div>';

		html += '<div class="rtf-card"><h2>Display & behavior</h2><div class="rtf-grid">' +
			field('Corner radius (pixels)', l + 'radius', { type: 'number', min: 0, max: 40 }) +
			field('After adding to cart', l + 'after_add', { type: 'select', choices: [['stay', 'Stay on the page (opens the theme cart drawer)'], ['cart', 'Go to the cart page']] }) +
			'</div><div class="rtf-checks">' +
			field('Show the title and description', l + 'show_intro', { type: 'checkbox' }) +
			field('Show the progress bar', l + 'show_steps', { type: 'checkbox' }) +
			field('Show the original price (crossed out)', l + 'show_old_price', { type: 'checkbox' }) +
			field('On phones and tablets, scroll to the result after the last answer', l + 'mobile_scroll', { type: 'checkbox' }) +
			field('Show the routine name next to its products in the cart', l + 'show_in_cart', { type: 'checkbox' }) +
			field('Use Persian digits for the numbers this plugin prints', l + 'persian_digits', { type: 'checkbox' }) +
			'</div></div>';
		return html;
	}

	function renderBackup() {
		var saved = JSON.stringify(data.settings, null, 2);
		return '<div class="rtf-card"><h2>Export</h2><p class="description">This text contains all of your saved settings. Use it to move them to another site or to keep a backup.</p>' +
			'<textarea class="rtf-json" readonly dir="ltr" rows="8">' + esc(saved) + '</textarea>' +
			'<p>' + btn('export', '', 'Download file', 'button-secondary') + '</p></div>' +
			'<div class="rtf-card"><h2>Import</h2><p class="description">Paste a backup or choose a backup file. It replaces your current settings. The product IDs must also exist on this site.</p>' +
			'<textarea class="rtf-json" id="rtf-import" dir="ltr" rows="6" placeholder="{ ... }"></textarea>' +
			'<p class="rtf-row"><input type="file" id="rtf-import-file" accept=".json,application/json"> ' + btn('import', '', 'Import settings', 'button-primary') + '</p></div>' +
			'<div class="rtf-card rtf-card--danger"><h2>Reset to defaults</h2><p class="description">All questions, routines, colors and texts go back to their original state.</p><p>' + btn('reset', '', 'Reset to default settings', 'rtf-danger') + '</p></div>';
	}

	/* ---------------------------------------------------------------- render */

	function render() {
		var scroll = window.scrollY;
		var body = { questions: renderQuestions, routines: renderRoutines, coverage: renderCoverage, look: renderLook, backup: renderBackup }[current]();
		app.innerHTML =
			'<nav class="nav-tab-wrapper rtf-tabs">' + tabs.map(function (t) {
				return '<a href="#" class="nav-tab' + (t[0] === current ? ' nav-tab-active' : '') + '" data-tab="' + t[0] + '">' + esc(t[1]) + '</a>';
			}).join('') + '</nav>' +
			'<div class="rtf-panel">' + body + '</div>' +
			(current === 'backup' ? '' : '<div class="rtf-savebar"><button type="submit" class="button button-primary button-large">Save changes</button><span class="rtf-dirty"' + (dirty ? '' : ' hidden') + '>You have unsaved changes.</span></div>');
		document.getElementById('rtf-tab').value = current;
		initProductSearch();
		window.scrollTo(window.scrollX, scroll);
	}

	function initProductSearch() {
		if (!$.fn.selectWoo) return;
		$(app).find('select.rtf-product-search').each(function () {
			$(this).selectWoo({
				dir: document.documentElement.dir === 'rtl' ? 'rtl' : 'ltr',
				width: '100%',
				allowClear: true,
				placeholder: 'Type a product name, SKU or ID…',
				minimumInputLength: 0,
				ajax: {
					url: data.ajax,
					dataType: 'json',
					delay: 250,
					cache: true,
					data: function (params) {
						return { action: 'rtf_search_products', security: data.nonce, term: params.term || '' };
					},
					processResults: function (res) {
						return { results: (res && res.success && res.data) ? res.data : [] };
					}
				},
				language: {
					noResults: function () { return 'No products match your search.'; },
					searching: function () { return 'Searching…'; },
					errorLoading: function () { return 'The search failed. Refresh the page and try again.'; }
				}
			});
		});
	}

	function showDirty() {
		markDirty();
		var d = app.querySelector('.rtf-dirty');
		if (d) d.hidden = false;
	}

	/* ---------------------------------------------------------------- events */

	function onInput(e) {
		var el = e.target;
		var path = el.getAttribute('data-bind');
		if (!path) return;
		var value;
		if (el.type === 'checkbox') value = el.checked ? 1 : 0;
		else value = el.value;

		if (el.getAttribute('data-rename') === 'option' && e.type === 'change') {
			renameOption(Number(el.getAttribute('data-q')), getPath(path), value);
		}
		if (/^questions\.\d+\.id$/.test(path) && e.type === 'change') {
			renameQuestion(getPath(path), value);
		}
		if (/^routines\.\d+\.id$/.test(path) && e.type === 'change') {
			var old = getPath(path);
			if (openRoutines[old]) { openRoutines[value] = true; }
		}
		if (el.type === 'color' || el.classList.contains('rtf-hex')) {
			if (el.classList.contains('rtf-hex') && !/^#[0-9a-f]{6}$/i.test(value)) return;
			app.querySelectorAll('[data-bind="' + path + '"]').forEach(function (other) { if (other !== el) other.value = value; });
		}
		setPath(path, value);
		showDirty();

		var m = /^routines\.(\d+)\.(title|enabled)$/.exec(path);
		if (m) {
			var det = el.closest('details.rtf-routine');
			if (det && m[2] === 'title') det.querySelector('.rtf-routine__title').textContent = value || 'Untitled routine';
			if (det && m[2] === 'enabled') det.classList.toggle('is-off', !value);
		}
	}

	function renameOption(qi, oldId, newId) {
		var q = state.questions[qi];
		if (!q || oldId === newId) return;
		if (q.default === oldId) q.default = newId;
		(state.routines || []).forEach(function (r) {
			var list = r.conditions && r.conditions[q.id];
			if (!list) return;
			var i = list.indexOf(oldId);
			if (i > -1) list[i] = newId;
		});
	}
	function renameQuestion(oldId, newId) {
		if (oldId === newId) return;
		(state.routines || []).forEach(function (r) {
			if (r.conditions && r.conditions[oldId]) {
				r.conditions[newId] = r.conditions[oldId];
				delete r.conditions[oldId];
			}
		});
	}

	app.addEventListener('input', onInput);
	app.addEventListener('change', onInput);

	app.addEventListener('toggle', function (e) {
		var d = e.target;
		if (!d.classList || !d.classList.contains('rtf-routine')) return;
		var r = state.routines[Number(d.getAttribute('data-ri'))];
		if (r) openRoutines[r.id] = d.open;
	}, true);

	$(app).on('change', 'select.rtf-product-search', function () {
		var path = this.getAttribute('data-bind-product');
		var val = $(this).val();
		var text = $(this).find('option:selected').text();
		if (val) names[val] = text;
		setPath(path, val ? Number(val) : 0);
		showDirty();
	});

	app.addEventListener('click', function (e) {
		var tab = e.target.closest('[data-tab]');
		if (tab) {
			e.preventDefault();
			current = tab.getAttribute('data-tab');
			var url = new URL(location.href);
			url.searchParams.set('tab', current);
			url.searchParams.delete('rtf_notice');
			history.replaceState(null, '', url.toString());
			render();
			return;
		}
		var b = e.target.closest('[data-act]');
		if (!b) return;
		var act = b.getAttribute('data-act');
		var path = b.getAttribute('data-path') || '';
		if (b.tagName === 'BUTTON') e.preventDefault();
		if (act === 'r-up' || act === 'r-down' || act === 'r-dup' || act === 'r-del') e.stopPropagation();
		handle(act, path, b);
	});

	// Clicks on buttons inside <summary> must not toggle the <details>.
	app.addEventListener('click', function (e) {
		if (e.target.closest('summary [data-act]')) e.preventDefault();
	}, true);

	function parentAndIndex(path) {
		var keys = path.split('.');
		var idx = Number(keys.pop());
		return [getPath(keys.join('.')), idx];
	}

	function handle(act, path, el) {
		var pi, q, r;
		switch (act) {
			case 'q-add':
				state.questions.push({ id: uid('q'), label: '', default: '', options: [{ id: uid('o'), label: '' }, { id: uid('o'), label: '' }] });
				break;
			case 'q-up': case 'q-down': case 'o-up': case 'o-down': case 'i-up': case 'i-down': case 'r-up': case 'r-down':
				pi = parentAndIndex(path);
				move(pi[0], pi[1], /-up$/.test(act) ? -1 : 1);
				break;
			case 'q-del':
				q = getPath(path);
				if (!window.confirm('Delete the question “' + (q.label || '') + '” and its conditions in all routines?')) return;
				state.routines.forEach(function (rr) { if (rr.conditions) delete rr.conditions[q.id]; });
				pi = parentAndIndex(path); pi[0].splice(pi[1], 1);
				break;
			case 'o-add':
				getPath(path).options.push({ id: uid('o'), label: '' });
				break;
			case 'o-del':
				pi = parentAndIndex(path);
				var qPath = path.split('.').slice(0, 2).join('.');
				q = getPath(qPath);
				var o = pi[0][pi[1]];
				if (q.default === o.id) q.default = '';
				state.routines.forEach(function (rr) {
					var list = rr.conditions && rr.conditions[q.id];
					if (list) rr.conditions[q.id] = list.filter(function (x) { return x !== o.id; });
				});
				pi[0].splice(pi[1], 1);
				break;
			case 'q-default':
				getPath(path).default = el.value;
				showDirty();
				return;
			case 'q-nodefault':
				getPath(path).default = '';
				break;
			case 'cond':
				r = getPath(path);
				if (!r.conditions || Array.isArray(r.conditions)) r.conditions = {};
				var qid = el.getAttribute('data-q');
				var list = r.conditions[qid] || [];
				if (el.checked) { if (list.indexOf(el.value) === -1) list.push(el.value); }
				else list = list.filter(function (x) { return x !== el.value; });
				r.conditions[qid] = list;
				showDirty();
				var sum = el.closest('details').querySelector('summary .rtf-pill');
				if (sum) sum.textContent = condSummary(r);
				return;
			case 'r-add':
				var nr = { id: uid('r'), title: 'New routine', subtitle: '', conditions: {}, items: [], note: '', discount: '', button: '', enabled: 1 };
				state.routines.push(nr);
				openRoutines[nr.id] = true;
				break;
			case 'r-dup':
				pi = parentAndIndex(path);
				var copy = JSON.parse(JSON.stringify(pi[0][pi[1]]));
				copy.id = uid('r');
				copy.title = (copy.title || '') + ' (copy)';
				pi[0].splice(pi[1] + 1, 0, copy);
				openRoutines[copy.id] = true;
				break;
			case 'r-del':
				r = getPath(path);
				if (!window.confirm('Delete the routine “' + (r.title || '') + '”?')) return;
				pi = parentAndIndex(path); pi[0].splice(pi[1], 1);
				break;
			case 'i-add':
				r = getPath(path);
				r.items = r.items || [];
				r.items.push({ product_id: 0, label: '' });
				openRoutines[r.id] = true;
				break;
			case 'i-del': case 'o-delx':
				pi = parentAndIndex(path); pi[0].splice(pi[1], 1);
				break;
			case 'colors-reset':
				state.colors = JSON.parse(JSON.stringify(data.defaults.colors));
				break;
			case 'export':
				var blob = new Blob([JSON.stringify(data.settings, null, 2)], { type: 'application/json' });
				var a = document.createElement('a');
				a.href = URL.createObjectURL(blob);
				a.download = 'routine-finder-settings.json';
				document.body.appendChild(a); a.click(); a.remove();
				return;
			case 'import':
				var txt = (document.getElementById('rtf-import').value || '').trim();
				var parsed;
				try { parsed = JSON.parse(txt); } catch (err) { parsed = null; }
				if (!parsed || typeof parsed !== 'object') { window.alert('The text you entered is not valid JSON.'); return; }
				if (!window.confirm('Replace your current settings with these?')) return;
				submit('import', JSON.stringify(parsed));
				return;
			case 'reset':
				if (!window.confirm('Reset all settings to the defaults? This cannot be undone.')) return;
				submit('reset', '');
				return;
			default:
				return;
		}
		showDirty();
		render();
	}

	app.addEventListener('change', function (e) {
		if (e.target.id !== 'rtf-import-file' || !e.target.files[0]) return;
		var reader = new FileReader();
		reader.onload = function () { document.getElementById('rtf-import').value = reader.result; };
		reader.readAsText(e.target.files[0]);
	});

	function submit(mode, payload) {
		dirty = false;
		document.getElementById('rtf-mode').value = mode;
		document.getElementById('rtf-data').value = payload;
		HTMLFormElement.prototype.submit.call(form);
	}

	form.addEventListener('submit', function (e) {
		e.preventDefault();
		// Drop empty product rows before saving.
		(state.routines || []).forEach(function (r) {
			r.items = (r.items || []).filter(function (it) { return Number(it.product_id) > 0; });
		});
		submit('save', JSON.stringify(state));
	});

	window.addEventListener('beforeunload', function (e) {
		if (dirty) { e.preventDefault(); e.returnValue = ''; }
	});

	var copyBtn = document.querySelector('[data-act="copy-shortcode"]');
	if (copyBtn) {
		copyBtn.addEventListener('click', function () {
			if (navigator.clipboard) navigator.clipboard.writeText('[routine_finder]');
			copyBtn.textContent = 'Copied';
		});
	}

	render();
})(window.jQuery);
