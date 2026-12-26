/*
  The sky over the river: on the Today page, the first page and the log in page.
  Light theme: the sky of this hour, from sunrise to the evening sun. Dark theme: night, with the moon and the stars.
  When the theme changes, the day runs into the night like in a film, and on the first visit the sun comes up.
  Loaded in <head>, so the page never flashes in the wrong colours.
*/
(() => {
  const root = document.documentElement, calm = matchMedia('(prefers-reduced-motion: reduce)');
  const clamp = (value, low = 0, high = 1) => Math.min(high, Math.max(low, value));

  /* What is painted (app.css, "The river"), and its colours at six times of the day */
  const PARTS = ['sky1', 'sky2', 'sky3', 'water1', 'water2', 'far', 'mid', 'near', 'earth', 'floor', 'wall', 'door', 'roof', 'tin', 'hay',
    'window', 'shine', 'plume', 'cloud', 'skin', 'cloth1', 'cloth2', 'cloth3', 'glow'];
  const night = '0a0f33 1a2360 33448f 2b3a80 0c1238 222e6b 172054 0b1034 1b2558 2a2f60 3a3f74 141a40 2b3467 4c5891 5a4a5e ffc24b 8ea0e6 8f9bd6 34408a 2c2b52 7f8ac6 3d2c63 57407c dfe5ff';
  const dawn = '3a428f 8a679f ffc79a e8b1a0 47508f 8c7ba6 4c4f7d 2a2e58 5c5a84 9a7a84 c79c92 5b4660 6e7396 b9b4cc d2a06c ffd27a ffe3c4 f7dad2 f0b9b8 8a5a55 ebd3cb a8456b c96a84 ffe9b8';
  const morning = '5aa3e8 a6d4f6 fbf0d2 bfe0ee 2f79ae 8fbbb4 4f9a74 22604a 7db56f b98a66 f1d2a2 7a4b36 8aa2b8 dde8f0 e0ae54 7a4b36 ffffff ffffff ffffff 9a6243 ffffff c2375f e4748f fff3c4';
  const noon = '4a9deb 98d0f8 e6f6fb a8dcee 2874ab 86bfb0 46976a 1d5c44 74b566 b4845e f6dbae 7a4b36 93abc0 e6f0f7 e6b552 7a4b36 ffffff ffffff ffffff 9a6243 ffffff c2375f e4748f fffbe0';
  const afternoon = '5b93d6 f0c894 ffe2ac e9cfa4 3a6b9c 93a98e 5a8c5c 2c5742 8aa75c b07e58 f3cd97 74452f 8e97a4 e3dccb e2a549 7a4b36 fff4d8 fff3dc fff0dc 8f583c fff6ea b93558 dc6c84 ffe39a';
  const dusk = '2c2c78 96498a ff9c5e f08a62 33296f 71407f 3b2a62 1d1845 4b2f66 6b4468 8e5a74 33203f 4a3d73 8d74a0 a9694f ffc663 ffc9a0 f3b9a9 e08a90 6b3c4c d9b3bc 7e2c5e a24e76 ffd08a';

  /* minute of the day, colours, how many stars, how much daylight */
  const DAY = [[0, night, 1, 0], [290, night, 1, 0], [350, dawn, .35, .3], [430, morning, 0, 1], [720, noon, 0, 1], [900, noon, 0, 1],
    [985, afternoon, 0, .8], [1055, dusk, .3, .3], [1130, night, .9, 0], [1440, night, 1, 0]]
    .map(([at, colours, stars, day]) => ({ at, stars, day, rgb: colours.split(' ').map(hex => [0, 2, 4].map(i => parseInt(hex.slice(i, i + 2), 16))) }));
  const NIGHT = 1250, SUNSET = 1055, SUNRISE = 320;

  const mix = (a, b, part) => a.map((value, i) => value + (b[i] - value) * part);
  const light = rgb => rgb.map(v => (v /= 255) <= .04045 ? v / 12.92 : ((v + .055) / 1.055) ** 2.4).reduce((sum, v, i) => sum + v * [.2126, .7152, .0722][i], 0);

  /** Paints the river as it looks at this minute. */
  function paint(minute) {
    const next = Math.max(1, DAY.findIndex(time => time.at > minute)), a = DAY[next - 1], b = DAY[next], part = (minute - a.at) / (b.at - a.at);
    const set = (name, value) => root.style.setProperty('--' + name, value), colours = PARTS.map((_, i) => mix(a.rgb[i], b.rgb[i], part));
    colours.forEach((rgb, i) => set(PARTS[i], `rgb(${rgb.map(Math.round).join(' ')})`));

    // Dark words on a light sky, white words on a dark one. When neither is clear enough, a thin veil lies between the sky and the words.
    const behind = [colours[0], colours[1], mix(colours[1], colours[2], .5)];
    const dark = light(mix(behind[0], behind[1], .55)) > .2, words = dark ? .0117 : 1;
    const clear = Math.min(...behind.map(light).map(l => (Math.max(l, words) + .05) / (Math.min(l, words) + .05)));
    set('on-sky', dark ? '#14183a' : '#ffffff');
    set('on-sky-back', dark ? '#ffffff' : '#0a0f33');
    set('veil', clamp((5.6 - clear) * .2, 0, .6).toFixed(2));
    set('stars', a.stars + (b.stars - a.stars) * part);
    set('day', a.day + (b.day - a.day) * part);
    const bar = document.querySelector('meta[name=theme-color]');     // the bar of the browser has the colour of the sky
    if (bar) bar.content = getComputedStyle(root).getPropertyValue('--sky1');
  }

  /** The line of the day: 0 is 5 in the morning on the left, 1 is midnight on the right (sky.blade.php). Past its ends the sun is under the water. */
  function put(place, moon) {
    const sun = document.querySelector('.arc .sun');
    if (!sun) return;
    sun.setAttribute('transform', `translate(${(22 + place * 356).toFixed(1)} ${(92 - Math.sin(place * Math.PI) * 70).toFixed(1)})`);
    sun.style.opacity = clamp(1.12 - Math.max(-place, place - 1) * 9);
    sun.classList.toggle('is-moon', moon);
  }

  /* The light sky never gets darker than the evening sun, so that the page below still fits to it. */
  const place = minute => clamp((minute - 300) / 1140);
  const look = minute => minute < 300 ? 372 : minute < 480 ? 372 + (minute - 300) * .5 : Math.min(minute, 1008);
  let now = 720, running = 0, busy = false;

  const isDark = () => root.dataset.theme === 'dark';
  function rest() { paint(isDark() ? NIGHT : look(now)); put(place(now), isDark()); }

  /** Calls draw with 0 to 1 for some milliseconds, and then shows the real time again. */
  function film(length, draw) {
    busy = true;
    const mine = ++running, begin = performance.now(), soft = part => .5 - Math.cos(part * Math.PI) / 2;
    const between = (part, from, to, a, b) => a + (b - a) * soft(clamp((part - from) / (to - from)));
    const step = time => {
      if (mine !== running) return;
      const part = clamp((time - begin) / length);
      if (part === 1) { busy = false; return rest(); }
      draw((...keys) => between(part, ...keys), part);
      requestAnimationFrame(step);
    };
    step(begin);
  }

  const toNight = () => film(2200, (at, part) => {
    paint(part < .5 ? at(0, .5, look(now), SUNSET) : at(.5, .85, SUNSET, NIGHT));
    part < .5 ? put(at(0, .5, place(now), 1.14), false) : put(at(.5, 1, -.14, place(now)), true);
  });
  const toDay = () => film(2200, (at, part) => {
    paint(part < .4 ? at(0, .4, 250, SUNRISE) : at(.4, 1, SUNRISE, look(now)));
    part < .4 ? put(at(0, .4, place(now), 1.14), true) : put(at(.4, 1, -.14, place(now)), false);
  });
  const morningComes = () => film(1700, at => { if (!isDark()) paint(at(0, 1, SUNRISE, look(now))); put(at(0, 1, -.14, place(now)), isDark()); });

  now = +root.dataset.minute;
  rest();
  let theme = root.dataset.theme;
  new MutationObserver(() => {
    if (theme === root.dataset.theme) return;
    theme = root.dataset.theme;
    calm.matches ? rest() : isDark() ? toNight() : toDay();
  }).observe(root, { attributeFilter: ['data-theme'] });

  document.addEventListener('DOMContentLoaded', () => {
    let first = true;
    try { first = !sessionStorage.getItem('sky'); sessionStorage.setItem('sky', 'seen'); } catch { /* storage can be blocked */ }
    first && !calm.matches ? morningComes() : rest();
  });

  /* For js/app.js */
  window.sky = {
    /* The page was filled again by the server, and the time has gone on. */
    rest(minute) { now = minute || now; if (!busy) rest(); },
    /* Somebody pulls the sun on the first page. There the sky really gets dark in the evening. */
    show(minute) {
      running++;
      busy = false;
      now = minute;
      paint(isDark() ? NIGHT : Math.max(minute, SUNRISE));
      put(place(minute), isDark() || minute >= SUNSET);
    },
  };
})();
