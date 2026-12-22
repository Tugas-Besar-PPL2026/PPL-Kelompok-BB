{{--
    Sidebar kiri. Menu berbeda untuk setiap peran.
    Format tiap menu: [label, ikon Lucide, nama route tujuan, pola route yang membuat menu aktif].
    Selama route tujuan belum dibuat, menu tetap tampil dengan tautan '#'.
--}}
@php
    $authUser = $authUser ?? auth()->user();
    $roleValue = $authUser?->role?->value ?? 'kandidat';

    $navUnread = (int) ($navUnread ?? 0);
    $navInitials = $navInitials ?? 'ME';
    $navName = $navName ?? ($authUser?->name ?? 'Pengguna');

    $ratingPatterns = [
        'penilaian.*',
        'rata-rata*',
        'rating*',
    ];

    $menus = [
        'umkm' => [
            ['Profil Usaha', 'store', 'umkm.profil.edit', 'umkm.profil.*'],
            ['Proyek Saya', 'briefcase', 'umkm.proyek.index', 'umkm.proyek.*'],
            ['Seleksi Kandidat', 'users', 'umkm.seleksi.index', 'umkm.seleksi.*'],
            ['Kesepakatan & Progres', 'handshake', 'umkm.kesepakatan.index', 'umkm.kesepakatan.*'],
            ['Pembayaran', 'wallet', 'umkm.pembayaran.index', 'umkm.pembayaran.*'],
            ['Evaluasi', 'star', 'umkm.evaluasi.index', array_merge(['umkm.evaluasi.*'], $ratingPatterns)],
            ['Notifikasi', 'bell', 'notifikasi.index', 'notifikasi.*'],
        ],
        'kandidat' => [
            ['Profil & Portofolio', 'user-round', 'kandidat.profil.edit', 'kandidat.profil.*'],
            ['Eksplor Proyek', 'search', 'kandidat.proyek.index', 'kandidat.proyek.*'],
            ['Lamaran Saya', 'send', 'kandidat.lamaran.index', 'kandidat.lamaran.*'],
            ['Kesepakatan & Progres', 'handshake', 'kandidat.kesepakatan.index', 'kandidat.kesepakatan.*'],
            ['Pembayaran', 'wallet', 'kandidat.pembayaran.index', 'kandidat.pembayaran.*'],
            ['Riwayat & Evaluasi', 'star', 'kandidat.evaluasi.index', array_merge(['kandidat.evaluasi.*', 'kandidat.kesepakatan.evaluasi.*'], $ratingPatterns)],
            ['Notifikasi', 'bell', 'notifikasi.index', 'notifikasi.*'],
        ],
        'admin' => [
            ['Data Master', 'database', 'admin.master.index', 'admin.master.*'],
            ['Verifikasi UMKM', 'badge-check', 'admin.verifikasi.index', 'admin.verifikasi.*'],
            ['Moderasi Proyek', 'shield-check', 'admin.moderasi.index', 'admin.moderasi.*'],
            ['Notifikasi', 'bell', 'notifikasi.index', 'notifikasi.*'],
        ],
    ][$roleValue] ?? [];

    $verification = ($authUser?->isUmkm() ?? false) ? $authUser?->umkmProfile?->verification_status : null;
    $roleSublabel = ($authUser?->isAdmin() ?? false)
        ? 'Administrator'
        : ($authUser?->role?->label() ?? ucfirst($roleValue));
@endphp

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
                    <span class="sub">{{ $roleSublabel }}</span>
                @endif
            </div>
        </div>
    </div>

    @foreach ($menus as [$label, $icon, $routeName, $activePattern])
        @php
            $diPembayaran = request()->routeIs('umkm.kesepakatan.pembayaran.*');
            $aktif = request()->routeIs($activePattern)
                && ! ($diPembayaran && $routeName === 'umkm.kesepakatan.index');
            $aktif = $aktif || ($diPembayaran && $routeName === 'umkm.pembayaran.index');

            if (in_array($routeName, ['kandidat.evaluasi.index', 'umkm.evaluasi.index'], true)) {
                $aktif = $aktif || request()->is('penilaian*') || request()->is('rata-rata*');
            }
        @endphp
        <a href="{{ Route::has($routeName) ? route($routeName) : '#' }}" class="mi {{ $aktif ? 'on' : '' }}">
            <i data-lucide="{{ $icon }}" class="ic" width="19" height="19"></i>
            <span>{{ $label }}</span>
            @if ($routeName === 'notifikasi.index' && $navUnread > 0)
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