{{-- The sign-in material: the design system's card, field and button, so the way in looks like the
     way the app looks after it. One file, so every auth screen inherits it. --}}
<style>
  .wg-gl { max-width: 460px; margin: 0 auto; }
  .wg-gl-card { position: relative; border-radius: 24px; padding: 18px; background: var(--ds-surface, #fff); border: 1px solid var(--ds-hair, #E7EBE9); box-shadow: 0 14px 38px rgba(14,32,26,.10); }
  .wg-gl-pull { margin-top: -26px; position: relative; z-index: 2; }
  .wg-gl-tabs { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; }
  .wg-gl-tab { display: flex; align-items: center; justify-content: center; gap: 8px; min-height: 50px; border-radius: 14px; font-weight: 700; font-size: 14.5px; text-decoration: none; color: var(--ds-ink2, #3E4C47); background: #fff; border: 1px solid var(--ds-hair, #E7EBE9); }
  .wg-gl-tab svg { width: 19px; height: 19px; flex: none; }
  .wg-gl-tab.active { color: var(--ds-accent, #1F7A62); background: var(--ds-accent-soft, #EAF1EE); border-color: var(--ds-accent, #1F7A62); }
  .wg-gl-field { width: 100%; min-height: 50px; border-radius: 14px; border: 1px solid var(--ds-hair, #E7EBE9); padding: 0 15px; color: var(--ds-ink, #101917); background: #fff; font-size: 15px; }
  .wg-gl-field:focus { outline: 0; border-color: var(--ds-accent, #1F7A62); box-shadow: 0 0 0 3px var(--ds-accent-soft, #EAF1EE); }
  .wg-gl-field::placeholder { color: #A9B4B0; }
  .wg-gl-btn { width: 100%; min-height: 50px; border: 0; border-radius: 14px; font-weight: 800; font-size: 15.5px; color: #fff; background: var(--ds-accent, #1F7A62); }
  .wg-gl-btn:disabled { opacity: .45; }
  .wg-gl-link { display: flex; align-items: center; justify-content: center; min-height: 48px; border-radius: 14px; font-weight: 700; font-size: 14px; text-decoration: none; color: var(--ds-ink2, #3E4C47); background: #fff; border: 1px solid var(--ds-hair, #E7EBE9); }
  .wg-gl-link:hover { color: var(--ds-accent, #1F7A62); border-color: var(--ds-accent, #1F7A62); }
  .wg-gl-err { color: #B4232A; font-size: 12.5px; margin-top: 6px; }
  .wg-gl-note { font-size: 12px; line-height: 1.65; color: var(--ds-muted, #7E8B86); }
  .wg-gl-demo { border-radius: 14px; padding: 11px 14px; background: var(--ds-accent-soft, #EAF1EE); border: 1px solid #CFE0D9; color: var(--ds-ink2, #3E4C47); font-size: 12.5px; line-height: 1.6; }
  .wg-gl-demo b { display: block; font-size: 25px; letter-spacing: .3em; color: var(--ds-ink, #101917); text-align: center; margin-top: 4px; direction: ltr; }
  .wg-otp { display: grid; grid-template-columns: repeat(6, 1fr); gap: 7px; direction: ltr; }
  .wg-otp input { width: 100%; aspect-ratio: 1 / 1.15; border: 1px solid var(--ds-hair, #E7EBE9); border-radius: 13px; text-align: center; font-size: 24px; font-weight: 800; color: var(--ds-ink, #101917); padding: 0; background: #fff; caret-color: var(--ds-accent, #1F7A62); transition: transform .14s ease, box-shadow .14s ease, border-color .14s ease; }
  .wg-otp input:focus { outline: 0; border-color: var(--ds-accent, #1F7A62); box-shadow: 0 0 0 3px var(--ds-accent-soft, #EAF1EE); }
  .wg-otp input.pop { transform: translateY(-3px) scale(1.05); }
  .wg-otp.shake { animation: wg-shake .36s ease; }
  @keyframes wg-shake { 0%,100% { transform: translateX(0); } 20% { transform: translateX(-7px); } 45% { transform: translateX(6px); } 70% { transform: translateX(-4px); } }
  @media (prefers-reduced-motion: reduce) { .wg-otp.shake { animation: none; } .wg-otp input { transition: none; } }
  /* The sign-in screens sit on the design system's neutral page, not the app's sand. */
  html:has(.wg-gl), body:has(.wg-gl) { --bg: #F1F3F1; --surface: #FFFFFF; --surface-2: #F7F9F8; --surface-3: #EDF0EF; --line: #E7EBE9; --ink: #101917; --muted: #7E8B86; --primary: #1F7A62; --primary-ink: #fff; --wg-bg: #F1F3F1; --wg-bg-2: #F7F9F8; --wg-card: #FFFFFF; --wg-card-2: #F7F9F8; --wg-line: #E7EBE9; --wg-text: #101917; --wg-muted: #7E8B86; }
  body:has(.wg-gl) { background: #F1F3F1 !important; background-image: none !important; }
  body:has(.wg-gl) main.wg-main { background: #F1F3F1 !important; background-image: none !important; }
  /* The header is the same glass bar as everywhere else; it is not repainted here. */
  body:has(.wg-gl) .form-check-input:checked { background-color: var(--ds-accent, #1F7A62); border-color: var(--ds-accent, #1F7A62); }
</style>
