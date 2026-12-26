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
  window.setTheme = choice => {
    root.dataset.chosen = choice;
    try { choice ? localStorage.setItem('theme', choice) : localStorage.removeItem('theme'); } catch { /* it still works for this visit */ }
    wanted(choice) === root.dataset.theme ? paint() : sunrise(paint, wanted(choice));
  };
  document.addEventListener('click', event => {
    if (event.target.closest('[data-theme-toggle]')) setTheme(root.dataset.theme === 'dark' ? 'light' : 'dark');
  });

  /* The light page rises like the sun over the dark one. When it gets dark, the same film runs backwards. */
  async function sunrise(change, theme) {
    if (!document.startViewTransition || matchMedia('(prefers-reduced-motion: reduce)').matches) return change();

    root.classList.add('sun-moves', 'to-' + theme);                  // app.css: the light page lies on top
    const film = document.startViewTransition(change);
    await film.ready.catch(() => {});

    const sun = Math.min(innerWidth, innerHeight) * .18, middle = 'at 50% 46%';
    const steps = [`circle(${sun}px at 50% ${innerHeight + sun}px)`, `circle(${sun}px ${middle})`, `circle(${Math.hypot(innerWidth, innerHeight)}px ${middle})`];
    const move = root.animate({ clipPath: theme === 'dark' ? steps.reverse() : steps }, {
      duration: 1200, easing: 'ease-in-out', fill: 'both', pseudoElement: `::view-transition-${theme === 'dark' ? 'old' : 'new'}(root)`,
    });

    await film.finished.catch(() => {});
    move.cancel();
    root.classList.remove('sun-moves', 'to-' + theme);
  }
})();
