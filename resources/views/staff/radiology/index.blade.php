<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Radiologi | TechnoMedic</title>
    <link rel="stylesheet" href="{{ asset('CSS/staff.css') }}">
</head>
<body class="staff-body">
    <div class="staff-shell">
        @include('staff.radiology.partials.sidebar', ['active' => $section === 'all' ? 'dashboard' : $section])
        <main class="staff-main">
            <header class="staff-topbar">
                <div><span class="staff-topbar-kicker">MODUL RADIOLOGI</span><span class="staff-topbar-role">{{ $roleName }}</span></div>
                <span class="staff-topbar-date">{{ now()->locale('id')->translatedFormat('l, d F Y') }}</span>
            </header>
            <div class="staff-content">
                <section class="staff-page-heading">
                    <div>
                        <p class="staff-eyebrow">LAYANAN PENUNJANG MEDIS</p>
                        <h1>{{ match ($section) { 'requests' => 'Permintaan Pemeriksaan', 'queue' => 'Jadwal dan Antrean', 'examinations' => 'Pemeriksaan Radiologi', 'results' => 'Hasil Pemeriksaan', 'history' => 'Riwayat Pemeriksaan', default => 'Dashboard Radiologi' } }}</h1>
                        <p>Kelola permintaan, jadwal, proses pemeriksaan, dan hasil radiologi pasien.</p>
                    </div>
                </section>

                @if (session('success'))
                    <div class="staff-alert staff-alert-success" role="status">{{ session('success') }}</div>
                @endif
                @if ($errors->any())
                    <div class="staff-alert staff-alert-error" role="alert">
                        @foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach
                    </div>
                @endif

                <section class="staff-stat-grid" aria-label="Ringkasan radiologi">
                    <article class="staff-stat-card"><span class="staff-stat-label">Total permintaan</span><strong class="staff-stat-value">{{ number_format($statistics->total) }}</strong><span class="staff-stat-description">Semua permintaan pemeriksaan</span></article>
                    <article class="staff-stat-card"><span class="staff-stat-label">Menunggu konfirmasi</span><strong class="staff-stat-value">{{ number_format($statistics->pending) }}</strong><span class="staff-stat-description">Perlu dijadwalkan Admin</span></article>
                    <article class="staff-stat-card"><span class="staff-stat-label">Jadwal dan pemeriksaan</span><strong class="staff-stat-value">{{ number_format($statistics->scheduled + $statistics->examinations) }}</strong><span class="staff-stat-description">Sedang dalam alur pemeriksaan</span></article>
                    <article class="staff-stat-card"><span class="staff-stat-label">Menunggu interpretasi</span><strong class="staff-stat-value">{{ number_format($statistics->interpretation) }}</strong><span class="staff-stat-description">Menunggu validasi dokter radiologi</span></article>
                </section>

                <section class="staff-panel">
                    <form class="staff-search-form" action="{{ url()->current() }}" method="get">
                        <label class="staff-sr-only" for="search">Cari pemeriksaan radiologi</label>
                        <input id="search" name="search" type="search" value="{{ $search }}" placeholder="Cari nama / No. RM / No. pemeriksaan">
                        <label class="staff-sr-only" for="status">Filter status</label>
                        <select id="status" name="status">
                            <option value="">Semua status</option>
                            @foreach ($statuses as $availableStatus)
                                <option value="{{ $availableStatus }}" @selected($status === $availableStatus)>{{ $availableStatus }}</option>
                            @endforeach
                        </select>
                        <button class="staff-secondary-button" type="submit">Cari / filter</button>
                    </form>
                    <div class="staff-table-wrap">
                        <table class="staff-table">
                            <thead><tr><th>No. pemeriksaan</th><th>Pasien</th><th>Jenis pemeriksaan</th><th>Dokter pengirim</th><th>Jadwal</th><th>Status</th><th>Aksi</th></tr></thead>
                            <tbody>
                                @forelse ($orders as $order)
                                    @php
                                        $statusClass = match ($order->status) {
                                            'Menunggu konfirmasi', 'Menunggu pemeriksaan', 'Menunggu interpretasi' => 'is-pending',
                                            'Terjadwal' => 'is-confirmed',
                                            'Sedang diperiksa' => 'is-arrived',
                                            'Selesai diperiksa', 'Hasil diterbitkan' => 'is-completed',
                                            'Dibatalkan' => 'is-cancelled',
                                            default => '',
                                        };
                                    @endphp
                                    <tr>
                                        <td><strong class="staff-patient-name">{{ $order->exam_number }}</strong><span class="staff-booking-code">{{ \Illuminate\Support\Carbon::parse($order->created_at)->locale('id')->translatedFormat('d M Y, H:i') }}</span></td>
                                        <td><strong class="staff-patient-name">{{ $order->patient_name }}</strong><span class="staff-booking-code">{{ $order->medical_record_number ?: 'No. RM belum tersedia' }}</span></td>
                                        <td>{{ $order->examination_name }}<span class="staff-booking-code">{{ $order->modality }}</span></td>
                                        <td>{{ $order->referring_doctor_name }}</td>
                                        <td>{{ $order->scheduled_at ? \Illuminate\Support\Carbon::parse($order->scheduled_at)->locale('id')->translatedFormat('d M Y, H:i') : 'Belum dijadwalkan' }}</td>
                                        <td><span class="staff-status {{ $statusClass }}">{{ $order->status }}</span></td>
                                        <td><a class="staff-inline-action" href="{{ route('staff.radiology.orders.show', $order->id) }}">Detail</a></td>
                                    </tr>
                                @empty
                                    <tr><td colspan="7" class="staff-table-empty">Belum ada permintaan pemeriksaan radiologi untuk filter ini.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    @if ($orders->hasPages())<div class="staff-pagination">{{ $orders->links() }}</div>@endif
                </section>
                <p class="staff-data-note">Gambar dan hasil pemeriksaan hanya tersedia bagi staf sesuai hak akses masing-masing.</p>
            </div>
        </main>
    </div>
</body>
</html>
