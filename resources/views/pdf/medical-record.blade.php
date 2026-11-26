<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Rekam Medis - {{ $patient->full_name }}</title>
    <style>
        @page { margin: 28px 32px 42px; }
        body { color: #172b3a; font-family: DejaVu Sans, sans-serif; font-size: 9px; line-height: 1.45; }
        h1 { color: #123b55; font-size: 19px; margin: 0; }
        h2 { border-bottom: 1px solid #d6e0e7; color: #123b55; font-size: 12px; margin: 20px 0 8px; padding-bottom: 5px; }
        p { margin: 3px 0; }
        .header { border-bottom: 2px solid #1b7180; margin-bottom: 14px; padding-bottom: 10px; }
        .brand { color: #1b7180; font-size: 10px; font-weight: bold; letter-spacing: 1px; margin-bottom: 8px; }
        .subtitle { color: #526777; font-size: 9px; margin-top: 3px; }
        .confidential { color: #8a3c36; font-size: 8px; margin-top: 8px; }
        .profile { border: 1px solid #d6e0e7; border-collapse: collapse; width: 100%; }
        .profile td { padding: 6px; vertical-align: top; width: 50%; }
        .label { color: #607786; font-size: 7px; font-weight: bold; text-transform: uppercase; }
        .value { display: block; font-size: 9px; margin-top: 2px; }
        table.records { border-collapse: collapse; margin-top: 6px; width: 100%; }
        .records th, .records td { border: 1px solid #d6e0e7; padding: 5px; text-align: left; vertical-align: top; }
        .records th { background: #edf4f6; color: #24485b; font-size: 8px; }
        .muted { color: #607786; }
        .empty { color: #607786; font-style: italic; }
        .footer { bottom: -25px; color: #607786; font-size: 7px; left: 0; position: fixed; right: 0; }
        .page-number:before { content: counter(page); }
    </style>
</head>
<body>
    <header class="header">
        <div class="brand">TECHNOMEDIC</div>
        <h1>Rekam Medis Pasien</h1>
        <p class="subtitle">Dibuat pada {{ now()->locale('id')->translatedFormat('d F Y, H:i') }}</p>
        <p class="confidential">Dokumen rahasia. Simpan dan bagikan dengan menjaga kerahasiaan data kesehatan.</p>
    </header>

    <h2>Identitas Pasien</h2>
    <table class="profile">
        <tr>
            <td><span class="label">Nama lengkap</span><span class="value">{{ $patient->full_name }}</span></td>
            <td><span class="label">Nomor rekam medis</span><span class="value">{{ $patient->medical_record_number ?: 'Belum tersedia' }}</span></td>
        </tr>
        <tr>
            <td><span class="label">NIK</span><span class="value">{{ $patient->national_id ?: 'Belum tercatat' }}</span></td>
            <td><span class="label">Jenis kelamin / tanggal lahir</span><span class="value">{{ $patient->gender === 'L' ? 'Laki-laki' : ($patient->gender === 'P' ? 'Perempuan' : 'Belum dicatat') }} / {{ $patient->birth_date ? \Illuminate\Support\Carbon::parse($patient->birth_date)->locale('id')->translatedFormat('d F Y') : 'Belum dicatat' }}</span></td>
        </tr>
        <tr>
            <td><span class="label">Telepon</span><span class="value">{{ $patient->phone_number ?: 'Belum dicatat' }}</span></td>
            <td><span class="label">Alamat</span><span class="value">{{ $patient->address ?: 'Belum dicatat' }}</span></td>
        </tr>
    </table>

    <h2>Riwayat Konsultasi</h2>
    @if ($consultations->isEmpty())
        <p class="empty">Belum ada konsultasi selesai yang tercatat.</p>
    @else
        <table class="records">
            <thead><tr><th>Tanggal</th><th>Dokter / unit</th><th>Keluhan</th><th>Diagnosis</th><th>Rencana terapi / catatan</th></tr></thead>
            <tbody>
                @foreach ($consultations as $record)
                    <tr>
                        <td>{{ \Illuminate\Support\Carbon::parse($record->appointment_date)->locale('id')->translatedFormat('d F Y') }}<br><span class="muted">{{ $record->booking_code }}</span></td>
                        <td>{{ $record->doctor_name }}<br><span class="muted">{{ $record->department_name }}</span></td>
                        <td>{{ $record->initial_complaint ?: '—' }}</td>
                        <td>{{ $record->diagnosis ?: '—' }}<br><span class="muted">{{ $record->disposition ?: '' }}{{ $record->referral_department_name ? ' · Rujukan: '.$record->referral_department_name : '' }}</span>{{ $record->referral_reason ? "\nAlasan rujukan: ".$record->referral_reason : '' }}</td>
                        <td>{{ $record->examination_findings ? 'Pemeriksaan: '.$record->examination_findings."\n" : '' }}{{ $record->treatment_plan ?: '—' }}{{ $record->notes ? "\n".$record->notes : '' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <h2>Riwayat Pengobatan</h2>
    @if ($prescriptions->isEmpty())
        <p class="empty">Belum ada resep yang tercatat.</p>
    @else
        <table class="records">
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

    <h2>Riwayat Rawat Inap</h2>
    @if ($admissions->isEmpty())
        <p class="empty">Belum ada riwayat rawat inap.</p>
    @else
        <table class="records">
            <thead><tr><th>Masuk</th><th>Keluar</th><th>Kamar / tempat tidur</th><th>Alasan rawat</th><th>Status validasi dokter</th></tr></thead>
            <tbody>
                @foreach ($admissions as $admission)
                    <tr>
                        <td>{{ \Illuminate\Support\Carbon::parse($admission->admitted_at)->locale('id')->translatedFormat('d F Y, H:i') }}</td>
                        <td>{{ $admission->discharged_at ? \Illuminate\Support\Carbon::parse($admission->discharged_at)->locale('id')->translatedFormat('d F Y, H:i') : 'Masih dirawat' }}</td>
                        <td>{{ $admission->room_number ?: '—' }} / {{ $admission->bed_number ?: '—' }}</td>
                        <td>{{ $admission->admission_reason }}</td>
                        <td>{{ $admission->doctor_discharge_approved_at ? 'Disetujui · '.\Illuminate\Support\Carbon::parse($admission->doctor_discharge_approved_at)->locale('id')->translatedFormat('d F Y, H:i') : '—' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <h2>Catatan Perawatan dan Tanda Vital</h2>
    @if ($careUpdates->isEmpty())
        <p class="empty">Belum ada catatan perawatan atau tanda vital.</p>
    @else
        <table class="records">
            <thead><tr><th>Waktu</th><th>Status</th><th>Tanda vital</th><th>Catatan</th></tr></thead>
            <tbody>
                @foreach ($careUpdates as $update)
                    <tr>
                        <td>{{ $update->created_at ? \Illuminate\Support\Carbon::parse($update->created_at)->locale('id')->translatedFormat('d F Y, H:i') : '—' }}</td>
                        <td>{{ $update->update_status ?: '—' }}{{ $update->inpatient_admission_id ? ' · Rawat inap' : '' }}</td>
                        <td>
                            {{ $update->temperature_celsius !== null ? 'Suhu '.$update->temperature_celsius.' °C · ' : '' }}
                            {{ $update->blood_pressure ? 'Tekanan darah '.$update->blood_pressure.' · ' : '' }}
                            {{ $update->pulse_rate !== null ? 'Nadi '.$update->pulse_rate.' x/menit · ' : '' }}
                            {{ $update->respiratory_rate !== null ? 'Napas '.$update->respiratory_rate.' x/menit · ' : '' }}
                            {{ $update->oxygen_saturation !== null ? 'SpO₂ '.$update->oxygen_saturation.'%' : '' }}
                        </td>
                        <td>{{ $update->notes ?: '—' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <h2>Tindakan Perawat</h2>
    @if ($nursingTreatments->isEmpty())
        <p class="empty">Belum ada tindakan perawat yang tercatat.</p>
    @else
        <table class="records">
            <thead><tr><th>Waktu</th><th>Tindakan</th><th>Catatan</th><th>Dicatat oleh</th></tr></thead>
            <tbody>
                @foreach ($nursingTreatments as $treatment)
                    <tr>
                        <td>{{ $treatment->created_at ? \Illuminate\Support\Carbon::parse($treatment->created_at)->locale('id')->translatedFormat('d F Y, H:i') : '—' }}</td>
                        <td>{{ $treatment->treatment_name }}</td>
                        <td>{{ $treatment->notes ?: '—' }}</td>
                        <td>{{ $treatment->recorded_by ?: '—' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <h2>Hasil Laboratorium</h2>
    @if ($laboratoryOrders->isEmpty())
        <p class="empty">Belum ada pemeriksaan laboratorium yang tercatat.</p>
    @else
        <table class="records">
            <thead><tr><th>Tanggal hasil</th><th>Pemeriksaan / status</th><th>Hasil</th><th>Nilai rujukan</th><th>Interpretasi / catatan</th></tr></thead>
            <tbody>
                @foreach ($laboratoryOrders as $order)
                    @php($orderResults = $laboratoryResults->where('laboratory_order_id', $order->id))
                    <tr>
                        <td>{{ $order->resulted_at ? \Illuminate\Support\Carbon::parse($order->resulted_at)->locale('id')->translatedFormat('d F Y, H:i') : '—' }}</td>
                        <td>{{ $order->requested_tests }}<br><span class="muted">{{ $order->status }}</span></td>
                        <td>
                            @if ($orderResults->isNotEmpty())
                                @foreach ($orderResults as $result)
                                    {{ $result->parameter_name }}: {{ $result->result_value }} {{ $result->unit }}<br>
                                @endforeach
                            @else
                                {{ $order->results ?: 'Belum ada hasil' }}
                            @endif
                        </td>
                        <td>
                            @forelse ($orderResults as $result)
                                {{ $result->reference_range ?: '—' }}<br>
                            @empty
                                —
                            @endforelse
                        </td>
                        <td>
                            @forelse ($orderResults as $result)
                                {{ $result->interpretation ?: '—' }}<br>
                            @empty
                                —
                            @endforelse
                            {{ $order->result_notes ? "\n".$order->result_notes : '' }}
                        </td>
                    </tr>
                    @if ($order->clinical_notes)
                        <tr><td colspan="5"><span class="label">Catatan klinis</span> {{ $order->clinical_notes }}</td></tr>
                    @endif
                @endforeach
            </tbody>
        </table>
    @endif

    <footer class="footer">Dokumen medis rahasia · Halaman <span class="page-number"></span></footer>
</body>
</html>
