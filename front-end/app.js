// Alamat backend Laravel. Jalankan dengan: php artisan serve
const API = 'http://127.0.0.1:8000/api';

let token = localStorage.getItem('token');
let user = JSON.parse(localStorage.getItem('user') || 'null');
let couriers = [];
let invoiceOrderId = null;

const $ = s => document.querySelector(s);
const rp = n => 'Rp ' + Number(n).toLocaleString('id-ID');
const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
const STATUS = ['menunggu', 'dijemput', 'dicuci', 'diantar', 'selesai'];

function info(msg) { $('#pesanStatus').textContent = msg; }

// ---------- Pemanggil API ----------
async function api(path, method = 'GET', body) {
    let res;
    try {
        res = await fetch(API + path, {
            method,
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                ...(token ? { Authorization: 'Bearer ' + token } : {}),
            },
            body: body ? JSON.stringify(body) : undefined,
        });
    } catch {
        throw new Error('Tidak bisa terhubung ke server. Pastikan "php artisan serve" sedang berjalan.');
    }
    const data = await res.json().catch(() => ({}));
    if (res.status === 401 && token) { clearSession(); throw new Error('Sesi habis, silakan masuk lagi.'); }
    if (!res.ok) throw new Error(data.message || 'Terjadi kesalahan.');
    return data;
}

// ---------- Sesi & tampilan per peran ----------
function saveSession(d) {
    token = d.token; user = d.user;
    localStorage.setItem('token', token);
    localStorage.setItem('user', JSON.stringify(user));
    applyRole();
}
function clearSession() {
    localStorage.clear(); token = null; user = null;
    $('#daftarPesanan').innerHTML = '';
    applyRole();
}
function applyRole() {
    document.querySelectorAll('[data-role]').forEach(el => {
        el.hidden = !(user && el.dataset.role.split(' ').includes(user.role));
    });
    document.querySelectorAll('[data-guest]').forEach(el => el.hidden = !!user);
    $('#salam').textContent = user ? `Halo, ${user.name} (${user.role}).` : 'Cucian dijemput, bersih, diantar pulang.';
    if (user) {
        if (user.role === 'pelanggan') $('#formPesan').customer_name.value ||= user.name;
        loadOrders();
    }
}

// ---------- Masuk / daftar / keluar ----------
async function submitAuth(e, path) {
    e.preventDefault();
    try {
        saveSession(await api(path, 'POST', Object.fromEntries(new FormData(e.target))));
        info('Berhasil masuk.');
    } catch (err) { info(err.message); }
}
$('#formLogin').addEventListener('submit', e => submitAuth(e, '/login'));
$('#formRegister').addEventListener('submit', e => submitAuth(e, '/register'));
$('#btnLogout').addEventListener('click', async e => {
    e.preventDefault();
    try { await api('/logout', 'POST'); } catch {}
    clearSession();
    info('Kamu sudah keluar.');
});

// ---------- Laundry ----------
async function loadLaundries() {
    try {
        const list = await api('/laundries');
        $('#selectLaundry').innerHTML = list.map(l =>
            `<option value="${l.id}">${esc(l.name)} (${rp(l.price_per_kg)}/kg)</option>`).join('');
    } catch (err) { info(err.message); }
}

$('#btnLokasi').addEventListener('click', () => {
    if (!navigator.geolocation) return info('Browser tidak mendukung lokasi.');
    navigator.geolocation.getCurrentPosition(async p => {
        try {
            const items = await api(`/laundries/nearby?lat=${p.coords.latitude}&lng=${p.coords.longitude}`);
            $('#daftarLaundry').innerHTML = items.length
                ? items.map(l => `<li><b>${esc(l.name)}</b> — ${esc(l.address)} — ${Number(l.distance).toFixed(1)} km</li>`).join('')
                : '<li>Belum ada laundry terdaftar.</li>';
        } catch (err) { info(err.message); }
    }, () => info('Izin lokasi ditolak. Aktifkan lokasi lalu coba lagi.'));
});

// ---------- Buat pesanan (lalu invoice muncul) ----------
$('#formPesan').addEventListener('submit', async e => {
    e.preventDefault();
    const d = Object.fromEntries(new FormData(e.target));
    d.delivery = e.target.delivery.checked;
    try {
        const order = await api('/orders', 'POST', d);
        e.target.reset();
        e.target.customer_name.value = user.name;
        loadOrders();
        showInvoice(order.id);
    } catch (err) { info(err.message); }
});

