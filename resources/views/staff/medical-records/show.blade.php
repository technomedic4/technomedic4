<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Rekam Medis | TechnoMedic</title>
    <link rel="stylesheet" href="{{ asset('CSS/staff.css') }}">
</head>
<body class="staff-body">
    <div class="staff-shell">
        <aside class="staff-sidebar">
            <a class="staff-brand" href="{{ route('staff.dashboard') }}">TechnoMedic<span>.</span></a>
            <p class="staff-sidebar-caption">PORTAL RUMAH SAKIT</p>
            <div class="staff-sidebar-user">
                <span class="staff-user-avatar">{{ mb_strtoupper(mb_substr(auth()->user()->email, 0, 1)) }}</span>
                <span class="staff-user-copy">
                    <strong>{{ auth()->user()->email }}</strong>
                    <span>{{ auth()->user()->role_id ? \App\Support\HospitalStaffRole::tryFrom(DB::table('roles')->where('id', auth()->user()->role_id)->value('role_name'))?->value ?? 'Staf' : 'Staf' }}</span>
                </span>
            </div>
            <nav class="staff-navigation" aria-label="Navigasi portal staf">
                <span class="staff-navigation-label">MENU UTAMA</span>
                <a class="staff-navigation-link" href="{{ route('staff.dashboard') }}"><span class="staff-navigation-icon">⌂</span>Dashboard</a>
                <a class="staff-navigation-link is-active" href="{{ route('staff.medical-records.index') }}" aria-current="page"><span class="staff-navigation-icon">＋</span>Rekam medis & laporan</a>
            </nav>
            <form class="staff-logout-form" action="{{ route('logout') }}" method="post">@csrf<button class="staff-logout-button" type="submit">Keluar dari portal</button></form>
        </aside>

        <main class="staff-main">
            <header class="staff-topbar">
                <div><span class="staff-topbar-kicker">CATATAN KLINIS</span><span class="staff-topbar-role">Detail rekam medis</span></div>
                <span class="staff-topbar-date">{{ now()->locale('id')->translatedFormat('l, d F Y') }}</span>
            </header>
            <div class="staff-content">
                <section class="staff-page-heading">
                    <div>
                        <p class="staff-eyebrow">IDENTITAS PASIEN</p>
                        <h1>{{ $patient->full_name }}</h1>
                        <p>{{ $patient->medical_record_number ?: 'Nomor rekam medis belum tersedia' }}</p>
                    </div>
                    <div class="staff-button-group">
                        <a class="staff-secondary-button staff-button-link" href="{{ route('staff.medical-records.report', $patient->id) }}">Lihat laporan</a>
                        <a class="staff-secondary-button staff-button-link" href="{{ route('staff.medical-records.pdf.download', $patient->id) }}">Unduh PDF</a>
                        <a class="staff-secondary-button staff-button-link" href="{{ route('staff.medical-records.index') }}">Kembali ke daftar pasien</a>
                    </div>
                </section>

                <section class="staff-panel staff-encounter-summary">
                    <div class="staff-panel-heading"><div><h2>Profil pasien</h2></div></div>
                    <div class="staff-encounter-grid">
                        <div><span class="staff-stat-label">NO. RM</span><strong>{{ $patient->medical_record_number ?: 'Belum tersedia' }}</strong></div>
                        <div><span class="staff-stat-label">NIK</span><strong>{{ $patient->national_id ?: 'Belum tercatat' }}</strong></div>
                        <div><span class="staff-stat-label">JENIS KELAMIN</span><strong>{{ $patient->gender === 'L' ? 'Laki-laki' : ($patient->gender === 'P' ? 'Perempuan' : 'Belum dicatat') }}</strong></div>
                        <div><span class="staff-stat-label">TANGGAL LAHIR</span><strong>{{ $patient->birth_date ? \Illuminate\Support\Carbon::parse($patient->birth_date)->locale('id')->translatedFormat('d F Y') : 'Belum dicatat' }}</strong></div>
                        <div><span class="staff-stat-label">TELEPON</span><strong>{{ $patient->phone_number ?: 'Belum dicatat' }}</strong></div>
                        <div><span class="staff-stat-label">ALAMAT</span><strong>{{ $patient->address ?: 'Belum dicatat' }}</strong></div>
                    </div>
                </section>

                <section class="staff-panel">
                    <div class="staff-panel-heading"><div><h2>Riwayat kunjungan</h2><p>Catatan hasil pemeriksaan dan terapi yang tersimpan dalam sistem.</p></div></div>
                    <div class="staff-table-wrap">
                        <table class="staff-table">
                            <thead>
                                <tr>
                                    <th>Tanggal</th>
                                    <th>Dokter & unit</th>
                                    <th>Jenis konsultasi</th>
                                    <th>Keluhan</th>
                                    <th>Diagnosis</th>
                                    <th>Rencana terapi</th>
                                    <th>Keputusan dokter</th>
                                    <th>Rujukan spesialis</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($records as $record)
                                    @php
                                        $consultationDate = $record->appointment_date ? \Illuminate\Support\Carbon::parse($record->appointment_date)->locale('id')->translatedFormat('d F Y') : '—';
                                    @endphp
                                    <tr>
                                        <td>{{ $consultationDate }}</td>
                                        <td><strong class="staff-patient-name">{{ $record->doctor_name }}</strong><span class="staff-booking-code">{{ $record->department_name }}</span></td>
                                        <td>{{ $record->consultation_type ?: 'In-Person' }}</td>
                                        <td>{{ $record->initial_complaint ?: 'Belum ada keluhan' }}</td>
                                        <td>{{ $record->diagnosis ?: 'Belum ada diagnosis' }}</td>
                                        <td>{{ $record->treatment_plan ?: 'Belum ada rencana terapi' }}</td>
                                        <td>{{ $record->disposition ?: 'Belum ada keputusan' }}</td>
                                        <td>{{ $record->referral_department_name ?: (in_array($record->department_name, ['Umum', 'Poli Umum'], true) ? 'Tidak perlu dirujuk' : '—') }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="8" class="staff-table-empty">Belum ada riwayat kunjungan untuk pasien ini.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </section>

                <section class="staff-panel">
                    <div class="staff-panel-heading"><div><h2>Riwayat tindakan perawat</h2><p>Daftar tindakan yang dicatat perawat selama pasien menjalani rawat inap.</p></div></div>
                    <div class="staff-table-wrap">
                        <table class="staff-table">
                            <thead>
                                <tr>
                                    <th>Waktu</th>
                                    <th>Tindakan</th>
                                    <th>Catatan</th>
                                    <th>Dicatat oleh</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($nursingTreatments as $treatment)
                                    <tr>
                                        <td>{{ $treatment->created_at ? \Illuminate\Support\Carbon::parse($treatment->created_at)->locale('id')->translatedFormat('d F Y, H:i') : '—' }}</td>
                                        <td>{{ $treatment->treatment_name }}</td>
                                        <td>{{ $treatment->notes ?: '—' }}</td>
                                        <td>{{ $treatment->recorded_by ?: '—' }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="4" class="staff-table-empty">Belum ada tindakan perawat yang dicatat untuk pasien ini.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </section>

                <section class="staff-panel">
                    <div class="staff-panel-heading"><div><h2>Hasil pemeriksaan radiologi</h2><p>Hasil yang sudah divalidasi dan diterbitkan oleh Dokter Radiologi.</p></div></div>
                    @forelse ($radiologyOrders as $radiologyOrder)
                        <article class="staff-record-field">
                            <span>{{ $radiologyOrder->examination_name }} · {{ $radiologyOrder->modality }} · {{ $radiologyOrder->exam_number }}</span>
                            <p><strong>Dokter pengirim:</strong> {{ $radiologyOrder->referring_doctor_name }} · <strong>Dokter Radiologi:</strong> {{ $radiologyOrder->validating_doctor_name }}</p>
                            <p><strong>Deskripsi / temuan</strong></p>
                            <p class="staff-pre-line">{{ $radiologyOrder->description }}</p>
                            <p><strong>Kesimpulan</strong></p>
                            <p class="staff-pre-line">{{ $radiologyOrder->conclusion }}</p>
                            <p>Diterbitkan {{ \Illuminate\Support\Carbon::parse($radiologyOrder->published_at)->locale('id')->translatedFormat('d F Y, H:i') }}</p>
                            @foreach ($radiologyImages->get($radiologyOrder->id, collect()) as $radiologyImage)
                                <a class="staff-inline-action" href="{{ route('staff.radiology.images.show', $radiologyImage->id) }}" target="_blank" rel="noopener">Lihat gambar: {{ $radiologyImage->original_name }}</a>
                            @endforeach
                        </article>
                    @empty
                        <p class="staff-empty-state">Belum ada hasil radiologi yang diterbitkan untuk pasien ini.</p>
                    @endforelse
                </section>
            </div>
        </main>
    </div>
</body>
</html>
