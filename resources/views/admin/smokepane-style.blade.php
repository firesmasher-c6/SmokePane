<style>
    .ax { max-width: 760px; }
    .ax-nav { display: flex; flex-wrap: wrap; gap: 4px 20px; margin-bottom: 8px; }
    .ax-nav a { color: var(--mute); padding: 8px 0; }
    .ax-nav a:hover { color: var(--bone); }
    .ax section { padding: 32px 0; border-top: 1px solid var(--line); scroll-margin-top: 16px; }
    .ax h2 { margin: 0 0 4px; font-size: 20px; }
    .ax h3 { margin: 24px 0 10px; font-size: 14px; }
    .ax header { margin-bottom: 18px; }
    .ax header p, .ax-help, .ax small { color: var(--mute); max-width: 65ch; margin: 0; }
    .ax label { font-weight: 500; margin: 0; }
    .ax-row { display: flex; gap: 20px; align-items: flex-start; flex-wrap: wrap; }
    .ax-grow { flex: 1; min-width: 220px; }
    .ax-logo { width: 72px; height: 72px; object-fit: contain; padding: 10px; border: 1px solid var(--line); border-radius: var(--r-row); background: var(--panel); }
    .ax-check { display: flex; gap: 8px; margin-top: 12px !important; }
    .ax-toggle { display: flex !important; justify-content: space-between; align-items: center; gap: 16px; padding: 12px 0; cursor: pointer; }
    .ax-toggle span { display: grid; gap: 2px; }
    .ax input[role=switch] { appearance: none; flex: none; width: 40px; height: 24px; margin: 0; border-radius: 99px; background: rgb(255 255 255 / .12); position: relative; cursor: pointer; transition: background .2s; }
    .ax input[role=switch]::after { content: ''; position: absolute; top: 3px; left: 3px; width: 18px; height: 18px; border-radius: 50%; background: var(--bone); transition: transform .2s cubic-bezier(.16, 1, .3, 1); }
    .ax input[role=switch]:checked { background: #16a34a; }
    .ax input[role=switch]:checked::after { transform: translateX(16px); }
    .ax-chips { display: flex; flex-wrap: wrap; gap: 8px; }
    .ax-pick { padding-bottom: 16px; }
    .ax-chips input { position: absolute; opacity: 0; }
    .ax-chips span { display: block; padding: 7px 14px; border: 1px solid var(--line-2); border-radius: 99px; color: var(--mute); cursor: pointer; }
    .ax-chips input:checked + span { background: var(--bone); border-color: var(--bone); color: var(--bg); }
    .ax-chips input:focus-visible + span { outline: 2px solid var(--bone); outline-offset: 2px; }
    .ax-version { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; padding: 0 0 16px; margin-bottom: 16px; border-bottom: 1px solid var(--line); align-items: center; }
    .ax-wide { grid-column: 1 / -1; }
    .ax-version button { justify-self: end; }
    .ax-version input[type=file] { min-width: 0; max-width: 100%; }
    .ax-empty { display: none; margin-bottom: 12px !important; }
    #ax-rows:empty + .ax-empty { display: block; }
    .ax details { border-top: 1px solid var(--line); }
    .ax summary { display: flex; justify-content: space-between; padding: 14px 0; cursor: pointer; }
    .ax summary em { color: var(--mute); font-style: normal; }
    .ax-fields { display: grid; gap: 12px; padding-bottom: 18px; }
    .ax-fields input { margin-top: 6px; }
    .ax-save { position: sticky; bottom: 0; display: flex; justify-content: space-between; align-items: center; gap: 12px; padding: 14px 0 calc(14px + env(safe-area-inset-bottom, 0px)); background: var(--bg); border-top: 1px solid var(--line-2); color: var(--mute); z-index: 5; }
    @media (prefers-reduced-motion: reduce) { .ax input[role=switch], .ax input[role=switch]::after { transition: none; } }
</style>
