<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>SIMANTA — Kelola Data Tagihan</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/simanta.css') }}">
</head>
<body class="simanta-app">

@include('partials.sidebar', ['active' => 'tagihan'])

<div class="main">

    @include('partials.topbar', [
        'title' => 'Kelola Data Tagihan',
        'subtitle' => 'Tambah, ubah, dan hapus data tagihan operasional',
    ])

    <div class="content">

        @if(session('success'))
            <div class="alert-success">✅ {{ session('success') }}</div>
        @endif

        @if($errors->any())
            <div class="alert-error">
                ⚠️ {{ $errors->first() }}
            </div>
        @endif

        <div class="toolbar">
            <form method="GET" action="{{ route('tagihan.index') }}" style="flex:1;max-width:400px;">
                <div class="search-box">
                    @include('partials.icon', ['name' => 'search'])
                    <input type="text" name="search" placeholder="Cari no. invoice, tagihan, atau vendor..." value="{{ request('search') }}">
                </div>
            </form>
            <button type="button" class="btn-primary" onclick="bukaModal()">
                @include('partials.icon', ['name' => 'plus'])
                Tambah Tagihan
            </button>
        </div>

        <div class="card">
            <div class="card-header">
                <div>
                    <h3>{{ $tagihans->count() }} Tagihan Terdaftar</h3>
                    <p>Semua data tagihan operasional</p>
                </div>
            </div>
            <table>
                <thead>
                    <tr>
                        <th>No. Invoice</th>
                        <th>Nama Tagihan</th>
                        <th>Vendor</th>
                        <th>Kategori</th>
                        <th>Jatuh Tempo</th>
                        <th>Nominal</th>
                        <th>Status</th>
                        <th width="140">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @if($tagihans->count() > 0)
                        @foreach($tagihans as $t)
                        @php
                            $invoiceUrl = $t->file_invoice
                                ? route('lampiran.show', ['folder' => dirname($t->file_invoice), 'filename' => basename($t->file_invoice)])
                                : '';
                            $invoiceIsImage = $t->file_invoice && preg_match('/\.(jpe?g|png|webp)$/i', $t->file_invoice);
                        @endphp
                        <tr>
                            <td class="td-inv">
                                {{ $t->nomor_invoice }}
                                @if($invoiceUrl)
                                    <div class="td-sub">
                                        <a href="{{ $invoiceUrl }}" target="_blank" rel="noopener" style="color:#005BAC;text-decoration:underline;">
                                            Lihat Bukti Invoice
                                        </a>
                                    </div>
                                @endif
                            </td>
                            <td>
                                {{ \Illuminate\Support\Str::limit($t->nama_tagihan, 40) }}
                                @if($t->nomor_kontrak)
                                    <div class="td-sub">{{ $t->nomor_kontrak }}</div>
                                @endif
                            </td>
                            <td>{{ $t->nama_vendor ?? $t->vendor?->nama_vendor ?? '-' }}</td>
                            <td><span class="kategori-badge">{{ $t->kategori?->nama_kategori ?? '-' }}</span></td>
                            <td>{{ $t->tanggal_jatuh_tempo ? $t->tanggal_jatuh_tempo->format('d M Y') : '-' }}</td>
                            <td>Rp {{ number_format($t->nominal, 0, ',', '.') }}</td>
                            <td>
                                @if($t->status === 'paid')
                                    <span class="badge badge-paid">Lunas</span>
                                @elseif($t->status === 'upcoming')
                                    <span class="badge badge-upcoming">Akan JT</span>
                                @elseif($t->status === 'overdue')
                                    <span class="badge badge-overdue">Terlambat</span>
                                @else
                                    <span class="badge badge-draft">Draft</span>
                                @endif
                            </td>
                            <td>
                                <button
                                    type="button"
                                    class="btn-edit"
                                    data-id="{{ $t->id }}"
                                    data-invoice="{{ $t->nomor_invoice }}"
                                    data-kontrak="{{ $t->nomor_kontrak }}"
                                    data-nama="{{ $t->nama_tagihan }}"
                                    data-vendor="{{ $t->nama_vendor ?? $t->vendor?->nama_vendor }}"
                                    data-kategori="{{ $t->kategori_id }}"
                                    data-nominal="{{ (float) $t->nominal == (int) $t->nominal ? (int) $t->nominal : $t->nominal }}"
                                    data-invoice_date="{{ $t->tanggal_invoice ? $t->tanggal_invoice->format('Y-m-d') : '' }}"
                                    data-jt="{{ $t->tanggal_jatuh_tempo ? $t->tanggal_jatuh_tempo->format('Y-m-d') : '' }}"
                                    data-status="{{ $t->status }}"
                                    data-deskripsi="{{ $t->deskripsi }}"
                                    data-file="{{ $invoiceUrl }}"
                                    data-file-is-image="{{ $invoiceIsImage ? '1' : '0' }}"
                                    onclick="editTagihan(this)">
                                    @include('partials.icon', ['name' => 'edit'])
                                </button>

                                <form
                                    action="{{ route('tagihan.destroy', $t->id) }}"
                                    method="POST"
                                    style="display:inline;">
                                    @csrf
                                    @method('DELETE')
                                    <button
                                        type="submit"
                                        class="btn-delete"
                                        onclick="return confirm('Hapus tagihan ini?')">
                                        @include('partials.icon', ['name' => 'trash'])
                                    </button>
                                </form>
                            </td>
                        </tr>
                        @endforeach
                    @else
                        <tr>
                            <td colspan="8" style="text-align:center;color:#94a3b8;padding:40px;">
                                Belum ada data tagihan
                            </td>
                        </tr>
                    @endif
                </tbody>
            </table>
        </div>

    </div>
