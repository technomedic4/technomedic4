<aside class="staff-sidebar">
    <a class="staff-brand" href="{{ route('staff.dashboard') }}">TechnoMedic<span>.</span></a>
    <p class="staff-sidebar-caption">PORTAL RUMAH SAKIT</p>
    <div class="staff-sidebar-user">
        <span class="staff-user-avatar">{{ mb_strtoupper(mb_substr(auth()->user()->email, 0, 1)) }}</span>
        <span class="staff-user-copy"><strong>{{ auth()->user()->email }}</strong><span>{{ $roleName }}</span></span>
    </div>
    <nav class="staff-navigation" aria-label="Navigasi radiologi">
        <span class="staff-navigation-label">MENU UTAMA</span>
        <a class="staff-navigation-link" href="{{ route('staff.dashboard') }}">⌂ Dashboard Utama</a>
        <span class="staff-navigation-label staff-navigation-spaced">MODUL RADIOLOGI</span>
        <a class="staff-navigation-link {{ $active === 'dashboard' ? 'is-active' : '' }}" href="{{ route('staff.radiology.dashboard') }}">⌂ Dashboard Radiologi</a>
        <a class="staff-navigation-link {{ $active === 'requests' ? 'is-active' : '' }}" href="{{ route('staff.radiology.requests.index') }}">Permintaan Pemeriksaan</a>
        <a class="staff-navigation-link {{ $active === 'queue' ? 'is-active' : '' }}" href="{{ route('staff.radiology.queue.index') }}">Jadwal dan Antrean</a>
        <a class="staff-navigation-link {{ $active === 'examinations' ? 'is-active' : '' }}" href="{{ route('staff.radiology.examinations.index') }}">Pemeriksaan Radiologi</a>
        <a class="staff-navigation-link {{ $active === 'results' ? 'is-active' : '' }}" href="{{ route('staff.radiology.results.index') }}">Hasil Pemeriksaan</a>
        <a class="staff-navigation-link {{ $active === 'history' ? 'is-active' : '' }}" href="{{ route('staff.radiology.history.index') }}">Riwayat Pemeriksaan</a>
        @if (in_array($roleName, ['Admin', 'Resepsionis'], true))
            <a class="staff-navigation-link {{ $active === 'types' ? 'is-active' : '' }}" href="{{ route('staff.radiology.types.index') }}">Jenis Pemeriksaan</a>
        @endif
    </nav>
    <form class="staff-logout-form" action="{{ route('logout') }}" method="post">
        @csrf
        <button class="staff-logout-button" type="submit">Keluar dari portal</button>
    </form>
</aside>
