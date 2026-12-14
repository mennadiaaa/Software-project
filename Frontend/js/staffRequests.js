/* Savouré Staff · Special Requests page */
// !! Must match the folder where list.php and reply.php live (copy the value from your old staffRequests.js if different)
const API = '/Software-project/Backend/api/requests/';

const $ = id => document.getElementById(id);
const esc = s => String(s == null ? '' : s).replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
const hourLabel = h => { h = +h; return (h % 12 === 0 ? 12 : h % 12) + ':00 ' + (h >= 12 ? 'PM' : 'AM'); };
const dateLabel = iso => {
    const [y, m, d] = String(iso).split('-').map(Number);
    return new Date(y, m - 1, d).toLocaleDateString('en-GB', { weekday: 'short', day: 'numeric', month: 'short' });
};

let requests = [];
let tab = 'all';
const drafts = {};          // reply text typed but not sent yet, kept across refreshes

(function tick() {
    const d = new Date(), p = n => String(n).padStart(2, '0');
    if ($('clk')) $('clk').textContent = `${p(d.getHours())}:${p(d.getMinutes())}:${p(d.getSeconds())}`;
    if ($('clk-date')) $('clk-date').textContent = d.toLocaleDateString('en-EG', { weekday: 'short', month: 'short', day: 'numeric' });
    setTimeout(tick, 1000);
})();

function toast(msg, type = '') {
    const z = $('toasts'), t = document.createElement('div');
    t.className = `toast ${type}`;
    t.textContent = msg;
    z.appendChild(t);
    setTimeout(() => { t.classList.add('fade-out'); setTimeout(() => t.remove(), 300); }, 3500);
}

function empty(icon, text, sub) {
    return `<div class="req-empty"><i class="fa-solid fa-${icon}"></i><p>${text}</p>${sub ? `<small>${sub}</small>` : ''}</div>`;
}

async function load() {
    try {
        const res = await fetch(API + 'list.php', { credentials: 'same-origin' });
        const data = await res.json();
        if (!res.ok) throw new Error(data.error || 'Failed');
        requests = data.requests;
        if ($('rest-name')) $('rest-name').textContent = data.restaurant || '';
    } catch (e) {
        $('reqs-list').innerHTML = empty('triangle-exclamation', 'Could not load requests.', 'Check your connection and try again.');
        return;
    }
    render();
}

function render() {
    const pending  = requests.filter(r => r.status === 'pending').length;
    const answered = requests.filter(r => r.status === 'answered').length;
    $('tb-all').textContent = requests.length;
    $('tb-pending').textContent = pending;
    $('tb-answered').textContent = answered;
    $('pending-count').textContent = pending;

    const list = requests.filter(r => tab === 'all' || r.status === tab);
    if (!list.length) {
        $('reqs-list').innerHTML = empty('inbox', 'No requests here.', 'Special requests from guests will appear in this list.');
        return;
    }

    $('reqs-list').innerHTML = list.map(r => {
        const isPending = r.status === 'pending';
        return `
        <div class="req-card ${isPending ? '' : 'answered'}">
            <div class="req-head">
                <div>
                    <div class="req-guest">${esc(r.guest_name || 'Guest')}</div>
                    <div class="req-ref">${esc(r.ref_code)}</div>
                </div>
                <span class="badge ${isPending ? 'badge-pending' : 'badge-confirmed'}">${isPending ? 'Pending' : 'Answered'}</span>
            </div>
            <div class="req-meta">
                <span><i class="fa-solid fa-calendar-day"></i>${esc(dateLabel(r.date))}</span>
                <span><i class="fa-solid fa-clock"></i>${hourLabel(r.start_hour)} – ${hourLabel(r.end_hour)}</span>
                <span><i class="fa-solid fa-user-group"></i>${Number(r.guests)} guests</span>
                ${r.seating ? `<span><i class="fa-solid fa-chair"></i>${esc(r.seating)}</span>` : ''}
                ${r.reservation_status === 'pending' ? '<span><i class="fa-solid fa-hourglass-half"></i>Booking not yet accepted</span>' : ''}
            </div>
            <div class="req-msg">“${esc(r.message)}”</div>
            ${isPending ? `
            <div class="req-form">
                <textarea data-draft="${r.id}" placeholder="Write a reply (leave empty to just acknowledge)…">${esc(drafts[r.id] || '')}</textarea>
                <button class="btn btn-primary btn-sm" data-reply="${r.id}"><i class="fa-solid fa-paper-plane"></i> Reply</button>
            </div>` : `
            <div class="req-reply-label"><i class="fa-solid fa-check-double"></i> Your reply</div>
            <div class="req-reply-text">${esc(r.reply || 'Request acknowledged.')}</div>`}
        </div>`;
    }).join('');
}

document.querySelectorAll('.tab').forEach(b => b.addEventListener('click', () => {
    document.querySelectorAll('.tab').forEach(x => x.classList.remove('active'));
    b.classList.add('active');
    tab = b.dataset.tab;
    render();
}));

$('reqs-list').addEventListener('input', e => {
    if (e.target.dataset.draft) drafts[e.target.dataset.draft] = e.target.value;
});

$('reqs-list').addEventListener('click', async e => {
    const btn = e.target.closest('[data-reply]');
    if (!btn) return;
    const id = Number(btn.dataset.reply);
    btn.disabled = true;
    try {
        const res = await fetch(API + 'reply.php', {
            method: 'POST', credentials: 'same-origin',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ id, reply: (drafts[id] || '').trim() })
        });
        const data = await res.json();
        if (!res.ok || !data.success) throw new Error(data.error || 'Failed');
        delete drafts[id];
        toast('Reply sent.', 'success');
        load();
    } catch (err) {
        toast(err.message || 'Something went wrong.', 'error');
        btn.disabled = false;
    }
});

load();
setInterval(() => { if (!document.activeElement || document.activeElement.tagName !== 'TEXTAREA') load(); }, 30000);