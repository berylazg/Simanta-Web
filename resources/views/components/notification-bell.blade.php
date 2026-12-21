<div style="position:relative;" id="notif-wrapper">
    <button type="button" id="notif-bell-btn" style="position:relative; background:none; border:none; cursor:pointer; padding:8px; border-radius:50%; display:flex; align-items:center; justify-content:center;">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#64748b" stroke-width="2">
            <path d="M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9"></path>
            <path d="M13.73 21a2 2 0 0 1-3.46 0"></path>
        </svg>
        <span id="notif-badge" style="display:none; position:absolute; top:4px; right:4px; background:#ef4444; color:white; font-size:10px; font-weight:700; min-width:16px; height:16px; border-radius:50%; align-items:center; justify-content:center; padding:0 3px;"></span>
    </button>

    <div id="notif-dropdown" style="display:none; position:absolute; right:0; top:42px; width:340px; max-height:420px; overflow-y:auto; background:white; border:1px solid #e2e8f0; border-radius:10px; box-shadow:0 10px 25px rgba(0,0,0,0.1); z-index:100;">
        <div style="display:flex; justify-content:space-between; align-items:center; padding:12px 14px; border-bottom:1px solid #f1f5f9;">
            <strong style="font-size:13px; color:#1e293b;">Notifikasi</strong>
            <button type="button" id="notif-tandai-semua" style="font-size:11px; color:#005BAC; background:none; border:none; cursor:pointer;">Tandai semua dibaca</button>
        </div>
        <div id="notif-list" style="padding:6px;">
            <p style="text-align:center; color:#94a3b8; font-size:12px; padding:20px;">Memuat...</p>
        </div>
    </div>
</div>

<script>
(function () {
    const btn = document.getElementById('notif-bell-btn');
    const dropdown = document.getElementById('notif-dropdown');
    const badge = document.getElementById('notif-badge');
    const list = document.getElementById('notif-list');
    const tandaiSemuaBtn = document.getElementById('notif-tandai-semua');
    const wrapper = document.getElementById('notif-wrapper');

    function escapeHtml(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function muatNotifikasi() {
        fetch("{{ route('notifikasi.data') }}", { headers: { 'Accept': 'application/json' } })
            .then(res => (res.ok ? res.json() : null))
            .then(data => {
                if (!data) return;
                const unread = Number(data.unread_count || 0);
                if (unread > 0) {
                    badge.style.display = 'flex';
                    badge.innerText = unread > 9 ? '9+' : String(unread);
                } else {
                    badge.style.display = 'none';
                }

                const items = Array.isArray(data.notifikasi) ? data.notifikasi : [];
                if (items.length === 0) {
                    list.innerHTML = '<p style="text-align:center; color:#94a3b8; font-size:12px; padding:20px;">Tidak ada notifikasi</p>';
                    return;
                }

                list.innerHTML = '';
                items.forEach(n => {
                    const row = document.createElement('div');
                    row.style.cssText = `padding:10px 12px; border-radius:8px; cursor:pointer; background:${n.is_read ? 'white' : '#eff6ff'}; margin-bottom:2px;`;
                    row.innerHTML = `
                        <div style="font-size:12.5px; font-weight:600; color:#1e293b;">${escapeHtml(n.pesan)}</div>
                        <div style="font-size:10.5px; color:#94a3b8; margin-top:4px;">${escapeHtml(n.waktu)}</div>`;
                    row.addEventListener('click', function () {
                        const token = document.querySelector('meta[name="csrf-token"]')?.content || '';
                        fetch(`/notifikasi/${encodeURIComponent(n.id)}/dibaca`, {
                            method: 'POST',
                            headers: { 'X-CSRF-TOKEN': token, 'Accept': 'application/json' }
                        }).then(() => muatNotifikasi());
                    });
                    list.appendChild(row);
                });
            })
            .catch(() => {});
    }

    btn.addEventListener('click', function (e) {
        e.stopPropagation();
        const isOpen = dropdown.style.display === 'block';
        dropdown.style.display = isOpen ? 'none' : 'block';
        if (!isOpen) muatNotifikasi();
    });

    document.addEventListener('click', function (e) {
        if (!wrapper.contains(e.target)) {
            dropdown.style.display = 'none';
        }
    });

    tandaiSemuaBtn.addEventListener('click', function () {
        const token = document.querySelector('meta[name="csrf-token"]')?.content || '';
        fetch("{{ route('notifikasi.dibacaSemua') }}", {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': token, 'Accept': 'application/json' }
        }).then(() => muatNotifikasi());
    });

    muatNotifikasi();
    setInterval(muatNotifikasi, 30000);
})();
</script>
