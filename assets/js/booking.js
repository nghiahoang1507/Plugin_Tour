/**
 * Tour Booking – front end (no dependencies).
 */
(function () {
	'use strict';

	var CFG = window.TBK || {};
	var I18N = CFG.i18n || {};

	/* ------------------------------------------------------------------ utils */

	function $(sel, ctx) { return (ctx || document).querySelector(sel); }
	function $$(sel, ctx) { return Array.prototype.slice.call((ctx || document).querySelectorAll(sel)); }

	function post(action, data) {
		var body = data instanceof FormData ? data : new FormData();
		if (!(data instanceof FormData) && data) {
			Object.keys(data).forEach(function (k) { body.append(k, data[k]); });
		}
		body.append('action', action);
		return fetch(CFG.ajaxUrl, { method: 'POST', body: body, credentials: 'same-origin' })
			.then(function (r) {
				return r.json().catch(function () { return { success: false, data: { message: I18N.error } }; });
			});
	}

	function debounce(fn, ms) {
		var t;
		return function () {
			var args = arguments, self = this;
			clearTimeout(t);
			t = setTimeout(function () { fn.apply(self, args); }, ms);
		};
	}

	function pad(n) { return (n < 10 ? '0' : '') + n; }
	function ymd(d) { return d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate()); }
	function esc(s) {
		return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
			return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
		});
	}

	var compactFmt = null;
	function compact(n) {
		try {
			if (!compactFmt) {
				compactFmt = new Intl.NumberFormat(document.documentElement.lang || undefined, { notation: 'compact', maximumFractionDigits: 1 });
			}
			return compactFmt.format(n);
		} catch (e) {
			return n >= 1e6 ? (Math.round(n / 1e5) / 10) + 'M' : (n >= 1e3 ? Math.round(n / 1e3) + 'K' : String(n));
		}
	}

	function seatsText(n) {
		return n === 1 ? I18N.oneSeatLeft : String(I18N.seatsLeft || '%d').replace('%d', n);
	}

	function showMessage(form, text, ok) {
		var el = $('[data-tbk-message]', form);
		if (!el) { return; }
		el.textContent = text || '';
		el.hidden = !text;
		el.classList.toggle('is-success', !!ok);
	}

	function isMobile() { return window.matchMedia('(max-width: 1024px)').matches; }

	/* -------------------------------------------------------------- steppers */

	function initSteppers(scope, onChange) {
		$$('.tbk-stepper', scope).forEach(function (st) {
			var input = $('input', st);
			$$('[data-step]', st).forEach(function (btn) {
				btn.addEventListener('click', function () {
					var step = parseInt(btn.getAttribute('data-step'), 10);
					var min = parseInt(input.min || '0', 10);
					var max = parseInt(input.max || '99', 10);
					var v = Math.min(max, Math.max(min, (parseInt(input.value, 10) || 0) + step));
					input.value = v;
					input.dispatchEvent(new Event('change', { bubbles: true }));
				});
			});
			input.addEventListener('change', function () {
				var min = parseInt(input.min || '0', 10);
				var max = parseInt(input.max || '99', 10);
				var v = parseInt(input.value, 10);
				if (isNaN(v) || v < min) { v = min; }
				if (v > max) { v = max; }
				input.value = v;
				refreshStepper(st);
				if (onChange) { onChange(); }
			});
			refreshStepper(st);
		});
	}

	function refreshStepper(st) {
		var input = $('input', st);
		var v = parseInt(input.value, 10) || 0;
		var down = $('[data-step="-1"]', st);
		var up = $('[data-step="1"]', st);
		if (down) { down.disabled = v <= parseInt(input.min || '0', 10); }
		if (up) { up.disabled = v >= parseInt(input.max || '99', 10); }
	}

	/* ------------------------------------------------------------- rooms */

	function roomsLeftText(n) {
		return n === 1 ? I18N.oneRoomLeft : String(I18N.roomsLeft || '%d').replace('%d', n);
	}

	function nightsText(n) {
		return n === 1 ? I18N.forOneNight : String(I18N.forNights || '%d').replace('%d', n);
	}

	function stepperHtml(name, value, min, max, label) {
		return '<div class="tbk-stepper tbk-stepper--mini"><div class="tbk-stepper__ctrl">' +
			'<button type="button" class="tbk-stepper__btn" data-step="-1" aria-label="−">−</button>' +
			'<input type="number" inputmode="numeric" name="' + name + '" value="' + value + '" min="' + min + '" max="' + max + '" aria-label="' + esc(label) + '">' +
			'<button type="button" class="tbk-stepper__btn" data-step="1" aria-label="+">+</button></div></div>';
	}

	/**
	 * Render room rows (rooms[ID] and beds[ID] inputs) into a box.
	 */
	function renderRooms(box, data, onChange, showHotel) {
		var rooms = data.rooms || [];
		if (!rooms.length) {
			box.innerHTML = '<p class="tbk-muted tbk-roomlist__hint">' + esc(I18N.noRooms) + '</p>';
			return;
		}
		var html = '';
		rooms.forEach(function (r) {
			var soldOut = r.left !== null && r.left <= 0;
			var meta = [String(I18N.sleeps || '%d').replace('%d', r.maxAdults + r.maxChildren)];
			if (r.beds) { meta.push(r.beds); }
			if (r.size) { meta.push(r.size + ' m²'); }
			html += '<div class="tbk-room' + (soldOut ? ' is-soldout' : '') + '" data-room="' + r.id + '" data-max-beds="' + (r.maxBeds || 0) + '">' +
				(r.image ? '<img class="tbk-room__img" src="' + esc(r.image) + '" alt="" loading="lazy">' : '<span class="tbk-room__img"></span>') +
				'<div class="tbk-room__info"><strong>' + esc(r.name) + '</strong>' +
				(showHotel ? '<small>' + esc(r.hotel) + '</small>' : '') +
				'<small>' + esc(meta.join(' · ')) + '</small>' +
				'<span class="tbk-room__price">' + (soldOut ? esc(I18N.soldOut) : esc(r.totalLabel) + ' <small>' + esc(nightsText(data.nights)) + '</small>') + '</span>' +
				(!soldOut && r.left <= 3 ? '<small class="tbk-room__left">' + esc(roomsLeftText(r.left)) + '</small>' : '') +
				'</div>' +
				(soldOut ? '' : stepperHtml('rooms[' + r.id + ']', 0, 0, r.left, r.name)) +
				(r.maxBeds && !soldOut ? '<div class="tbk-room__beds" hidden><span>' + esc(I18N.extraBed) + (r.bedPrice ? ' <small>' + esc(r.bedPrice) + ' / ' + esc(I18N.night) + '</small>' : '') + '</span>' + stepperHtml('beds[' + r.id + ']', 0, 0, r.maxBeds, I18N.extraBed) + '</div>' : '') +
				'</div>';
		});
		box.innerHTML = html;
		initSteppers(box, function () {
			$$('.tbk-room', box).forEach(function (row) {
				var q = $('input[name^="rooms"]', row);
				var beds = $('.tbk-room__beds', row);
				if (!q || !beds) { return; }
				var n = parseInt(q.value, 10) || 0;
				var bi = $('input', beds);
				beds.hidden = n === 0;
				bi.max = (parseInt(row.getAttribute('data-max-beds'), 10) || 0) * n;
				if ((parseInt(bi.value, 10) || 0) > parseInt(bi.max, 10)) { bi.value = bi.max; }
				refreshStepper($('.tbk-stepper', beds));
			});
			row_changed(box);
			if (onChange) { onChange(); }
		});
	}

	function row_changed(box) {
		$$('.tbk-room', box).forEach(function (row) {
			var q = $('input[name^="rooms"]', row);
			row.classList.toggle('is-selected', !!q && (parseInt(q.value, 10) || 0) > 0);
		});
	}

	function roomsSelected(box) {
		return $$('input[name^="rooms"]', box).some(function (i) { return (parseInt(i.value, 10) || 0) > 0; });
	}

	function summaryHtml(q) {
		var html = '';
		q.lines.forEach(function (l) {
			html += '<div class="tbk-summary__line"><span>' + esc(l.label) + ' × ' + esc(l.qty) + '</span><span>' + esc(l.amount) + '</span></div>';
		});
		html += '<div class="tbk-summary__total"><span>' + esc(I18N.total) + '</span><span>' + esc(q.totalLabel) + '</span></div>';
		if (q.payMode === 'deposit') {
			html += '<div class="tbk-summary__due"><span>' + esc(I18N.payNow) + '</span><span>' + esc(q.dueNow) + '</span></div>';
			html += '<div class="tbk-summary__line"><span>' + esc(I18N.balance) + '</span><span>' + esc(q.balance) + '</span></div>';
		}
		return html;
	}

	function bindSheet(widget) {
		$$('[data-tbk-open]', widget.root).forEach(function (b) { b.addEventListener('click', function () { widget.open(); }); });
		$$('[data-tbk-close]', widget.root).forEach(function (b) { b.addEventListener('click', function () { widget.close(); }); });
		document.addEventListener('keydown', function (e) { if (e.key === 'Escape') { widget.close(); } });
	}

	function openSheet(widget) {
		widget.root.classList.add('is-open');
		document.body.classList.add('tbk-sheet-open');
	}

	function closeSheet(widget) {
		if (!widget.root.classList.contains('is-open')) { return; }
		widget.root.classList.remove('is-open');
		document.body.classList.remove('tbk-sheet-open');
	}

	/* -------------------------------------------------------- booking widget */

	function BookingWidget(root) {
		this.root = root;
		this.cfg = JSON.parse(root.getAttribute('data-config') || '{}');
		this.form = $('[data-tbk-form="scheduled"]', root);
		this.privateForm = $('[data-tbk-form="private"]', root);
		this.cache = {};
		this.departure = null;
		this.month = this.cfg.initialMonth || CFG.today.slice(0, 7);
		this.quoteSeq = 0;
		this.init();
	}

	BookingWidget.prototype.init = function () {
		var self = this;

		// Tabs (scheduled / private).
		$$('[data-tbk-tab]', this.root).forEach(function (tab) {
			tab.addEventListener('click', function () {
				var name = tab.getAttribute('data-tbk-tab');
				$$('[data-tbk-tab]', self.root).forEach(function (t) {
					var on = t === tab;
					t.classList.toggle('is-active', on);
					t.setAttribute('aria-selected', on ? 'true' : 'false');
				});
				$$('[data-tbk-form]', self.root).forEach(function (f) {
					f.hidden = f.getAttribute('data-tbk-form') !== name;
				});
			});
		});

		// Mobile sheet.
		$$('[data-tbk-open]', this.root).forEach(function (b) { b.addEventListener('click', function () { self.open(); }); });
		$$('[data-tbk-close]', this.root).forEach(function (b) { b.addEventListener('click', function () { self.close(); }); });
		document.addEventListener('keydown', function (e) { if (e.key === 'Escape') { self.close(); } });

		if (this.form) {
			this.cal = $('[data-tbk-cal]', this.form);
			this.roomsStep = $('[data-tbk-tour-rooms]', this.form);
			$('[data-cal-prev]', this.cal).addEventListener('click', function () { self.shiftMonth(-1); });
			$('[data-cal-next]', this.cal).addEventListener('click', function () { self.shiftMonth(1); });
			this.quoteDebounced = debounce(function () { self.quote(); }, 250);
			initSteppers(this.form, function () { self.applyLimits(); self.quoteDebounced(); });
			this.form.addEventListener('change', function (e) {
				if (!e.target.closest('.tbk-stepper')) { self.quoteDebounced(); }
			});
			this.form.addEventListener('submit', function (e) { e.preventDefault(); self.book(); });
			this.loadMonth(this.month);
			this.applyLimits();
		}

		if (this.privateForm) {
			initSteppers(this.privateForm);
			this.privateForm.addEventListener('submit', function (e) { e.preventDefault(); self.request(); });
		}
	};

	BookingWidget.prototype.open = function () {
		this.root.classList.add('is-open');
		document.body.classList.add('tbk-sheet-open');
	};

	BookingWidget.prototype.close = function () {
		if (!this.root.classList.contains('is-open')) { return; }
		this.root.classList.remove('is-open');
		document.body.classList.remove('tbk-sheet-open');
	};

	BookingWidget.prototype.shiftMonth = function (delta) {
		var p = this.month.split('-');
		var d = new Date(parseInt(p[0], 10), parseInt(p[1], 10) - 1 + delta, 1);
		this.loadMonth(d.getFullYear() + '-' + pad(d.getMonth() + 1));
	};

	BookingWidget.prototype.loadMonth = function (month) {
		var self = this;
		if (month < CFG.today.slice(0, 7)) { month = CFG.today.slice(0, 7); }
		this.month = month;
		if (this.cache[month]) {
			this.renderCalendar();
			return Promise.resolve(this.cache[month]);
		}
		this.cal.classList.add('is-loading');
		this.renderCalendar();
		return post('tbk_departures', { tour_id: this.cfg.tourId, month: month }).then(function (res) {
			self.cal.classList.remove('is-loading');
			self.cache[month] = res && res.success ? res.data.departures : [];
			if (self.month === month) { self.renderCalendar(); }
			return self.cache[month];
		});
	};

	BookingWidget.prototype.renderCalendar = function () {
		var self = this;
		var p = this.month.split('-');
		var year = parseInt(p[0], 10), mon = parseInt(p[1], 10) - 1;
		var first = new Date(year, mon, 1);
		var days = new Date(year, mon + 1, 0).getDate();
		var start = parseInt(CFG.startOfWeek, 10) || 0;
		var offset = (first.getDay() - start + 7) % 7;
		var deps = this.cache[this.month] || [];
		var byDate = {};
		deps.forEach(function (d) { (byDate[d.date] = byDate[d.date] || []).push(d); });

		$('[data-cal-label]', this.cal).textContent = (CFG.months ? CFG.months[mon] : (mon + 1)) + ' ' + year;
		$('[data-cal-prev]', this.cal).disabled = this.month <= CFG.today.slice(0, 7);

		var html = '';
		for (var i = 0; i < 7; i++) {
			html += '<span class="tbk-cal__dow" aria-hidden="true">' + esc(CFG.weekdays ? CFG.weekdays[(start + i) % 7] : '') + '</span>';
		}
		for (var b = 0; b < offset; b++) { html += '<span></span>'; }
		for (var day = 1; day <= days; day++) {
			var date = ymd(new Date(year, mon, day));
			var list = byDate[date] || [];
			// Prefer a bookable departure when there are several on one day.
			var dep = list.filter(function (d) { return d.state === 'open' || d.state === 'few'; })[0] || list[0];
			var cls = 'tbk-cal__day';
			var label = date;
			var inner = '<span>' + day + '</span>';
			var attrs = '';
			if (date === CFG.today) { cls += ' is-today'; }
			if (dep) {
				var bookable = dep.state === 'open' || dep.state === 'few';
				cls += bookable ? ' is-available' + (dep.state === 'few' ? ' is-few' : '') : ' is-' + dep.state;
				inner += '<small>' + (bookable ? esc(compact(dep.prices.adult)) : esc(dep.state === 'full' ? I18N.full : I18N.closed)) + '</small>';
				label = dep.dateLabel + ' – ' + (bookable ? dep.priceLabel + ', ' + seatsText(dep.seatsLeft) : (dep.state === 'full' ? I18N.full : I18N.closed));
				if (bookable) { attrs = ' data-dep="' + dep.id + '"'; }
				if (this.departure && this.departure.id === dep.id) { cls += ' is-selected'; }
			}
			html += '<button type="button" class="' + cls + '"' + attrs + (attrs ? '' : ' disabled') + ' aria-label="' + esc(label) + '">' + inner + '</button>';
		}
		var grid = $('[data-cal-grid]', this.cal);
		grid.innerHTML = html;
		$$('[data-dep]', grid).forEach(function (btn) {
			btn.addEventListener('click', function () {
				var id = parseInt(btn.getAttribute('data-dep'), 10);
				self.select(deps.filter(function (d) { return d.id === id; })[0]);
			});
		});
		var empty = $('[data-cal-empty]', this.cal);
		var hasBookable = deps.some(function (d) { return d.state === 'open' || d.state === 'few'; });
		empty.hidden = this.cal.classList.contains('is-loading') || hasBookable;
		empty.textContent = this.cal.classList.contains('is-loading') ? I18N.loading : I18N.noDepartures;
	};

	BookingWidget.prototype.select = function (dep) {
		if (!dep) { return; }
		this.departure = dep;
		this.form.elements.departure_id.value = dep.id;
		var sel = $('[data-tbk-selected]', this.form);
		sel.innerHTML = '<strong>' + esc(dep.dateLabel) + (dep.time ? ' · ' + esc(dep.time) : '') + (dep.label ? ' · ' + esc(dep.label) : '') + '</strong><span>' + esc(seatsText(dep.seatsLeft)) + '</span>';
		sel.hidden = false;
		var labels = dep.priceLabels || {};
		$$('[data-unit]', this.form).forEach(function (el) {
			var t = el.getAttribute('data-unit');
			if (labels[t]) { el.textContent = labels[t]; }
		});
		$('[data-tbk-contact]', this.form).hidden = false;
		$('[data-tbk-submit]', this.form).disabled = false;
		this.renderCalendar();
		this.applyLimits();
		if (this.roomsStep) {
			this.loadTourRooms();
		} else {
			this.quote();
		}
	};

	/** Load hotel rooms offered with this tour for the selected departure. */
	BookingWidget.prototype.loadTourRooms = function () {
		var self = this;
		var box = $('[data-tbk-rooms]', this.roomsStep);
		var stay = $('[data-tbk-stay]', this.roomsStep);
		box.innerHTML = '<p class="tbk-muted tbk-roomlist__hint">' + esc(I18N.loading) + '</p>';
		post('tbk_hotel_rooms', { tour_id: this.cfg.tourId, departure_id: this.departure.id }).then(function (res) {
			if (res && res.success) {
				stay.textContent = res.data.stayLabel || '';
				stay.hidden = !res.data.stayLabel;
				renderRooms(box, res.data, function () { self.quoteDebounced(); }, true);
			} else {
				box.innerHTML = '<p class="tbk-muted tbk-roomlist__hint">' + esc((res && res.data && res.data.message) || I18N.error) + '</p>';
			}
			self.quote();
		});
	};

	/** Selects a departure from outside (departures table). */
	BookingWidget.prototype.pick = function (id, date) {
		var self = this;
		this.loadMonth(date.slice(0, 7)).then(function (list) {
			var dep = (list || []).filter(function (d) { return d.id === id; })[0];
			if (dep) { self.select(dep); }
			if (isMobile() && self.root.classList.contains('has-mobile-bar')) {
				self.open();
			} else {
				self.root.scrollIntoView({ behavior: 'smooth', block: 'start' });
			}
		});
	};

	BookingWidget.prototype.guestCounts = function (form) {
		var f = form || this.form;
		return {
			adults: parseInt(f.elements.adults.value, 10) || 0,
			children: parseInt(f.elements.children.value, 10) || 0,
			infants: parseInt(f.elements.infants.value, 10) || 0
		};
	};

	/** Keep +/- buttons within seats left and max guests. */
	BookingWidget.prototype.applyLimits = function () {
		var max = this.cfg.maxGuests || 99;
		if (this.departure) { max = Math.min(max, this.departure.seatsLeft); }
		var c = this.guestCounts();
		var total = c.adults + c.children + c.infants;
		$$('.tbk-stepper[data-guest]', this.form).forEach(function (st) {
			var up = $('[data-step="1"]', st);
			var input = $('input', st);
			var v = parseInt(input.value, 10) || 0;
			up.disabled = total >= max || v >= parseInt(input.max || '99', 10);
		});
	};

	BookingWidget.prototype.quote = function () {
		var self = this;
		if (!this.form) { return; }
		var seq = ++this.quoteSeq;
		var data = new FormData(this.form);
		['name', 'phone', 'email', 'note', 'tbk_hp'].forEach(function (k) { data.delete(k); });
		post('tbk_quote', data).then(function (res) {
			if (seq !== self.quoteSeq || !res || !res.success) { return; }
			self.renderSummary(res.data);
		});
	};

	BookingWidget.prototype.renderSummary = function (q) {
		var box = $('[data-tbk-summary]', this.form);
		box.innerHTML = summaryHtml(q);

		var dep = $('[data-tbk-deposit]', this.form);
		if (dep) { dep.textContent = q.depositLabel; }

		var submit = $('[data-tbk-submit]', this.form);
		var hasDep = !!this.departure;
		submit.disabled = !hasDep || (q.errors && q.errors.length > 0);
		showMessage(this.form, hasDep && q.errors && q.errors.length ? q.errors.join(' ') : '');

		var barPrice = $('[data-tbk-bar-price]', this.root);
		var barLabel = $('[data-tbk-bar-label]', this.root);
		if (barPrice && hasDep) {
			barPrice.textContent = q.payMode === 'deposit' ? q.dueNow : q.totalLabel;
			if (barLabel) { barLabel.textContent = q.payMode === 'deposit' ? I18N.payNow : I18N.total; }
			var openBtn = $('[data-tbk-open]', this.root);
			if (openBtn) { openBtn.textContent = I18N.book; }
		}
	};

	BookingWidget.prototype.validateContact = function (form) {
		var ok = true;
		['name', 'phone', 'email'].forEach(function (n) {
			var el = form.elements[n];
			var wrap = el.closest('.tbk-input');
			var valid = el.value.trim() !== '' && (n !== 'email' || /^\S+@\S+\.\S+$/.test(el.value.trim()));
			if (wrap) { wrap.classList.toggle('has-error', !valid); }
			if (!valid && ok) { el.focus(); ok = false; }
		});
		return ok;
	};

	BookingWidget.prototype.book = function () {
		var self = this;
		var form = this.form;
		if (!this.departure) {
			showMessage(form, I18N.chooseDate);
			return;
		}
		var contact = $('[data-tbk-contact]', form);
		if (contact.hidden) { contact.hidden = false; }
		if (!this.validateContact(form)) { return; }
		var btn = $('[data-tbk-submit]', form);
		btn.classList.add('is-loading');
		btn.textContent = I18N.booking;
		showMessage(form, '');
		post('tbk_book', new FormData(form)).then(function (res) {
			if (res && res.success && res.data.redirect) {
				window.location.href = res.data.redirect;
				return;
			}
			btn.classList.remove('is-loading');
			btn.textContent = I18N.book;
			showMessage(form, (res && res.data && res.data.message) || I18N.error);
			// Seats may have changed: refresh the calendar.
			delete self.cache[self.month];
			self.loadMonth(self.month);
		}).catch(function () {
			btn.classList.remove('is-loading');
			btn.textContent = I18N.book;
			showMessage(form, I18N.error);
		});
	};

	BookingWidget.prototype.request = function () {
		var form = this.privateForm;
		if (!form.elements.date.value) {
			form.elements.date.focus();
			return;
		}
		if (!this.validateContact(form)) { return; }
		var btn = $('button[type="submit"]', form);
		var label = btn.textContent;
		btn.classList.add('is-loading');
		btn.textContent = I18N.booking;
		post('tbk_request', new FormData(form)).then(function (res) {
			btn.classList.remove('is-loading');
			btn.textContent = label;
			if (res && res.success) {
				showMessage(form, res.data.message, true);
				form.reset();
				if (res.data.redirect) {
					setTimeout(function () { window.location.href = res.data.redirect; }, 1800);
				}
			} else {
				showMessage(form, (res && res.data && res.data.message) || I18N.error);
			}
		});
	};

	/* ------------------------------------------------------------- gallery */

	function initGallery(root) {
		var links = $$('.tbk-gallery__item', root);
		if (!links.length) { return; }
		var urls = links.map(function (a) { return a.getAttribute('href'); });
		var alts = links.map(function (a) { var img = $('img', a); return img ? img.alt : ''; });
		var idx = 0, box = null, lastFocus = null;

		function render() {
			$('img', box).src = urls[idx];
			$('img', box).alt = alts[idx] || '';
			$('.tbk-lightbox__count', box).textContent = (idx + 1) + ' / ' + urls.length;
		}
		function go(d) { idx = (idx + d + urls.length) % urls.length; render(); }
		function keys(e) {
			if (e.key === 'Escape') { close(); }
			if (e.key === 'ArrowRight') { go(1); }
			if (e.key === 'ArrowLeft') { go(-1); }
		}
		function close() {
			if (!box) { return; }
			box.remove();
			box = null;
			document.removeEventListener('keydown', keys);
			document.body.style.overflow = '';
			if (lastFocus) { lastFocus.focus(); }
		}
		function open(i) {
			idx = i;
			lastFocus = document.activeElement;
			box = document.createElement('div');
			box.className = 'tbk-lightbox';
			box.setAttribute('role', 'dialog');
			box.setAttribute('aria-modal', 'true');
			box.innerHTML = '<img alt=""><button type="button" class="tbk-lightbox__close" aria-label="Close">×</button>' +
				(urls.length > 1 ? '<button type="button" class="tbk-lightbox__prev" aria-label="Previous">‹</button><button type="button" class="tbk-lightbox__next" aria-label="Next">›</button>' : '') +
				'<span class="tbk-lightbox__count"></span>';
			document.body.appendChild(box);
			document.body.style.overflow = 'hidden';
			render();
			$('.tbk-lightbox__close', box).addEventListener('click', close);
			if (urls.length > 1) {
				$('.tbk-lightbox__prev', box).addEventListener('click', function () { go(-1); });
				$('.tbk-lightbox__next', box).addEventListener('click', function () { go(1); });
			}
			box.addEventListener('click', function (e) { if (e.target === box) { close(); } });
			var x0 = null;
			box.addEventListener('touchstart', function (e) { x0 = e.touches[0].clientX; }, { passive: true });
			box.addEventListener('touchend', function (e) {
				if (x0 === null) { return; }
				var dx = e.changedTouches[0].clientX - x0;
				if (Math.abs(dx) > 40) { go(dx < 0 ? 1 : -1); }
				x0 = null;
			});
			document.addEventListener('keydown', keys);
			$('.tbk-lightbox__close', box).focus();
		}
		links.forEach(function (a, i) {
			a.addEventListener('click', function (e) { e.preventDefault(); open(i); });
		});
		var all = $('[data-tbk-gallery-open]', root);
		if (all) { all.addEventListener('click', function () { open(0); }); }
	}

	/* ---------------------------------------------------------- hotel widget */

	function HotelWidget(root) {
		this.root = root;
		this.cfg = JSON.parse(root.getAttribute('data-config') || '{}');
		this.form = $('[data-tbk-form="hotel"]', root);
		this.rooms = $('[data-tbk-rooms]', this.form);
		this.seq = 0;
		this.loaded = false;
		this.init();
	}

	HotelWidget.prototype.open = function () { openSheet(this); };
	HotelWidget.prototype.close = function () { closeSheet(this); };

	HotelWidget.prototype.init = function () {
		var self = this;
		var f = this.form;
		bindSheet(this);
		this.quoteDebounced = debounce(function () { self.quote(); }, 250);
		initSteppers(f, function () { self.quoteDebounced(); });
		f.elements.check_in.addEventListener('change', function () { self.datesChanged(true); });
		f.elements.check_out.addEventListener('change', function () { self.datesChanged(false); });
		f.addEventListener('change', function (e) {
			if (e.target.name === 'pay_mode') { self.quoteDebounced(); }
		});
		f.addEventListener('submit', function (e) { e.preventDefault(); self.book(); });
		if (f.elements.check_in.value && f.elements.check_out.value) {
			this.datesChanged(false);
		}
	};

	HotelWidget.prototype.datesChanged = function (fromCheckIn) {
		var f = this.form;
		var inV = f.elements.check_in.value;
		var outEl = f.elements.check_out;
		if (inV) {
			var min = new Date(inV + 'T12:00:00');
			min.setDate(min.getDate() + Math.max(1, this.cfg.minNights || 1));
			outEl.min = ymd(min);
			if (fromCheckIn && (!outEl.value || outEl.value <= inV)) { outEl.value = ymd(min); }
		}
		if (inV && outEl.value && outEl.value > inV) {
			this.loadRooms();
		}
	};

	HotelWidget.prototype.loadRooms = function () {
		var self = this;
		var f = this.form;
		var stay = $('[data-tbk-stay]', f);
		this.rooms.innerHTML = '<p class="tbk-muted tbk-roomlist__hint">' + esc(I18N.loading) + '</p>';
		post('tbk_hotel_rooms', { hotel_id: this.cfg.hotelId, check_in: f.elements.check_in.value, check_out: f.elements.check_out.value }).then(function (res) {
			if (res && res.success) {
				stay.textContent = res.data.stayLabel;
				stay.hidden = false;
				renderRooms(self.rooms, res.data, function () { self.quoteDebounced(); }, false);
				self.loaded = true;
				if (self.pending) {
					self.addRoom(self.pending);
					self.pending = null;
				}
			} else {
				stay.hidden = true;
				self.rooms.innerHTML = '<p class="tbk-message">' + esc((res && res.data && res.data.message) || I18N.error) + '</p>';
				self.loaded = false;
			}
			self.quote();
		});
	};

	HotelWidget.prototype.addRoom = function (id) {
		var input = $('input[name="rooms[' + id + ']"]', this.rooms);
		if (!input) { return; }
		var btn = input.parentNode.querySelector('[data-step="1"]');
		if (btn && !btn.disabled && (parseInt(input.value, 10) || 0) === 0) { btn.click(); }
		var row = input.closest('.tbk-room');
		if (row) { row.scrollIntoView({ behavior: 'smooth', block: 'nearest' }); }
	};

	/** "Select room" button on a room card. */
	HotelWidget.prototype.pickRoom = function (id) {
		if (isMobile() && this.root.classList.contains('has-mobile-bar')) {
			this.open();
		} else {
			this.root.scrollIntoView({ behavior: 'smooth', block: 'start' });
		}
		if (this.loaded) {
			this.addRoom(id);
		} else {
			this.pending = id;
			this.form.elements.check_in.focus();
		}
	};

	HotelWidget.prototype.quote = function () {
		var self = this;
		var seq = ++this.seq;
		var data = new FormData(this.form);
		['name', 'phone', 'email', 'note', 'tbk_hp'].forEach(function (k) { data.delete(k); });
		post('tbk_hotel_quote', data).then(function (res) {
			if (seq !== self.seq || !res || !res.success) { return; }
			var q = res.data;
			var has = roomsSelected(self.rooms);
			$('[data-tbk-summary]', self.form).innerHTML = has ? summaryHtml(q) : '';
			var dep = $('[data-tbk-deposit]', self.form);
			if (dep) { dep.textContent = q.depositLabel; }
			$('[data-tbk-contact]', self.form).hidden = !has;
			$('[data-tbk-submit]', self.form).disabled = !has || q.errors.length > 0;
			showMessage(self.form, has && q.errors.length ? q.errors.join(' ') : '');
			var barPrice = $('[data-tbk-bar-price]', self.root);
			var barLabel = $('[data-tbk-bar-label]', self.root);
			if (barPrice && has) {
				barPrice.textContent = q.payMode === 'deposit' ? q.dueNow : q.totalLabel;
				if (barLabel) { barLabel.textContent = q.payMode === 'deposit' ? I18N.payNow : I18N.total; }
				var openBtn = $('[data-tbk-open]', self.root);
				if (openBtn) { openBtn.textContent = I18N.bookRooms; }
			}
		});
	};

	HotelWidget.prototype.book = function () {
		var self = this;
		var form = this.form;
		if (!BookingWidget.prototype.validateContact(form)) { return; }
		var btn = $('[data-tbk-submit]', form);
		var label = btn.textContent;
		btn.classList.add('is-loading');
		btn.textContent = I18N.booking;
		showMessage(form, '');
		post('tbk_hotel_book', new FormData(form)).then(function (res) {
			if (res && res.success && res.data.redirect) {
				window.location.href = res.data.redirect;
				return;
			}
			btn.classList.remove('is-loading');
			btn.textContent = label;
			showMessage(form, (res && res.data && res.data.message) || I18N.error);
			self.loadRooms();
		}).catch(function () {
			btn.classList.remove('is-loading');
			btn.textContent = label;
			showMessage(form, I18N.error);
		});
	};

	/* ---------------------------------------------------------------- misc */

	function initItinerary() {
		$$('[data-tbk-expand-all]').forEach(function (btn) {
			btn.addEventListener('click', function () {
				var wrap = btn.closest('.tbk-itinerary');
				var items = $$('details', wrap);
				var anyClosed = items.some(function (d) { return !d.open; });
				items.forEach(function (d) { d.open = anyClosed; });
				btn.textContent = anyClosed ? btn.getAttribute('data-collapse') : btn.getAttribute('data-expand');
			});
		});
	}

	function initFilters() {
		$$('[data-tbk-filter-toggle]').forEach(function (btn) {
			btn.addEventListener('click', function () {
				var box = btn.closest('.tbk-filters');
				var open = !box.classList.contains('is-open');
				box.classList.toggle('is-open', open);
				btn.setAttribute('aria-expanded', open ? 'true' : 'false');
			});
		});
		$$('[data-tbk-autosubmit]').forEach(function (sel) {
			sel.addEventListener('change', function () {
				// Drop empty params to keep URLs clean.
				var form = sel.form;
				$$('select, input', form).forEach(function (el) { if (!el.value) { el.disabled = true; } });
				form.submit();
			});
		});
	}

	function initPassengers() {
		$$('[data-tbk-passengers]').forEach(function (form) {
			form.addEventListener('submit', function (e) {
				e.preventDefault();
				var missing = $$('input[required]', form).filter(function (i) { return !i.value.trim(); });
				if (missing.length) {
					missing[0].focus();
					missing.forEach(function (i) { i.closest('.tbk-input').classList.add('has-error'); });
					return;
				}
				var btn = $('button[type="submit"]', form);
				btn.classList.add('is-loading');
				post('tbk_save_passengers', new FormData(form)).then(function (res) {
					btn.classList.remove('is-loading');
					showMessage(form, (res && res.data && res.data.message) || I18N.error, res && res.success);
				});
			});
		});
	}

	function init() {
		var widgets = $$('[data-tbk-booking]').map(function (el) { return new BookingWidget(el); });

		$$('[data-tbk-pick]').forEach(function (btn) {
			btn.addEventListener('click', function () {
				var target = widgets.filter(function (w) { return !!w.form; })[0];
				if (target) {
					target.pick(parseInt(btn.getAttribute('data-tbk-pick'), 10), btn.getAttribute('data-date'));
				}
			});
		});

		var hotels = $$('[data-tbk-hotel]').map(function (el) { return new HotelWidget(el); });
		$$('[data-tbk-pick-room]').forEach(function (btn) {
			btn.addEventListener('click', function () {
				if (hotels[0]) { hotels[0].pickRoom(parseInt(btn.getAttribute('data-tbk-pick-room'), 10)); }
			});
		});

		$$('[data-tbk-gallery]').forEach(initGallery);
		initItinerary();
		initFilters();
		initPassengers();
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', init);
	} else {
		init();
	}
})();
