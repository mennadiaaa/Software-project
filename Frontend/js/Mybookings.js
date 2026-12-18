/* Savouré — My Bookings (Database-backed, with staff approval) */
(function () {
  'use strict';

  var MONTHS = ['January', 'February', 'March', 'April', 'May', 'June', 'July',
                'August', 'September', 'October', 'November', 'December'];

  var bookingsCache = [];
  var filter = 'all';
  var pendingRef = null;

  function $(id) { return document.getElementById(id); }
  function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }

  function toast(msg, type) {
    var zone = $('toast-zone');
    var t = document.createElement('div');
    t.className = 'toast ' + (type || '');
    t.textContent = msg;
    zone.appendChild(t);
    setTimeout(function () {
      t.classList.add('fade-out');
      setTimeout(function () { t.remove(); }, 300);
    }, 3200);
  }

  function hourLabel(h) {
    h = +h;
    var suffix = h >= 12 ? 'PM' : 'AM';
    var h12 = h % 12 === 0 ? 12 : h % 12;
    return h12 + ':00 ' + suffix;
  }

  function parseBooking(b) {
    var hit = /^(\d{4})-(\d{2})-(\d{2})$/.exec(b.date || '');
    if (!hit) return null;
    var y = +hit[1], m = +hit[2] - 1, d = +hit[3];
    var start = +b.start_hour || 0;
    var end = +b.end_hour || (start + 2);
    return {
      day: d, month: m, year: y,
      startsAt: new Date(y, m, d, start, 0),
      endsAt: new Date(y, m, d, end, 0),
      dateLabel: new Date(y, m, d).toLocaleDateString('en-GB', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' }),
      timeLabel: hourLabel(start) + ' – ' + hourLabel(end)
    };
  }

  /* DB status -> what the customer sees
     pending  = waiting for staff
     upcoming = accepted by staff
     declined = refused by staff                                  */
  function statusOf(b, parsed) {
    var over = parsed && parsed.endsAt <= new Date();
    if (b.status === 'cancelled') return 'cancelled';
    if (b.status === 'declined')  return 'declined';
    if (b.status === 'pending')   return over ? 'expired' : 'pending';
    if (b.status === 'past' || over) return 'past';
    return 'upcoming';
  }

  async function loadAll() {
    try {
      var res = await fetch('/Software-project/Backend/api/reservations/list.php', {
        credentials: 'same-origin'
      });
      if (!res.ok) {
        if (res.status === 401) toast('Please sign in to view your bookings.', 'error');
        return [];
      }
      var data = await res.json();
      return Array.isArray(data) ? data : [];
    } catch (e) {
      toast('Could not load bookings.', 'error');
      return [];
    }
  }

  function isActive(s) { return s === 'upcoming' || s === 'pending'; }

  function myBookings() {
    var out = bookingsCache.map(function (b) {
      var parsed = parseBooking(b);
      return { raw: b, parsed: parsed, status: statusOf(b, parsed) };
    });

    out.sort(function (a, b) {
      var aUp = isActive(a.status), bUp = isActive(b.status);
      if (aUp !== bUp) return aUp ? -1 : 1;
      var at = a.parsed ? a.parsed.startsAt.getTime() : 0;
      var bt = b.parsed ? b.parsed.startsAt.getTime() : 0;
      return aUp ? at - bt : bt - at;
    });
    return out;
  }

  var BADGES = {
    pending:   { cls: 'badge-pending',   label: 'Waiting for approval' },
    upcoming:  { cls: 'badge-confirmed', label: 'Accepted' },
    past:      { cls: 'badge-served',    label: 'Completed' },
    declined:  { cls: 'badge-cancelled', label: 'Declined' },
    expired:   { cls: 'badge-cancelled', label: 'Expired' },
    cancelled: { cls: 'badge-cancelled', label: 'Cancelled' }
  };

  var STATUS_NOTES = {
    pending:  'Your request was sent. The restaurant will accept or decline it soon.',
    declined: 'Sorry, the restaurant could not accept this reservation.',
    expired:  'This request was never answered and its time has passed.'
  };

  function renderStats(list) {
    var n = { pending: 0, upcoming: 0, past: 0 };
    list.forEach(function (x) { if (n[x.status] !== undefined) n[x.status]++; });

    function card(cls, icon, iconCls, value, label) {
      return '<div class="stat-card' + cls + '"><div class="stat-top"><div class="stat-icon ' + iconCls + '">' +
        '<i class="' + icon + '"></i></div></div><div class="stat-value">' + value + '</div>' +
        '<div class="stat-label">' + label + '</div></div>';
    }
    $('bk-stats').innerHTML =
      card('', 'fa-solid fa-book-open', 'cream', list.length, 'Total bookings') +
      card('', 'fa-solid fa-hourglass-half', 'cream', n.pending, 'Waiting') +
      card(' dark', 'fa-solid fa-calendar-check', 'navy', n.upcoming, 'Accepted') +
      card('', 'fa-solid fa-circle-check', 'gold', n.past, 'Completed');
  }

  function cardHTML(x) {
    var b = x.raw, p = x.parsed, badge = BADGES[x.status];
    var guests = b.guests + (+b.guests === 1 ? ' guest' : ' guests');

    var dateBlock = p
      ? '<span class="bk-day">' + p.day + '</span><span class="bk-mon">' + MONTHS[p.month].slice(0, 3) +
        '</span><span class="bk-year">' + p.year + '</span>'
      : '<span class="bk-mon">Date unavailable</span>';

    var facts = '<li><i class="fa-regular fa-calendar"></i>' + esc(p ? p.dateLabel : b.date) + '</li>' +
                '<li><i class="fa-regular fa-clock"></i>' + esc(p ? p.timeLabel : '') + '</li>' +
                '<li><i class="fa-solid fa-user-group"></i>' + esc(guests) + '</li>';
    if (b.seating) {
      facts += '<li><i class="fa-solid ' + (b.seating === 'Outdoor' ? 'fa-tree' : 'fa-couch') + '"></i>' + esc(b.seating) + '</li>';
    }

    var actions = '';
    if (isActive(x.status)) {
      actions = '<button type="button" class="btn btn-danger btn-sm" data-cancel="' + esc(b.ref_code) + '">' +
                '<i class="fa-solid fa-xmark"></i> Cancel</button>';
    } else {
      actions = '<a href="Reservation.php" class="btn btn-ghost btn-sm"><i class="fa-solid fa-rotate-right"></i> Book again</a>';
    }

    var statusNote = STATUS_NOTES[x.status]
      ? '<p class="bk-notes"><strong>' + esc(STATUS_NOTES[x.status]) + '</strong></p>' : '';

    return '<article class="bk-card is-' + x.status + '">' +
      '<div class="bk-date">' + dateBlock + '</div>' +
      '<div class="bk-main">' +
        '<div class="bk-top"><h3 class="bk-name">' + esc(b.restaurant) + '</h3>' +
        '<span class="badge ' + badge.cls + '"><i class="fa-solid fa-circle"></i>' + badge.label + '</span></div>' +
        '<ul class="bk-facts">' + facts + '</ul>' +
        statusNote +
        (b.notes ? '<p class="bk-notes">' + esc(b.notes) + '</p>' : '') +
        (b.request_reply ? '<p class="bk-reply"><i class="fa-solid fa-reply"></i> <strong>Restaurant reply:</strong> ' + esc(b.request_reply) + '</p>' : '') +
      '</div>' +
      '<div class="bk-side">' +
        '<div><span class="bk-ref-label">Reference</span><span class="bk-ref">' + esc(b.ref_code) + '</span></div>' +
        '<div class="bk-actions">' + actions + '</div>' +
      '</div></article>';
  }

  function emptyHTML(total) {
    var msg = total === 0
      ? { t: 'No bookings yet', p: 'Reserve a table and it will show up here.' }
      : { t: 'Nothing in this view', p: 'Try a different filter to see your other bookings.' };
    return '<div class="bk-empty"><div class="bk-empty-icon"><i class="fa-regular fa-calendar"></i></div>' +
      '<h3>' + msg.t + '</h3><p>' + msg.p + '</p>' +
      (total === 0 ? '<a href="Reservation.php" class="btn btn-gold">Make a reservation</a>' : '') + '</div>';
  }

  function matchesFilter(x) {
    if (filter === 'all') return true;
    if (filter === 'declined') return x.status === 'declined' || x.status === 'expired';
    return x.status === filter;
  }

  function render() {
    var all = myBookings();
    var shown = all.filter(matchesFilter);
    renderStats(all);
    $('bk-list').innerHTML = shown.length ? shown.map(cardHTML).join('') : emptyHTML(all.length);
  }

  function openCancel(ref) {
    var hit = myBookings().filter(function (x) { return x.raw.ref_code === ref; })[0];
    if (!hit) return;
    pendingRef = ref;
    var dateStr = hit.parsed ? hit.parsed.dateLabel : hit.raw.date;
    var timeStr = hit.parsed ? hit.parsed.timeLabel : '';
    $('cancel-text').innerHTML = 'Your booking at <strong>' + esc(hit.raw.restaurant) + '</strong> on <strong>' +
      esc(dateStr) + '</strong>, ' + esc(timeStr) + ' (' + esc(ref) + ') will be cancelled.';
    $('cancel-modal').classList.add('open');
    $('cancel-keep').focus();
  }

  function closeCancel() {
    pendingRef = null;
    $('cancel-modal').classList.remove('open');
  }

  async function confirmCancel() {
    if (!pendingRef) return;
    var refToCancel = pendingRef;
    closeCancel();

    try {
      var res = await fetch('/Software-project/Backend/api/reservations/cancel.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        credentials: 'same-origin',
        body: JSON.stringify({ ref_code: refToCancel })
      });
      var data = await res.json();
      if (res.ok && data.success) {
        toast('Reservation cancelled.', 'success');
        bookingsCache = await loadAll();
        render();
      } else {
        toast(data.error || 'Could not cancel. Please try again.', 'error');
      }
    } catch (e) {
      toast('Network error while cancelling.', 'error');
    }
  }

  function bind() {
    $('bk-filters').addEventListener('click', function (e) {
      var btn = e.target.closest('.filter-btn');
      if (!btn) return;
      filter = btn.getAttribute('data-filter');
      Array.prototype.forEach.call($('bk-filters').children, function (c) { c.classList.toggle('active', c === btn); });
      render();
    });

    $('bk-list').addEventListener('click', function (e) {
      var btn = e.target.closest('[data-cancel]');
      if (btn) openCancel(btn.getAttribute('data-cancel'));
    });

    $('cancel-close').addEventListener('click', closeCancel);
    $('cancel-keep').addEventListener('click', closeCancel);
    $('cancel-confirm').addEventListener('click', confirmCancel);
    $('cancel-modal').addEventListener('click', function (e) { if (e.target === this) closeCancel(); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') closeCancel(); });
  }

  document.addEventListener('DOMContentLoaded', async function () {
    bind();
    bookingsCache = await loadAll();
    render();
    // refresh every 30s so the customer sees the staff's answer without reloading
    setInterval(async function () { bookingsCache = await loadAll(); render(); }, 30000);
  });
})();
