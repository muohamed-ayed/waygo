{{-- The sign-in material: the design system's card, field and button, so the way in looks like the
     way the app looks after it. One file, so every auth screen inherits it. --}}
<style>
  .wg-gl { max-width: 460px; margin: 0 auto; }
  .wg-gl-card { position: relative; border-radius: 24px; padding: 18px; background: var(--ds-surface, #fff); border: 1px solid var(--ds-hair, #e6e4df); box-shadow: 0 14px 38px rgba(14,32,26,.10); }
  .wg-gl-pull { margin-top: -26px; position: relative; z-index: 2; }
  .wg-gl-tabs { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; }
  .wg-gl-tab { display: flex; align-items: center; justify-content: center; gap: 8px; min-height: 50px; border-radius: 14px; font-weight: 700; font-size: 14.5px; text-decoration: none; color: var(--ds-ink2, #3a3a40); background: #fff; border: 1px solid var(--ds-hair, #e6e4df); }
  .wg-gl-tab svg { width: 19px; height: 19px; flex: none; }
  .wg-gl-tab.active { color: var(--ds-accent, #a94a0e); background: var(--ds-accent-soft, #f6ede7); border-color: var(--ds-accent, #a94a0e); }
  .wg-gl-field { width: 100%; min-height: 50px; border-radius: 14px; border: 1px solid var(--ds-hair, #e6e4df); padding: 0 15px; color: var(--ds-ink, #17171a); background: #fff; font-size: 15px; }
  .wg-gl-field:focus { outline: 0; border-color: var(--ds-accent, #a94a0e); box-shadow: 0 0 0 3px var(--ds-accent-soft, #f6ede7); }
  .wg-gl-field::placeholder { color: #9c9ca6; }
  .wg-gl-btn { width: 100%; min-height: 50px; border: 0; border-radius: 14px; font-weight: 800; font-size: 15.5px; color: #fff; background: var(--ds-accent, #a94a0e); }
  .wg-gl-btn:disabled { opacity: .45; }
  .wg-gl-link { display: flex; align-items: center; justify-content: center; min-height: 48px; border-radius: 14px; font-weight: 700; font-size: 14px; text-decoration: none; color: var(--ds-ink2, #3a3a40); background: #fff; border: 1px solid var(--ds-hair, #e6e4df); }
  .wg-gl-link:hover { color: var(--ds-accent, #a94a0e); border-color: var(--ds-accent, #a94a0e); }
  .wg-gl-err { color: #B4232A; font-size: 12.5px; margin-top: 6px; }
  .wg-gl-note { font-size: 12px; line-height: 1.65; color: var(--ds-muted, #6a6a73); }
  .wg-gl-demo { border-radius: 14px; padding: 11px 14px; background: var(--ds-accent-soft, #f6ede7); border: 1px solid #e9e9ec; color: var(--ds-ink2, #3a3a40); font-size: 12.5px; line-height: 1.6; }
  .wg-gl-demo b { display: block; font-size: 25px; letter-spacing: .3em; color: var(--ds-ink, #17171a); text-align: center; margin-top: 4px; direction: ltr; }
  .wg-otp { display: grid; grid-template-columns: repeat(6, 1fr); gap: 7px; direction: ltr; }
  .wg-otp input { width: 100%; aspect-ratio: 1 / 1.15; border: 1px solid var(--ds-hair, #e6e4df); border-radius: 13px; text-align: center; font-size: 24px; font-weight: 800; color: var(--ds-ink, #17171a); padding: 0; background: #fff; caret-color: var(--ds-accent, #a94a0e); transition: transform .14s ease, box-shadow .14s ease, border-color .14s ease; }
  .wg-otp input:focus { outline: 0; border-color: var(--ds-accent, #a94a0e); box-shadow: 0 0 0 3px var(--ds-accent-soft, #f6ede7); }
  .wg-otp input.pop { transform: translateY(-3px) scale(1.05); }
  .wg-otp.shake { animation: wg-shake .36s ease; }
  @keyframes wg-shake { 0%,100% { transform: translateX(0); } 20% { transform: translateX(-7px); } 45% { transform: translateX(6px); } 70% { transform: translateX(-4px); } }
  @media (prefers-reduced-motion: reduce) { .wg-otp.shake { animation: none; } .wg-otp input { transition: none; } }
  /* The sign-in screens sit on the design system's neutral page, not the app's sand. */
  html:has(.wg-gl), body:has(.wg-gl) { --bg: #f7f6f3; --surface: #FFFFFF; --surface-2: #f4f3ef; --surface-3: #edece7; --line: #e6e4df; --ink: #17171a; --muted: #6a6a73; --primary: #a94a0e; --primary-ink: #fff; --wg-bg: #f7f6f3; --wg-bg-2: #f4f3ef; --wg-card: #FFFFFF; --wg-card-2: #f4f3ef; --wg-line: #e6e4df; --wg-text: #17171a; --wg-muted: #6a6a73; }
  body:has(.wg-gl) { background: #f7f6f3 !important; background-image: none !important; }
  body:has(.wg-gl) main.wg-main { background: #f7f6f3 !important; background-image: none !important; }
  /* The header is the same glass bar as everywhere else; it is not repainted here. */
  body:has(.wg-gl) .form-check-input:checked { background-color: var(--ds-accent, #a94a0e); border-color: var(--ds-accent, #a94a0e); }
</style>
