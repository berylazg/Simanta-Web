<script>
function escapeNotifHtml(str) {
    return String(str ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

async function toggleNotif() {
    const dropdown = document.getElementById('notifDropdown');
    if (!dropdown) return;
    const isOpen = dropdown.style.display === 'block';
    dropdown.style.display = isOpen ? 'none' : 'block';
    if (!isOpen) await muatNotifikasi();
}

async function muatNotifikasi() {
    const list = document.getElementById('notifList');
    const badge = document.getElementById('notifBadge');
    if (!list || !badge) return;

    try {
        const res = await fetch("{{ route('notifikasi.data') }}", {
            headers: { 'Accept': 'application/json' }
        });
        if (!res.ok) return;
        const data = await res.json();
        const items = Array.isArray(data.notifikasi) ? data.notifikasi : [];

        list.innerHTML = '';
        if (items.length === 0) {
            list.innerHTML = '<p style="padding:20px;text-align:center;color:#94a3b8;font-size:13px;">Tidak ada notifikasi</p>';
        } else {
            items.forEach(n => {
                const warna = (n.tipe === 'paid' || n.tipe === 'lunas') ? '#16a34a'
                            : (n.tipe === 'overdue' || n.tipe === 'terlambat') ? '#dc2626'
                            : '#ca8a04';
                const row = document.createElement('div');
                row.style.cssText = `padding:10px 12px;border-bottom:1px solid #f1f5f9;cursor:pointer;background:${n.is_read ? 'white' : '#f0f9ff'};`;
                row.onclick = () => bacaNotif(n.id);
                row.innerHTML = `
                    <p style="font-size:13px;color:#374151;border-left:3px solid ${warna};padding-left:8px;margin:0;">${escapeNotifHtml(n.pesan)}</p>
                    <span style="font-size:11px;color:#94a3b8;padding-left:11px;">${escapeNotifHtml(n.waktu)}</span>`;
                list.appendChild(row);
            });
        }

        const unread = Number(data.unread_count || 0);
        if (unread > 0) {
            badge.style.display = 'flex';
            badge.innerText = unread > 99 ? '99+' : String(unread);
        } else {
            badge.style.display = 'none';
        }
    } catch (e) {
        // Biarkan gagal senyap agar tidak mengganggu interaksi halaman
    }
}

async function bacaNotif(id) {
    const token = document.querySelector('meta[name="csrf-token"]')?.content || '';
    await fetch(`/notifikasi/${encodeURIComponent(id)}/dibaca`, {
        method: 'POST',
        headers: { 'X-CSRF-TOKEN': token, 'Accept': 'application/json' }
    });
    muatNotifikasi();
}

async function bacaSemuaNotif() {
    const token = document.querySelector('meta[name="csrf-token"]')?.content || '';
    await fetch("{{ route('notifikasi.dibacaSemua') }}", {
        method: 'POST',
        headers: { 'X-CSRF-TOKEN': token, 'Accept': 'application/json' }
    });
    muatNotifikasi();
}

document.addEventListener('click', function (e) {
    const dropdown = document.getElementById('notifDropdown');
    if (dropdown && !e.target.closest('.notif-wrap')) {
        dropdown.style.display = 'none';
    }
});

muatNotifikasi();
</script>
