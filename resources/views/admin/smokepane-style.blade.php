<style>
    .ax { width: 100%; container-type: inline-size; }
    .ax-help, .ax small { color: var(--mute); max-width: 65ch; margin: 0; }
    .ax h2 { margin: 0 0 4px; font-size: 20px; }
    .ax h3 { margin: 24px 0 10px; font-size: 14px; }
    .ax label { font-weight: 500; margin: 0; }
    .ax-row { display: flex; gap: 20px; align-items: flex-start; flex-wrap: wrap; }
    .ax-grow { flex: 1; min-width: 220px; }
    .ax-logo { width: 72px; height: 72px; object-fit: contain; padding: 10px; border: 1px solid var(--line); border-radius: var(--r-row); background: var(--panel); }
    .ax-check { display: flex; align-items: center; gap: 8px; margin-top: 12px !important; }
    .ax .ax-check input { flex: none; width: 16px; height: 16px; margin: 0; accent-color: #22c55e; }
    .ax input[role=switch] { appearance: none; flex: none; width: 40px; height: 24px; margin: 0; border-radius: 99px; background: rgb(255 255 255 / .12); position: relative; cursor: pointer; transition: background .2s; }
    .ax input[role=switch]::after { content: ''; position: absolute; top: 3px; left: 3px; width: 18px; height: 18px; border-radius: 50%; background: var(--bone); transition: transform .2s cubic-bezier(.16, 1, .3, 1); }
    .ax input[role=switch]:checked { background: #16a34a; }
    .ax input[role=switch]:checked::after { transform: translateX(16px); }
    .ax-version { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; padding: 0 0 16px; margin-bottom: 16px; border-bottom: 1px solid var(--line); align-items: center; }
    .ax-wide { grid-column: 1 / -1; }
    .ax-version button { justify-self: end; }
    .ax-version input[type=file] { min-width: 0; max-width: 100%; }
    .ax-empty { display: none; margin-bottom: 12px !important; }
    #ax-rows:empty + .ax-empty { display: block; }
    .ax details { border-top: 1px solid var(--line); }
    .ax summary { display: flex; justify-content: space-between; padding: 14px 0; cursor: pointer; }
    .ax summary em { color: var(--mute); font-style: normal; }
    .ax-fields { display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 280px), 1fr)); gap: 16px; align-items: start; padding: 16px 0 18px; }
    .ax-fields > * { min-width: 0; margin: 0; }
    .ax-fields :is(input:not([type=checkbox], [type=radio]), select, textarea) { display: block; width: 100%; margin-top: 6px; }
    .ax-fields textarea { min-height: 96px; resize: vertical; }
    .ax-group { min-width: 0; margin: 0 0 12px; padding: 0 16px; border: 1px solid var(--line); border-radius: var(--r-row); }
    .ax-group legend { width: auto; margin: 0; padding: 0 6px; border: 0; font-size: 13px; font-weight: 700; color: inherit; overflow-wrap: anywhere; }
    .ax-group .ax-fields { padding: 10px 0 16px; }
    .ax .ax-ids { margin-bottom: 8px; border-bottom: 1px solid var(--line); }
    .ax-idrow { display: grid; grid-template-columns: minmax(120px, 1fr) repeat(2, minmax(0, 2fr)); gap: 12px; align-items: end; padding-bottom: 14px; }
    .ax-idrow > b { align-self: center; padding-top: 20px; font-weight: 500; }
    .ax-idrow input { margin-top: 6px; }
    @media (max-width: 600px) { .ax-idrow { grid-template-columns: 1fr 1fr; } .ax-idrow > b { grid-column: 1 / -1; padding: 0; } }
    @media (prefers-reduced-motion: reduce) { .ax input[role=switch], .ax input[role=switch]::after { transition: none; } }
    .pma-field { display: grid; grid-template-columns: minmax(0, 1fr); gap: 6px; padding: 16px 0; border-top: 1px solid var(--line); }
    .pma-field .ax-check { margin-top: 6px !important; }
    .pma-join { display: flex; gap: 8px; }
    .pma-join input { flex: 1; min-width: 0; }
    .pma-join .btn, .pma-code .btn { flex: none; min-width: 88px; }
    .pma-mono { font-family: ui-monospace, SFMono-Regular, Menlo, monospace; }
    .ax .pma-guide { border-top: 1px solid var(--line); }
    .ax .pma-guide > summary { align-items: center; gap: 16px; padding: 16px 0; list-style: none; }
    .pma-guide > summary::-webkit-details-marker { display: none; }
    .pma-guide > summary > span { display: grid; gap: 2px; }
    .pma-guide > summary i { color: var(--mute); transition: transform .2s cubic-bezier(.16, 1, .3, 1); }
    .pma-guide[open] > summary i { transform: rotate(180deg); }
    .pma-guide ol { list-style: none; counter-reset: pma; display: grid; grid-template-columns: minmax(0, 1fr); gap: 24px; margin: 8px 0 0; padding: 0; }
    .pma-guide li { counter-increment: pma; position: relative; min-width: 0; padding-left: 40px; }
    .pma-guide li::before { content: counter(pma); position: absolute; top: -3px; left: 0; width: 26px; height: 26px; display: grid; place-items: center; border: 1px solid var(--line-2); border-radius: 50%; font-size: 12px; font-variant-numeric: tabular-nums; color: var(--mute); }
    .pma-guide li p { margin: 4px 0 0; max-width: 65ch; color: var(--mute); }
    .pma-code { display: grid; grid-template-columns: minmax(0, 1fr); justify-items: end; gap: 6px; margin-top: 10px; }
    .pma-code pre { justify-self: stretch; margin: 0; padding: 14px 16px; overflow-x: auto; white-space: pre; font-size: 12.5px; line-height: 1.7; color: var(--bone); background: rgb(0 0 0 / .35); border: 1px solid var(--line); border-radius: var(--r-row); }
    @media (prefers-reduced-motion: reduce) { .pma-guide > summary i { transition: none; } }
    .ax { --ease: cubic-bezier(.16, 1, .3, 1); }
    .ax-nav { display: flex; flex-wrap: wrap; gap: 4px; padding: 4px; margin-bottom: 16px; background: var(--panel); border: 1px solid var(--line); border-radius: 14px; }
    .ax-nav a { flex: none; display: flex; align-items: center; gap: 8px; padding: 9px 14px; border-radius: 10px; color: var(--mute); transition: color .2s, background-color .2s; }
    .ax-nav a:hover { color: var(--bone); background: rgb(255 255 255 / .06); text-decoration: none; }
    .ax-nav a[aria-current] { color: var(--bg); background: var(--bone); }
    .ax > section { padding: 24px; background: var(--panel); border: 1px solid var(--line); border-radius: 16px; }
    .ax > section + section { margin-top: 16px; }
    .ax.js > section { display: none; margin-top: 0; }
    .ax.js > section.is-open { display: block; animation: ax-in .35s var(--ease); }
    @keyframes ax-in { from { opacity: 0; transform: translateY(8px); } }
    .ax header { margin-bottom: 20px; }
    .ax header p { color: var(--mute); max-width: 65ch; margin: 0; }
    .ax-toggles { display: grid; grid-template-columns: repeat(auto-fill, minmax(min(100%, 380px), 1fr)); column-gap: 40px; }
    .ax-toggle { display: flex !important; align-items: center; gap: 14px; padding: 14px 0; cursor: pointer; border-bottom: 1px solid var(--line); }
    .ax-toggle > span { flex: 1; display: grid; gap: 2px; }
    .ax-icon { flex: none; width: 36px; height: 36px; display: grid !important; place-items: center; border-radius: 10px; background: rgb(255 255 255 / .06); color: var(--mute); font-size: 15px; transition: color .2s, background-color .2s; }
    .ax-toggle:has(input:checked) .ax-icon { color: #4ade80; background: rgb(34 197 94 / .14); }
    .ax-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(min(100%, 180px), 1fr)); gap: 2px 12px; }
    .ax label.ax-item { display: flex; align-items: center; gap: 10px; margin: 0; padding: 8px 10px; border-radius: 8px; font-weight: 400; cursor: pointer; transition: background-color .15s; }
    .ax-item:hover { background: rgb(255 255 255 / .05); }
    .ax .ax-item input { flex: none; width: 16px; height: 16px; margin: 0; accent-color: #22c55e; }
    .ax-item span { min-width: 0; overflow-wrap: anywhere; }
    .ax [hidden] { display: none !important; }
    .ax-picker { display: grid; grid-template-columns: 240px minmax(0, 1fr); gap: 24px; align-items: start; }
    .ax-features { display: grid; gap: 4px; }
    .ax-features button { display: grid; grid-template-columns: 20px 1fr; gap: 0 10px; align-items: center; padding: 10px 12px; text-align: left; color: var(--bone); background: transparent; border: 1px solid transparent; border-radius: 10px; transition: background-color .2s, border-color .2s; }
    .ax-features button:hover { background: rgb(255 255 255 / .05); }
    .ax-features button[aria-pressed=true] { background: rgb(255 255 255 / .08); border-color: var(--line-2); }
    .ax-features em { grid-column: 2; font-style: normal; font-size: 12px; color: var(--mute); }
    .ax-search { position: relative; margin-bottom: 12px; }
    .ax-search i { position: absolute; left: 13px; top: 50%; transform: translateY(-50%); color: var(--mute); }
    .ax .ax-search input { padding-left: 38px; }
    .ax-pane:not([hidden]) { animation: ax-in .3s var(--ease); }
    .ax-nest { margin: 14px 0 0; padding: 10px 0 0; border: 0; border-top: 1px solid var(--line); min-width: 0; }
    .ax label.ax-whole { font-weight: 700; }
    .ax-whole small { margin-left: auto; font-weight: 400; }
    .ax-nest .ax-grid { padding-left: 16px; }
    .ax-nest:has(.ax-whole input:checked) .ax-egg { opacity: .45; }
    .ax-remove { justify-self: end; background: none; border: 0; padding: 6px 8px; color: var(--mute); transition: color .2s; }
    .ax-remove:hover { color: #f87171; }
    .ax-save { position: sticky; bottom: calc(12px + env(safe-area-inset-bottom, 0px)); z-index: 5; display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 12px; margin-top: 16px; padding: 12px 12px 12px 16px; background: #141416; border: 1px solid var(--line-2); border-radius: 14px; color: var(--mute); }
    @media (max-width: 767px) { .ax > section { padding: 16px; } .ax-picker { grid-template-columns: minmax(0, 1fr); } .ax-features { grid-template-columns: 1fr 1fr; } }
    @media (prefers-reduced-motion: reduce) { .ax *, .ax > section.is-open { animation: none !important; transition: none !important; } }
    .ax > section, .ax-nav, .ax-save { background: color-mix(in srgb, var(--panel) 62%, transparent); -webkit-backdrop-filter: blur(18px) saturate(140%); backdrop-filter: blur(18px) saturate(140%); }
    @media (prefers-reduced-transparency: reduce) { .ax > section, .ax-nav, .ax-save { background: var(--panel); } }
</style>