</div>

<div class="modal-overlay" id="modalOverlay">
    <div class="modal">
        <div class="modal-header">
            <div>
                <h3 id="modalTitle">Tambah Tagihan Baru</h3>
                <p id="modalSubtitle">Isi formulir data tagihan operasional perusahaan</p>
            </div>
            <button type="button" class="modal-close" onclick="tutupModal()">✕</button>
        </div>

        <form id="formTagihan" method="POST" action="{{ route('tagihan.store') }}" enctype="multipart/form-data">
            @csrf
            <input type="hidden" id="edit_id" name="edit_id" value="{{ old('edit_id') }}">
            <div class="modal-body">

                <div class="form-row">
                    <div class="form-group">
                        <label>Nomor Invoice <span class="required">*</span></label>
                        <input type="text" id="nomor_invoice" name="nomor_invoice" value="{{ old('nomor_invoice', $nextInvoice) }}" placeholder="INV-2026-019" required>
                        @error('nomor_invoice')<div class="field-error">{{ $message }}</div>@enderror
                    </div>
                    <div class="form-group">
                        <label>Nomor Kontrak</label>
                        <input type="text" id="nomor_kontrak" name="nomor_kontrak" value="{{ old('nomor_kontrak') }}" placeholder="KTR/2026/XXX/001">
                    </div>
                </div>

                <div class="form-row full">
                    <div class="form-group">
                        <label>Nama Tagihan <span class="required">*</span></label>
                        <input type="text" id="nama_tagihan" name="nama_tagihan" value="{{ old('nama_tagihan') }}" placeholder="contoh: Sewa Kendaraan Operasional — Januari 2026" required>
                        @error('nama_tagihan')<div class="field-error">{{ $message }}</div>@enderror
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>Nama Vendor <span class="required">*</span></label>
                        <input
                            type="text"
                            id="nama_vendor"
                            name="nama_vendor"
                            value="{{ old('nama_vendor') }}"
                            placeholder="Masukkan nama vendor"
                            required>
                        @error('nama_vendor')<div class="field-error">{{ $message }}</div>@enderror
                    </div>
                    <div class="form-group">
                        <label>Kategori <span class="required">*</span></label>
                        <select id="kategori_id" name="kategori_id" required>
                            <option value="">-- Pilih Kategori --</option>
                            @foreach($kategoris as $k)
                                <option value="{{ $k->id }}" {{ old('kategori_id') == $k->id ? 'selected' : '' }}>
                                    {{ $k->nama_kategori }}
                                </option>
                            @endforeach
                        </select>
                        @error('kategori_id')<div class="field-error">{{ $message }}</div>@enderror
                    </div>
                </div>

                <div class="form-row full">
                    <div class="form-group">
                        <label>Nominal (Rp) <span class="required">*</span></label>
                        <div class="input-prefix">
                            <span>Rp</span>
                            <input type="number" id="nominal" name="nominal" value="{{ old('nominal') }}" placeholder="Contoh: 5000000" min="0" step="any" required>
                        </div>
                        @error('nominal')<div class="field-error">{{ $message }}</div>@enderror
                    </div>
                </div>

                <div class="form-row three">
                    <div class="form-group">
                        <label>Tanggal Invoice <span class="required">*</span></label>
                        <input type="date" id="tanggal_invoice" name="tanggal_invoice" value="{{ old('tanggal_invoice') }}" required>
                        @error('tanggal_invoice')<div class="field-error">{{ $message }}</div>@enderror
                    </div>
                    <div class="form-group">
                        <label>Jatuh Tempo <span class="required">*</span></label>
                        <input type="date" id="jatuhTempo" name="tanggal_jatuh_tempo" value="{{ old('tanggal_jatuh_tempo') }}" required>
                        @error('tanggal_jatuh_tempo')<div class="field-error">{{ $message }}</div>@enderror
                    </div>
                    <div class="form-group">
                        <label>Reminder Date</label>
                        <input type="text" id="reminderDate" placeholder="Otomatis" readonly style="background:#f1f5f9;color:#64748b;">
                        <div class="hint">7 hari sebelum jatuh tempo</div>
                    </div>
                </div>

                <div class="form-row full">
                    <div class="form-group">
                        <label>Status <span class="required">*</span></label>
                        <select id="status" name="status" required>
                            <option value="">-- Pilih Status --</option>
                            <option value="draft"    {{ old('status') == 'draft'    ? 'selected' : '' }}>Draft</option>
                            <option value="upcoming" {{ old('status') == 'upcoming' ? 'selected' : '' }}>Akan Jatuh Tempo</option>
                            <option value="overdue"  {{ old('status') == 'overdue'  ? 'selected' : '' }}>Terlambat</option>
                            <option value="paid"     {{ old('status') == 'paid'     ? 'selected' : '' }}>Lunas</option>
                        </select>
                        @error('status')<div class="field-error">{{ $message }}</div>@enderror
                    </div>
                </div>

                <div class="form-row full">
                    <div class="form-group">
                        <label>Deskripsi / Catatan</label>
                        <textarea id="deskripsi" name="deskripsi" rows="2" placeholder="Catatan tambahan tagihan...">{{ old('deskripsi') }}</textarea>
                        @error('deskripsi')<div class="field-error">{{ $message }}</div>@enderror
                    </div>
                </div>

                <div class="form-row full">
                    <div class="form-group">
                        <label>Upload Bukti Invoice (PDF / Gambar)</label>
                        <input
                            type="file"
                            id="file_invoice"
                            name="file_invoice"
                            accept=".pdf,.jpg,.jpeg,.png,.webp,application/pdf,image/jpeg,image/png,image/webp">
                        <div class="hint">
                            Format PDF, JPG, JPEG, PNG, atau WEBP • Maksimal 10 MB
                        </div>
                        <div id="clientFileError" class="field-error" style="display:none;"></div>
                        <div id="newInvoicePreview" style="display:none;margin-top:8px;font-size:12px;color:#334155;">
                            <div id="newInvoiceName" style="margin-bottom:6px;font-weight:500;"></div>
                            <img id="newInvoiceImg" src="" alt="Preview bukti invoice" style="display:none;max-height:140px;border-radius:8px;border:1px solid #cbd5e1;">
                        </div>
                        <div id="existingInvoiceWrap" style="display:none;margin-top:8px;font-size:12px;">
                            File saat ini: <a id="existingInvoiceLink" href="#" target="_blank" rel="noopener" style="color:#005BAC;text-decoration:underline;">Lihat Bukti Invoice</a>
                            <img id="existingInvoiceImg" src="" alt="Bukti invoice tersimpan" style="display:none;margin-top:6px;max-height:140px;border-radius:8px;border:1px solid #cbd5e1;">
                        </div>
                        @error('file_invoice')
                            <div class="field-error">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

            </div>

            <div class="modal-footer">
                <button type="button" class="btn-cancel" onclick="tutupModal()">Batal</button>
                <button type="submit" class="btn-save">✔ Simpan Tagihan</button>
            </div>
        </form>
    </div>
