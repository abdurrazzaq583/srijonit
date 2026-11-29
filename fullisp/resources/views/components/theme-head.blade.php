<script>
    (function () {
        var saved = null;
        try { saved = localStorage.getItem('hotspot-theme'); } catch (e) {}
        var theme = saved || (window.matchMedia && window.matchMedia('(prefers-color-scheme: light)').matches ? 'light' : 'dark');
        document.documentElement.setAttribute('data-theme', theme);
        window.toggleTheme = function () {
            var t = document.documentElement.getAttribute('data-theme') === 'light' ? 'dark' : 'light';
            document.documentElement.setAttribute('data-theme', t);
            try { localStorage.setItem('hotspot-theme', t); } catch (e) {}
            window.dispatchEvent(new Event('themechange'));
        };
    })();
</script>
@vite(['resources/css/app.css', 'resources/js/app.js'])
<x-brand-style />
<style>
    [x-cloak] { display: none !important; }
</style>
