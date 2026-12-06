<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Akun | TechnoMedic</title>
    <link rel="stylesheet" href="{{ asset('CSS/staff.css') }}">
</head>
<body class="staff-body">
    <div class="staff-shell">
        <aside class="staff-sidebar">
            <a class="staff-brand" href="{{ route('staff.dashboard') }}">TechnoMedic<span>.</span></a>
            <p class="staff-sidebar-caption">PORTAL RUMAH SAKIT</p>
            <div class="staff-sidebar-user">
                <span class="staff-user-avatar">{{ mb_strtoupper(mb_substr(auth()->user()->email, 0, 1)) }}</span>
                <span class="staff-user-copy"><strong>{{ auth()->user()->email }}</strong><span>Resepsionis</span></span>
            </div>
            <nav class="staff-navigation" aria-label="Navigasi portal staf">
                <span class="staff-navigation-label">MENU UTAMA</span>
                <a class="staff-navigation-link" href="{{ route('staff.dashboard') }}"><span class="staff-navigation-icon">⌂</span>Dashboard</a>
                <span class="staff-navigation-label staff-navigation-spaced">MANAJEMEN STAF</span>
                <a class="staff-navigation-link is-active" href="{{ route('staff.management.accounts.index') }}" aria-current="page"><span class="staff-navigation-icon">＋</span>Kelola Akun</a>
            </nav>
            <form class="staff-logout-form" action="{{ route('logout') }}" method="post">@csrf<button class="staff-logout-button" type="submit">Keluar dari portal</button></form>
        </aside>
        <main class="staff-main">
            <header class="staff-topbar"><div><span class="staff-topbar-kicker">MANAJEMEN STAF</span><span class="staff-topbar-role">Kelola Akun</span></div><span class="staff-topbar-date">{{ now()->locale('id')->translatedFormat('l, d F Y') }}</span></header>
            <div class="staff-content">
                <section class="staff-page-heading">
                    <div><p class="staff-eyebrow">PENGELOLAAN AKUN NAKES</p><h1>Kelola Akun</h1><p>Buat akun tenaga kesehatan melalui satu halaman dengan memilih role yang sesuai.</p></div>
                </section>

                @if (session('success'))
                    <div class="staff-alert staff-alert-success" role="status">{{ session('success') }}</div>
                @endif
                @if ($errors->any())
                    <div class="staff-alert staff-alert-error" role="alert">
                        @foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach
                    </div>
                @endif

                @php($selectedRole = old('role', \App\Support\HospitalStaffRole::Doctor->value))
                @php($hasDoctorProfile = in_array($selectedRole, $doctorRoleValues, true))
                <section class="staff-form-panel">
                    <div class="staff-panel-heading">
                        <div><h2>Buat akun nakes</h2><p>Pilih role untuk menampilkan data yang diperlukan. Akun baru langsung aktif.</p></div>
                    </div>
                    <form class="staff-data-form" action="{{ route('staff.management.accounts.store') }}" method="post">
                        @csrf
                        <div class="staff-form-grid">
                            <div class="staff-form-field staff-field-wide">
                                <label for="role">Role akun <span>*</span></label>
                                <select id="role" name="role" required>
                                    @foreach ($accountRoles as $accountRole)
                                        <option value="{{ $accountRole->value }}" data-doctor-role="{{ in_array($accountRole->value, $doctorRoleValues, true) ? 'true' : 'false' }}" @selected($selectedRole === $accountRole->value)>{{ $accountRole->value }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="staff-form-field">
                                <label for="email">Email untuk login <span>*</span></label>
                                <input id="email" name="email" type="email" value="{{ old('email') }}" maxlength="100" autocomplete="email" required>
                            </div>
                            <div class="staff-form-field">
                                <label for="phone_number">Nomor telepon <span>*</span></label>
                                <input id="phone_number" name="phone_number" type="tel" value="{{ old('phone_number') }}" maxlength="20" autocomplete="tel" required>
                            </div>
                            <div class="staff-form-field">
                                <label for="password">Kata sandi awal <span>*</span></label>
                                <input id="password" name="password" type="password" minlength="12" autocomplete="new-password" required>
                                <small>Minimal 12 karakter. Sampaikan kata sandi kepada pemilik akun secara aman.</small>
                            </div>
                            <div class="staff-form-field">
                                <label for="password_confirmation">Konfirmasi kata sandi <span>*</span></label>
                                <input id="password_confirmation" name="password_confirmation" type="password" minlength="12" autocomplete="new-password" required>
                            </div>
                            <div id="doctor-profile-fields" class="staff-field-wide" @if (! $hasDoctorProfile) hidden @endif>
                                <div class="staff-form-grid">
                                    <div class="staff-form-field staff-field-wide">
                                        <label for="full_name">Nama lengkap dokter <span>*</span></label>
                                        <input id="full_name" name="full_name" value="{{ old('full_name') }}" maxlength="150" autocomplete="name" @if ($hasDoctorProfile) required @endif>
                                    </div>
                                    <div class="staff-form-field">
                                        <label for="department_id">Poli / departemen <span>*</span></label>
                                        <select id="department_id" name="department_id" @if ($hasDoctorProfile) required @endif>
                                            <option value="">Pilih poli</option>
                                            @foreach ($departments as $department)
                                                <option value="{{ $department->id }}" @selected((string) old('department_id') === (string) $department->id)>{{ $department->name }}</option>
                                            @endforeach
                                        </select>
                                        @if ($departments->isEmpty())
                                            <small>Belum ada departemen. Tambahkan data departemen sebelum membuat akun dokter.</small>
                                        @endif
                                    </div>
                                    <div class="staff-form-field">
                                        <label for="specialization">Spesialisasi <span>*</span></label>
                                        <input id="specialization" name="specialization" value="{{ old('specialization') }}" maxlength="100" @if ($hasDoctorProfile) required @endif>
                                    </div>
                                    <div class="staff-form-field staff-field-wide">
                                        <label for="str_number">Nomor STR <span>*</span></label>
                                        <input id="str_number" name="str_number" value="{{ old('str_number') }}" maxlength="100" @if ($hasDoctorProfile) required @endif>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="staff-form-actions">
                            <button id="account-submit" class="staff-action-button" type="submit" @disabled($hasDoctorProfile && $departments->isEmpty())>Buat akun</button>
                        </div>
                    </form>
                </section>

                <section class="staff-panel">
                    <div class="staff-panel-heading"><div><h2>Akun nakes terdaftar</h2><p>{{ $accounts->count() }} akun.</p></div></div>
                    <div class="staff-table-wrap">
                        <table class="staff-table">
                            <thead><tr><th>Nama</th><th>Role</th><th>Poli / spesialisasi</th><th>Email</th><th>Telepon</th><th>Status akun</th></tr></thead>
                            <tbody>
                                @forelse ($accounts as $account)
                                    <tr>
                                        <td><strong class="staff-patient-name">{{ $account->full_name ?: '—' }}</strong></td>
                                        <td>{{ $account->role_name }}</td>
                                        <td>{{ $account->department_name ? $account->department_name.' / '.$account->specialization : '—' }}</td>
                                        <td>{{ $account->email }}</td>
                                        <td>{{ $account->phone_number ?: '—' }}</td>
                                        <td><span class="staff-status {{ $account->is_active ? 'is-completed' : 'is-cancelled' }}">{{ $account->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
                                    </tr>
                                @empty
                                    <tr><td colspan="6" class="staff-table-empty">Belum ada akun nakes terdaftar.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </section>
            </div>
        </main>
    </div>
    <script>
        const roleSelect = document.getElementById('role');
        const doctorFields = document.getElementById('doctor-profile-fields');
        const accountSubmit = document.getElementById('account-submit');
        const hasDepartments = document.getElementById('department_id').options.length > 1;

        function updateDoctorFields() {
            const isDoctorRole = roleSelect.options[roleSelect.selectedIndex].dataset.doctorRole === 'true';

            doctorFields.hidden = !isDoctorRole;
            accountSubmit.disabled = isDoctorRole && !hasDepartments;
            doctorFields.querySelectorAll('input, select').forEach((field) => {
                field.required = isDoctorRole;
            });
        }

        roleSelect.addEventListener('change', updateDoctorFields);
        updateDoctorFields();
    </script>
</body>
</html>