</div>

<script>
    let invoicePreviewObjectUrl = null;

    function resetInvoicePreview() {
        if (invoicePreviewObjectUrl) {
            URL.revokeObjectURL(invoicePreviewObjectUrl);
            invoicePreviewObjectUrl = null;
        }
        document.getElementById('newInvoicePreview').style.display = 'none';
        document.getElementById('newInvoiceName').textContent = '';
        const img = document.getElementById('newInvoiceImg');
        img.src = '';
        img.style.display = 'none';
        const err = document.getElementById('clientFileError');
        err.textContent = '';
        err.style.display = 'none';
    }

    document.getElementById('file_invoice').addEventListener('change', function () {
        resetInvoicePreview();
        const file = this.files[0];
        if (!file) return;

        const maxBytes = 10 * 1024 * 1024;
        if (file.size > maxBytes) {
            const err = document.getElementById('clientFileError');
            err.textContent = 'Ukuran file melebihi 10 MB.';
            err.style.display = 'block';
            this.value = '';
            return;
        }

        const sizeLabel = file.size >= 1024 * 1024
            ? (file.size / (1024 * 1024)).toFixed(2) + ' MB'
            : Math.ceil(file.size / 1024) + ' KB';

        document.getElementById('newInvoiceName').textContent = '📎 ' + file.name + ' (' + sizeLabel + ')';
        document.getElementById('newInvoicePreview').style.display = 'block';

        if (file.type && file.type.startsWith('image/')) {
            invoicePreviewObjectUrl = URL.createObjectURL(file);
            const img = document.getElementById('newInvoiceImg');
            img.src = invoicePreviewObjectUrl;
            img.style.display = 'block';
        }
    });

    function updateReminderPreview(dateStr) {
        const reminderInput = document.getElementById('reminderDate');
        if (!dateStr) {
            reminderInput.value = '';
            reminderInput.placeholder = 'Otomatis';
            return;
        }
        const jt = new Date(dateStr + 'T00:00:00');
        if (Number.isNaN(jt.getTime())) {
            reminderInput.value = '';
            reminderInput.placeholder = 'Otomatis';
            return;
        }
        jt.setDate(jt.getDate() - 7);
        reminderInput.value = jt.toLocaleDateString('id-ID', { day: '2-digit', month: 'long', year: 'numeric' });
    }

    function bukaModal(resetForm = true) {
        const form = document.getElementById('formTagihan');
        const existingMethod = document.getElementById('methodPUT');
        const editIdEl = document.getElementById('edit_id');

        if (resetForm) {
            form.reset();
            editIdEl.value = '';
            document.getElementById('nomor_invoice').value = "{{ $nextInvoice }}";
            updateReminderPreview('');
        }

        const editId = !resetForm ? (editIdEl.value || '').trim() : '';
        if (editId) {
            document.getElementById('modalTitle').textContent = 'Edit Tagihan';
            document.getElementById('modalSubtitle').textContent = 'Perbarui data tagihan operasional';
            form.action = "/tagihan/" + encodeURIComponent(editId);
            if (!existingMethod) {
                const method = document.createElement('input');
                method.type = 'hidden';
                method.name = '_method';
                method.value = 'PUT';
                method.id = 'methodPUT';
                form.appendChild(method);
            }
            updateReminderPreview(document.getElementById('jatuhTempo').value);
        } else {
            document.getElementById('modalTitle').textContent = 'Tambah Tagihan Baru';
            document.getElementById('modalSubtitle').textContent = 'Isi formulir data tagihan operasional perusahaan';
            form.action = "{{ route('tagihan.store') }}";
            if (existingMethod) {
                existingMethod.remove();
            }
            if (!resetForm) {
                updateReminderPreview(document.getElementById('jatuhTempo').value);
            }
        }

        resetInvoicePreview();
        document.getElementById('existingInvoiceWrap').style.display = 'none';
        const existingImg = document.getElementById('existingInvoiceImg');
        existingImg.src = '';
        existingImg.style.display = 'none';

        document.getElementById('modalOverlay').classList.add('active');
        document.body.style.overflow = 'hidden';
    }

    function tutupModal() {
        document.getElementById('modalOverlay').classList.remove('active');
        document.body.style.overflow = '';
    }

    document.getElementById('modalOverlay').addEventListener('click', function(e) {
        if (e.target === this) tutupModal();
    });

    document.getElementById('jatuhTempo').addEventListener('change', function() {
        updateReminderPreview(this.value);
    });

    @if($errors->any())
        window.onload = () => bukaModal(false);
    @endif

    function editTagihan(btn) {
        bukaModal(true);

        document.getElementById('modalTitle').textContent = 'Edit Tagihan';
        document.getElementById('modalSubtitle').textContent = 'Perbarui data tagihan operasional';
        document.getElementById('edit_id').value = btn.dataset.id || '';
        document.getElementById('formTagihan').action = "/tagihan/" + encodeURIComponent(btn.dataset.id || '');

        if (!document.getElementById('methodPUT')) {
            const method = document.createElement('input');
            method.type = 'hidden';
            method.name = '_method';
            method.value = 'PUT';
            method.id = 'methodPUT';
            document.getElementById('formTagihan').appendChild(method);
        }

        document.getElementById('nomor_invoice').value = btn.dataset.invoice || '';
        document.getElementById('nomor_kontrak').value = btn.dataset.kontrak || '';
        document.getElementById('nama_tagihan').value = btn.dataset.nama || '';
        document.getElementById('nama_vendor').value = btn.dataset.vendor || '';
        document.getElementById('kategori_id').value = btn.dataset.kategori || '';
        document.getElementById('nominal').value = btn.dataset.nominal || '';
        document.getElementById('tanggal_invoice').value = btn.dataset.invoice_date || '';
        document.getElementById('jatuhTempo').value = btn.dataset.jt || '';
        document.getElementById('status').value = btn.dataset.status || '';
        document.getElementById('deskripsi').value = btn.dataset.deskripsi || '';
        document.getElementById('file_invoice').value = '';
        updateReminderPreview(btn.dataset.jt || '');

        const existingWrap = document.getElementById('existingInvoiceWrap');
        const existingLink = document.getElementById('existingInvoiceLink');
        const existingImg = document.getElementById('existingInvoiceImg');
        if (btn.dataset.file) {
            existingLink.href = btn.dataset.file;
            existingWrap.style.display = 'block';
            if (btn.dataset.fileIsImage === '1') {
                existingImg.src = btn.dataset.file;
                existingImg.style.display = 'block';
            } else {
                existingImg.src = '';
                existingImg.style.display = 'none';
            }
        } else {
            existingWrap.style.display = 'none';
            existingImg.src = '';
            existingImg.style.display = 'none';
        }
    }
</script>

@include('partials.notif-script')

</body>
</html>
