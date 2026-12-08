<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Upload File Excel | Dashboard PLN 2026</title>

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">

    <style>
        :root {
            --pln-blue: #003B7A;
            --pln-blue-2: #005BBB;
            --pln-yellow: #FFD100;
            --pln-light: #EBF4FF;
            --pln-bg: #f1f5f9;
        }
        body { background: var(--pln-bg); font-family: 'Segoe UI', system-ui, -apple-system, sans-serif; color: #1e293b; }
        .navbar-pln { background: linear-gradient(135deg, var(--pln-blue) 0%, var(--pln-blue-2) 100%); box-shadow: 0 2px 14px rgba(0, 59, 122, .3); }
        .navbar-pln .navbar-brand { color: var(--pln-yellow) !important; font-weight: 700; font-size: 1.1rem; }
        .navbar-pln .nav-subtitle { color: rgba(255, 255, 255, .8); font-size: .78rem; }
        .navbar-pln code { color: #FFD100; background: rgba(255, 255, 255, .14); padding: 1px 6px; border-radius: 4px; }
        .section-card { background: #fff; border-radius: 14px; box-shadow: 0 2px 10px rgba(15, 23, 42, .05); border-top: 4px solid var(--pln-blue); }
        .drop-zone {
            border: 2px dashed #94a3b8;
            border-radius: 14px;
            background: #f8fafc;
            transition: all .18s ease;
            cursor: pointer;
        }
        .drop-zone.dragover {
            border-color: var(--pln-blue);
            background: var(--pln-light);
        }
    </style>
</head>
<body>

<nav class="navbar navbar-pln py-2">
    <div class="container-fluid px-4">
        <div>
            <span class="navbar-brand mb-0">
                <i class="bi bi-file-earmark-excel-fill me-2"></i>
                Upload Excel Data Gangguan PLN
            </span>
            <div class="nav-subtitle">Pembaruan Massal Tabel <code>rekapitulasi_gangguan_individu_2026</code> ({{ $totalRows }} data aktif)</div>
        </div>
        <div class="d-flex align-items-center gap-2">
            <a href="{{ route('dashboard') }}" class="btn btn-sm btn-outline-light">
                <i class="bi bi-arrow-left me-1"></i>Kembali ke Dashboard
            </a>
        </div>
    </div>
</nav>

<main class="container py-4" style="max-width: 860px;">

    @if(session('error'))
        <div class="alert alert-danger shadow-sm">
            <i class="bi bi-exclamation-triangle-fill me-2"></i>{{ session('error') }}
        </div>
    @endif

    @if($errors->any())
        <div class="alert alert-danger shadow-sm">
            <ul class="mb-0 small">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="section-card p-4 mb-4">
        <h5 class="fw-bold mb-1" style="color:var(--pln-blue);">
            <i class="bi bi-cloud-arrow-up-fill me-2"></i>Unggah Satu File Excel (.xlsx / .csv)
        </h5>
        <p class="text-muted small mb-3">
            File yang diunggah akan langsung diproses ke database dan memperbarui seluruh grafik, KPI, dan eksplorasi data dashboard secara otomatis.
        </p>

        <form method="POST" action="{{ route('gangguan.upload.store') }}" enctype="multipart/form-data" id="uploadForm">
            @csrf

            <div class="drop-zone p-5 text-center mb-4" id="dropZone">
                <i class="bi bi-file-earmark-spreadsheet text-success" style="font-size: 3rem;"></i>
                <div class="fw-bold mt-2 fs-6" id="fileLabel">Klik untuk memilih file Excel (.xlsx / .csv) atau seret ke sini</div>
                <div class="text-muted small mt-1">Mendukung format ekspor APKT PLN (header otomatis terdeteksi) &bull; Maks. 100 MB</div>
                <input type="file" name="file" id="fileInput" accept=".xlsx,.csv,.txt" class="d-none" required>
            </div>

            <div class="mb-4">
                <label class="form-label fw-bold small text-uppercase text-muted">Mode Pemrosesan</label>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="border rounded-3 p-3 d-flex align-items-start gap-2 h-100 bg-light-subtle" style="cursor:pointer;">
                            <input class="form-check-input mt-1" type="radio" name="mode" value="replace" {{ old('mode', 'replace') === 'replace' ? 'checked' : '' }}>
                            <div>
                                <div class="fw-bold small">Ganti Seluruh Data Dashboard (Replace)</div>
                                <div class="text-muted" style="font-size:.76rem;">Mengganti isi tabel dengan data dari file Excel yang baru diunggah (aman dengan staging sementara).</div>
                            </div>
                        </label>
                    </div>
                    <div class="col-md-6">
                        <label class="border rounded-3 p-3 d-flex align-items-start gap-2 h-100 bg-light-subtle" style="cursor:pointer;">
                            <input class="form-check-input mt-1" type="radio" name="mode" value="upsert" {{ old('mode') === 'upsert' ? 'checked' : '' }}>
                            <div>
                                <div class="fw-bold small">Tambah &amp; Perbarui (Upsert via No Lapor)</div>
                                <div class="text-muted" style="font-size:.76rem;">Menambah baris baru dan memperbarui baris yang <code>no_lapor</code>-nya sudah ada tanpa menghapus data lama.</div>
                            </div>
                        </label>
                    </div>
                </div>
            </div>

            <div class="alert alert-info small mb-4">
                <div class="fw-bold mb-1"><i class="bi bi-shield-check me-1"></i>Aturan Otomatis Saat Pemrosesan:</div>
                <ul class="mb-0 ps-3">
                    <li>Baris berstatus <strong>Dibatalkan</strong> otomatis dilewati (tidak masuk ke data maupun dashboard).</li>
                    <li>Baris dengan Jenis Gangguan <strong>Pelanggan</strong> otomatis dikonversi berdasarkan <em>Penyebab + Tindakan</em> (dan fallback <em>Tindakan</em>) beserta pembaruan <code>kode_gangguan</code>.</li>
                </ul>
            </div>

            <div class="d-flex justify-content-end gap-2">
                <a href="{{ route('dashboard') }}" class="btn btn-outline-secondary">Batal</a>
                <button type="submit" class="btn btn-primary px-4 fw-semibold" id="btnSubmit">
                    <i class="bi bi-upload me-1"></i>Upload &amp; Proses Sekarang
                </button>
            </div>
        </form>
    </div>
</main>

<script>
const dropZone = document.getElementById('dropZone');
const fileInput = document.getElementById('fileInput');
const fileLabel = document.getElementById('fileLabel');
const uploadForm = document.getElementById('uploadForm');
const btnSubmit = document.getElementById('btnSubmit');

dropZone.addEventListener('click', () => fileInput.click());

fileInput.addEventListener('change', () => {
    if (fileInput.files.length) {
        const f = fileInput.files[0];
        const sizeMb = (f.size / 1024 / 1024).toFixed(2);
        fileLabel.textContent = `${f.name} (${sizeMb} MB)`;
        fileLabel.classList.add('text-primary');
    }
});

['dragenter', 'dragover'].forEach(ev => {
    dropZone.addEventListener(ev, e => { e.preventDefault(); dropZone.classList.add('dragover'); });
});

['dragleave', 'drop'].forEach(ev => {
    dropZone.addEventListener(ev, e => { e.preventDefault(); dropZone.classList.remove('dragover'); });
});

dropZone.addEventListener('drop', e => {
    if (e.dataTransfer.files.length) {
        fileInput.files = e.dataTransfer.files;
        fileInput.dispatchEvent(new Event('change'));
    }
});

uploadForm.addEventListener('submit', () => {
    btnSubmit.disabled = true;
    btnSubmit.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Memproses file Excel...';
});
</script>
</body>
</html>
