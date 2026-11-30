/* Savouré — customer reservation flow (Database-backed) */
(function () {
  'use strict';

  var RESTAURANTS = [];
  var ICONS_BY_CAT = {
    'International': 'fa-solid fa-rotate',
    'French': 'fa-solid fa-utensils',
    'Egyptian': 'fa-solid fa-wine-glass'
  };

  // 2-hour slots starting at 1 PM (24h start/end)
  var SLOTS = [
    { start: 13, end: 15 }, { start: 15, end: 17 }, { start: 17, end: 19 },
    { start: 19, end: 21 }, { start: 21, end: 23 }
  ];

  var MIN_GUESTS = 1, MAX_GUESTS = 12, MAX_DAYS_AHEAD = 90;
  var MONTHS = ['January', 'February', 'March', 'April', 'May', 'June', 'July',
                'August', 'September', 'October', 'November', 'December'];
  var STEP_COUNT = 4;

  var state = { step: 1, restaurant: null, date: null, slot: null, seating: null, guests: 2, notes: '' };
  var today = startOfDay(new Date());
  var view = { year: today.getFullYear(), month: today.getMonth() };
  var customer = null;

  function $(id) { return document.getElementById(id); }
  function startOfDay(d) { return new Date(d.getFullYear(), d.getMonth(), d.getDate()); }
  function sameDay(a, b) { return a && b && a.getFullYear() === b.getFullYear() && a.getMonth() === b.getMonth() && a.getDate() === b.getDate(); }
  function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }

  function hourLabel(h) {
    var suffix = h >= 12 ? 'PM' : 'AM';
    var h12 = h % 12 === 0 ? 12 : h % 12;
    return h12 + ':00 ' + suffix;
  }
  function slotLabel(s) { return hourLabel(s.start) + ' – ' + hourLabel(s.end); }
  function dateLabel(d) {
    return d.toLocaleDateString('en-GB', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });
  }
  function toISODate(d) {
    return d.getFullYear() + '-' +
           String(d.getMonth() + 1).padStart(2, '0') + '-' +
           String(d.getDate()).padStart(2, '0');
  }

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

  async function resolveCustomer() {
    try {
      var res = await fetch('/Software-project/Backend/api/auth/session.php', { credentials: 'same-origin' });
      var data = await res.json();
      if (data.authenticated) {
        var parts = (data.name || '').split(' ');
        return {
          id: data.user_id,
          firstName: parts[0] || data.name || 'Guest',
          lastName: parts.slice(1).join(' '),
          name: data.name
        };
      }
    } catch (e) {}
    return null;
  }

  async function loadRestaurants() {
    try {
      var res = await fetch('/Software-project/Backend/api/restaurants/index.php', { credentials: 'same-origin' });
      var list = await res.json();
      RESTAURANTS = list.map(function (r) {
        return {
          id: r.id,
          name: r.name,
          icon: ICONS_BY_CAT[r.category] || 'fa-solid fa-utensils',
          seating: r.name === 'Mo Bistro' || r.category === 'Egyptian',
          desc: r.description || r.cuisine
        };
      });
    } catch (e) {
      toast('Could not load restaurants.', 'error');
      RESTAURANTS = [];
    }
  }

  /* ---------- Step 1 : restaurants ---------- */
  function renderRestaurants() {
    var grid = $('res-restaurants');
    if (!RESTAURANTS.length) {
      grid.innerHTML = '<p style="color:#888;">No restaurants available.</p>';
      return;
    }
    grid.innerHTML = RESTAURANTS.map(function (r, i) {
      return '<button type="button" class="res-card" data-i="' + i + '" aria-pressed="false">' +
        '<div class="res-cover"><i class="' + r.icon + '"></i><span class="res-tick"><i class="fa-solid fa-check"></i></span></div>' +
        '<div class="res-info"><div class="res-name">' + esc(r.name) + '</div>' +
        '<p class="res-desc">' + esc(r.desc) + '</p></div></button>';
    }).join('');

    grid.addEventListener('click', function (e) {
      var card = e.target.closest('.res-card');
      if (!card) return;
      var chosen = RESTAURANTS[+card.getAttribute('data-i')];
      if (state.restaurant !== chosen) state.seating = null;
      state.restaurant = chosen;
      Array.prototype.forEach.call(grid.children, function (c) {
        var on = c === card;
        c.classList.toggle('selected', on);
        c.setAttribute('aria-pressed', on);
      });
    });
  }

  /* ---------- Step 2 : calendar + slots ---------- */
  function renderCalendar() {
    var first = new Date(view.year, view.month, 1);
    var daysInMonth = new Date(view.year, view.month + 1, 0).getDate();
    var lastAllowed = new Date(today.getFullYear(), today.getMonth(), today.getDate() + MAX_DAYS_AHEAD);
    var html = '';

    $('cal-month').textContent = MONTHS[view.month] + ' ' + view.year;
    for (var b = 0; b < first.getDay(); b++) html += '<span class="cal-blank"></span>';

    for (var d = 1; d <= daysInMonth; d++) {
      var date = new Date(view.year, view.month, d);
      var disabled = date < today || date > lastAllowed;
      var cls = 'cal-day' + (sameDay(date, today) ? ' today' : '') + (sameDay(date, state.date) ? ' selected' : '');
      html += '<button type="button" class="' + cls + '" data-d="' + d + '"' + (disabled ? ' disabled' : '') +
              ' aria-label="' + esc(dateLabel(date)) + '">' + d + '</button>';
    }
    $('cal-grid').innerHTML = html;

    $('cal-prev').disabled = view.year === today.getFullYear() && view.month === today.getMonth();
    $('cal-next').disabled = new Date(view.year, view.month + 1, 1) > lastAllowed;
  }

  function renderSlots() {
    var list = $('slot-list');
    var hint = $('slot-hint');
    if (!state.date) { list.innerHTML = ''; hint.hidden = false; return; }
    hint.hidden = true;

    var now = new Date();
    var isToday = sameDay(state.date, today);
    if (state.slot && isToday && state.slot.start <= now.getHours()) state.slot = null;

    list.innerHTML = SLOTS.map(function (s, i) {
      var past = isToday && s.start <= now.getHours();
      var sel = state.slot === s;
      return '<button type="button" class="slot' + (sel ? ' selected' : '') + '" data-i="' + i + '"' + (past ? ' disabled' : '') + '>' +
             '<span>' + slotLabel(s) + '</span><small>' + (past ? 'Passed' : '2 hours') + '</small></button>';
    }).join('');
  }

  function bindCalendar() {
    $('cal-prev').addEventListener('click', function () {
      view.month--; if (view.month < 0) { view.month = 11; view.year--; }
      renderCalendar();
    });
    $('cal-next').addEventListener('click', function () {
      view.month++; if (view.month > 11) { view.month = 0; view.year++; }
      renderCalendar();
    });
    $('cal-grid').addEventListener('click', function (e) {
      var btn = e.target.closest('.cal-day');
      if (!btn || btn.disabled) return;
      state.date = new Date(view.year, view.month, +btn.getAttribute('data-d'));
      renderCalendar();
      renderSlots();
    });
    $('slot-list').addEventListener('click', function (e) {
      var btn = e.target.closest('.slot');
      if (!btn || btn.disabled) return;
      state.slot = SLOTS[+btn.getAttribute('data-i')];
      renderSlots();
    });
  }

  /* ---------- Step 3 : details ---------- */
  function renderGuests() {
    $('guest-count').textContent = state.guests;
    $('guest-label').textContent = state.guests === 1 ? 'guest' : 'guests';
    $('guest-minus').disabled = state.guests <= MIN_GUESTS;
    $('guest-plus').disabled = state.guests >= MAX_GUESTS;
  }

  function renderSeating() {
    var needs = !!(state.restaurant && state.restaurant.seating);
    $('seating-box').hidden = !needs;
    Array.prototype.forEach.call($('seat-options').children, function (c) {
      c.classList.toggle('selected', c.getAttribute('data-seat') === state.seating);
    });
  }

  function bindDetails() {
    $('guest-minus').addEventListener('click', function () { if (state.guests > MIN_GUESTS) { state.guests--; renderGuests(); } });
    $('guest-plus').addEventListener('click', function () { if (state.guests < MAX_GUESTS) { state.guests++; renderGuests(); } });

    $('seat-options').addEventListener('click', function (e) {
      var card = e.target.closest('.seat-card');
      if (!card) return;
      state.seating = card.getAttribute('data-seat');
      renderSeating();
    });

    $('res-notes').addEventListener('input', function (e) {
      state.notes = e.target.value;
      $('notes-count').textContent = e.target.value.length;
    });
  }

  /* ---------- Step 4 : review ---------- */
  function row(label, value, muted) {
    return '<div class="sum-row"><dt>' + label + '</dt><dd' + (muted ? ' class="muted"' : '') + '>' + esc(value) + '</dd></div>';
  }

  function renderReview() {
    var c = customer || {};
    var name = c.name || ((c.firstName || '') + ' ' + (c.lastName || '')).trim();

    $('sum-person').innerHTML =
      row('Name', name || 'Guest', !name) +
      row('Account', c.id ? 'Verified Member' : 'Guest', !c.id);

    var html = row('Restaurant', state.restaurant.name) +
               row('Date', dateLabel(state.date)) +
               row('Time', slotLabel(state.slot));
    if (state.restaurant.seating) html += row('Seating', state.seating);
    html += row('Guests', state.guests) +
            row('Special requests', state.notes.trim() || 'None', !state.notes.trim());
    $('sum-reservation').innerHTML = html;
  }

  async function confirmReservation() {
    var btnNext = $('btn-next');
    btnNext.disabled = true;
    btnNext.textContent = 'Saving...';

    try {
      var res = await fetch('/Software-project/Backend/api/reservations/create.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        credentials: 'same-origin',
        body: JSON.stringify({
          restaurant_id: state.restaurant.id,
          date: toISODate(state.date),
          start_hour: state.slot.start,
          end_hour: state.slot.end,
          guests: state.guests,
          seating: state.restaurant.seating ? state.seating : null,
          notes: state.notes.trim()
        })
      });
      var data = await res.json();

      if (!res.ok || !data.success) {
        toast(data.error || 'Could not confirm reservation. Please sign in first.', 'error');
        btnNext.disabled = false;
        btnNext.textContent = 'Confirm reservation';
        return;
      }

      $('thanks-name').textContent = customer ? customer.firstName : 'guest';
      $('thanks-rest').textContent = state.restaurant.name;
      $('thanks-when').textContent = dateLabel(state.date) + ', ' + slotLabel(state.slot);
      $('thanks-ref').textContent = data.ref_code;

      showPanel('done');
      $('res-stepper').hidden = true;
      $('res-nav').hidden = true;
      window.scrollTo({ top: 0, behavior: 'smooth' });
    } catch (e) {
      toast('Network error while saving reservation.', 'error');
    } finally {
      btnNext.disabled = false;
    }
  }

  function resetFlow() {
    state = { step: 1, restaurant: null, date: null, slot: null, seating: null, guests: 2, notes: '' };
    view = { year: today.getFullYear(), month: today.getMonth() };
    $('res-notes').value = '';
    $('notes-count').textContent = '0';
    Array.prototype.forEach.call($('res-restaurants').children, function (c) {
      c.classList.remove('selected'); c.setAttribute('aria-pressed', 'false');
    });
    renderCalendar(); renderSlots(); renderGuests(); renderSeating();
    $('res-stepper').hidden = false;
    $('res-nav').hidden = false;
    goTo(1);
  }

  /* ---------- Wizard navigation ---------- */
  function showPanel(id) {
    for (var i = 1; i <= STEP_COUNT; i++) $('panel-' + i).hidden = true;
    $('panel-done').hidden = true;
    $('panel-' + id).hidden = false;
  }

  function goTo(step) {
    state.step = step;
    showPanel(step);

    Array.prototype.forEach.call(document.querySelectorAll('#res-stepper .step'), function (el) {
      var n = +el.getAttribute('data-step');
      el.classList.toggle('done', n < step);
      el.classList.toggle('active', n === step);
    });
    Array.prototype.forEach.call(document.querySelectorAll('#res-stepper .step-line'), function (el, i) {
      el.classList.toggle('done', i + 1 < step);
    });

    if (step === 2) { renderCalendar(); renderSlots(); }
    if (step === 3) { renderSeating(); renderGuests(); }
    if (step === 4) renderReview();

    $('btn-back').hidden = step === 1;
    $('btn-next').textContent = step === STEP_COUNT ? 'Confirm reservation' : 'Continue';
    $('btn-next').className = 'btn ' + (step === STEP_COUNT ? 'btn-gold' : 'btn-primary');
  }

  function validate(step) {
    if (step === 1 && !state.restaurant) return 'Please choose a restaurant.';
    if (step === 2) {
      if (!state.date) return 'Please select a date.';
      if (!state.slot) return 'Please select a time slot.';
    }
    if (step === 3 && state.restaurant.seating && !state.seating) return 'Please choose indoor or outdoor seating.';
    return '';
  }

  function bindNav() {
    $('btn-next').addEventListener('click', function () {
      var err = validate(state.step);
      if (err) { toast(err, 'error'); return; }
      if (state.step === STEP_COUNT) confirmReservation();
      else goTo(state.step + 1);
    });
    $('btn-back').addEventListener('click', function () { if (state.step > 1) goTo(state.step - 1); });
    $('btn-again').addEventListener('click', resetFlow);
  }

  function preselectRestaurant() {
    var wanted = new URLSearchParams(window.location.search).get('restaurant');
    if (!wanted) return false;
    wanted = wanted.trim().toLowerCase();

    for (var i = 0; i < RESTAURANTS.length; i++) {
      if (RESTAURANTS[i].name.toLowerCase() === wanted) {
        state.restaurant = RESTAURANTS[i];
        var card = $('res-restaurants').children[i];
        if (card) {
          card.classList.add('selected');
          card.setAttribute('aria-pressed', 'true');
        }
        return true;
      }
    }
    return false;
  }

  document.addEventListener('DOMContentLoaded', async function () {
    customer = await resolveCustomer();
    await loadRestaurants();
    renderRestaurants();
    bindCalendar();
    bindDetails();
    bindNav();
    renderGuests();
    goTo(preselectRestaurant() ? 2 : 1);
  });
})();
