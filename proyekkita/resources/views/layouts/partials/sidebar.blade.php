@php
    $navUser = $authUser ?? $user ?? auth()->user();
    $roleValue = data_get($navUser, 'role.value')
        ?? (is_string(data_get($navUser, 'role')) ? data_get($navUser, 'role') : 'kandidat');

    $roleLabel = method_exists(data_get($navUser, 'role'), 'label')
        ? $navUser->role->label()
        : ($roleValue === 'umkm' ? 'UMKM' : ($roleValue === 'admin' ? 'Administrator' : 'Kandidat'));

    $navName = $navName
        ?? data_get($navUser, 'candidateProfile.full_name')
        ?? data_get($navUser, 'umkmProfile.business_name')
        ?? data_get($navUser, 'name')
        ?? 'Fajar Pratama';

    $navInitials = $navInitials
        ?? (collect(explode(' ', trim($navName)))
            ->filter()
            ->map(fn ($part) => strtoupper(substr($part, 0, 1)))
            ->take(2)
            ->implode('') ?: 'FP');

    $navUnread = (int) ($navUnread ?? 0);
    $navLamaranCount = (int) ($navLamaranCount ?? 0);

    $menus = [
        'umkm' => [
            ['Profil Usaha', 'store', 'umkm.profil.edit', ['umkm.profil.*']],
            ['Proyek Saya', 'briefcase', 'umkm.proyek.index', ['umkm.proyek.*']],
            ['Seleksi Kandidat', 'users', 'umkm.seleksi.index', ['umkm.seleksi.*']],
            ['Kesepakatan & Progres', 'handshake', 'umkm.kesepakatan.index', ['umkm.kesepakatan.*']],
            ['Pembayaran', 'wallet', 'umkm.pembayaran.index', ['umkm.pembayaran.*']],
            ['Evaluasi', 'star', 'umkm.evaluasi.index', ['umkm.evaluasi.*', 'umkm.kesepakatan.evaluasi.*']],
            ['Notifikasi', 'bell', 'notifikasi.index', ['notifikasi.*']],
        ],
        'kandidat' => [
            ['Profil & Portofolio', 'user-round', 'kandidat.profil.edit', ['kandidat.profil.*']],
            ['Eksplor Proyek', 'search', 'kandidat.proyek.index', ['kandidat.proyek.*']],
            ['Lamaran Saya', 'send', 'kandidat.lamaran.index', ['kandidat.lamaran.*']],
            ['Kesepakatan & Progres', 'handshake', 'kandidat.kesepakatan.index', ['kandidat.kesepakatan.*']],
            ['Pembayaran', 'wallet', 'kandidat.pembayaran.index', ['kandidat.pembayaran.*']],
            ['Riwayat & Evaluasi', 'award', 'kandidat.evaluasi.index', ['kandidat.evaluasi.*', 'kandidat.kesepakatan.evaluasi.*']],
            ['Notifikasi', 'bell', 'notifikasi.index', ['notifikasi.*']],
        ],
        'admin' => [
            ['Data Master', 'database', 'admin.master.index', ['admin.master.*']],
            ['Verifikasi UMKM', 'badge-check', 'admin.verifikasi.index', ['admin.verifikasi.*']],
            ['Moderasi Proyek', 'shield-check', 'admin.moderasi.index', ['admin.moderasi.*']],
            ['Notifikasi', 'bell', 'notifikasi.index', ['notifikasi.*']],
        ],
    ][$roleValue] ?? [];

    $isUmkm = method_exists($navUser, 'isUmkm') ? $navUser->isUmkm() : ($roleValue === 'umkm');
    $isAdmin = method_exists($navUser, 'isAdmin') ? $navUser->isAdmin() : ($roleValue === 'admin');
    $verification = $isUmkm ? data_get($navUser, 'umkmProfile.verification_status') : null;
@endphp

{{--
    Sidebar kiri. Menu berbeda untuk setiap peran.
    Format tiap menu: [label, ikon Lucide, nama route tujuan, pola route yang membuat menu aktif].
    Selama route tujuan belum dibuat, menu tetap tampil dengan tautan '#'.
--}}
<aside class="side">
    <div class="sidehead">
        <div class="av">{{ $navInitials }}</div>
        <div>
            <div class="n">{{ $navName }}</div>
            <div style="margin-top:3px">
                @if ($verification)
                    <span class="bd {{ $verification->badge() }}">
                        <i data-lucide="{{ $verification->value === 'verified' ? 'badge-check' : 'clock' }}" class="ic" width="13" height="13"></i>{{ $verification->label() }}
                    </span>
                @else
                    <span class="sub">{{ $isAdmin ? 'Administrator' : $roleLabel }}</span>
                @endif
            </div>
        </div>
    </div>

    @foreach ($menus as [$label, $icon, $routeName, $activePatterns])
        @php
            $diPembayaran = request()->routeIs('umkm.kesepakatan.pembayaran.*');
            $diEvaluasiKandidat = request()->routeIs('kandidat.kesepakatan.evaluasi.*');
            $diEvaluasiUmkm = request()->routeIs('umkm.kesepakatan.evaluasi.*');

            $aktif = request()->routeIs($activePatterns)
                && ! ($diPembayaran && $routeName === 'umkm.kesepakatan.index')
                && ! ($diEvaluasiKandidat && $routeName === 'kandidat.kesepakatan.index')
                && ! ($diEvaluasiUmkm && $routeName === 'umkm.kesepakatan.index');

            $aktif = $aktif || ($diPembayaran && $routeName === 'umkm.pembayaran.index');
        @endphp
        <a href="{{ Route::has($routeName) ? route($routeName) : '#' }}" class="mi {{ $aktif ? 'on' : '' }}">
            <i data-lucide="{{ $icon }}" class="ic" width="19" height="19"></i>
            <span>{{ $label }}</span>
            @if ($routeName === 'kandidat.lamaran.index' && $navLamaranCount > 0)
                <span class="cnt">{{ $navLamaranCount }}</span>
            @elseif ($routeName === 'notifikasi.index' && $navUnread > 0)
                <span class="cnt">{{ $navUnread }}</span>
            @endif
        </a>
    @endforeach

    <div class="sidefoot">
        @if (Route::has('logout'))
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="mi danger"><i data-lucide="log-out" class="ic" width="19" height="19"></i><span>Keluar</span></button>
            </form>
        @else
            <a href="#" class="mi danger"><i data-lucide="log-out" class="ic" width="19" height="19"></i><span>Keluar</span></a>
        @endif
    </div>
</aside>