// ---------- Daftar pesanan per peran ----------
async function loadOrders() {
    try {
        const orders = await api('/orders');
        if (user.role === 'pegawai') couriers = await api('/couriers');
        const box = $('#daftarPesanan');
        $('#judulPesanan').textContent = { pelanggan: 'Pesanan Saya', pegawai: 'Kelola Pesanan', kurir: 'Tugas Antar-Jemput' }[user.role];

        if (!orders.length) { box.innerHTML = '<p>Belum ada pesanan.</p>'; return; }

        box.innerHTML = orders.map(o => {
            const head = `<b>${esc(o.code)}</b> · ${esc(o.laundry?.name)} · ${rp(o.total_price)}<br>
                ${esc(o.customer_name)} · ${esc(o.address)}<br>
                Status: <b>${esc(o.status)}</b> · Bayar: <b>${esc(o.payment_status.replace('_', ' '))}</b><br>
                <button data-act="invoice" data-id="${o.id}" class="ghost">Invoice</button>`;

            if (user.role === 'pelanggan') {
                const bayar = o.payment_status !== 'lunas'
                    ? `<button data-act="bayar" data-id="${o.id}">Bayar online</button>` : '';
                return `<div class="card">${head} ${bayar}</div>`;
            }
            if (user.role === 'pegawai') {
                return `<div class="card">${head}<br>
                    <select data-act="status" data-id="${o.id}">
                        ${STATUS.map(s => `<option ${s === o.status ? 'selected' : ''}>${s}</option>`).join('')}
                    </select>
                    <select data-act="kurir" data-id="${o.id}">
                        <option value="">— pilih kurir —</option>
                        ${couriers.map(c => `<option value="${c.id}" ${c.id === o.courier_id ? 'selected' : ''}>${esc(c.name)}</option>`).join('')}
                    </select></div>`;
            }
            return `<div class="card">${head}<br>
                <button data-act="status" data-val="dijemput" data-id="${o.id}">Sudah dijemput</button>
                <button data-act="status" data-val="diantar" data-id="${o.id}">Sedang diantar</button>
                <button data-act="status" data-val="selesai" data-id="${o.id}">Selesai</button></div>`;
        }).join('');
    } catch (err) { info(err.message); }
}

// ---------- Pembayaran Midtrans ----------
function payOrder(id) {
    api(`/orders/${id}/bayar`, 'POST').then(({ snap_token, order_id }) => {
        if (!window.snap) return info('Midtrans belum termuat. Cek client key di index.html dan koneksi internet.');
        const syncStatus = async (res) => {
            const midtransOrderId = res?.order_id || order_id;
            if (!midtransOrderId) return;
            try { await api(`/orders/${id}/cek-pembayaran`, 'POST', { order_id: midtransOrderId }); } catch {}
        };
        window.snap.pay(snap_token, {
            onSuccess: async (res) => { await syncStatus(res); info('Pembayaran berhasil.'); loadOrders(); showInvoice(id); },
            onPending: async (res) => { await syncStatus(res); info('Menunggu pembayaran.'); loadOrders(); },
            onError: () => info('Pembayaran gagal.'),
            onClose: async () => { await syncStatus(); loadOrders(); },
        });
    }).catch(err => info(err.message));
}

// ---------- Invoice ----------
async function showInvoice(id) {
    try {
        const v = await api(`/orders/${id}/invoice`);
        invoiceOrderId = id;
        const tgl = new Date(v.date).toLocaleString('id-ID', { dateStyle: 'long', timeStyle: 'short' });
        const lunas = v.payment_status === 'lunas';

        $('#invoiceBody').innerHTML = `
            <div class="inv-head">
                <div><h2>INVOICE</h2><div class="muted">${esc(v.invoice_no)}</div></div>
                <div class="inv-right"><b>LaundryKu</b><div class="muted">${tgl}</div></div>
            </div>
            <div class="inv-grid">
                <div><span class="muted">Pelanggan</span><br><b>${esc(v.customer.name)}</b><br>${esc(v.customer.phone)}<br>${esc(v.customer.address)}</div>
                <div><span class="muted">Laundry</span><br><b>${esc(v.laundry.name)}</b><br>${esc(v.laundry.address)}<br>${esc(v.laundry.phone)}</div>
            </div>
            <table class="inv-table">
                <thead><tr><th>Rincian</th><th class="num">Jumlah</th></tr></thead>
                <tbody>${v.items.map(i => `<tr><td>${esc(i.label)}</td><td class="num">${rp(i.amount)}</td></tr>`).join('')}</tbody>
                <tfoot><tr><th>Total</th><th class="num">${rp(v.total)}</th></tr></tfoot>
            </table>
            ${v.notes ? `<p class="muted">Catatan: ${esc(v.notes)}</p>` : ''}
            <p class="inv-status ${lunas ? 'lunas' : 'belum'}">${lunas ? 'LUNAS' : 'BELUM DIBAYAR'}</p>
            <p class="muted">Status cucian: ${esc(v.status)}</p>`;

        $('#btnBayarInvoice').hidden = lunas || user.role !== 'pelanggan';
        $('#invoice').showModal();
    } catch (err) { info(err.message); }
}
$('#btnCetak').addEventListener('click', () => window.print());
$('#btnTutup').addEventListener('click', () => $('#invoice').close());
$('#btnBayarInvoice').addEventListener('click', () => { $('#invoice').close(); payOrder(invoiceOrderId); });

// ---------- Tombol di daftar pesanan ----------
async function handleAction(el) {
    const { act, id, val } = el.dataset;
    try {
        if (act === 'invoice') showInvoice(id);
        else if (act === 'bayar') payOrder(id);
        else if (act === 'status') { await api(`/orders/${id}/status`, 'PATCH', { status: val || el.value }); loadOrders(); }
        else if (act === 'kurir' && el.value) { await api(`/orders/${id}/kurir`, 'PATCH', { courier_id: el.value }); info('Kurir ditugaskan.'); }
    } catch (err) { info(err.message); }
}
$('#daftarPesanan').addEventListener('click', e => { if (e.target.tagName === 'BUTTON') handleAction(e.target); });
$('#daftarPesanan').addEventListener('change', e => { if (e.target.tagName === 'SELECT') handleAction(e.target); });

// ---------- Mulai ----------
loadLaundries();
applyRole();
