<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#24272e">
    <title>Inlinesia — Indonesia Inline Skate Events</title>
    <meta name="description" content="Jelajahi kejuaraan inline skate, daftarkan atlet, dan kelola event sepatu roda melalui Inlinesia.">
    <script>
        (function () {
            var theme;
            try {
                theme = window.localStorage.getItem('inlinesia-theme');
            } catch (error) {
                theme = null;
            }
            var serverTheme = @json(session('theme'));
            if (['copper', 'glass', 'neural', 'topic', 'ceria'].indexOf(serverTheme) !== -1) {
                theme = serverTheme;
                try {
                    window.localStorage.setItem('inlinesia-theme', theme);
                } catch (error) {
                    // Tema tetap berlaku di halaman ini meski penyimpanan diblokir.
                }
            }
            if (['copper', 'glass', 'neural', 'topic', 'ceria'].indexOf(theme) === -1) {
                theme = 'ceria';
            }
            document.documentElement.setAttribute('data-theme', theme);
        })();
    </script>
    @viteReactRefresh
    @vite([
        'resources/css/app.css',
        'resources/js/app.js',
        'resources/js/theme-switcher.js',
        'resources/js/rainbow-titles.js',
        'resources/js/pointer-gradient.js',
        'resources/js/preset-picker.js',
        'resources/js/race.js',
        'resources/js/page-context.js',
        'resources/js/react/home.jsx',
    ])
</head>
<body class="public-home ceria-sticker-page">
    <div id="react-home"></div>
    <x-page-context />
    <script>
        window.inlinesiaReactHomeProps = {{ Illuminate\Support\Js::from(array_merge($reactHomeProps, ['inlinesiaWhatsappUrl' => $inlinesiaWhatsappUrl])) }};
    </script>
</body>
</html>
