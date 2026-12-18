(function () {
  'use strict';

  var MONTHS = ['January', 'February', 'March', 'April', 'May', 'June', 'July',
                'August', 'September', 'October', 'November', 'December'];

  var ordersCache = [];
  var filter = 'all';

  function $(id) { return document.getElementById(id); }
  function esc(s) {
    return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
      return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
    });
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

  var BADGES = {
    pending:   { cls: 'badge-pending',   label: 'Pending' },
    preparing: { cls: 'badge-preparing', label: 'Preparing' },
    ready:     { cls: 'badge-ready',     label: 'Ready' },
    served:    { cls: 'badge-served',    label: 'Completed' },
    declined:  { cls: 'badge-cancelled', label: 'Declined' }
  };

  function isActive(status) {
    return status === 'pending' || status === 'preparing' || status === 'ready';
  }

  function parseDate(iso) {
    var d = new Date(String(iso || '').replace(' ', 'T'));
    if (isNaN(d.getTime())) return null;
    return {
      day: d.getDate(),
      month: d.getMonth(),
      year: d.getFullYear(),
      dateLabel: d.toLocaleDateString('en-GB', { weekday: 'short', day: 'numeric', month: 'short', year: 'numeric' }),
      timeLabel: d.toLocaleTimeString('en-GB', { hour: '2-digit', minute: '2-digit' })
    };
  }

  async function loadAll() {
    try {
      var res = await fetch('/Software-project/Backend/api/orders/customer_list.php', {
        credentials: 'same-origin'
      });
      if (!res.ok) {
        if (res.status === 401) toast('Please sign in to view your orders.', 'error');
        return [];
      }
      var data = await res.json();
      return Array.isArray(data) ? data : [];
    } catch (e) {
      toast('Could not load orders.', 'error');
      return [];
    }
  }

  function renderStats(list) {
    var n = { active: 0, served: 0, declined: 0 };
    list.forEach(function (o) {
      if (isActive(o.status)) n.active++;
      else if (o.status === 'served') n.served++;
      else if (o.status === 'declined') n.declined++;
    });

    function card(cls, icon, iconCls, value, label) {
      return '<div class="stat-card' + cls + '"><div class="stat-top"><div class="stat-icon ' + iconCls + '">' +
        '<i class="' + icon + '"></i></div></div><div class="stat-value">' + value + '</div>' +
        '<div class="stat-label">' + label + '</div></div>';
    }
    $('ord-stats').innerHTML =
      card('', 'fa-solid fa-receipt', 'cream', list.length, 'Total orders') +
      card('', 'fa-solid fa-fire-burner', 'cream', n.active, 'In progress') +
      card(' dark', 'fa-solid fa-circle-check', 'navy', n.served, 'Completed') +
      card('', 'fa-solid fa-circle-xmark', 'gold', n.declined, 'Declined');
  }

  function cardHTML(o) {
    var p = parseDate(o.created_at);
    var badge = BADGES[o.status] || { cls: 'badge-pending', label: o.status };
    var dateBlock = p
      ? '<span class="bk-day">' + p.day + '</span><span class="bk-mon">' + MONTHS[p.month].slice(0, 3) +
        '</span><span class="bk-year">' + p.year + '</span>'
      : '<span class="bk-mon">—</span>';

    var typeFact = o.type === 'dine-in'
      ? '<li><i class="fa-solid fa-utensils"></i>Dine-In' + (o.table_number ? ' · Table ' + esc(o.table_number) : '') + '</li>'
      : '<li><i class="fa-solid fa-bag-shopping"></i>Pre-Order' + (o.pickup_time ? ' · Pickup ' + esc(o.pickup_time) : '') + '</li>';

    var facts = typeFact +
      (p ? '<li><i class="fa-regular fa-calendar"></i>' + esc(p.dateLabel) + ' · ' + esc(p.timeLabel) + '</li>' : '');

    var itemsHTML = (o.items || []).map(function (it) {
      return '<div class="ord-item">' +
        '<span class="ord-item-qty">' + Number(it.qty) + '×</span>' +
        '<span class="ord-item-name">' + esc(it.name) + '</span>' +
        '<span class="ord-item-price">' + Number(it.price * it.qty).toLocaleString() + ' EGP</span>' +
      '</div>';
    }).join('');

    var discount = Number(o.discount || 0);
    var creditHTML = discount > 0
      ? '<div class="ord-credit"><i class="fa-solid fa-gem"></i> Loyalty credit applied: −' + discount.toLocaleString() + ' EGP (' + Number(o.points_redeemed || 0).toLocaleString() + ' pts)</div>'
      : '';

    var cardCls = o.status === 'served' ? 'is-past' : (o.status === 'declined' ? 'is-cancelled' : '');

    return '<article class="bk-card ' + cardCls + '">' +
      '<div class="bk-date">' + dateBlock + '</div>' +
      '<div class="bk-main">' +
        '<div class="bk-top"><h3 class="bk-name">' + esc(o.restaurant) + '</h3>' +
        '<span class="badge ' + badge.cls + '"><i class="fa-solid fa-circle"></i>' + esc(badge.label) + '</span></div>' +
        '<ul class="bk-facts">' + facts + '</ul>' +
        '<div class="ord-items">' + itemsHTML + '</div>' +
        creditHTML +
      '</div>' +
      '<div class="bk-side">' +
        '<div><span class="bk-ref-label">Order</span><span class="bk-ref">#' + Number(o.id) + '</span></div>' +
        '<div style="text-align:right;"><span class="bk-ref-label">Total</span><span class="ord-total-val">' + Number(o.total).toLocaleString() + ' EGP</span></div>' +
        '<div class="bk-actions"><a href="menu.php?restaurant=' + encodeURIComponent(o.restaurant) + '" class="btn btn-ghost btn-sm"><i class="fa-solid fa-rotate-right"></i> Order again</a></div>' +
      '</div></article>';
  }

  function emptyHTML(total) {
    var msg = total === 0
      ? { t: 'No orders yet', p: 'Place a dine-in order or pre-order from any restaurant menu.' }
      : { t: 'Nothing in this view', p: 'Try a different filter to see your other orders.' };
    return '<div class="bk-empty"><div class="bk-empty-icon"><i class="fa-solid fa-receipt"></i></div>' +
      '<h3>' + msg.t + '</h3><p>' + msg.p + '</p>' +
      (total === 0 ? '<a href="allRestaurants.php" class="btn btn-gold">Browse menus</a>' : '') + '</div>';
  }

  function matchesFilter(o) {
    if (filter === 'all') return true;
    if (filter === 'active') return isActive(o.status);
    return o.status === filter;
  }

  function render() {
    var shown = ordersCache.filter(matchesFilter);
    renderStats(ordersCache);
    $('ord-list').innerHTML = shown.length ? shown.map(cardHTML).join('') : emptyHTML(ordersCache.length);
  }

  function bind() {
    $('ord-filters').addEventListener('click', function (e) {
      var btn = e.target.closest('.filter-btn');
      if (!btn) return;
      filter = btn.getAttribute('data-filter');
      Array.prototype.forEach.call($('ord-filters').children, function (c) { c.classList.toggle('active', c === btn); });
      render();
    });
  }

  document.addEventListener('DOMContentLoaded', async function () {
    bind();
    ordersCache = await loadAll();
    render();
  });
})();
