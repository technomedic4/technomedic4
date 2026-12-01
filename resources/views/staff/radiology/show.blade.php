<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Pemeriksaan Radiologi | TechnoMedic</title>
    <link rel="stylesheet" href="{{ asset('CSS/staff.css') }}">
</head>
<body class="staff-body">
    <div class="staff-shell">
        @include('staff.radiology.partials.sidebar', ['active' => match ($order->status) { 'Menunggu konfirmasi' => 'requests', 'Terjadwal', 'Menunggu pemeriksaan' => 'queue', 'Sedang diperiksa', 'Selesai diperiksa' => 'examinations', 'Menunggu interpretasi', 'Hasil diterbitkan' => 'results', default => 'history' }])
        <main class="staff-main">
            <header class="staff-topbar">
                <div><span class="staff-topbar-kicker">MODUL RADIOLOGI</span><span class="staff-topbar-role">Detail pemeriksaan</span></div>
                <span class="staff-topbar-date">{{ now()->locale('id')->translatedFormat('l, d F Y') }}</span>
            </header>
            <div class="staff-content">
                @if (session('success'))
                    <div class="staff-alert staff-alert-success" role="status">{{ session('success') }}</div>
                @endif
                @if ($errors->any())
                    <div class="staff-alert staff-alert-error" role="alert">
                        @foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach
                    </div>
                @endif
                <section class="staff-page-heading">
                    <div><p class="staff-eyebrow">NO. PEMERIKSAAN {{ $order->exam_number }}</p><h1>{{ $order->examination_name }}</h1><p>{{ $order->modality }} · {{ $order->status }}</p></div>
                    <a class="staff-secondary-button staff-button-link" href="{{ route('staff.radiology.dashboard') }}">Kembali ke dashboard radiologi</a>
                </section>

                <section class="staff-panel staff-encounter-summary">
                    <div class="staff-panel-heading"><div><h2>Identitas dan permintaan</h2><p>Identitas pasien dan dokter pengirim dari rekam medis yang terhubung.</p></div><span class="staff-status {{ $order->status === 'Hasil diterbitkan' ? 'is-completed' : ($order->status === 'Dibatalkan' ? 'is-cancelled' : 'is-pending') }}">{{ $order->status }}</span></div>
                    <div class="staff-encounter-grid">
                        <div><span class="staff-stat-label">PASIEN</span><strong>{{ $order->patient_name }}</strong></div>
                        <div><span class="staff-stat-label">NOMOR REKAM MEDIS</span><strong>{{ $order->medical_record_number ?: 'Belum tersedia' }}</strong></div>
                        <div><span class="staff-stat-label">DOKTER PENGIRIM</span><strong>{{ $order->referring_doctor_name }}</strong></div>
                        <div><span class="staff-stat-label">JADWAL</span><strong>{{ $order->scheduled_at ? \Illuminate\Support\Carbon::parse($order->scheduled_at)->locale('id')->translatedFormat('d F Y, H:i') : 'Belum dijadwalkan' }}</strong></div>
                        <div><span class="staff-stat-label">CATATAN KLINIS</span><strong>{{ $order->clinical_notes ?: 'Tidak ada catatan klinis' }}</strong></div>
                        <div><span class="staff-stat-label">JENIS PEMERIKSAAN</span><strong>{{ $order->examination_name }} · {{ $order->modality }}</strong></div>
                    </div>
                </section>

                @if (in_array($roleName, ['Admin', 'Resepsionis'], true))
                    @if ($order->status === 'Menunggu konfirmasi')
                        <section class="staff-form-panel">
                            <div class="staff-panel-heading"><div><h2>Atur jadwal pemeriksaan</h2><p>Pilih tanggal dan waktu untuk mengonfirmasi permintaan.</p></div></div>
                            <form class="staff-data-form" method="post" action="{{ route('staff.radiology.orders.schedule', $order->id) }}">
                                @csrf
                                <div class="staff-form-grid">
                                    <div class="staff-form-field"><label for="scheduled_at">Tanggal dan waktu <span>*</span></label><input id="scheduled_at" name="scheduled_at" type="datetime-local" value="{{ old('scheduled_at') }}" min="{{ now()->format('Y-m-d\TH:i') }}" required></div>
                                </div>
                                <div class="staff-form-actions"><button class="staff-action-button" type="submit">Konfirmasi jadwal</button></div>
                            </form>
                        </section>
                    @elseif ($order->status === 'Terjadwal')
                        <section class="staff-panel">
                            <div class="staff-panel-heading"><div><h2>Jadwal dikonfirmasi</h2><p>Masukkan pasien ke antrean saat siap menjalani pemeriksaan.</p></div></div>
                            <form class="staff-data-form" method="post" action="{{ route('staff.radiology.orders.queue', $order->id) }}">@csrf<div class="staff-form-actions"><button class="staff-action-button" type="submit">Masukkan ke antrean</button></div></form>
                        </section>
                    @endif
                    @if (! in_array($order->status, ['Hasil diterbitkan', 'Dibatalkan'], true))
                        <section class="staff-panel">
                            <div class="staff-panel-heading"><div><h2>Pembatalan</h2><p>Permintaan yang telah diterbitkan tidak dapat dibatalkan.</p></div></div>
                            <form class="staff-data-form" method="post" action="{{ route('staff.radiology.orders.cancel', $order->id) }}">@csrf<div class="staff-form-actions"><button class="staff-small-action is-danger" type="submit">Batalkan pemeriksaan</button></div></form>
                        </section>
                    @endif
                @endif

                @if ($roleName === 'Perawat' && $order->status === 'Menunggu pemeriksaan')
                    <section class="staff-form-panel">
                        <div class="staff-panel-heading"><div><h2>Verifikasi pasien</h2><p>Masukkan nomor rekam medis pasien. Jika belum tersedia, gunakan nama lengkap sesuai data.</p></div></div>
                        <form class="staff-data-form" method="post" action="{{ route('staff.radiology.orders.verify', $order->id) }}">
                            @csrf
                            <div class="staff-form-grid">
                                <div class="staff-form-field"><label for="patient_identifier">Nomor RM / nama lengkap pasien <span>*</span></label><input id="patient_identifier" name="patient_identifier" maxlength="100" required></div>
                            </div>
                            <div class="staff-form-actions"><button class="staff-action-button" type="submit">Verifikasi dan mulai pemeriksaan</button></div>
                        </form>
                    </section>
                @endif

                @if ($roleName === 'Perawat' && $order->status === 'Sedang diperiksa')
                    <section class="staff-form-panel">
                        <div class="staff-panel-heading"><div><h2>Selesaikan pemeriksaan</h2><p>Unggah gambar hasil pemeriksaan dan catat proses pemeriksaan. Interpretasi medis dilakukan Dokter Radiologi.</p></div></div>
                        <form class="staff-data-form" method="post" enctype="multipart/form-data" action="{{ route('staff.radiology.orders.complete', $order->id) }}">
                            @csrf
                            <div class="staff-form-grid">
                                <div class="staff-form-field staff-field-wide"><label for="examination_notes">Catatan pemeriksaan <span>*</span></label><textarea id="examination_notes" name="examination_notes" rows="4" maxlength="5000" required>{{ old('examination_notes') }}</textarea></div>
                                <div class="staff-form-field staff-field-wide"><label for="images">Gambar hasil pemeriksaan <span>*</span></label><input id="images" name="images[]" type="file" accept="image/jpeg,image/png,image/webp" multiple required><small>Format JPG, PNG, atau WEBP; maksimal 20 MB per gambar dan 10 gambar.</small></div>
                            </div>
                            <div class="staff-form-actions"><button class="staff-action-button" type="submit">Simpan pemeriksaan</button></div>
                        </form>
                    </section>
                @endif

                @if ($order->examination_id)
                    <section class="staff-panel">
                        <div class="staff-panel-heading"><div><h2>Gambar pemeriksaan</h2><p>{{ $images->count() }} gambar tersimpan pada penyimpanan privat.</p></div></div>
                        @if ($images->isNotEmpty())
                            <div class="staff-record-field">
                                @foreach ($images as $image)
                                    <p><a class="staff-inline-action" href="{{ route('staff.radiology.images.show', $image->id) }}" target="_blank" rel="noopener">{{ $image->original_name }}</a> · {{ number_format($image->file_size / 1024, 0) }} KB</p>
                                @endforeach
                            </div>
                        @else
                            <p class="staff-empty-state">Belum ada gambar pemeriksaan.</p>
                        @endif
                        @if ($order->examination_notes)
                            <div class="staff-record-field"><span>Catatan pemeriksaan</span><p class="staff-pre-line">{{ $order->examination_notes }}</p></div>
                        @endif
                    </section>
                @endif

                @if ($roleName === 'Dokter Radiologi' && in_array($order->status, ['Selesai diperiksa', 'Menunggu interpretasi'], true))
                    <section class="staff-form-panel">
                        <div class="staff-panel-heading"><div><h2>Interpretasi radiologi</h2><p>Isi deskripsi dan kesimpulan berdasarkan gambar. Hasil hanya tersedia untuk dokter pengirim setelah diterbitkan.</p></div></div>
                        <form class="staff-data-form" method="post" action="{{ route('staff.radiology.orders.interpretation', $order->id) }}">
                            @csrf
                            <div class="staff-form-grid">
                                <div class="staff-form-field staff-field-wide"><label for="description">Deskripsi / temuan <span>*</span></label><textarea id="description" name="description" rows="6" maxlength="10000" required>{{ old('description', $order->result_description) }}</textarea></div>
                                <div class="staff-form-field staff-field-wide"><label for="conclusion">Kesimpulan <span>*</span></label><textarea id="conclusion" name="conclusion" rows="4" maxlength="5000" required>{{ old('conclusion', $order->result_conclusion) }}</textarea></div>
                            </div>
                            <div class="staff-form-actions"><button class="staff-action-button" type="submit">Simpan draf interpretasi</button></div>
                        </form>
                    </section>
                @endif

                @if ($order->result_id)
                    <section class="staff-panel staff-consultation-record">
                        <div class="staff-panel-heading"><div><h2>Hasil radiologi</h2><p>{{ $order->published_at ? 'Diterbitkan '.\Illuminate\Support\Carbon::parse($order->published_at)->locale('id')->translatedFormat('d F Y, H:i') : 'Draf belum diterbitkan' }}</p></div></div>
                        <div class="staff-record-field"><span>Deskripsi / temuan</span><p class="staff-pre-line">{{ $order->result_description }}</p></div>
                        <div class="staff-record-field"><span>Kesimpulan</span><p class="staff-pre-line">{{ $order->result_conclusion }}</p></div>
                        @if ($order->validated_by_user_id)
                            <div class="staff-record-field"><span>Dokter Radiologi yang memvalidasi</span><p>{{ DB::table('doctors')->where('id', $order->validated_by_doctor_id)->value('full_name') }} · {{ DB::table('users')->where('id', $order->validated_by_user_id)->value('email') }}</p></div>
                        @endif
                    </section>
                @endif

                @if ($roleName === 'Dokter Radiologi' && $order->status === 'Menunggu interpretasi' && $order->result_id && ! $order->published_at)
                    <section class="staff-panel">
                        <div class="staff-panel-heading"><div><h2>Validasi dan terbitkan</h2><p>Pastikan temuan dan kesimpulan telah diperiksa sebelum menerbitkan hasil.</p></div></div>
                        <form class="staff-data-form" method="post" action="{{ route('staff.radiology.orders.publish', $order->id) }}">@csrf<div class="staff-form-actions"><button class="staff-action-button" type="submit">Validasi dan terbitkan hasil</button></div></form>
                    </section>
                @endif
            </div>
        </main>
    </div>
</body>
</html>
