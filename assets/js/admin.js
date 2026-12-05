/**
 * Tour Booking – admin.
 */
(function ($) {
	'use strict';

	var A = window.TBKAdmin || {};
	var T = A.i18n || {};

	function esc(s) {
		return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
			return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
		});
	}

	function ajax(action, data) {
		return $.post(A.ajaxUrl, $.extend({ action: action, nonce: A.nonce }, data || {}));
	}

	/* -------------------------------------------------------------- tabs */
	$(document).on('click', '.tbk-tabs a', function (e) {
		e.preventDefault();
		var $a = $(this), $box = $a.closest('.tbk-metabox');
		$box.find('.tbk-tabs a').removeClass('is-active');
		$a.addClass('is-active');
		$box.find('.tbk-tab-panel').removeClass('is-active');
		$($a.attr('href')).addClass('is-active');
		try { window.sessionStorage.setItem('tbkTab', $a.attr('href')); } catch (err) {}
	});
	$(function () {
		try {
			var saved = window.sessionStorage.getItem('tbkTab');
			if (saved && $(saved).length) { $('.tbk-tabs a[href="' + saved + '"]').trigger('click'); }
		} catch (err) {}
	});

	/* ---------------------------------------------------------- repeater */
	function reindex($rep) {
		var key = $rep.data('key');
		$rep.find('.tbk-repeater-rows > .tbk-repeater-row').each(function (i) {
			$(this).find('[name]').each(function () {
				var re = new RegExp('^tbk\\[' + key + '\\]\\[[^\\]]+\\]');
				this.name = this.name.replace(re, 'tbk[' + key + '][' + i + ']');
			});
		});
	}
	$(document).on('click', '.tbk-repeater-add', function () {
		var $rep = $(this).closest('.tbk-repeater');
		var tpl = $rep.find('> .tbk-repeater-template').html();
		var idx = $rep.find('.tbk-repeater-rows > .tbk-repeater-row').length;
		var $row = $(tpl.replace(/__INDEX__/g, idx));
		$rep.find('> .tbk-repeater-rows').append($row);
		$row.find('input, textarea').first().trigger('focus');
	});
	$(document).on('click', '.tbk-repeater-remove', function () {
		var $rep = $(this).closest('.tbk-repeater');
		$(this).closest('.tbk-repeater-row').remove();
		reindex($rep);
	});
	$(function () {
		$('.tbk-repeater-rows').sortable({
			handle: '.tbk-repeater-handle',
			axis: 'y',
			update: function () { reindex($(this).closest('.tbk-repeater')); }
		});
	});

	/* ----------------------------------------------------------- gallery */
	function syncGallery($field) {
		var ids = $field.find('.tbk-gallery-preview li').map(function () { return $(this).data('id'); }).get();
		$field.find('.tbk-gallery-input').val(ids.join(','));
	}
	$(document).on('click', '.tbk-gallery-add', function (e) {
		e.preventDefault();
		var $field = $(this).closest('.tbk-field');
		var frame = wp.media({ title: T.chooseImages, button: { text: T.useImages }, multiple: 'add', library: { type: 'image' } });
		frame.on('select', function () {
			var $ul = $field.find('.tbk-gallery-preview');
			frame.state().get('selection').each(function (att) {
				var a = att.toJSON();
				if ($ul.find('li[data-id="' + a.id + '"]').length) { return; }
				var url = (a.sizes && a.sizes.thumbnail) ? a.sizes.thumbnail.url : a.url;
				$ul.append('<li data-id="' + a.id + '"><img src="' + esc(url) + '" alt=""><button type="button" class="tbk-gallery-remove" aria-label="×">×</button></li>');
			});
			syncGallery($field);
		});
		frame.open();
	});
	$(document).on('click', '.tbk-gallery-remove', function () {
		var $field = $(this).closest('.tbk-field');
		$(this).closest('li').remove();
		syncGallery($field);
	});
	$(function () {
		$('.tbk-gallery-preview').sortable({ update: function () { syncGallery($(this).closest('.tbk-field')); } });
	});

	/* -------------------------------------------------------- term image */
	$(document).on('click', '.tbk-term-image__pick', function (e) {
		e.preventDefault();
		var $w = $(this).closest('.tbk-term-image');
		var frame = wp.media({ title: T.chooseImage, multiple: false, library: { type: 'image' } });
		frame.on('select', function () {
			var a = frame.state().get('selection').first().toJSON();
			var url = (a.sizes && a.sizes.thumbnail) ? a.sizes.thumbnail.url : a.url;
			$w.find('input[type=hidden]').val(a.id);
			$w.find('.tbk-term-image__preview').html('<img src="' + esc(url) + '" alt="" width="80">');
		});
		frame.open();
	});
	$(document).on('click', '.tbk-term-image__remove', function () {
		var $w = $(this).closest('.tbk-term-image');
		$w.find('input[type=hidden]').val('');
		$w.find('.tbk-term-image__preview').empty();
	});
	// Clear the "add term" form image after ajax submit.
	$(document).ajaxComplete(function (ev, xhr, settings) {
		if (settings && settings.data && String(settings.data).indexOf('action=add-tag') !== -1) {
			$('#addtag .tbk-term-image input[type=hidden]').val('');
			$('#addtag .tbk-term-image__preview').empty();
		}
	});

	/* -------------------------------------------------------- departures */
	function Departures($root) {
		this.$root = $root;
		this.tour = $root.data('tour');
		this.bind();
		this.load();
	}

	Departures.prototype.msg = function (text, ok) {
		var $m = this.$root.find('.tbk-deps__msg');
		$m.text(text || '').toggleClass('is-error', ok === false);
		clearTimeout(this.msgT);
		if (text) { this.msgT = setTimeout(function () { $m.text(''); }, 6000); }
	};

	Departures.prototype.load = function () {
		var self = this;
		ajax('tbk_admin_departures', { tour_id: this.tour, scope: this.$root.find('.tbk-deps__scope').val() }).done(function (res) {
			self.render(res && res.success ? res.data.departures : []);
		});
	};

	Departures.prototype.statusLabel = function (s) { return T[s] || s; };

	Departures.prototype.render = function (rows) {
		var self = this;
		var $tb = this.$root.find('.tbk-deps__rows').empty();
		this.rows = {};
		if (!rows.length) {
			$tb.append('<tr><td colspan="10">' + esc(T.none) + '</td></tr>');
			return;
		}
		rows.forEach(function (r) {
			self.rows[r.id] = r;
			var prices = [r.price_adult, r.price_child, r.price_infant].map(function (p) { return p === '' ? '<span class="tbk-muted">–</span>' : esc(p); }).join(' / ');
			var load = r.capacity ? Math.min(100, Math.round((r.booked + r.held) / r.capacity * 100)) : 0;
			$tb.append(
				'<tr data-id="' + r.id + '" class="is-' + esc(r.status) + '">' +
				'<th class="check-column"><input type="checkbox" value="' + r.id + '"></th>' +
				'<td><strong>' + esc(r.dateLabel) + '</strong>' + (r.label ? '<br><small>' + esc(r.label) + '</small>' : '') + '</td>' +
				'<td>' + esc(r.time || '–') + '</td>' +
				'<td class="num">' + r.capacity + '<span class="tbk-meter"><span style="width:' + load + '%"></span></span></td>' +
				'<td class="num">' + r.booked + '</td>' +
				'<td class="num">' + r.held + '</td>' +
				'<td class="num"><strong>' + r.left + '</strong></td>' +
				'<td>' + prices + '<br><small class="tbk-muted">= ' + esc(r.effective) + '</small></td>' +
				'<td><span class="tbk-status tbk-status--dep-' + esc(r.status) + '">' + esc(self.statusLabel(r.status)) + '</span></td>' +
				'<td class="tbk-actions"><button type="button" class="button-link tbk-dep-edit">' + esc(T.edit) + '</button> · ' +
				'<a href="' + esc(r.bookingsUrl) + '">' + esc(T.bookings) + '</a> · ' +
				'<a href="' + esc(r.manifestUrl) + '">' + esc(T.manifest) + '</a> · ' +
				'<button type="button" class="button-link tbk-dep-delete">' + esc(T['delete']) + '</button></td>' +
				'</tr>'
			);
		});
	};

	Departures.prototype.editRow = function ($tr) {
		var r = this.rows[$tr.data('id')];
		var opt = function (v) { return '<option value="' + v + '"' + (r.status === v ? ' selected' : '') + '>' + esc(T[v] || v) + '</option>'; };
		$tr.addClass('is-editing').html(
			'<th></th>' +
			'<td><input type="date" name="start_date" value="' + esc(r.date) + '"><input type="text" name="label" value="' + esc(r.label) + '" placeholder="Label"></td>' +
			'<td><input type="time" name="start_time" value="' + esc(r.time) + '"></td>' +
			'<td class="num"><input type="number" min="0" name="capacity" value="' + r.capacity + '" class="small-text"></td>' +
			'<td class="num">' + r.booked + '</td><td class="num">' + r.held + '</td><td class="num">' + r.left + '</td>' +
			'<td class="tbk-price-inputs"><input type="text" name="price_adult" value="' + esc(r.price_adult) + '" placeholder="' + esc(T.tourPrice) + '">' +
			'<input type="text" name="price_child" value="' + esc(r.price_child) + '" placeholder="' + esc(T.tourPrice) + '">' +
			'<input type="text" name="price_infant" value="' + esc(r.price_infant) + '" placeholder="' + esc(T.tourPrice) + '"></td>' +
			'<td><select name="status">' + opt('open') + opt('closed') + opt('cancelled') + '</select></td>' +
			'<td class="tbk-actions"><button type="button" class="button button-primary button-small tbk-dep-save">' + esc(T.save) + '</button> ' +
			'<button type="button" class="button-link tbk-dep-cancel">' + esc(T.cancel) + '</button></td>'
		);
	};

	Departures.prototype.collect = function ($scope) {
		var data = {};
		$scope.find('input, select').each(function () {
			if (!this.name) { return; }
			if (this.type === 'checkbox') {
				if (!this.checked) { return; }
				var k = this.name.replace('[]', '');
				(data[k] = data[k] || []).push(this.value);
				return;
			}
			data[this.name] = this.value;
		});
		return data;
	};

	Departures.prototype.bind = function () {
		var self = this, $r = this.$root;
		$r.on('change', '.tbk-deps__scope', function () { self.load(); });
		$r.on('change', '.tbk-deps__all', function () { $r.find('.tbk-deps__rows input[type=checkbox]').prop('checked', this.checked); });
		$r.on('click', '.tbk-dep-edit', function () { self.editRow($(this).closest('tr')); });
		$r.on('click', '.tbk-dep-cancel', function () { self.load(); });
		$r.on('click', '.tbk-dep-save', function () {
			var $tr = $(this).closest('tr');
			var data = self.collect($tr);
			data.id = $tr.data('id');
			ajax('tbk_admin_departure_save', data).done(function (res) {
				if (res.success) { self.msg(T.saved); self.load(); } else { self.msg(res.data.message, false); }
			}).fail(function (x) { self.msg((x.responseJSON && x.responseJSON.data && x.responseJSON.data.message) || T.error, false); });
		});
		$r.on('click', '.tbk-dep-delete', function () {
			if (!window.confirm(T.confirmDelete)) { return; }
			ajax('tbk_admin_departure_delete', { id: $(this).closest('tr').data('id') }).done(function (res) {
				if (res.success) { self.load(); } else { self.msg(res.data.message, false); }
			}).fail(function (x) { self.msg((x.responseJSON && x.responseJSON.data && x.responseJSON.data.message) || T.error, false); });
		});
		$r.on('click', '.tbk-deps__apply', function () {
			var ids = $r.find('.tbk-deps__rows input[type=checkbox]:checked').map(function () { return this.value; }).get();
			var bulk = $r.find('.tbk-deps__bulk').val();
			if (!ids.length || !bulk || !window.confirm(T.confirmBulk)) { return; }
			ajax('tbk_admin_departures_bulk', { ids: ids, bulk: bulk }).done(function (res) {
				self.msg(res.data.message, true);
				self.load();
			});
		});
		$r.on('click', '.tbk-deps__add', function () {
			var $f = $r.find('[data-form="single"]');
			var data = self.collect($f);
			data.tour_id = self.tour;
			ajax('tbk_admin_departure_save', data).done(function (res) {
				if (res.success) {
					self.msg(T.saved);
					$f.find('input').val('');
					self.load();
				} else { self.msg(res.data.message, false); }
			}).fail(function (x) { self.msg((x.responseJSON && x.responseJSON.data && x.responseJSON.data.message) || T.error, false); });
		});
		$r.on('click', '.tbk-deps__generate', function () {
			var data = self.collect($r.find('[data-form="generate"]'));
			data.tour_id = self.tour;
			var $btn = $(this).prop('disabled', true);
			ajax('tbk_admin_departures_generate', data).done(function (res) {
				$btn.prop('disabled', false);
				if (res.success) { self.msg(res.data.message, true); self.load(); } else { self.msg(res.data.message, false); }
			}).fail(function (x) {
				$btn.prop('disabled', false);
				self.msg((x.responseJSON && x.responseJSON.data && x.responseJSON.data.message) || T.error, false);
			});
		});
		// Prevent Enter inside the box from submitting the post form.
		$r.on('keydown', 'input', function (e) { if (e.key === 'Enter') { e.preventDefault(); } });
	};

	$(function () {
		$('.tbk-deps').each(function () { new Departures($(this)); });
	});
	/* ------------------------------------------------------- hotel rooms */
	function Rooms($root) {
		this.$root = $root;
		this.hotel = $root.data('hotel');
		this.$form = $root.find('.tbk-rooms-admin__form');
		this.bind();
		this.load();
	}
	Rooms.prototype.fields = ['name', 'quantity', 'max_adults', 'max_children', 'base_price', 'weekend_price', 'max_extra_beds', 'extra_bed_price', 'beds', 'size', 'view', 'status', 'amenities', 'description', 'image_id'];
	Rooms.prototype.msg = function (t, ok) {
		var $m = this.$root.find('.tbk-rooms-admin__msg');
		$m.text(t || '').toggleClass('is-error', ok === false);
	};
	Rooms.prototype.load = function () {
		var self = this;
		ajax('tbk_admin_rooms', { hotel_id: this.hotel }).done(function (res) {
			self.render(res && res.success ? res.data.rooms : []);
			$(document).trigger('tbk:rooms-changed', [self.rooms]);
		});
	};
	Rooms.prototype.render = function (rows) {
		var self = this, $tb = this.$root.find('.tbk-rooms-admin__rows').empty();
		this.rooms = {};
		if (!rows.length) {
			$tb.append('<tr><td colspan="7">' + esc(T.noRooms) + '</td></tr>');
			return;
		}
		rows.forEach(function (r) {
			self.rooms[r.id] = r;
			var sleeps = r.max_adults + (r.max_children ? ' + ' + r.max_children : '') + (r.max_extra_beds ? ' (+' + r.max_extra_beds + ')' : '');
			$tb.append('<tr data-id="' + r.id + '" class="is-' + esc(r.status) + '">' +
				'<td class="tbk-col-img">' + (r.imageUrl ? '<img src="' + esc(r.imageUrl) + '" alt="" width="48" height="48">' : '') + '</td>' +
				'<td><strong>' + esc(r.name) + '</strong><br><small class="tbk-muted">' + esc([r.beds, r.size ? r.size + ' m²' : '', r.view].filter(Boolean).join(' · ')) + '</small></td>' +
				'<td class="num">' + r.quantity + '</td>' +
				'<td>' + esc(sleeps) + '</td>' +
				'<td>' + esc(r.baseLabel) + (r.wkLabel ? '<br><small class="tbk-muted">' + esc(T.weekendShort) + ': ' + esc(r.wkLabel) + '</small>' : '') + '</td>' +
				'<td><span class="tbk-status tbk-status--dep-' + (r.status === 'active' ? 'open' : 'closed') + '">' + esc(T[r.status] || r.status) + '</span></td>' +
				'<td class="tbk-actions"><button type="button" class="button-link tbk-room-edit">' + esc(T.edit) + '</button> · <button type="button" class="button-link tbk-room-delete">' + esc(T['delete']) + '</button></td></tr>');
		});
	};
	Rooms.prototype.fill = function (r) {
		var $f = this.$form;
		$f.find('[name=room_id]').val(r ? r.id : '');
		this.fields.forEach(function (k) {
			var v = r ? r[k] : '';
			if (v === null || v === undefined) { v = ''; }
			$f.find('[name=room_' + k + ']').val(v);
		});
		if (!r) {
			$f.find('[name=room_quantity]').val(5);
			$f.find('[name=room_max_adults]').val(2);
			$f.find('[name=room_max_children]').val(1);
			$f.find('[name=room_max_extra_beds]').val(0);
			$f.find('[name=room_status]').val('active');
		}
		$f.find('.tbk-term-image__preview').html(r && r.imageUrl ? '<img src="' + esc(r.imageUrl) + '" alt="" width="80">' : '');
		$f.find('summary').text(r ? T.editRoom + ': ' + r.name : T.addRoom);
		$f.find('.tbk-room-reset').prop('hidden', !r);
		$f.prop('open', true);
	};
	Rooms.prototype.bind = function () {
		var self = this, $r = this.$root;
		$r.on('click', '.tbk-room-edit', function () {
			self.fill(self.rooms[$(this).closest('tr').data('id')]);
			self.$form[0].scrollIntoView({ behavior: 'smooth', block: 'center' });
		});
		$r.on('click', '.tbk-room-reset', function () { self.fill(null); });
		$r.on('click', '.tbk-room-delete', function () {
			if (!window.confirm(T.confirmRoom)) { return; }
			ajax('tbk_admin_room_delete', { id: $(this).closest('tr').data('id') }).done(function (res) {
				if (res.success) { self.load(); } else { self.msg(res.data.message, false); }
			}).fail(function (x) { self.msg((x.responseJSON && x.responseJSON.data && x.responseJSON.data.message) || T.error, false); });
		});
		$r.on('click', '.tbk-room-save', function () {
			var data = { hotel_id: self.hotel, id: self.$form.find('[name=room_id]').val() };
			self.fields.forEach(function (k) { data[k] = self.$form.find('[name=room_' + k + ']').val(); });
			ajax('tbk_admin_room_save', data).done(function (res) {
				if (res.success) { self.msg(T.saved, true); self.fill(null); self.load(); } else { self.msg(res.data.message, false); }
			}).fail(function (x) { self.msg((x.responseJSON && x.responseJSON.data && x.responseJSON.data.message) || T.error, false); });
		});
		$r.on('keydown', 'input', function (e) { if (e.key === 'Enter') { e.preventDefault(); } });
	};

	/* ------------------------------------------------------- hotel rates */
	function Rates($root) {
		this.$root = $root;
		this.hotel = $root.data('hotel');
		this.bind();
		this.load();
	}
	Rates.prototype.msg = function (t, ok) {
		this.$root.find('.tbk-rates__msg').text(t || '').toggleClass('is-error', ok === false);
	};
	Rates.prototype.load = function () {
		var self = this;
		ajax('tbk_admin_availability', { hotel_id: this.hotel, from: this.$root.find('.tbk-rates__from').val(), days: 14 }).done(function (res) {
			if (res && res.success) { self.render(res.data); }
		});
	};
	Rates.prototype.render = function (d) {
		var $g = this.$root.find('.tbk-rates__grid').empty();
		if (!d.rooms.length) {
			$g.append('<tbody><tr><td>' + esc(T.noRooms) + '</td></tr></tbody>');
			return;
		}
		var head = '<thead><tr><th></th>' + d.dates.map(function (x) {
			return '<th class="' + (x.weekend ? 'is-weekend' : '') + '"><small>' + esc(x.day) + '</small><br>' + esc(x.label) + '</th>';
		}).join('') + '</tr></thead>';
		var body = '<tbody>' + d.rooms.map(function (r) {
			return '<tr class="is-' + esc(r.status) + '"><th>' + esc(r.name) + '<br><small class="tbk-muted">' + r.quantity + ' ' + esc(T.rooms) + '</small></th>' + r.cells.map(function (c) {
				var cls = c.closed ? 'is-closed' : (c.left === 0 ? 'is-full' : (c.left <= 2 ? 'is-few' : 'is-open'));
				return '<td class="' + cls + '"><strong>' + (c.closed ? esc(T.closedShort) : c.left) + '</strong><small>' + esc(c.label) + '</small></td>';
			}).join('') + '</tr>';
		}).join('') + '</tbody>';
		$g.append(head + body);
	};
	Rates.prototype.shift = function (days) {
		var $f = this.$root.find('.tbk-rates__from');
		var d = new Date(($f.val() || new Date().toISOString().slice(0, 10)) + 'T12:00:00');
		d.setDate(d.getDate() + days);
		$f.val(d.toISOString().slice(0, 10));
		this.load();
	};
	Rates.prototype.setRoomChoices = function (rooms) {
		var $fs = this.$root.find('.tbk-rates__rooms');
		$fs.find('label').remove();
		Object.keys(rooms || {}).forEach(function (id) {
			$fs.append('<label><input type="checkbox" name="room_ids[]" value="' + id + '" checked> ' + esc(rooms[id].name) + '</label>');
		});
	};
	Rates.prototype.submit = function (clear) {
		var self = this, $f = this.$root.find('.tbk-rates__form');
		var data = { room_ids: [], weekdays: [], clear: clear ? '1' : '' };
		$f.find('input, select').each(function () {
			if (!this.name) { return; }
			if (this.type === 'checkbox') {
				if (this.checked) { data[this.name.replace('[]', '')].push(this.value); }
				return;
			}
			data[this.name] = this.value;
		});
		if (!data.room_ids.length) { self.msg(T.chooseRooms, false); return; }
		ajax('tbk_admin_rates_set', data).done(function (res) {
			if (res.success) { self.msg(res.data.message, true); self.load(); } else { self.msg(res.data.message, false); }
		}).fail(function (x) { self.msg((x.responseJSON && x.responseJSON.data && x.responseJSON.data.message) || T.error, false); });
	};
	Rates.prototype.bind = function () {
		var self = this, $r = this.$root;
		$r.on('click', '.tbk-rates__prev', function () { self.shift(-14); });
		$r.on('click', '.tbk-rates__next', function () { self.shift(14); });
		$r.on('change', '.tbk-rates__from', function () { self.load(); });
		$r.on('click', '.tbk-rates__apply', function () { self.submit(false); });
		$r.on('click', '.tbk-rates__clear', function () { if (window.confirm(T.confirmBulk)) { self.submit(true); } });
		$r.on('keydown', 'input', function (e) { if (e.key === 'Enter') { e.preventDefault(); } });
		$(document).on('tbk:rooms-changed', function (e, rooms) { self.setRoomChoices(rooms); self.load(); });
	};

	$(function () {
		$('.tbk-rates').each(function () { new Rates($(this)); });
		$('.tbk-rooms-admin').each(function () { new Rooms($(this)); });
	});
})(jQuery);
