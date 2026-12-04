<div class="mb-7 border-b border-white/25 pb-5"><p class="font-bold leading-tight">PC IPNU IPPNU</p><p class="mt-1 text-sm text-[#cce2d3]">Kota Malang</p></div>
<nav aria-label="Navigasi utama" class="space-y-1">
    <a href="{{ route('dashboard') }}" class="nav-link {{ request()->routeIs('dashboard') ? 'nav-link-active' : '' }}"><x-icon name="dashboard" class="size-5" />Dashboard</a>
    <a href="{{ route('organizations.index') }}" class="nav-link {{ request()->routeIs('organizations.*') ? 'nav-link-active' : '' }}"><x-icon name="organization" class="size-5" />Kelembagaan</a>
    <a href="{{ route('periods.index') }}" class="nav-link {{ request()->routeIs('periods.*') ? 'nav-link-active' : '' }}"><x-icon name="calendar" class="size-5" />Periode kepengurusan</a>
    <a href="{{ route('members.index') }}" class="nav-link {{ request()->routeIs('members.*') ? 'nav-link-active' : '' }}"><x-icon name="members" class="size-5" />Anggota dan kader</a>
    <a href="{{ route('trainings.index') }}" class="nav-link {{ request()->routeIs('trainings.*') ? 'nav-link-active' : '' }}"><x-icon name="training" class="size-5" />Kaderisasi</a>
    <a href="{{ route('letters.index') }}" class="nav-link {{ request()->routeIs('letters.*') ? 'nav-link-active' : '' }}"><x-icon name="letter" class="size-5" />Persuratan</a>
    <a href="{{ route('documents.index') }}" class="nav-link {{ request()->routeIs('documents.*') ? 'nav-link-active' : '' }}"><x-icon name="archive" class="size-5" />Arsip dokumen</a>
    @if(auth()->user()->isSuperadmin() || auth()->user()->hasRole('PC_BPH') || auth()->user()->hasRole('ORG_ADMIN'))
        <a href="{{ route('inquiries.index') }}" class="nav-link {{ request()->routeIs('inquiries.*') ? 'nav-link-active' : '' }}"><x-icon name="letter" class="size-5" />Permohonan publik</a>
    @endif
    @if(auth()->user()->isSuperadmin() || auth()->user()->hasRole('PC_BPH'))
        <a href="{{ route('approvals.accounts') }}" class="nav-link {{ request()->routeIs('approvals.*') ? 'nav-link-active' : '' }}"><x-icon name="approval" class="size-5" />Persetujuan akun</a>
    @endif
</nav>
<div class="mt-8 border-t border-white/25 pt-4"><a href="{{ route('profile.edit') }}" class="nav-link {{ request()->routeIs('profile.*') ? 'nav-link-active' : '' }}"><x-icon name="profile" class="size-5" />Profil dan keamanan</a><form method="POST" action="{{ route('logout') }}">@csrf<button type="submit" class="nav-link w-full text-left"><x-icon name="logout" class="size-5" />Keluar</button></form></div>
