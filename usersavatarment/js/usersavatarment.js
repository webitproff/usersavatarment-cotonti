/**
 * Avatars, covers and photo galleries for users plugin for Cotonti v1.+, PHP v8.5+, MySQL-8.4+
 *
 * Filename: usersavatarment.js
 *
 * Path:     plugins/usersavatarment/js/usersavatarment.js
 * Purpose:  Upload widget (vanilla JS, no dependencies): drag&drop, clipboard paste, camera capture,
 *           in-browser crop dialog (pan, wheel/pinch zoom, rotate), client-side resize + WebP encoding
 *           (a 12 MB phone photo becomes a ~200 KB upload), upload progress with cancel, gallery grid
 *           (primary image, captions, reorder by drag or buttons, delete), lightbox and toasts.
 *           If the browser cannot decode a file (e.g. HEIC outside Safari) the original is sent
 *           and converted by the server.
 *
 * Source and updates   https://github.com/webitproff/usersavatarment-cotonti
 *
 * Date: Nov 27, 2026
 *
 * @package usersavatarment
 * @version 2.1.0
 * @author webitproff
 * @copyright Copyright (c) webitproff 2026 | https://github.com/webitproff
 * @license BSD
 */
(function () {
	'use strict';

	const ICONS = {
		upload: '<path d="M12 16V4M7 9l5-5 5 5M4 20h16"/>',
		camera: '<path d="M4 8h3l2-3h6l2 3h3v11H4z"/><circle cx="12" cy="13" r="3.5"/>',
		trash: '<path d="M4 7h16M9 7V4h6v3M6 7l1 13h10l1-13M10 11v6M14 11v6"/>',
		star: '<path d="M12 3l2.7 5.6 6.1.9-4.4 4.3 1 6.1L12 17l-5.4 2.9 1-6.1L3.2 9.5l6.1-.9z"/>',
		left: '<path d="M15 5l-7 7 7 7"/>',
		right: '<path d="M9 5l7 7-7 7"/>',
		pencil: '<path d="M4 20l1-5L16 4l4 4L9 19zM14 6l4 4"/>',
		rotl: '<path d="M4 12a8 8 0 1 0 3-6.2M4 4v5h5"/>',
		rotr: '<path d="M20 12a8 8 0 1 1-3-6.2M20 4v5h-5"/>'
	};

	const clamp = (v, a, b) => Math.min(b, Math.max(a, v));

	function paintIcons(root) {
		root.querySelectorAll('[data-icon]').forEach((el) => {
			if (!el.firstChild && ICONS[el.dataset.icon]) {
				el.innerHTML = '<svg viewBox="0 0 24 24" aria-hidden="true">' + ICONS[el.dataset.icon] + '</svg>';
			}
		});
	}

	function parseRatio(r) {
		const m = /^(\d+):(\d+)$/.exec(r || '');
		return m ? Number(m[1]) / Number(m[2]) : null;
	}

	function makeCanvas(w, h) {
		const c = document.createElement('canvas');
		c.width = Math.max(1, Math.round(w));
		c.height = Math.max(1, Math.round(h));
		return c;
	}

	/** Decodes a File into {src, w, h}; EXIF orientation is applied by the browser. Returns null if impossible. */
	async function decode(file) {
		try {
			if ('createImageBitmap' in window) {
				const bmp = await createImageBitmap(file, { imageOrientation: 'from-image' });
				return { src: bmp, w: bmp.width, h: bmp.height };
			}
		} catch (e) { /* try <img> */ }
		const url = URL.createObjectURL(file);
		try {
			const img = new Image();
			img.src = url;
			await img.decode();
			const c = makeCanvas(img.naturalWidth, img.naturalHeight);
			c.getContext('2d').drawImage(img, 0, 0);
			return { src: c, w: c.width, h: c.height };
		} catch (e) {
			return null;
		} finally {
			URL.revokeObjectURL(url);
		}
	}

	function rotate(img, dir) {
		const c = makeCanvas(img.h, img.w);
		const x = c.getContext('2d');
		x.translate(c.width / 2, c.height / 2);
		x.rotate(dir * Math.PI / 2);
		x.drawImage(img.src, -img.w / 2, -img.h / 2);
		return { src: c, w: c.width, h: c.height };
	}

	/** High quality downscale of a source rectangle (step-down by halves avoids aliasing). */
	function drawScaled(src, sx, sy, sw, sh, ow, oh) {
		let cur = src, cx = sx, cy = sy, cw = sw, ch = sh;
		while (cw / 2 > ow && ch / 2 > oh) {
			const step = makeCanvas(cw / 2, ch / 2);
			const sctx = step.getContext('2d');
			sctx.imageSmoothingQuality = 'high';
			sctx.drawImage(cur, cx, cy, cw, ch, 0, 0, step.width, step.height);
			cur = step; cx = 0; cy = 0; cw = step.width; ch = step.height;
		}
		const out = makeCanvas(ow, oh);
		const ctx = out.getContext('2d');
		ctx.imageSmoothingQuality = 'high';
		ctx.drawImage(cur, cx, cy, cw, ch, 0, 0, out.width, out.height);
		return out;
	}

	function toBlob(canvas, type, q) {
		return new Promise((resolve) => canvas.toBlob(resolve, type, q));
	}

	/** WebP if the browser can encode it, JPEG on a white background otherwise. */
	async function encode(canvas, q) {
		let blob = await toBlob(canvas, 'image/webp', q);
		if (blob && blob.type === 'image/webp') return blob;
		const flat = makeCanvas(canvas.width, canvas.height);
		const x = flat.getContext('2d');
		x.fillStyle = '#fff';
		x.fillRect(0, 0, flat.width, flat.height);
		x.drawImage(canvas, 0, 0);
		blob = await toBlob(flat, 'image/jpeg', 0.9);
		return blob;
	}

	class Uam {
		constructor(root) {
			this.root = root;
			this.cfg = JSON.parse(root.dataset.uam);
			this.name = root.dataset.uamName || '';
			this.cards = {};
			this.last = null;
			this.busy = false;
			this.tpl = {
				item: root.querySelector('[data-uam-tpl="item"]'),
				queue: root.querySelector('[data-uam-tpl="queue"]')
			};
			this.toasts = root.querySelector('[data-uam-toasts]');
			this.lightbox = root.querySelector('[data-uam-lightbox]');
			this.cropEl = root.querySelector('[data-uam-crop]');
			paintIcons(root);
			this.initCards();
			this.initHero();
			this.initLightbox();
			this.initPaste();
		}

		t(key, vars) {
			let s = (this.cfg.i18n && this.cfg.i18n[key]) || key;
			Object.keys(vars || {}).forEach((k) => { s = s.replace('{' + k + '}', vars[k]); });
			return s;
		}

		toast(msg, kind) {
			const el = document.createElement('div');
			el.className = 'uam-toast' + (kind ? ' is-' + kind : '');
			el.textContent = msg;
			this.toasts.appendChild(el);
			setTimeout(() => el.remove(), kind === 'error' ? 7000 : 3500);
		}

		url(action) {
			const base = this.cfg.endpoint;
			return base + (base.indexOf('?') >= 0 ? '&' : '?') + 'a=' + encodeURIComponent(action);
		}

		/** POST with CSRF token; returns {promise, abort}. */
		request(action, fields, onProgress) {
			const fd = new FormData();
			fd.append('x', this.cfg.token);
			fd.append('uid', this.cfg.uid);
			Object.keys(fields).forEach((k) => {
				const v = fields[k];
				if (v instanceof Blob) fd.append(k, v, fields.filename || 'image.webp');
				else if (k !== 'filename') fd.append(k, v);
			});
			const xhr = new XMLHttpRequest();
			const promise = new Promise((resolve, reject) => {
				xhr.open('POST', this.url(action));
				xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
				xhr.upload.onprogress = (e) => { if (e.lengthComputable && onProgress) onProgress(e.loaded / e.total); };
				xhr.onload = () => {
					let j = null;
					try { j = JSON.parse(xhr.responseText); } catch (e) { /* not JSON */ }
					if (j && j.ok) resolve(j);
					else reject(new Error((j && j.message) || this.t('network')));
				};
				xhr.onerror = () => reject(new Error(this.t('network')));
				xhr.onabort = () => reject(Object.assign(new Error('abort'), { aborted: true }));
				xhr.send(fd);
			});
			return { promise, abort: () => xhr.abort() };
		}

		/* ---------- cards ---------- */

		initCards() {
			this.cfg.types.forEach((type) => {
				const el = this.root.querySelector('[data-uam-type="' + type.code + '"]');
				if (!el) return;
				const card = {
					type, el, items: type.items || [],
					grid: el.querySelector('[data-uam-grid]'),
					counter: el.querySelector('[data-uam-counter]'),
					input: el.querySelector('[data-uam-input]'),
					camInput: el.querySelector('[data-uam-camera-input]'),
					camBtn: el.querySelector('[data-uam-camera]'),
					drop: el.querySelector('[data-uam-drop]'),
					queue: el.querySelector('[data-uam-queue]')
				};
				this.cards[type.code] = card;
				if (type.max > 1) card.input.multiple = true;
				if (window.matchMedia && window.matchMedia('(pointer: coarse)').matches) card.camBtn.hidden = false;

				el.querySelector('[data-uam-choose]').addEventListener('click', (e) => { e.stopPropagation(); card.input.click(); });
				card.camBtn.addEventListener('click', (e) => { e.stopPropagation(); card.camInput.click(); });
				card.drop.addEventListener('click', () => card.input.click());
				card.drop.addEventListener('keydown', (e) => {
					if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); card.input.click(); }
				});
				[card.input, card.camInput].forEach((inp) => inp.addEventListener('change', () => {
					const files = Array.from(inp.files || []);
					inp.value = '';
					this.intake(card, files);
				}));
				['dragenter', 'dragover'].forEach((ev) => card.drop.addEventListener(ev, (e) => {
					if (e.dataTransfer && Array.from(e.dataTransfer.types || []).indexOf('Files') >= 0) {
						e.preventDefault();
						card.drop.classList.add('is-over');
					}
				}));
				['dragleave', 'drop'].forEach((ev) => card.drop.addEventListener(ev, () => card.drop.classList.remove('is-over')));
				card.drop.addEventListener('drop', (e) => {
					if (!e.dataTransfer || !e.dataTransfer.files.length) return;
					e.preventDefault();
					this.intake(card, Array.from(e.dataTransfer.files));
				});
				['pointerenter', 'focusin'].forEach((ev) => el.addEventListener(ev, () => { this.last = card; }));

				this.bindGrid(card);
				this.render(card);
			});
		}

		render(card) {
			const { type, grid } = card;
			grid.innerHTML = '';
			grid.classList.toggle('is-single', type.max <= 1);
			card.items.forEach((it) => {
				const node = this.tpl.item.content.firstElementChild.cloneNode(true);
				node.dataset.id = it.id;
				const img = node.querySelector('.uam-item-img');
				img.src = it.thumb;
				img.alt = it.alt || type.title;
				if (type.max <= 1) {
					['left', 'right', 'primary', 'caption'].forEach((a) => node.querySelector('[data-act="' + a + '"]').remove());
					node.draggable = false;
				} else {
					node.querySelector('.uam-item-badge').hidden = !it.active;
					if (it.active) node.querySelector('[data-act="primary"]').disabled = true;
				}
				node.querySelector('.uam-item-caption').textContent = it.alt || '';
				node.querySelector('.uam-item-meta').textContent = it.w + '×' + it.h + ' · ' + Math.max(1, Math.round(it.size / 1024)) + ' KB';
				grid.appendChild(node);
			});
			paintIcons(grid);
			if (type.max > 1) {
				card.counter.hidden = false;
				card.counter.textContent = this.t('counter', { n: card.items.length, max: type.max });
			} else {
				card.counter.hidden = true;
			}
			this.updateHero();
		}

		bindGrid(card) {
			const { grid, type } = card;
			grid.addEventListener('click', (e) => {
				const btn = e.target.closest('[data-act]');
				if (!btn || btn.disabled) return;
				const node = btn.closest('.uam-item');
				const id = Number(node.dataset.id);
				const idx = card.items.findIndex((i) => i.id === id);
				const it = card.items[idx];
				if (!it) return;
				switch (btn.dataset.act) {
					case 'view': this.openLightbox(it.url, it.alt); break;
					case 'delete': this.remove(card, it); break;
					case 'primary': this.simple(card, 'primary', { id }); break;
					case 'left': this.move(card, idx, idx - 1); break;
					case 'right': this.move(card, idx, idx + 1); break;
					case 'caption': this.editCaption(card, node, it); break;
				}
			});
			if (type.max <= 1) return;
			let dragId = null;
			grid.addEventListener('dragstart', (e) => {
				const node = e.target.closest('.uam-item');
				if (!node) return;
				dragId = Number(node.dataset.id);
				node.classList.add('is-dragging');
				e.dataTransfer.effectAllowed = 'move';
				e.dataTransfer.setData('text/plain', String(dragId));
			});
			grid.addEventListener('dragend', () => {
				dragId = null;
				grid.querySelectorAll('.is-dragging,.is-target').forEach((n) => n.classList.remove('is-dragging', 'is-target'));
			});
			grid.addEventListener('dragover', (e) => {
				const node = e.target.closest('.uam-item');
				if (dragId === null || !node) return;
				e.preventDefault();
				grid.querySelectorAll('.is-target').forEach((n) => n.classList.remove('is-target'));
				node.classList.add('is-target');
			});
			grid.addEventListener('drop', (e) => {
				const node = e.target.closest('.uam-item');
				if (dragId === null || !node) return;
				e.preventDefault();
				const from = card.items.findIndex((i) => i.id === dragId);
				const to = card.items.findIndex((i) => i.id === Number(node.dataset.id));
				dragId = null;
				if (from >= 0 && to >= 0 && from !== to) this.move(card, from, to);
			});
		}

		apply(card, res) {
			Object.keys(this.cards).forEach((code) => {
				if (res.items && res.items[code]) {
					this.cards[code].items = res.items[code];
					this.render(this.cards[code]);
				}
			});
		}

		async simple(card, action, fields) {
			if (this.busy) return;
			this.busy = true;
			try {
				this.apply(card, await this.request(action, fields).promise);
			} catch (err) {
				this.toast(err.message, 'error');
			} finally {
				this.busy = false;
			}
		}

		move(card, from, to) {
			if (to < 0 || to >= card.items.length) return;
			const order = card.items.map((i) => i.id);
			order.splice(to, 0, order.splice(from, 1)[0]);
			this.simple(card, 'sort', { type: card.type.code, ids: order.join(',') });
		}

		remove(card, it) {
			if (!window.confirm(this.t('confirm'))) return;
			this.simple(card, 'delete', { id: it.id }).then(() => this.toast(this.t('deleted'), 'ok'));
		}

		editCaption(card, node, it) {
			const cap = node.querySelector('.uam-item-caption');
			const input = document.createElement('input');
			input.type = 'text';
			input.maxLength = 160;
			input.className = 'form-control form-control-sm';
			input.placeholder = this.t('captionph');
			input.value = it.alt || '';
			cap.textContent = '';
			cap.appendChild(input);
			input.focus();
			let done = false;
			const finish = (save) => {
				if (done) return;
				done = true;
				if (save && input.value !== (it.alt || '')) this.simple(card, 'caption', { id: it.id, alt: input.value });
				else this.render(card);
			};
			input.addEventListener('keydown', (e) => {
				if (e.key === 'Enter') { e.preventDefault(); finish(true); }
				if (e.key === 'Escape') finish(false);
			});
			input.addEventListener('blur', () => finish(true));
		}

		/* ---------- intake and upload ---------- */

		initPaste() {
			document.addEventListener('paste', (e) => {
				const files = e.clipboardData && Array.from(e.clipboardData.files || []).filter((f) => f.type.indexOf('image/') === 0);
				if (!files || !files.length) return;
				const tag = (e.target && e.target.tagName) || '';
				if (tag === 'INPUT' || tag === 'TEXTAREA' || (e.target && e.target.isContentEditable)) return;
				const card = this.last || this.cards[Object.keys(this.cards)[0]];
				if (card) { e.preventDefault(); this.intake(card, files); }
			});
		}

		async intake(card, files) {
			files = files.filter(Boolean);
			if (!files.length) return;
			const type = card.type;
			if (type.max <= 1) {
				files = files.slice(0, 1);
			} else {
				const room = type.max - card.items.length;
				if (room <= 0) { this.toast(this.t('quota', { max: type.max }), 'error'); return; }
				if (files.length > room) { this.toast(this.t('quota', { max: type.max }), 'error'); files = files.slice(0, room); }
			}
			card.drop.classList.add('is-busy');
			for (const f of files) await this.processOne(card, f);
			card.drop.classList.remove('is-busy');
		}

		async processOne(card, file) {
			const type = card.type;
			const extOk = /\.(jpe?g|jfif|png|webp|gif|bmp|avif|heic|heif|tiff?)$/i.test(file.name || '');
			if (file.type.indexOf('image/') !== 0 && !extOk) { this.toast(this.t('notimage'), 'error'); return; }
			if (file.size > this.cfg.maxBytes) {
				this.toast(this.t('toolarge', { max: Math.round(this.cfg.maxBytes / 1048576) }), 'error');
				return;
			}

			const row = this.tpl.queue.content.firstElementChild.cloneNode(true);
			const bar = row.querySelector('.progress-bar');
			const state = row.querySelector('.uam-q-state');
			row.querySelector('.uam-q-name').textContent = file.name || 'image';
			card.queue.appendChild(row);
			let req = null;
			let cancelled = false;
			row.querySelector('.btn-close').addEventListener('click', () => { cancelled = true; if (req) req.abort(); row.remove(); });

			try {
				state.textContent = this.t('optimizing');
				const img = await decode(file);
				let blob = file;
				let filename = file.name || 'image';

				if (img) {
					const q = this.cfg.quality;
					const ratio = parseRatio(type.ratio);
					if (ratio) {
						blob = await this.crop(img, type);
						if (!blob) { row.remove(); return; }
					} else {
						const scale = Math.min(1, type.width / img.w, type.height / img.h);
						const out = drawScaled(img.src, 0, 0, img.w, img.h, Math.round(img.w * scale), Math.round(img.h * scale));
						blob = await encode(out, q);
					}
					if (!blob) throw new Error(this.t('notimage'));
					filename = 'image.' + (blob.type === 'image/webp' ? 'webp' : 'jpg');
				} else {
					state.textContent = this.t('server');
				}

				if (cancelled) return;
				state.textContent = this.t('uploading');
				req = this.request('upload', { type: type.code, file: blob, filename }, (p) => { bar.style.width = Math.round(p * 100) + '%'; });
				const res = await req.promise;
				bar.style.width = '100%';
				this.apply(card, res);
				this.toast(this.t(res.duplicate ? 'dup' : 'saved'), res.duplicate ? '' : 'ok');
			} catch (err) {
				if (!err.aborted) this.toast(err.message, 'error');
			} finally {
				row.remove();
			}
		}

		/* ---------- crop dialog ---------- */

		crop(img, type) {
			return new Promise((resolve) => {
				const m = this.cropEl;
				const stage = m.querySelector('[data-uam-stage]');
				const cv = stage.querySelector('canvas');
				const ctx = cv.getContext('2d');
				const zoom = m.querySelector('[data-uam-zoom]');
				const ratio = parseRatio(type.ratio) || 1;
				const round = type.shape === 'circle' && Math.abs(ratio - 1) < 0.01;
				const ac = new AbortController();
				const opt = { signal: ac.signal };
				const pointers = new Map();
				let src = img;
				let W = 0, H = 0, dpr = 1, frame = null, s = 1, minS = 1, tx = 0, ty = 0;

				m.querySelector('[data-uam-crop-title]').textContent = type.title;
				m.hidden = false;
				paintIcons(m);

				const constrain = () => {
					s = clamp(s, minS, minS * 6);
					tx = clamp(tx, frame.x + frame.w - src.w * s, frame.x);
					ty = clamp(ty, frame.y + frame.h - src.h * s, frame.y);
				};
				const draw = () => {
					ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
					ctx.fillStyle = '#111';
					ctx.fillRect(0, 0, W, H);
					ctx.imageSmoothingQuality = 'high';
					ctx.drawImage(src.src, tx, ty, src.w * s, src.h * s);
					ctx.fillStyle = 'rgba(0,0,0,.55)';
					ctx.beginPath();
					ctx.rect(0, 0, W, H);
					if (round) ctx.ellipse(frame.x + frame.w / 2, frame.y + frame.h / 2, frame.w / 2, frame.h / 2, 0, 0, Math.PI * 2);
					else ctx.rect(frame.x, frame.y, frame.w, frame.h);
					ctx.fill('evenodd');
					ctx.strokeStyle = 'rgba(255,255,255,.85)';
					ctx.lineWidth = 1.5;
					ctx.beginPath();
					if (round) ctx.ellipse(frame.x + frame.w / 2, frame.y + frame.h / 2, frame.w / 2, frame.h / 2, 0, 0, Math.PI * 2);
					else ctx.rect(frame.x, frame.y, frame.w, frame.h);
					ctx.stroke();
					if (!round) {
						ctx.strokeStyle = 'rgba(255,255,255,.3)';
						ctx.lineWidth = 1;
						ctx.beginPath();
						for (let i = 1; i < 3; i++) {
							ctx.moveTo(frame.x + frame.w * i / 3, frame.y); ctx.lineTo(frame.x + frame.w * i / 3, frame.y + frame.h);
							ctx.moveTo(frame.x, frame.y + frame.h * i / 3); ctx.lineTo(frame.x + frame.w, frame.y + frame.h * i / 3);
						}
						ctx.stroke();
					}
				};
				const syncZoom = () => { zoom.value = String(Math.round((s / minS - 1) / 5 * 100)); };
				const layout = () => {
					const r = stage.getBoundingClientRect();
					W = r.width; H = r.height; dpr = window.devicePixelRatio || 1;
					cv.width = Math.round(W * dpr); cv.height = Math.round(H * dpr);
					const pad = 24;
					let fw = W - pad * 2;
					let fh = fw / ratio;
					if (fh > H - pad * 2) { fh = H - pad * 2; fw = fh * ratio; }
					frame = { x: (W - fw) / 2, y: (H - fh) / 2, w: fw, h: fh };
					minS = Math.max(fw / src.w, fh / src.h);
					s = minS;
					tx = frame.x + (fw - src.w * s) / 2;
					ty = frame.y + (fh - src.h * s) / 2;
					constrain(); syncZoom(); draw();
				};
				const zoomAt = (cx, cy, ns) => {
					ns = clamp(ns, minS, minS * 6);
					tx = cx - (cx - tx) * (ns / s);
					ty = cy - (cy - ty) * (ns / s);
					s = ns;
					constrain(); syncZoom(); draw();
				};
				const point = (e) => { const r = stage.getBoundingClientRect(); return { x: e.clientX - r.left, y: e.clientY - r.top }; };

				stage.addEventListener('pointerdown', (e) => {
					stage.setPointerCapture(e.pointerId);
					pointers.set(e.pointerId, point(e));
					stage.classList.add('is-grabbing');
				}, opt);
				stage.addEventListener('pointermove', (e) => {
					if (!pointers.has(e.pointerId)) return;
					const prev = pointers.get(e.pointerId);
					const cur = point(e);
					if (pointers.size === 1) {
						tx += cur.x - prev.x; ty += cur.y - prev.y;
						constrain(); draw();
					} else if (pointers.size === 2) {
						const other = Array.from(pointers.entries()).find((p) => p[0] !== e.pointerId)[1];
						const d0 = Math.hypot(prev.x - other.x, prev.y - other.y);
						const d1 = Math.hypot(cur.x - other.x, cur.y - other.y);
						if (d0 > 0) zoomAt((cur.x + other.x) / 2, (cur.y + other.y) / 2, s * d1 / d0);
					}
					pointers.set(e.pointerId, cur);
				}, opt);
				const up = (e) => { pointers.delete(e.pointerId); if (!pointers.size) stage.classList.remove('is-grabbing'); };
				stage.addEventListener('pointerup', up, opt);
				stage.addEventListener('pointercancel', up, opt);
				stage.addEventListener('wheel', (e) => {
					e.preventDefault();
					const p = point(e);
					zoomAt(p.x, p.y, s * Math.exp(-e.deltaY * 0.0015));
				}, { signal: ac.signal, passive: false });
				zoom.addEventListener('input', () => {
					zoomAt(frame.x + frame.w / 2, frame.y + frame.h / 2, minS * (1 + 5 * Number(zoom.value) / 100));
				}, opt);
				m.querySelectorAll('[data-uam-rot]').forEach((b) => b.addEventListener('click', () => {
					src = rotate(src, Number(b.dataset.uamRot));
					layout();
				}, opt));

				const close = (result) => {
					ac.abort();
					m.hidden = true;
					resolve(result);
				};
				m.querySelectorAll('[data-uam-crop-cancel]').forEach((b) => b.addEventListener('click', () => close(null), opt));
				m.addEventListener('mousedown', (e) => { if (e.target === m) close(null); }, opt);
				document.addEventListener('keydown', (e) => {
					if (e.key === 'Escape') close(null);
					if (e.key === 'Enter' && e.target.tagName !== 'BUTTON') m.querySelector('[data-uam-crop-ok]').click();
				}, opt);
				m.querySelector('[data-uam-crop-ok]').addEventListener('click', async () => {
					const sx = clamp((frame.x - tx) / s, 0, src.w - 1);
					const sy = clamp((frame.y - ty) / s, 0, src.h - 1);
					const sw = Math.min(frame.w / s, src.w - sx);
					const sh = Math.min(frame.h / s, src.h - sy);
					const ow = Math.max(1, Math.min(Math.round(sw), type.width, Math.floor(type.height * ratio)));
					const oh = Math.max(1, Math.round(ow / ratio));
					const out = drawScaled(src.src, sx, sy, sw, sh, ow, oh);
					close(await encode(out, this.cfg.quality));
				}, opt);

				window.addEventListener('resize', layout, opt);
				requestAnimationFrame(layout);
				m.querySelector('[data-uam-crop-ok]').focus();
			});
		}

		/* ---------- hero, lightbox ---------- */

		initHero() {
			this.hero = this.root.querySelector('[data-uam-hero]');
			this.root.querySelectorAll('[data-uam-pick]').forEach((b) => {
				const card = this.cards[b.dataset.uamPick];
				if (!card) { b.hidden = true; return; }
				b.addEventListener('click', () => card.input.click());
			});
			this.updateHero();
		}

		updateHero() {
			if (!this.hero) return;
			const av = this.cards.avatar;
			const cv = this.cards.cover;
			if (!av && !cv) return;
			this.hero.hidden = false;
			const coverImg = this.hero.querySelector('[data-uam-hero-cover]');
			const item = cv && cv.items[0];
			coverImg.hidden = !item;
			if (item) coverImg.src = item.url;
			const slot = this.hero.querySelector('[data-uam-hero-avatar]');
			if (!av) { slot.innerHTML = ''; return; }
			const a = av.items[0];
			slot.innerHTML = '';
			if (a) {
				const im = document.createElement('img');
				im.className = 'uam-img uam-avatar uam-shape-' + av.type.shape;
				im.src = a.thumb;
				im.alt = this.name;
				slot.appendChild(im);
			} else {
				const sp = document.createElement('span');
				let h = 0;
				for (const ch of this.name) h = (h * 31 + ch.charCodeAt(0)) % 360;
				sp.className = 'uam-initials uam-shape-' + av.type.shape;
				sp.style.setProperty('--uam-hue', String(h));
				const parts = Array.from(this.name.split(/[\s._-]+/).filter(Boolean));
				const first = Array.from(parts[0] || '?')[0];
				const second = parts.length > 1 ? Array.from(parts[parts.length - 1])[0] : (Array.from(parts[0] || '')[1] || '');
				sp.textContent = (first + second).toUpperCase();
				slot.appendChild(sp);
			}
		}

		initLightbox() {
			const lb = this.lightbox;
			if (!lb) return;
			const close = () => { lb.hidden = true; lb.querySelector('img').src = ''; };
			lb.addEventListener('click', (e) => { if (e.target !== lb.querySelector('img')) close(); });
			document.addEventListener('keydown', (e) => { if (e.key === 'Escape' && !lb.hidden) close(); });
		}

		openLightbox(url, alt) {
			const img = this.lightbox.querySelector('img');
			img.src = url;
			img.alt = alt || '';
			this.lightbox.hidden = false;
		}
	}

	function init() {
		document.querySelectorAll('[data-uam]').forEach((root) => {
			if (!root.__uam) root.__uam = new Uam(root);
		});
	}

	if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init);
	else init();
})();
