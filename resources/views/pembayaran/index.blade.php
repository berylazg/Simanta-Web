<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>SIMANTA — Mencatat Pembayaran</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/simanta.css') }}">
</head>
<body class="simanta-app">

@include('partials.sidebar', ['active' => 'pembayaran'])

<div class="main">
    @include('partials.topbar', [
        'title' => 'Mencatat Pembayaran',
        'subtitle' => 'Rekam pembayaran tagihan dan perbarui status',
    ])

    <div class="content">

        @if(session('success'))
            <div class="alert-success">✅ {{ session('success') }}</div>
        @endif

        @if($errors->any())
            <div class="alert-error">⚠️ {{ $errors->first() }}</div>
        @endif

        <div class="card">
            <div class="card-body">
                <h3>Pilih Tagihan yang Akan Dibayar</h3>
                <select class="tagihan-select" id="tagihanSelect" onchange="loadTagihan(this.value)">
                    <option value="">— Pilih tagihan yang akan dicatat pembayarannya —</option>
                    @foreach($tagihans as $t)
                        @php
                            $invoiceUrl = $t->file_invoice
                                ? route('lampiran.show', ['folder' => dirname($t->file_invoice), 'filename' => basename($t->file_invoice)])
                                : '';
                        @endphp
                        <option value="{{ $t->id }}"
                            {{ old('tagihan_id') == $t->id ? 'selected' : '' }}
                            data-invoice="{{ $t->nomor_invoice }}"
                            data-nama="{{ $t->nama_tagihan }}"
                            data-vendor="{{ $t->nama_vendor ?? $t->vendor?->nama_vendor ?? '-' }}"
                            data-kategori="{{ $t->kategori?->nama_kategori ?? '-' }}"
                            data-jatuh="{{ $t->tanggal_jatuh_tempo ? $t->tanggal_jatuh_tempo->format('d M Y') : '-' }}"
                            data-nominal="{{ $t->nominal }}"
                            data-status="{{ $t->status }}"
                            data-file="{{ $invoiceUrl }}"
                            data-created="{{ $t->created_at ? $t->created_at->format('d M Y') : '-' }}"
                            data-reminder="{{ $t->tanggal_reminder ? \Carbon\Carbon::parse($t->tanggal_reminder)->format('d M Y') : '-' }}">
                            {{ $t->nomor_invoice }} · {{ \Illuminate\Support\Str::limit($t->nama_tagihan, 45) }} · Rp {{ number_format($t->nominal, 0, ',', '.') }}
                        </option>
                    @endforeach
                </select>
            </div>
        </div>

        <div id="emptyState">
            <div class="card">
                <div class="empty-state">
                    <div class="icon">💳</div>
                    <h3>Pilih tagihan untuk mencatat pembayaran</h3>
                    <p>{{ $tagihans->count() }} tagihan menunggu pembayaran</p>
                </div>
            </div>
        </div>

        <div class="info-card" id="infoCard">
            <div class="info-card-header">
                <h3>Informasi Tagihan</h3>
                <span id="statusBadge" class="badge"></span>
            </div>
            <div class="info-body">
                <div class="info-grid">
                    <div class="info-item">
                        <label>No. Invoice</label>
                        <p id="infoInvoice">-</p>
                    </div>
                    <div class="info-item">
                        <label>Vendor</label>
                        <p id="infoVendor">-</p>
                    </div>
                    <div class="info-item">
                        <label>Kategori</label>
                        <p id="infoKategori">-</p>
                    </div>
                    <div class="info-item">
                        <label>Jatuh Tempo</label>
                        <p id="infoJatuh">-</p>
                    </div>
                    <div class="info-item" id="infoFileWrap" style="display:none;">
                        <label>Bukti Invoice</label>
                        <p><a id="infoFileLink" href="#" target="_blank" rel="noopener" style="color:#005BAC;text-decoration:underline;">Lihat Bukti Invoice</a></p>
                    </div>
                </div>
                <div>
                    <label style="color:#94a3b8;font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:0.5px;">Total Tagihan</label>
                    <div class="total-nilai" id="infoNominal">-</div>
                </div>
            </div>
        </div>

        <div class="bottom-grid" id="formSection" style="display:none;">
            <div class="card">
                <div class="card-body">
                    <h3 style="margin-bottom:20px;">Form Pembayaran</h3>
                    <form method="POST" action="{{ route('pembayaran.store') }}" enctype="multipart/form-data">
                        @csrf
                        <input type="hidden" name="tagihan_id" id="tagihanIdInput" value="{{ old('tagihan_id') }}">
                        <input type="hidden" name="jumlah_bayar" id="jumlahBayarInput" value="{{ old('jumlah_bayar') }}">

                        <div class="form-grid">
                            <div class="form-group">
                                <label>No. Invoice</label>
                                <input type="text" id="formInvoice" readonly>
                            </div>
                            <div class="form-group">
                                <label>Vendor</label>
                                <input type="text" id="formVendor" readonly>
                            </div>
                            <div class="form-group">
                                <label>Tanggal Bayar <span class="req">*</span></label>
                                <input type="date" name="tanggal_bayar" value="{{ old('tanggal_bayar', date('Y-m-d')) }}" required>
                                @error('tanggal_bayar')<div class="field-error">{{ $message }}</div>@enderror
                            </div>
                            <div class="form-group">
                                <label>Metode Pembayaran <span class="req">*</span></label>
                                <select name="metode_bayar" required>
                                    <option value="">Pilih Metode</option>
                                    <option value="transfer_bank" {{ old('metode_bayar') === 'transfer_bank' ? 'selected' : '' }}>Transfer Bank</option>
                                    <option value="tunai"         {{ old('metode_bayar') === 'tunai'         ? 'selected' : '' }}>Tunai</option>
                                    <option value="cek"           {{ old('metode_bayar') === 'cek'           ? 'selected' : '' }}>Cek</option>
                                    <option value="giro"          {{ old('metode_bayar') === 'giro'          ? 'selected' : '' }}>Giro</option>
                                    <option value="lainnya"       {{ old('metode_bayar') === 'lainnya'       ? 'selected' : '' }}>Lainnya</option>
                                </select>
                                @error('metode_bayar')<div class="field-error">{{ $message }}</div>@enderror
                            </div>
                            <div class="form-group full">
                                <label>Nomor Referensi</label>
                                <input type="text" name="nomor_referensi" value="{{ old('nomor_referensi') }}" placeholder="contoh: TRF202606290001">
                                @error('nomor_referensi')<div class="field-error">{{ $message }}</div>@enderror
                            </div>
                        </div>

                        <div class="form-group">
                            <label>Upload Bukti Pembayaran</label>
                            <div class="upload-area"
                                id="uploadArea"
                                onclick="document.getElementById('fileInput').click()"
                                ondragover="event.preventDefault();this.style.borderColor='#005BAC'"
                                ondragleave="this.style.borderColor='#cbd5e1'"
                                ondrop="handleDrop(event)">
                                <div class="upload-icon">📎</div>
                                <p>Drag & drop atau <span>browse file</span></p>
                                <small>PNG, JPG, JPEG, WEBP, PDF · Maks 10MB</small>
                                <p id="fileName" style="color:#005BAC;font-size:12px;margin-top:6px;"></p>
                                <img id="filePreviewImg" src="" alt="Preview bukti pembayaran" style="display:none;margin:10px auto 0;max-height:140px;border-radius:8px;border:1px solid #cbd5e1;">
                            </div>
                            <input type="file" id="fileInput" name="file_bukti" accept=".png,.jpg,.jpeg,.webp,.pdf,image/png,image/jpeg,image/webp,application/pdf" onchange="showFileName(this)">
                            <div id="clientBuktiError" class="field-error" style="display:none;"></div>
                            @error('file_bukti')<div class="field-error">{{ $message }}</div>@enderror
                        </div>

                        <div class="form-group">
                            <label>Catatan</label>
                            <textarea name="catatan" rows="3" placeholder="Catatan tambahan mengenai pembayaran ini...">{{ old('catatan') }}</textarea>
                            @error('catatan')<div class="field-error">{{ $message }}</div>@enderror
                        </div>

                        <button type="submit" class="btn-simpan">✔ Simpan Pembayaran</button>
                    </form>
                </div>
            </div>

            <div class="card">
                <div class="timeline">
                    <h3>Timeline Tagihan</h3>

                    <div class="timeline-item">
                        <div class="tl-dot done">📄</div>
                        <div class="tl-content">
                            <h4>Invoice Dibuat</h4>
                            <p id="tlCreated">-</p>
                        </div>
                    </div>

                    <div class="timeline-item">
                        <div class="tl-dot active" id="tlReminderDot">📧</div>
                        <div class="tl-content">
                            <h4>Reminder Terkirim</h4>
                            <p id="tlReminder">-</p>
                        </div>
                    </div>

                    <div class="timeline-item">
                        <div class="tl-dot pending" id="tlPayDot">💳</div>
                        <div class="tl-content">
                            <h4>Pembayaran Dicatat</h4>
                            <p id="tlPay">Belum dicatat</p>
                        </div>
                    </div>

                    <div class="timeline-item">
                        <div class="tl-dot pending">✅</div>
                        <div class="tl-content">
                            <h4>Selesai</h4>
                            <p>—</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card" style="margin-top:24px;">
            <div class="card-header">
                <div>
                    <h3>Riwayat Pembayaran Terbaru</h3>
                    <p>Daftar pembayaran yang sudah tercatat beserta bukti bayar</p>
                </div>
            </div>
            @php
                $metodeLabels = [
                    'transfer_bank' => 'Transfer Bank',
                    'tunai'         => 'Tunai',
                    'cek'           => 'Cek',
                    'giro'          => 'Giro',
                    'lainnya'       => 'Lainnya',
                ];
            @endphp
            <table>
                <thead>
                    <tr>
                        <th>No. Invoice</th>
                        <th>Vendor</th>
                        <th>Tanggal Bayar</th>
                        <th>Metode</th>
                        <th>Jumlah</th>
                        <th>Bukti</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($riwayatPembayarans as $p)
                        @php
                            $buktiUrl = $p->file_bukti
                                ? route('lampiran.show', ['folder' => dirname($p->file_bukti), 'filename' => basename($p->file_bukti)])
                                : '';
                        @endphp
                        <tr>
                            <td class="td-inv">{{ $p->tagihan?->nomor_invoice ?? '-' }}</td>
                            <td>{{ $p->tagihan?->nama_vendor ?? $p->tagihan?->vendor?->nama_vendor ?? '-' }}</td>
                            <td>{{ $p->tanggal_bayar ? $p->tanggal_bayar->format('d M Y') : '-' }}</td>
                            <td>{{ $metodeLabels[$p->metode_bayar] ?? $p->metode_bayar ?? '-' }}</td>
                            <td>Rp {{ number_format($p->jumlah_bayar, 0, ',', '.') }}</td>
                            <td>
                                @if($buktiUrl)
                                    <a href="{{ $buktiUrl }}" target="_blank" rel="noopener" style="color:#005BAC;text-decoration:underline;">Lihat Bukti</a>
                                @else
                                    -
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" style="text-align:center;color:#94a3b8;padding:32px;">
                                Belum ada riwayat pembayaran
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

    </div>
