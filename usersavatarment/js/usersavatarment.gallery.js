/**
 * Avatars, covers and photo galleries for users plugin for Cotonti v1.+, PHP v8.5+, MySQL-8.4+
 *
 * Filename: usersavatarment.gallery.js
 *
 * Path:     plugins/usersavatarment/js/usersavatarment.gallery.js
 * Purpose:  Public gallery behaviour: (1) the "carousel" template (big image, prev/next, swipe, keyboard,
 *           one-row thumbnail strip, caption, counter); (2) binds Fancybox (loaded by the THEME, not by this plugin) to the
 *           plugin galleries unless the setting "fancybox" is off. Fancybox may load after this script, so the binding waits for it (up to 4 s).
 *           If Fancybox is absent the links simply open the image in a new tab.
 *
 * Source and updates   https://github.com/webitproff/usersavatarment-cotonti
 *
 * Date: Nov 28, 2026
 *
 * @package usersavatarment
 * @version 2.1.0
 * @author webitproff
 * @copyright Copyright (c) webitproff 2026 | https://github.com/webitproff
 * @license BSD
 */
(function () {
	'use strict';

	function initCarousel(root) {
		if (root.__uamCarousel) return;
		root.__uamCarousel = true;
		const slides = Array.from(root.querySelectorAll('.uam-slide'));
		const thumbs = Array.from(root.querySelectorAll('[data-uam-thumb]'));
		const strip = root.querySelector('[data-uam-thumbs]');
		const counter = root.querySelector('[data-uam-counter]');
		const caption = root.querySelector('[data-uam-caption]');
		const stage = root.querySelector('.uam-carousel-stage');
		let index = Math.max(0, slides.findIndex((s) => s.classList.contains('is-active')));

		function preload(i) {
			const img = slides[(i + slides.length) % slides.length].querySelector('img');
			if (img && img.loading === 'lazy') img.loading = 'eager';
		}

		function go(n) {
			if (!slides.length) return;
			index = (n + slides.length) % slides.length;
			slides.forEach((s, k) => s.classList.toggle('is-active', k === index));
			thumbs.forEach((t, k) => {
				t.classList.toggle('is-active', k === index);
				t.setAttribute('aria-selected', k === index ? 'true' : 'false');
			});
			if (counter) counter.textContent = (index + 1) + ' / ' + slides.length;
			if (caption) caption.textContent = slides[index].getAttribute('data-caption') || '';
			if (strip && thumbs[index]) {
				strip.scrollTo({ left: thumbs[index].offsetLeft - (strip.clientWidth - thumbs[index].offsetWidth) / 2, behavior: 'smooth' });
			}
			preload(index + 1);
			preload(index - 1);
		}

		const prev = root.querySelector('[data-uam-prev]');
		const next = root.querySelector('[data-uam-next]');
		if (prev) prev.addEventListener('click', () => go(index - 1));
		if (next) next.addEventListener('click', () => go(index + 1));
		thumbs.forEach((t) => t.addEventListener('click', () => go(Number(t.dataset.uamThumb))));

		root.addEventListener('keydown', (e) => {
			if (e.target !== root) return;
			if (e.key === 'ArrowLeft') { e.preventDefault(); go(index - 1); }
			if (e.key === 'ArrowRight') { e.preventDefault(); go(index + 1); }
		});

		// swipe; a swipe must not open the lightbox
		let startX = null, startY = 0, swiped = false;
		stage.addEventListener('pointerdown', (e) => { startX = e.clientX; startY = e.clientY; swiped = false; });
		stage.addEventListener('pointerup', (e) => {
			if (startX === null) return;
			const dx = e.clientX - startX, dy = e.clientY - startY;
			startX = null;
			if (Math.abs(dx) > 40 && Math.abs(dx) > Math.abs(dy) * 1.5) {
				swiped = true;
				go(index + (dx < 0 ? 1 : -1));
			}
		});
		stage.addEventListener('pointercancel', () => { startX = null; });
		// links and images are natively draggable, which cancels the pointer sequence
		stage.addEventListener('dragstart', (e) => e.preventDefault());
		stage.addEventListener('click', (e) => {
			if (swiped) { e.preventDefault(); e.stopPropagation(); swiped = false; }
		}, true);

		go(index);
	}

	function bindFancybox() {
		let tries = 0;
		(function wait() {
			if (window.Fancybox && typeof window.Fancybox.bind === 'function') {
				window.Fancybox.bind('[data-fancybox^="uam-"]', {});
			} else if (tries++ < 40) {
				setTimeout(wait, 100);
			}
		})();
	}

	function init() {
		document.querySelectorAll('[data-uam-carousel]').forEach(initCarousel);
		if (document.querySelector('[data-uam-bind="1"]')) bindFancybox();
	}

	if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init);
	else init();
})();
