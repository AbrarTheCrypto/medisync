/*
  Light or dark. Loaded in <head> without defer, so the right colours are there before anything is drawn.
  The choice stays in this browser. Without a choice the page follows the phone.
*/
(() => {
  const root = document.documentElement;
  const phone = matchMedia('(prefers-color-scheme: dark)');
  const saved = () => { try { return localStorage.getItem('theme'); } catch { return null; } };     // storage can be blocked
  const chosen = () => [saved(), root.dataset.chosen].find(name => name === 'light' || name === 'dark') ?? '';
  const wanted = choice => choice || (phone.matches ? 'dark' : 'light');

  const paint = () => {
    const theme = wanted(chosen());
    root.dataset.theme = theme;
    root.style.colorScheme = theme;
    const bar = document.querySelector('meta[name=theme-color]');
    if (bar) bar.content = bar.dataset[theme];                       // the bar of the browser at the top
    document.querySelectorAll('[data-theme-toggle]').forEach(button => button.setAttribute('aria-pressed', theme === 'dark'));
  };

  paint();
  document.addEventListener('DOMContentLoaded', paint);              // now the buttons are there too
  phone.addEventListener('change', paint);                           // the phone changed
  addEventListener('storage', paint);                                // changed in another tab
  addEventListener('pageshow', paint);                               // came back with the back button

  /* Pages change softly (app.css, @view-transition). A quick second tap stops that, and that is no error. */
  addEventListener('unhandledrejection', event => { if (/transition/i.test(event.reason?.message)) event.preventDefault(); });

  /* For the settings page: light, dark, or nothing to follow the phone */
  window.chosenTheme = chosen;
  window.setTheme = (choice, button) => {
    root.dataset.chosen = choice;
    try { choice ? localStorage.setItem('theme', choice) : localStorage.removeItem('theme'); } catch { /* it still works for this visit */ }
    wanted(choice) === root.dataset.theme ? paint() : turn(paint, button);
  };
  document.addEventListener('click', event => {
    const button = event.target.closest('[data-theme-toggle]');
    if (button) setTheme(root.dataset.theme === 'dark' ? 'light' : 'dark', button);
  });

  /* Day and night: the other page opens as a circle from the button that was pressed. */
  async function turn(change, button) {
    if (!document.startViewTransition || matchMedia('(prefers-reduced-motion: reduce)').matches) return change();

    const box = button?.getBoundingClientRect() ?? { left: innerWidth, top: 0, width: 0, height: 0 };
    const x = box.left + box.width / 2, y = box.top + box.height / 2;
    const far = Math.hypot(Math.max(x, innerWidth - x), Math.max(y, innerHeight - y));

    root.classList.add('day-turns');                                 // app.css: no other movement now
    const film = document.startViewTransition(change);
    await film.ready.catch(() => {});
    const circle = root.animate({ clipPath: [0, far].map(size => `circle(${size}px at ${x}px ${y}px)`) }, {
      duration: 900, easing: 'cubic-bezier(.45, 0, .25, 1)', fill: 'both', pseudoElement: '::view-transition-new(root)',
    });

    await film.finished.catch(() => {});
    circle.cancel();
    root.classList.remove('day-turns');
  }
})();