</div>

<script>
let buktiPreviewObjectUrl = null;

function resetBuktiPreview() {
    if (buktiPreviewObjectUrl) {
        URL.revokeObjectURL(buktiPreviewObjectUrl);
        buktiPreviewObjectUrl = null;
    }
    document.getElementById('fileName').textContent = '';
    const img = document.getElementById('filePreviewImg');
    img.src = '';
    img.style.display = 'none';
    const err = document.getElementById('clientBuktiError');
    err.textContent = '';
    err.style.display = 'none';
}

function loadTagihan(id) {
    if (!id) {
        document.getElementById('emptyState').style.display = 'block';
        document.getElementById('infoCard').classList.remove('show');
        document.getElementById('formSection').style.display = 'none';
        return;
    }

    const opt = document.querySelector(`#tagihanSelect option[value="${id}"]`);
    if (!opt) return;

    document.getElementById('infoInvoice').textContent  = opt.dataset.invoice;
    document.getElementById('infoVendor').textContent   = opt.dataset.vendor;
    document.getElementById('infoKategori').textContent = opt.dataset.kategori;
    document.getElementById('infoJatuh').textContent    = opt.dataset.jatuh;
    document.getElementById('infoNominal').textContent  = 'Rp ' + Number(opt.dataset.nominal || 0).toLocaleString('id-ID');

    const infoFileWrap = document.getElementById('infoFileWrap');
    const infoFileLink = document.getElementById('infoFileLink');
    if (opt.dataset.file) {
        infoFileLink.href = opt.dataset.file;
        infoFileWrap.style.display = 'block';
    } else {
        infoFileWrap.style.display = 'none';
    }

    const badge = document.getElementById('statusBadge');
    const statusMap = { upcoming: 'Akan Jatuh Tempo', overdue: 'Terlambat', draft: 'Draft' };
    const classMap  = { upcoming: 'badge-upcoming', overdue: 'badge-overdue', draft: 'badge-draft' };
    badge.textContent = statusMap[opt.dataset.status] || opt.dataset.status;
    badge.className   = 'badge ' + (classMap[opt.dataset.status] || 'badge-draft');

    document.getElementById('tagihanIdInput').value = id;
    document.getElementById('jumlahBayarInput').value = opt.dataset.nominal;
    document.getElementById('formInvoice').value = opt.dataset.invoice;
    document.getElementById('formVendor').value  = opt.dataset.vendor;

    document.getElementById('tlCreated').textContent  = opt.dataset.created;
    document.getElementById('tlReminder').textContent = opt.dataset.reminder !== '-' ? opt.dataset.reminder : 'Belum terkirim';

    document.getElementById('emptyState').style.display = 'none';
    document.getElementById('infoCard').classList.add('show');
    document.getElementById('formSection').style.display = 'grid';
}

