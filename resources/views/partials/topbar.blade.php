@php
    $initials = collect(explode(' ', auth()->user()->name ?? 'User'))
        ->filter()
        ->map(fn($w) => strtoupper(substr($w, 0, 1)))
        ->take(2)
        ->implode('');
@endphp
<div class="topbar">
    <div>
        <h2>{{ $title ?? '' }}</h2>
        <p>{{ $subtitle ?? '' }}</p>
    </div>
    <div class="topbar-right">

        <span class="topbar-date">
            @include('partials.icon', ['name' => 'calendar'])
            {{ now()->translatedFormat('l, d F Y') }}
        </span>

        <div class="notif-wrap">
            <button type="button" onclick="toggleNotif()" class="notif-btn">
                @include('partials.icon', ['name' => 'bell'])
                <span id="notifBadge" class="notif-badge">0</span>
            </button>
            <div id="notifDropdown" class="notif-dropdown">
                <div style="display:flex;justify-content:space-between;align-items:center;padding:10px 12px;border-bottom:1px solid #f1f5f9;">
                    <strong style="font-size:13px;color:#1e293b;">Notifikasi</strong>
                    <button type="button" onclick="bacaSemuaNotif()" style="font-size:11px;color:#005BAC;background:none;border:none;cursor:pointer;">Tandai semua dibaca</button>
                </div>
                <div id="notifList"></div>
            </div>
        </div>

        <div class="user-chip">
            <div class="avatar">
                {{ $initials }}
            </div>

            <div class="user-chip-text">
                <p>{{ \Illuminate\Support\Str::limit(auth()->user()->name, 16) }}</p>
                <span>Administrator</span>
            </div>
        </div>
    </div>
</div>
