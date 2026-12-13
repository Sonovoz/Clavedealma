{{-- Espacio del artista (ADR 0032): oscuro, dorado y con aire de camerino. --}}
@include('filament.panel-styles')
<style>
    .dark .fi-body { background: radial-gradient(1200px 600px at 85% -10%, rgba(201, 162, 39, .10), transparent 60%), var(--gray-950, #0c0a09); }
    .dark .fi-sidebar { background: linear-gradient(180deg, rgba(28, 25, 23, .96), rgba(12, 10, 9, .98)); }
    .fi-sidebar-header .fi-logo { letter-spacing: .04em; font-weight: 700; }
    .cas-hero { position: relative; overflow: hidden; border-radius: 1.25rem; padding: 2rem; border: 1px solid rgba(201, 162, 39, .35);
        background: radial-gradient(800px 300px at 0% 0%, rgba(201, 162, 39, .22), transparent 60%), linear-gradient(135deg, #1c1917 0%, #0c0a09 100%); color: #fafaf9; }
    .cas-hero::after { content: ""; position: absolute; inset: auto -10% -60% auto; width: 420px; height: 420px; border-radius: 50%; background: radial-gradient(circle, rgba(201, 162, 39, .18), transparent 70%); pointer-events: none; }
    .cas-hero__grid { position: relative; z-index: 1; display: grid; grid-template-columns: minmax(0, 1fr) auto; gap: 1.5rem; align-items: center; }
    .cas-kicker { text-transform: uppercase; letter-spacing: .18em; font-size: .72rem; color: #e7c75a; font-weight: 600; }
    .cas-hero h2 { margin: .35rem 0 .5rem; font-size: clamp(1.6rem, 3.2vw, 2.4rem); line-height: 1.1; font-weight: 800; }
    .cas-hero p { margin: 0; color: #d6d3d1; max-width: 46rem; }
    .cas-live { display: inline-flex; align-items: center; gap: .45rem; padding: .3rem .7rem; border-radius: 999px; font-size: .78rem; font-weight: 600; background: rgba(34, 197, 94, .14); color: #86efac; border: 1px solid rgba(34, 197, 94, .35); }
    .cas-live::before { content: ""; width: .5rem; height: .5rem; border-radius: 50%; background: #22c55e; box-shadow: 0 0 0 0 rgba(34, 197, 94, .6); animation: cas-pulse 2s infinite; }
    .cas-live--off { background: rgba(245, 158, 11, .12); color: #fcd34d; border-color: rgba(245, 158, 11, .35); }
    .cas-live--off::before { background: #f59e0b; animation: none; }
    @keyframes cas-pulse { 0% { box-shadow: 0 0 0 0 rgba(34, 197, 94, .55); } 70% { box-shadow: 0 0 0 .55rem rgba(34, 197, 94, 0); } 100% { box-shadow: 0 0 0 0 rgba(34, 197, 94, 0); } }
    .cas-url { display: inline-flex; gap: .6rem; align-items: center; margin-top: 1rem; padding: .55rem .6rem .55rem 1rem; border-radius: .8rem; background: rgba(255, 255, 255, .06); border: 1px solid rgba(255, 255, 255, .12); font-size: .95rem; }
    .cas-url a { color: #fafaf9; text-decoration: none; font-family: ui-monospace, SFMono-Regular, Menlo, monospace; }
    .cas-btn { display: inline-flex; align-items: center; gap: .4rem; padding: .45rem .8rem; border-radius: .6rem; font-size: .82rem; font-weight: 600; font-family: inherit; cursor: pointer; text-decoration: none;
        background: linear-gradient(135deg, #e7c75a, #c9a227); color: #1c1917; border: 0; }
    .cas-btn--ghost { background: rgba(255, 255, 255, .07); color: #fafaf9; border: 1px solid rgba(255, 255, 255, .16); }
    .cas-btn svg { width: 1rem; height: 1rem; }
    .cas-qr { background: #fff; padding: .6rem; border-radius: .9rem; width: 9.5rem; box-shadow: 0 10px 40px rgba(0, 0, 0, .45); }
    .cas-qr img { display: block; width: 100%; height: auto; }
    .cas-actions { position: relative; z-index: 1; display: flex; flex-wrap: wrap; gap: .6rem; margin-top: 1.5rem; }
    .cas-tiles { position: relative; z-index: 1; display: grid; grid-template-columns: repeat(auto-fit, minmax(10rem, 1fr)); gap: .75rem; margin-top: 1.5rem; }
    .cas-tile { padding: .9rem 1rem; border-radius: .9rem; background: rgba(255, 255, 255, .05); border: 1px solid rgba(255, 255, 255, .1); }
    .cas-tile b { display: block; font-size: 1.5rem; font-variant-numeric: tabular-nums; color: #fafaf9; }
    .cas-tile span { font-size: .78rem; color: #a8a29e; }
    .cas-viewas { position: relative; z-index: 1; margin-top: 1rem; font-size: .82rem; color: #a8a29e; }
    .cas-viewas select { background: #1c1917; color: #fafaf9; border: 1px solid rgba(255, 255, 255, .2); border-radius: .5rem; padding: .25rem .5rem; }
    .cas-list { list-style: none; margin: 0; padding: 0; display: grid; gap: .5rem; }
    .cas-row { display: grid; grid-template-columns: 4rem minmax(0, 1fr) auto; gap: 1rem; align-items: center; padding: .7rem .25rem; border-bottom: 1px solid rgba(127, 127, 127, .15); }
    .cas-row:last-child { border-bottom: 0; }
    .cas-date { text-align: center; border-radius: .7rem; padding: .35rem 0; background: rgba(201, 162, 39, .12); border: 1px solid rgba(201, 162, 39, .3); }
    .cas-date b { display: block; font-size: 1.3rem; line-height: 1.1; }
    .cas-date small { text-transform: uppercase; font-size: .68rem; letter-spacing: .08em; color: #c9a227; }
    .cas-muted { color: rgb(120 113 108); font-size: .85rem; }
    .cas-two { display: grid; grid-template-columns: repeat(auto-fit, minmax(18rem, 1fr)); gap: 1.5rem; }
    .cas-regions { display: grid; gap: .55rem; }
    .cas-region { display: grid; grid-template-columns: 10rem minmax(0, 1fr) 11rem 3rem; gap: .9rem; align-items: center; font-size: .9rem; font-variant-numeric: tabular-nums; }
    .cas-region .cda-bar { margin: 0; height: .5rem; }
    .cas-cards { display: grid; grid-template-columns: repeat(auto-fill, minmax(15rem, 1fr)); gap: 1rem; }
    .cas-card { border-radius: 1rem; overflow: hidden; border: 1px solid rgba(127, 127, 127, .2); background: rgba(127, 127, 127, .05); display: flex; flex-direction: column; }
    .cas-card__img { aspect-ratio: 4 / 5; background: rgba(127, 127, 127, .12); }
    .cas-card__img img { width: 100%; height: 100%; object-fit: cover; display: block; }
    .cas-card__body { padding: .85rem; display: grid; gap: .5rem; flex: 1; align-content: start; }
    .cas-card__body strong { font-size: .95rem; }
    .cas-copybox { position: relative; padding: .8rem .9rem; border-radius: .7rem; background: rgba(127, 127, 127, .08); border: 1px dashed rgba(127, 127, 127, .35); font-size: .88rem; white-space: pre-wrap; }
    .cas-chips { display: flex; flex-wrap: wrap; gap: .4rem; }
    .cas-chip { padding: .25rem .6rem; border-radius: 999px; font-size: .8rem; background: rgba(201, 162, 39, .12); border: 1px solid rgba(201, 162, 39, .3); }
    .cas-links { display: grid; gap: .5rem; }
    .cas-link { display: grid; grid-template-columns: minmax(0, 1fr) auto; gap: .75rem; align-items: center; padding: .55rem .75rem; border-radius: .6rem; background: rgba(127, 127, 127, .06); }
    .cas-link code { font-size: .82rem; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .cas-link__actions { display: flex; gap: .4rem; flex-wrap: wrap; }
    .cas-sidebar-foot { margin: .75rem; padding: .8rem; border-radius: .8rem; font-size: .75rem; line-height: 1.4; color: #a8a29e; background: rgba(201, 162, 39, .06); border: 1px solid rgba(201, 162, 39, .2); }
    .cas-sidebar-foot b { color: #e7c75a; }
    @media (max-width: 720px) {
        .cas-hero { padding: 1.25rem; }
        .cas-hero__grid { grid-template-columns: 1fr; }
        .cas-qr { width: 7.5rem; }
        .cas-region { grid-template-columns: 7rem minmax(0, 1fr) 3rem; }
        .cas-region .cas-region__money { display: none; }
    }
</style>
<script>
    window.casCopy = function (button, text) {
        navigator.clipboard.writeText(text).then(function () {
            const old = button.dataset.label || button.textContent;
            button.dataset.label = old;
            button.textContent = '¡Copiado!';
            setTimeout(function () { button.textContent = old; }, 1600);
        });
    };
</script>
