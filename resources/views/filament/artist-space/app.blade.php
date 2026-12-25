{{-- El espacio del artista, instalable como app propia (ADR 0040). --}}
<link rel="manifest" href="/artista.webmanifest">
<link rel="apple-touch-icon" sizes="180x180" href="/apple-touch-artista.png">
<meta name="theme-color" content="#0c0a09">
<meta name="apple-mobile-web-app-title" content="CdA Artistas">
<meta name="apple-mobile-web-app-status-bar-style" content="black">
<style>
    .cas-instalar button { display: none; margin-top: .5rem; padding: .5rem .8rem; border-radius: .5rem; background: #c9a227; color: #0c0a09; font-weight: 600; }
    .app-lista .cas-instalar button { display: inline-block; }
    .app-lista .cas-instalar span { display: none; }
    .app-puesta .cas-instalar { display: none; }
    @media (display-mode: standalone) { .cas-instalar { display: none; } }
</style>
<script>
    (() => {
        const raiz = document.documentElement;
        let ventana = null;
        if ('serviceWorker' in navigator) navigator.serviceWorker.register('/sw.js').catch(() => {});
        addEventListener('beforeinstallprompt', (e) => { e.preventDefault(); ventana = e; raiz.classList.add('app-lista'); });
        addEventListener('appinstalled', () => { ventana = null; raiz.classList.remove('app-lista'); raiz.classList.add('app-puesta'); });
        document.addEventListener('click', (e) => {
            if (!ventana || !e.target.closest('[data-instalar-espacio]')) return;
            ventana.prompt(); ventana = null; raiz.classList.remove('app-lista');
        });
    })();
</script>
