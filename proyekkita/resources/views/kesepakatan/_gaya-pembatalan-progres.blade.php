{{--
    [PBI-27, PBI-28, PBI-29] Gaya kecil untuk dialog pembatalan, halaman tanggapan pembatalan, dan laporan progres.
    Dipanggil lewat @include; isinya dikirim sekali ke @stack('styles').
--}}
@once
    @push('styles')
        <style>
            /* ----- PBI-29: laporan progres ----- */
            .pp-range{display:flex;align-items:center;gap:12px}
            .pp-range input[type=range]{flex:1;accent-color:var(--pri2)}
            .pp-num{display:flex;align-items:center;gap:6px;border:1px solid var(--line);border-radius:8px;padding:6px 10px;width:96px}
            .pp-num.err{border-color:var(--bad)}
            .pp-num input{width:48px;border:0;outline:0;font:inherit;text-align:right;background:transparent}
            .pp-prev{font-size:12.5px;color:var(--mut);margin-top:4px}
            .pp-head{display:flex;justify-content:space-between;align-items:center;gap:8px;flex-wrap:wrap}
            .pp-note{white-space:pre-line}
            .pp-empty{font-size:13.5px;color:var(--mut);padding:8px 0}

            /* ----- PBI-27/28: pembatalan ----- */
            .pp-box{border:1px solid var(--line);border-radius:10px;padding:12px 14px;background:#FAFAFD}
            .pp-box .l{font-size:12.5px;color:var(--mut);margin-bottom:4px}
            .pp-impact{list-style:none;padding:0;margin:8px 0 0;display:grid;gap:8px}
            .pp-impact li{display:flex;gap:8px;align-items:flex-start;font-size:13.5px;color:var(--ink2)}
            .pp-impact .ic{flex:none;margin-top:2px}
            .pp-kv{display:grid;grid-template-columns:auto 1fr;gap:8px 16px;font-size:13.5px}
            .pp-kv dt{color:var(--mut)}
            .pp-kv dd{margin:0;font-weight:500}
            .pp-btns{display:flex;flex-wrap:wrap;gap:8px;margin-top:14px}
            .pp-hist{margin-top:14px;border-top:1px solid var(--line);padding-top:12px}
            .pp-hist .h{font-size:12.5px;font-weight:600;color:var(--mut);text-transform:uppercase;letter-spacing:.3px;margin-bottom:8px}
            .pp-flag{display:inline-flex;align-items:center;gap:4px;font-size:12px;font-weight:600;color:#B26B00}
        </style>
    @endpush
@endonce
