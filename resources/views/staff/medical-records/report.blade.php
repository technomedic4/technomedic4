<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Rekam Medis | TechnoMedic</title>
    <link rel="stylesheet" href="{{ asset('CSS/staff.css') }}">
    <style>
        .medical-report-table { width: 100%; border-collapse: collapse; margin-top: 8px; }
        .medical-report-table th, .medical-report-table td { border: 1px solid #dfe6eb; padding: 8px; text-align: left; vertical-align: top; font-size: 11px; line-height: 1.55; }
        .medical-report-table th { background: #f3f7f9; color: #456175; font-weight: 650; }
        .medical-report-entry { padding: 12px 0; border-bottom: 1px solid #edf1f4; }
        .medical-report-entry:last-child { border-bottom: 0; }
        .medical-report-entry h3 { margin: 0 0 10px; color: #23384a; font-size: 12px; }
        .medical-report-empty { color: #64788a; font-size: 11px; }
        @media print {
            .medical-report-table th { background: #edf4f6 !important; print-color-adjust: exact; }
            .medical-report-entry { break-inside: avoid; }
        }
    </style>
</head>
<body class="staff-body">
    <div class="staff-shell">
        <aside class="staff-sidebar no-print">
            <a class="staff-brand" href="{{ route('staff.dashboard') }}">TechnoMedic<span>.</span></a>
            <p class="staff-sidebar-caption">PORTAL RUMAH SAKIT</p>
            <div class="staff-sidebar-user">
                <span class="staff-user-avatar">{{ mb_strtoupper(mb_substr(auth()->user()->email, 0, 1)) }}</span>
                <span class="staff-user-copy"><strong>{{ auth()->user()->email }}</strong><span>Staf medis</span></span>
            </div>
            <nav class="staff-navigation" aria-label="Navigasi portal staf">
                <span class="staff-navigation-label">MENU UTAMA</span>
                <a class="staff-navigation-link" href="{{ route('staff.dashboard') }}"><span class="staff-navigation-icon">⌂</span>Dashboard</a>
                <a class="staff-navigation-link is-active" href="{{ route('staff.medical-records.index') }}" aria-current="page"><span class="staff-navigation-icon">＋</span>Rekam medis & laporan</a>
            </nav>
            <form class="staff-logout-form" action="{{ route('logout') }}" method="post">@csrf<button class="staff-logout-button" type="submit">Keluar dari portal</button></form>
        </aside>

        <main class="staff-main">
            <header class="staff-topbar no-print">
                <div><span class="staff-topbar-kicker">CATATAN KLINIS</span><span class="staff-topbar-role">Pratinjau laporan rekam medis</span></div>
                <span class="staff-topbar-date">{{ now()->locale('id')->translatedFormat('l, d F Y') }}</span>
            </header>
            <div class="staff-content">
                <div class="staff-heading-actions no-print">
                    <a class="staff-secondary-button staff-button-link" href="{{ route('staff.medical-records.show', $patient->id) }}">Kembali ke rekam medis</a>
                    <a class="staff-secondary-button staff-button-link" href="{{ route('staff.medical-records.pdf', $patient->id) }}" target="_blank" rel="noopener">Lihat PDF</a>
                    <a class="staff-secondary-button staff-button-link" href="{{ route('staff.medical-records.pdf.download', $patient->id) }}">Unduh PDF</a>
                    <button class="staff-action-button" type="button" onclick="window.print()">Cetak / Simpan PDF</button>
                </div>

                <article class="staff-lab-letter">
                    <header class="staff-lab-letter-header">
                        <div class="staff-lab-letter-brand">TechnoMedic</div>
                        <p>PELAYANAN KESEHATAN TERPADU</p>
                        <hr>
                        <h1>RINGKASAN REKAM MEDIS PASIEN</h1>
                        <span>Nomor: RM-{{ $patient->medical_record_number ?: str_pad((string) $patient->id, 8, '0', STR_PAD_LEFT) }}-{{ now()->format('Ymd') }}</span>
                    </header>
                    <p class="staff-lab-letter-date">Dicetak {{ now()->locale('id')->translatedFormat('d F Y, H:i') }}</p>

                    <section class="staff-lab-letter-section">
                        <h2>Identitas pasien</h2>
                        <dl>
                            <div><dt>Nama lengkap</dt><dd>{{ $patient->full_name }}</dd></div>
                            <div><dt>Nomor rekam medis</dt><dd>{{ $patient->medical_record_number ?: 'Belum tersedia' }}</dd></div>
                            <div><dt>NIK</dt><dd>{{ $patient->national_id ?: '—' }}</dd></div>
                            <div><dt>Tanggal lahir / jenis kelamin</dt><dd>{{ $patient->birth_date ? \Illuminate\Support\Carbon::parse($patient->birth_date)->locale('id')->translatedFormat('d F Y') : '—' }} / {{ $patient->gender === 'L' ? 'Laki-laki' : ($patient->gender === 'P' ? 'Perempuan' : '—') }}</dd></div>
                            <div><dt>Telepon</dt><dd>{{ $patient->phone_number ?: '—' }}</dd></div>
                            <div><dt>Alamat</dt><dd>{{ $patient->address ?: '—' }}</dd></div>
                        </dl>
                    </section>

                    <section class="staff-lab-letter-section">
                        <h2>Riwayat konsultasi dan diagnosis</h2>
                        @forelse ($consultations as $record)
                            <div class="medical-report-entry">
                                <h3>{{ \Illuminate\Support\Carbon::parse($record->appointment_date)->locale('id')->translatedFormat('d F Y') }} · {{ $record->booking_code }}</h3>
                                <dl>
                                    <div><dt>Dokter / unit</dt><dd>{{ $record->doctor_name }} / {{ $record->department_name }}</dd></div>
                                    <div><dt>Jenis kunjungan</dt><dd>{{ $record->consultation_type ?: 'Tatap muka' }}</dd></div>
                                    <div><dt>Keluhan utama</dt><dd class="staff-pre-line">{{ $record->initial_complaint ?: 'Tidak tercatat' }}</dd></div>
                                    <div><dt>Temuan pemeriksaan</dt><dd class="staff-pre-line">{{ $record->examination_findings ?: 'Tidak tercatat' }}</dd></div>
                                    <div><dt>Diagnosis</dt><dd class="staff-pre-line">{{ $record->diagnosis ?: 'Tidak tercatat' }}</dd></div>
                                    <div><dt>Rencana terapi</dt><dd class="staff-pre-line">{{ $record->treatment_plan ?: 'Tidak tercatat' }}</dd></div>
                                    <div><dt>Disposisi / rujukan</dt><dd>{{ $record->disposition ?: '—' }}{{ $record->referral_department_name ? ' · '.$record->referral_department_name : '' }}</dd></div>
                                    @if ($record->referral_reason)
                                        <div><dt>Alasan rujukan</dt><dd class="staff-pre-line">{{ $record->referral_reason }}</dd></div>
                                    @endif
                                    @if ($record->notes)
                                        <div><dt>Catatan dokter</dt><dd class="staff-pre-line">{{ $record->notes }}</dd></div>
                                    @endif
                                </dl>
                            </div>
                        @empty
                            <p class="medical-report-empty">Belum ada konsultasi selesai yang tercatat.</p>
                        @endforelse
                    </section>

                    <section class="staff-lab-letter-section">
                        <h2>Riwayat pengobatan</h2>
                        @if ($prescriptions->isEmpty())
                            <p class="medical-report-empty">Belum ada resep yang tercatat.</p>
                        @else
                            <table class="medical-report-table">
                                <thead><tr><th>Tanggal</th><th>Obat</th><th>Dosis / aturan pakai</th><th>Jumlah</th><th>Status</th></tr></thead>
                                <tbody>
                                    @foreach ($prescriptions as $prescription)
                                        <tr>
                                            <td>{{ \Illuminate\Support\Carbon::parse($prescription->appointment_date)->locale('id')->translatedFormat('d F Y') }}</td>
                                            <td>{{ $prescription->medicine_name }}{{ $prescription->strength ? ' '.$prescription->strength : '' }}{{ $prescription->dosage_form ? ' · '.$prescription->dosage_form : '' }}</td>
                                            <td>{{ $prescription->dosage }}<br>{{ $prescription->instructions }}</td>
                                            <td>{{ $prescription->quantity }} {{ $prescription->unit }}</td>
                                            <td>{{ $prescription->dispensed_at ? 'Sudah diserahkan' : 'Belum diserahkan' }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        @endif
                    </section>

                    <section class="staff-lab-letter-section">
                        <h2>Riwayat rawat inap</h2>
                        @if ($admissions->isEmpty())
                            <p class="medical-report-empty">Belum ada riwayat rawat inap.</p>
                        @else
                            <table class="medical-report-table">
                                <thead><tr><th>Periode</th><th>Kamar / tempat tidur</th><th>Alasan masuk</th><th>Status</th></tr></thead>
                                <tbody>
                                    @foreach ($admissions as $admission)
                                        <tr>
                                            <td>{{ \Illuminate\Support\Carbon::parse($admission->admitted_at)->locale('id')->translatedFormat('d F Y, H:i') }}<br>s.d. {{ $admission->discharged_at ? \Illuminate\Support\Carbon::parse($admission->discharged_at)->locale('id')->translatedFormat('d F Y, H:i') : 'masih dirawat' }}</td>
                                            <td>{{ $admission->room_number ?: '—' }} / {{ $admission->bed_number ?: '—' }}</td>
                                            <td>{{ $admission->admission_reason }}</td>
                                            <td>{{ $admission->doctor_discharge_approved_at ? 'Kepulangan disetujui dokter' : ($admission->discharged_at ? 'Selesai dirawat' : 'Dalam perawatan') }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        @endif
                    </section>

                    <section class="staff-lab-letter-section">
                        <h2>Monitoring kondisi dan tanda vital</h2>
                        @if ($careUpdates->isEmpty())
                            <p class="medical-report-empty">Belum ada catatan kondisi atau tanda vital.</p>
                        @else
                            <table class="medical-report-table">
                                <thead><tr><th>Waktu</th><th>Kondisi</th><th>Tanda vital</th><th>Catatan</th></tr></thead>
                                <tbody>
                                    @foreach ($careUpdates as $update)
                                        <tr>
                                            <td>{{ $update->created_at ? \Illuminate\Support\Carbon::parse($update->created_at)->locale('id')->translatedFormat('d F Y, H:i') : '—' }}</td>
                                            <td>{{ $update->update_status ?: '—' }}</td>
                                            <td>
                                                {{ $update->temperature_celsius !== null ? 'Suhu '.$update->temperature_celsius.' °C' : '' }}
                                                {{ $update->blood_pressure ? ' · TD '.$update->blood_pressure.' mmHg' : '' }}
                                                {{ $update->pulse_rate !== null ? ' · Nadi '.$update->pulse_rate.' x/menit' : '' }}
                                                {{ $update->respiratory_rate !== null ? ' · Napas '.$update->respiratory_rate.' x/menit' : '' }}
                                                {{ $update->oxygen_saturation !== null ? ' · SpO₂ '.$update->oxygen_saturation.'%' : '' }}
                                            </td>
                                            <td class="staff-pre-line">{{ $update->notes ?: '—' }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        @endif
                    </section>

                    <section class="staff-lab-letter-section">
                        <h2>Tindakan perawatan</h2>
                        @if ($nursingTreatments->isEmpty())
                            <p class="medical-report-empty">Belum ada tindakan perawatan yang tercatat.</p>
                        @else
                            <table class="medical-report-table">
                                <thead><tr><th>Waktu</th><th>Tindakan</th><th>Catatan</th><th>Petugas</th></tr></thead>
                                <tbody>
                                    @foreach ($nursingTreatments as $treatment)
                                        <tr>
                                            <td>{{ $treatment->created_at ? \Illuminate\Support\Carbon::parse($treatment->created_at)->locale('id')->translatedFormat('d F Y, H:i') : '—' }}</td>
                                            <td>{{ $treatment->treatment_name }}</td>
                                            <td class="staff-pre-line">{{ $treatment->notes ?: '—' }}</td>
                                            <td>{{ $treatment->recorded_by ?: '—' }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        @endif
                    </section>

                    <section class="staff-lab-letter-section">
                        <h2>Pemeriksaan penunjang / laboratorium</h2>
                        @if ($laboratoryOrders->isEmpty())
                            <p class="medical-report-empty">Belum ada pemeriksaan penunjang yang tercatat.</p>
                        @else
                            <table class="medical-report-table">
                                <thead><tr><th>Tanggal</th><th>Pemeriksaan</th><th>Hasil</th><th>Nilai rujukan / interpretasi</th></tr></thead>
                                <tbody>
                                    @foreach ($laboratoryOrders as $order)
                                        @php($orderResults = $laboratoryResults->where('laboratory_order_id', $order->id))
                                        <tr>
                                            <td>{{ $order->resulted_at ? \Illuminate\Support\Carbon::parse($order->resulted_at)->locale('id')->translatedFormat('d F Y, H:i') : '—' }}</td>
                                            <td>{{ $order->requested_tests }}<br><span class="medical-report-empty">{{ $order->status }}</span></td>
                                            <td>
                                                @if ($orderResults->isNotEmpty())
                                                    @foreach ($orderResults as $result)
                                                        {{ $result->parameter_name }}: {{ $result->result_value }} {{ $result->unit }}<br>
                                                    @endforeach
                                                @else
                                                    {{ $order->results ?: 'Belum tersedia' }}
                                                @endif
                                            </td>
                                            <td>
                                                @forelse ($orderResults as $result)
                                                    {{ $result->reference_range ?: '—' }} / {{ $result->interpretation ?: '—' }}<br>
                                                @empty
                                                    —
                                                @endforelse
                                                {{ $order->result_notes ? "\n".$order->result_notes : '' }}
                                            </td>
                                        </tr>
                                        @if ($order->clinical_notes)
                                            <tr><td colspan="4"><strong>Informasi klinis:</strong> {{ $order->clinical_notes }}</td></tr>
                                        @endif
                                    @endforeach
                                </tbody>
                            </table>
                        @endif
                    </section>

                    <p class="staff-lab-letter-footnote">Ringkasan ini disusun dari catatan yang tersedia di sistem TechnoMedic dan bukan pengganti konsultasi atau surat keterangan dokter. Dokumen berisi data kesehatan rahasia.</p>
                </article>
            </div>
        </main>
    </div>
</body>
</html>
