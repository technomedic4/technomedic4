<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Jenis Pemeriksaan Radiologi | TechnoMedic</title>
    <link rel="stylesheet" href="{{ asset('CSS/staff.css') }}">
</head>
<body class="staff-body">
    <div class="staff-shell">
        @include('staff.radiology.partials.sidebar', ['active' => 'types', 'roleName' => auth()->user()->role_id ? DB::table('roles')->where('id', auth()->user()->role_id)->value('role_name') : 'Admin'])
        <main class="staff-main">
            <header class="staff-topbar"><div><span class="staff-topbar-kicker">MODUL RADIOLOGI</span><span class="staff-topbar-role">Jenis Pemeriksaan</span></div><span class="staff-topbar-date">{{ now()->locale('id')->translatedFormat('l, d F Y') }}</span></header>
            <div class="staff-content">
                <section class="staff-page-heading"><div><p class="staff-eyebrow">KATALOG LAYANAN</p><h1>Jenis pemeriksaan radiologi</h1><p>Kelola jenis dan modalitas pemeriksaan yang tersedia untuk permintaan dokter.</p></div></section>
                @if (session('success'))<div class="staff-alert staff-alert-success" role="status">{{ session('success') }}</div>@endif
                @if ($errors->any())<div class="staff-alert staff-alert-error" role="alert">@foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>@endif

                <section class="staff-form-panel">
                    <div class="staff-panel-heading"><div><h2>Tambah jenis pemeriksaan</h2><p>Jenis aktif dapat dipilih dokter saat membuat permintaan.</p></div></div>
                    <form class="staff-data-form" method="post" action="{{ route('staff.radiology.types.store') }}">
                        @csrf
                        <div class="staff-form-grid">
                            <div class="staff-form-field"><label for="name">Nama pemeriksaan <span>*</span></label><input id="name" name="name" maxlength="150" value="{{ old('name') }}" required></div>
                            <div class="staff-form-field"><label for="modality">Modalitas <span>*</span></label><input id="modality" name="modality" maxlength="50" value="{{ old('modality') }}" placeholder="X-Ray / USG / CT / MRI" required></div>
                            <div class="staff-form-field staff-field-wide"><label for="description">Keterangan <span class="staff-optional-label">Opsional</span></label><textarea id="description" name="description" rows="3" maxlength="2000">{{ old('description') }}</textarea></div>
                        </div>
                        <div class="staff-form-actions"><button class="staff-action-button" type="submit">Tambah jenis pemeriksaan</button></div>
                    </form>
                </section>

                <section class="staff-panel">
                    <form class="staff-search-form" action="{{ route('staff.radiology.types.index') }}" method="get">
                        <label class="staff-sr-only" for="search">Cari jenis pemeriksaan</label>
                        <input id="search" name="search" type="search" value="{{ $search }}" placeholder="Cari nama atau modalitas">
                        <button class="staff-secondary-button" type="submit">Cari</button>
                    </form>
                    <div class="staff-table-wrap">
                        <table class="staff-table">
                            <thead><tr><th>Jenis pemeriksaan</th><th>Modalitas</th><th>Keterangan</th><th>Status</th><th>Kelola</th></tr></thead>
                            <tbody>
                                @forelse ($types as $type)
                                    <tr>
                                        <td colspan="3">
                                            <form class="staff-data-form" method="post" action="{{ route('staff.radiology.types.update', $type->id) }}">
                                                @csrf @method('PUT')
                                                <div class="staff-form-grid">
                                                    <div class="staff-form-field"><label class="staff-sr-only" for="name_{{ $type->id }}">Nama pemeriksaan</label><input id="name_{{ $type->id }}" name="name" value="{{ $type->name }}" maxlength="150" required></div>
                                                    <div class="staff-form-field"><label class="staff-sr-only" for="modality_{{ $type->id }}">Modalitas</label><input id="modality_{{ $type->id }}" name="modality" value="{{ $type->modality }}" maxlength="50" required></div>
                                                    <div class="staff-form-field"><label class="staff-sr-only" for="description_{{ $type->id }}">Keterangan</label><input id="description_{{ $type->id }}" name="description" value="{{ $type->description }}" maxlength="2000"></div>
                                                    <button class="staff-secondary-button" type="submit">Simpan</button>
                                                </div>
                                            </form>
                                        </td>
                                        <td><span class="staff-status {{ $type->is_active ? 'is-completed' : 'is-cancelled' }}">{{ $type->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
                                        <td><form method="post" action="{{ route('staff.radiology.types.availability', $type->id) }}">@csrf @method('PATCH')<button class="staff-inline-action" type="submit">{{ $type->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button></form></td>
                                    </tr>
                                @empty
                                    <tr><td colspan="5" class="staff-table-empty">Belum ada jenis pemeriksaan yang sesuai pencarian.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    @if ($types->hasPages())<div class="staff-pagination">{{ $types->links() }}</div>@endif
                </section>
            </div>
        </main>
    </div>
</body>
</html>
