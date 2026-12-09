{{-- Font + CSS tema (dipakai layout owner & kasir). Token fallback WAJIB sama dengan @theme di resources/css/app.css --}}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Instrument+Sans:wght@600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&family=Spline+Sans+Mono:wght@500&display=swap" rel="stylesheet">
    {{-- CSS ikon dimasukkan ke cascade layer `base`. Kalau lewat <link> biasa (tanpa layer), aturan font-size:24px dari Google
         selalu menang atas utility Tailwind v4 (yang ada di @layer utilities), sehingga text-[20px] dkk. di ikon tidak berlaku. --}}
    <style>@import url('https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=block') layer(base);</style>

    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @else
        {{-- Fallback kalau belum `npm run build` / `npm run dev`. Token WAJIB sama dengan @theme di resources/css/app.css --}}
        <script src="https://cdn.tailwindcss.com"></script>
        <script>
            tailwind.config = {
                theme: {
                    extend: {
                        colors: {
                            primary: '#15803D',
                            'primary-dark': '#0D6E32',
                            'primary-container': '#C5FFCA',
                            'on-primary-container': '#00210A',
                            mint: '#E8F5ED',
                            accent: '#F4B41A',
                            'on-accent': '#0B5A29',
                            cream: '#FEF6E0',
                            danger: '#C62828',
                            'danger-container': '#FFEDEA',
                            'on-danger-container': '#410003',
                            'on-surface': '#141E15',
                            'on-surface-variant': '#3F493F',
                            outline: '#C3C8BF',
                            'outline-variant': '#DFE4DB',
                        },
                        fontFamily: {
                            sans: ['"Plus Jakarta Sans"', 'ui-sans-serif', 'system-ui', 'sans-serif'],
                            display: ['"Instrument Sans"', 'ui-sans-serif', 'system-ui', 'sans-serif'],
                            body: ['"Plus Jakarta Sans"', 'ui-sans-serif', 'system-ui', 'sans-serif'],
                            mono: ['"Spline Sans Mono"', 'ui-monospace', 'monospace'],
                        },
                        fontSize: {
                            'display-md': ['36px', { lineHeight: '44px', letterSpacing: '-0.5px', fontWeight: '700' }],
                            'display-md-mobile': ['24px', { lineHeight: '30px', letterSpacing: '-0.25px', fontWeight: '700' }],
                            'headline-lg': ['22px', { lineHeight: '28px', letterSpacing: '-0.25px', fontWeight: '700' }],
                            'headline-md': ['18px', { lineHeight: '24px', fontWeight: '700' }],
                            'title-md': ['16px', { lineHeight: '22px', fontWeight: '600' }],
                            'body-lg': ['15px', { lineHeight: '22px', fontWeight: '500' }],
                            'body-md': ['14px', { lineHeight: '20px' }],
                            'body-sm': ['12px', { lineHeight: '16px' }],
                            'label-lg': ['14px', { lineHeight: '20px', fontWeight: '600' }],
                            'label-md': ['12px', { lineHeight: '16px', letterSpacing: '0.1px', fontWeight: '600' }],
                            'label-sm': ['11px', { lineHeight: '14px', letterSpacing: '0.2px', fontWeight: '600' }],
                            'mono-sm': ['12px', { lineHeight: '16px', fontWeight: '500' }],
                        },
                        borderRadius: {
                            sm: '4px',
                            DEFAULT: '8px',
                            md: '12px',
                            lg: '16px',
                        },
                        boxShadow: {
                            card: '0 2px 8px rgba(13, 110, 50, 0.06)',
                            header: '0 2px 8px rgba(13, 110, 50, 0.12)',
                            nav: '0 -2px 10px rgba(13, 110, 50, 0.06)',
                            active: '0 2px 8px rgba(0, 0, 0, 0.12)',
                        },
                        transitionDuration: {
                            'state-change': '120ms',
                            'surface-enter': '220ms',
                            'surface-exit': '150ms',
                        },
                        transitionTimingFunction: {
                            'state-change': 'ease-out',
                            'surface-enter': 'cubic-bezier(0.2, 0, 0, 1)',
                            'surface-exit': 'cubic-bezier(0.3, 0, 1, 1)',
                        },
                    },
                },
            };
        </script>
        <style>
            .material-symbols-outlined {
                display: inline-block;
                width: 1em;
                height: 1em;
                line-height: 1 !important;
                box-sizing: content-box;
                overflow: hidden;
                white-space: nowrap;
                direction: ltr;
                vertical-align: middle;
            }
        </style>
    @endif
