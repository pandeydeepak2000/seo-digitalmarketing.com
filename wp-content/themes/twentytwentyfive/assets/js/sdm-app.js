/* SEO Digital Marketing — front-end interactions (vanilla, ~4KB, deferred). */
(function () {
	'use strict';
	var d = document, w = window, root = d.documentElement;
	var reduce = w.matchMedia && w.matchMedia('(prefers-reduced-motion: reduce)').matches;
	root.classList.add('sdm-js');

	function $(s, c) { return (c || d).querySelector(s); }
	function $$(s, c) { return Array.prototype.slice.call((c || d).querySelectorAll(s)); }

	/* ---------- Header: scrolled state + mobile menu ---------- */
	var header = $('.sdm-header');
	var toggle = $('.sdm-mobile-toggle');
	if (toggle && header) {
		toggle.addEventListener('click', function () {
			var open = header.classList.toggle('sdm-mobile-open');
			toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
		});
	}

	/* ---------- Progress bar, back-to-top, sticky share (one rAF scroll handler) ---------- */
	var bar = d.createElement('div');
	bar.className = 'sdm-progress';
	d.body.appendChild(bar);
	var topBtn = d.createElement('button');
	topBtn.className = 'sdm-top';
	topBtn.type = 'button';
	topBtn.setAttribute('aria-label', 'Back to top');
	topBtn.innerHTML = '&#8593;';
	topBtn.addEventListener('click', function () { w.scrollTo({ top: 0, behavior: reduce ? 'auto' : 'smooth' }); });
	d.body.appendChild(topBtn);
	var article = $('.sdm-article');
	var share = $('.sdm-share');
	var ticking = false;
	function onScroll() {
		var y = w.scrollY || w.pageYOffset;
		var max, p;
		if (article) {
			var r = article.getBoundingClientRect();
			max = r.height - w.innerHeight * 0.6;
			p = Math.min(1, Math.max(0, -r.top / (max > 0 ? max : 1)));
		} else {
			max = root.scrollHeight - w.innerHeight;
			p = max > 0 ? y / max : 0;
		}
		bar.style.transform = 'scaleX(' + p.toFixed(4) + ')';
		if (header) { header.classList.toggle('is-scrolled', y > 10); }
		topBtn.classList.toggle('is-visible', y > 900);
		if (share) { share.classList.toggle('is-visible', y > 500); }
		ticking = false;
	}
	w.addEventListener('scroll', function () { if (!ticking) { ticking = true; w.requestAnimationFrame(onScroll); } }, { passive: true });
	onScroll();

	/* ---------- Scroll reveal ---------- */
	$$('.sdm-query-wrap .wp-block-post').forEach(function (el, i) {
		el.setAttribute('data-reveal', '');
		el.style.setProperty('--sdm-delay', ((i % 3) * 0.08) + 's');
	});
	$$('.sdm-article > h2, .sdm-article > .sdm-key-takeaways, .sdm-article > table, .sdm-article > blockquote, .sdm-related-card, .sdm-author-box, .sdm-cta-band, .sdm-footer-grid > div, .sdm-section-head').forEach(function (el, i) {
		el.setAttribute('data-reveal', '');
		if (el.classList.contains('sdm-related-card') || el.parentNode.classList.contains('sdm-footer-grid')) {
			el.style.setProperty('--sdm-delay', ((i % 4) * 0.08) + 's');
		}
	});
	var revealEls = $$('[data-reveal]');
	if ('IntersectionObserver' in w && !reduce) {
		var io = new IntersectionObserver(function (entries) {
			entries.forEach(function (e) {
				if (e.isIntersecting) { e.target.classList.add('is-in'); io.unobserve(e.target); }
			});
		}, { rootMargin: '0px 0px -8% 0px', threshold: 0.08 });
		revealEls.forEach(function (el) { io.observe(el); });
	} else {
		revealEls.forEach(function (el) { el.classList.add('is-in'); });
	}

	/* ---------- Hero rotating keyword ---------- */
	var rot = $('.sdm-rotator');
	if (rot && !reduce) {
		var words = $$('span', rot), idx = 0;
		setInterval(function () {
			var cur = words[idx];
			idx = (idx + 1) % words.length;
			var next = words[idx];
			cur.classList.remove('is-active');
			cur.classList.add('is-leaving');
			next.classList.remove('is-leaving');
			next.classList.add('is-active');
			setTimeout(function () { cur.classList.remove('is-leaving'); }, 750);
		}, 2400);
	}

	/* ---------- Animated counters ---------- */
	var counters = $$('[data-count]');
	if (counters.length) {
		var run = function (el) {
			var end = parseInt(el.getAttribute('data-count'), 10) || 0;
			var suffix = el.getAttribute('data-suffix') || '';
			if (reduce) { el.textContent = end + suffix; return; }
			var t0 = null, dur = 1400;
			var step = function (t) {
				if (!t0) { t0 = t; }
				var k = Math.min(1, (t - t0) / dur);
				el.textContent = Math.round(end * (1 - Math.pow(1 - k, 3))) + suffix;
				if (k < 1) { w.requestAnimationFrame(step); }
			};
			w.requestAnimationFrame(step);
		};
		if ('IntersectionObserver' in w) {
			var co = new IntersectionObserver(function (entries) {
				entries.forEach(function (e) { if (e.isIntersecting) { run(e.target); co.unobserve(e.target); } });
			});
			counters.forEach(function (el) { co.observe(el); });
		} else { counters.forEach(run); }
	}

	/* ---------- Table of contents with scroll-spy ---------- */
	var tocWrap = $('.sdm-toc-wrap');
	if (tocWrap && article) {
		var heads = $$('h2[id]', article).filter(function (h) { return !h.closest('.sdm-key-takeaways'); });
		if (heads.length >= 3) {
			var nav = d.createElement('nav');
			nav.className = 'sdm-toc';
			nav.setAttribute('aria-label', 'Table of contents');
			var html = '<p class="sdm-toc-title" role="button" tabindex="0">On this page</p><ol>';
			heads.forEach(function (h) {
				html += '<li><a href="#' + h.id + '">' + h.textContent.replace(/[<>&]/g, '') + '</a></li>';
			});
			nav.innerHTML = html + '</ol>';
			tocWrap.appendChild(nav);
			var title = $('.sdm-toc-title', nav);
			var flip = function () { nav.classList.toggle('is-open'); };
			title.addEventListener('click', flip);
			title.addEventListener('keydown', function (e) { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); flip(); } });
			var links = $$('a', nav);
			if ('IntersectionObserver' in w) {
				var spy = new IntersectionObserver(function (entries) {
					entries.forEach(function (e) {
						if (e.isIntersecting) {
							links.forEach(function (a) { a.classList.toggle('is-active', a.getAttribute('href') === '#' + e.target.id); });
						}
					});
				}, { rootMargin: '-15% 0px -70% 0px' });
				heads.forEach(function (h) { spy.observe(h); });
			}
		}
	}

	/* ---------- Copy link + native share ---------- */
	$$('.s-copy').forEach(function (btn) {
		btn.addEventListener('click', function () {
			var url = btn.getAttribute('data-url') || w.location.href;
			var done = function () {
				btn.classList.add('is-copied');
				setTimeout(function () { btn.classList.remove('is-copied'); }, 1800);
			};
			if (navigator.share && w.matchMedia('(max-width: 760px)').matches) {
				navigator.share({ title: d.title, url: url }).catch(function () {});
			} else if (navigator.clipboard) {
				navigator.clipboard.writeText(url).then(done);
			}
		});
	});

	/* ---------- Search overlay ---------- */
	var overlay = $('.sdm-search-overlay');
	if (overlay) {
		var input = $('input', overlay);
		var open = function () { overlay.classList.add('is-open'); setTimeout(function () { input.focus(); }, 50); };
		var close = function () { overlay.classList.remove('is-open'); };
		$$('[data-sdm-search]').forEach(function (b) { b.addEventListener('click', open); });
		overlay.addEventListener('click', function (e) { if (e.target === overlay) { close(); } });
		d.addEventListener('keydown', function (e) {
			if (e.key === 'Escape') { close(); }
			if (e.key === '/' && !/input|textarea/i.test((d.activeElement || {}).tagName || '')) { e.preventDefault(); open(); }
		});
	}

	/* ---------- Outbound link tracking (GA4) ---------- */
	d.addEventListener('click', function (e) {
		var a = e.target.closest && e.target.closest('a[href^="http"]');
		if (!a || a.host === w.location.host || typeof w.gtag !== 'function') { return; }
		w.gtag('event', a.closest('.sdm-share') ? 'share' : 'click', { link_url: a.href, method: a.getAttribute('data-network') || undefined, outbound: true });
	});
})();
