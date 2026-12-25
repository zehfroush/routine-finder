/* Routine Finder — front end. No dependencies. */
(function () {
	'use strict';

	function parse(json) {
		try { return JSON.parse(json || '{}') || {}; } catch (e) { return {}; }
	}

	function matches(cond, answers) {
		for (var q in cond) {
			if (!Object.prototype.hasOwnProperty.call(cond, q)) continue;
			var allowed = cond[q];
			if (!allowed || !allowed.length) continue;
			if (!(q in answers) || allowed.indexOf(answers[q]) === -1) return false;
		}
		return true;
	}

	function replaceFragments(fragments) {
		if (!fragments) return;
		Object.keys(fragments).forEach(function (selector) {
			document.querySelectorAll(selector).forEach(function (el) {
				var tmp = document.createElement('div');
				tmp.innerHTML = fragments[selector];
				if (tmp.firstElementChild) el.replaceWith(tmp.firstElementChild);
			});
		});
	}

	function init(root) {
		if (root.getAttribute('data-rtf-ready')) return;
		root.setAttribute('data-rtf-ready', '1');

		var questions = Array.prototype.slice.call(root.querySelectorAll('.rtf__q'));
		var panels = Array.prototype.slice.call(root.querySelectorAll('.rtf__panel'));
		var steps = Array.prototype.slice.call(root.querySelectorAll('.rtf__steps i'));
		var empty = root.querySelector('.rtf__empty');
		var emptyText = empty && empty.querySelector('p');
		var conds = panels.map(function (p) { return parse(p.getAttribute('data-cond')); });

		function answers() {
			var a = {};
			questions.forEach(function (q) {
				var c = q.querySelector('input:checked');
				if (c) a[q.getAttribute('data-q')] = c.value;
			});
			return a;
		}

		function update(source) {
			var a = answers();
			var count = Object.keys(a).length;
			var complete = count === questions.length;
			var found = null;

			if (complete) {
				for (var i = 0; i < panels.length; i++) {
					if (matches(conds[i], a)) { found = panels[i]; break; }
				}
			}
			panels.forEach(function (p) {
				var show = p === found;
				if (show && p.hidden) {
					p.querySelectorAll('img[loading="lazy"]').forEach(function (img) { img.loading = 'eager'; });
				}
				p.hidden = !show;
			});
			if (empty) {
				empty.hidden = !!found;
				if (emptyText) emptyText.textContent = complete ? emptyText.getAttribute('data-nomatch') : emptyText.getAttribute('data-prompt');
			}
			steps.forEach(function (s, idx) {
				s.classList.toggle('is-on', idx < count || (idx === questions.length && !!found));
			});
			root.querySelectorAll('.rtf__opt').forEach(function (l) {
				var input = l.querySelector('input');
				l.classList.toggle('is-checked', !!(input && input.checked));
			});

			// On phones the result sits under the questions: bring it into view after the last answer.
			if (source && found && root.getAttribute('data-scroll') === '1' && window.matchMedia('(max-width: 991px)').matches) {
				var lastQ = questions[questions.length - 1];
				if (lastQ && lastQ.contains(source)) {
					var rect = found.getBoundingClientRect();
					if (rect.top > window.innerHeight * 0.6 || rect.top < 0) {
						var reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
						found.scrollIntoView({ behavior: reduce ? 'auto' : 'smooth', block: 'start' });
					}
				}
			}
		}

		root.addEventListener('change', function (e) {
			if (e.target && e.target.type === 'radio') update(e.target);
		});

		root.addEventListener('click', function (e) {
			var btn = e.target.closest ? e.target.closest('.rtf__add') : null;
			if (!btn || !root.contains(btn)) return;
			e.preventDefault();
			if (btn.classList.contains('is-loading')) return;

			var foot = btn.closest('.rtf__foot');
			var done = foot && foot.querySelector('.rtf__done');
			var oldErr = foot && foot.querySelector('.rtf__error');
			if (oldErr) oldErr.remove();
			btn.classList.add('is-loading');
			btn.setAttribute('aria-busy', 'true');

			var body = new URLSearchParams();
			body.append('routine', btn.getAttribute('data-routine'));

			fetch(root.getAttribute('data-endpoint'), {
				method: 'POST',
				credentials: 'same-origin',
				headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
				body: body.toString()
			})
				.then(function (r) { return r.json(); })
				.then(function (res) {
					if (!res || !res.success) throw new Error(res && res.data && res.data.message ? res.data.message : '');
					var d = res.data || {};
					if (d.redirect && d.cart_url) {
						window.location.href = d.cart_url;
						return;
					}
					replaceFragments(d.fragments);
					// Let WooCommerce and the theme (e.g. Flatsome's cart popup) react as they do for a normal add to cart.
					if (window.jQuery) {
						window.jQuery(document.body).trigger('added_to_cart', [d.fragments, d.cart_hash]);
					}
					document.body.dispatchEvent(new CustomEvent('rtf:added', { detail: { routine: btn.getAttribute('data-routine') } }));
					if (done) done.hidden = false;
				})
				.catch(function (err) {
					if (!foot) return;
					var p = document.createElement('p');
					p.className = 'rtf__error';
					p.setAttribute('role', 'alert');
					p.textContent = (err && err.message) || root.getAttribute('data-error');
					foot.appendChild(p);
				})
				.then(function () {
					btn.classList.remove('is-loading');
					btn.removeAttribute('aria-busy');
				});
		});

		update(null);
	}

	function boot() {
		document.querySelectorAll('.rtf').forEach(init);
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', boot);
	} else {
		boot();
	}
	// Flatsome UX Builder / AJAX-loaded content.
	document.addEventListener('rtf:init', boot);
})();