function previewBuktiFile(file, inputEl) {
    resetBuktiPreview();
    if (!file) return;

    const maxBytes = 10 * 1024 * 1024;
    if (file.size > maxBytes) {
        const err = document.getElementById('clientBuktiError');
        err.textContent = 'Ukuran file melebihi 10 MB.';
        err.style.display = 'block';
        if (inputEl) inputEl.value = '';
        return;
    }

    const sizeLabel = file.size >= 1024 * 1024
        ? (file.size / (1024 * 1024)).toFixed(2) + ' MB'
        : Math.ceil(file.size / 1024) + ' KB';

    document.getElementById('fileName').textContent = '📎 ' + file.name + ' (' + sizeLabel + ')';

    if (file.type && file.type.startsWith('image/')) {
        buktiPreviewObjectUrl = URL.createObjectURL(file);
        const img = document.getElementById('filePreviewImg');
        img.src = buktiPreviewObjectUrl;
        img.style.display = 'block';
    }
}

function showFileName(input) {
    previewBuktiFile(input.files[0], input);
}

function handleDrop(e) {
    e.preventDefault();
    const uploadArea = document.getElementById('uploadArea');
    uploadArea.style.borderColor = '#cbd5e1';

    const file = e.dataTransfer.files[0];
    if (!file) return;

    const fileInput = document.getElementById('fileInput');
    if (window.DataTransfer) {
        const dt = new DataTransfer();
        dt.items.add(file);
        fileInput.files = dt.files;
    } else {
        fileInput.files = e.dataTransfer.files;
    }

    previewBuktiFile(file, fileInput);
}

document.addEventListener('DOMContentLoaded', function () {
    const selectedId = document.getElementById('tagihanSelect').value;
    if (selectedId) {
        loadTagihan(selectedId);
    }
});
</script>

@include('partials.notif-script')

</body>
</html>
