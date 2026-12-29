/*
  Everything that moves on the page. No library, no build step.
  The pages work without this file too. It only makes things faster and nicer.

  1 Helpers   2 Sounds   3 Send a form without loading the page again   4 Write a pressure   5 Measure again
  6 Medicine form   7 Charts   8 Settings of this phone   9 Small things on many pages   10 Start
*/

/* ---------------------------------------------------------------- 1 Helpers */

const $ = (selector, root = document) => root.querySelector(selector);
const $$ = (selector, root = document) => [...root.querySelectorAll(selector)];
const bangla = document.documentElement.lang === 'bn';
const digits = value => bangla ? String(value).replace(/\d/g, d => '০১২৩৪৫৬৭৮৯'[d]) : String(value);
const latin = value => String(value).replace(/[০-৯]/g, d => '০১২৩৪৫৬৭৮৯'.indexOf(d));
const clock = seconds => digits(`${Math.floor(seconds / 60)}:${String(seconds % 60).padStart(2, '0')}`);
const calm = matchMedia('(prefers-reduced-motion: reduce)').matches;
const wait = ms => new Promise(done => setTimeout(done, ms));

const say = bangla
  ? { yes: 'হ্যাঁ', no: 'না, থাক', stop: 'বন্ধ করুন', fill: 'এই ঘরটা পূরণ করুন।', pick: 'একটা বেছে নিন।', tick: 'এখানে টিক দিন।',
      longer: 'আরেকটু খুলে লিখুন।', check: 'এটা আরেকবার দেখুন।', hold: 'কপি হয়নি। লেখাটা চেপে ধরে কপি করুন।', offline: 'ইন্টারনেট আছে কি না দেখুন।',
      unsaved: 'ইন্টারনেট নেই, তাই সেভ হয়নি। একটু পরে আবার চাপুন।', wait: 'এক মুহূর্ত, পাঠানো হচ্ছে।',
      broken: 'আমাদের দিকে একটা সমস্যা হয়েছে। একটু পরে আবার চাপুন।' }
  : { yes: 'Yes', no: 'No, keep it', stop: 'Stop', fill: 'Please fill this in.', pick: 'Choose one.', tick: 'Tick this box.',
      longer: 'Write a little more.', check: 'Please check this.', hold: 'Not copied. Press and hold the text to copy it.', offline: 'Please check the internet.',
      unsaved: 'There is no internet, so nothing was saved. Press again in a moment.', wait: 'One moment, it is being sent.',
      broken: 'Something broke on our side. Press again in a moment.' };

/* element('button', { className: 'btn', textContent: 'Yes' }) */
const element = (name, properties = {}, ...children) => {
  const el = Object.assign(document.createElement(name), properties);
  el.append(...children);
  return el;
};
const svg = (name, attributes = {}, text) => {
  const el = document.createElementNS('http://www.w3.org/2000/svg', name);
  for (const key in attributes) el.setAttribute(key, attributes[key]);
  if (text !== undefined) el.textContent = text;
  return el;
};

/* Ask the server for JSON. Without internet the answer is null. */
const askServer = url => fetch(url, { headers: { Accept: 'application/json' } }).then(answer => answer.json()).catch(() => null);

/* ---------------------------------------------------------------- 2 Sounds */

/* Made here in the browser, there are no files. A phone allows sound only after a real tap, and a finger that has just come down
   is not one yet. So every click, key and lifted finger wakes the sound up, also when a phone call has stopped it. */
let sound;
for (const type of ['click', 'keyup', 'touchend']) {
  document.addEventListener(type, () => {
    sound ??= window.AudioContext && new AudioContext();
    if (sound && sound.state !== 'running') sound.resume().catch(() => {});
  }, true);
}

/* One note: in how many seconds, how long, how high and how loud. It starts at once and fades away. */
function beep(when = 0, length = .25, tone = 880, loud = .4) {
  if (!sound) return;
  const voice = sound.createOscillator(), volume = sound.createGain(), begin = sound.currentTime + when;
  voice.frequency.value = tone;
  volume.gain.setValueAtTime(loud, begin);
  volume.gain.exponentialRampToValueAtTime(.001, begin + length);
  voice.connect(volume).connect(sound.destination);
  voice.start(begin);
  voice.stop(begin + length);
}

/* The sound can be off in the settings. Then only the things ring that somebody has started himself: they use beep. */
let mute = false;
try { mute = localStorage.getItem('sound') === 'off'; } catch { /* storage can be blocked */ }
const note = (...how) => mute || beep(...how);

const play = {
  click: () => note(0, .015, 1800, .05),                                    // like the keyboard of a phone
  saved: () => { note(0, .1, 660, .12); note(.1, .13, 880, .12); },
  alert: pairs => {                                                         // low and high, one to three times
    for (let i = 0; i < pairs; i++) { note(i * .9, .3, 520, .3); note(i * .9 + .25, .45, 780, .3); }
    navigator.vibrate?.([200, 100, 200]);
  },
};

/* Three short tones and a buzz: the time is up */
function ring(tone = beep) { [0, .4, .8].forEach(when => tone(when)); navigator.vibrate?.([300, 150, 300, 150, 300]); }

/* ---------------------------------------------------------------- 3 Send a form without loading the page again */

/* An iPhone allows no sound on a page that was just loaded. So a form with data-swap is sent from here, and what the server
   answers takes the place of the old page. data-swap="page" stands on forms that can lead to another page. */
let sending = false;
let seen = $('#page')?.innerHTML;                                   // the page as the server sent it last
const readPage = async answer => new DOMParser().parseFromString(await answer.text(), 'text/html');       // it always sends a whole page

document.addEventListener('submit', async event => {
  const form = event.target, button = event.submitter;

  if (form.dataset.ask && !form.dataset.sure) {                     // "Are you sure?" in our own words
    event.preventDefault();
    if (await ask(form.dataset.ask)) { form.dataset.sure = 'yes'; form.requestSubmit(); }
    return;
  }
  delete form.dataset.sure;                                         // the next time it is asked again
  if (form.matches('.busy')) return event.preventDefault();         // no double taps
  if (!navigator.onLine && form.method === 'post') {                // here and not on the error page of the browser: what was typed stays
    event.preventDefault();
    return showToast(say.unsaved);
  }
  if (form.matches('[data-remove]')) return removeRow(event, form);

  form.classList.add('busy');
  waiting(true);
  if (!form.dataset.swap) return;                                   // an ordinary form: the browser sends it, and another page comes

  event.preventDefault();
  sending = true;
  showTaken(form);
  const data = new FormData(form);
  if (button?.name) data.append(button.name, button.value);         // the button that was pressed belongs to the form too
  const answer = await fetch(form.action, { method: 'POST', body: data, headers: { Accept: 'text/html' } }).catch(() => null);
  const next = answer?.ok && await readPage(answer).catch(() => null);
  const isPhoto = form.dataset.swap === 'photo';                    // the list that was read out of it is like a new page: begin at the top
  const how = { address: (isPhoto || form.dataset.swap === 'page') && answer?.url, saved: form.elements._method?.value !== 'delete', ...(isPhoto && { moved: true }) };
  if (!next || !swapPage(next, how)) withoutSwap(form, answer);
  waiting(false);
  sending = false;
});

/* Something is on its way. After half a second a thin line runs along the top of the page (app.css), so that nobody presses a second time. */
let patience;
function waiting(yes) {
  root.classList.toggle('waits', yes);
  clearTimeout(patience);
  if (!yes) return $$('.busy').forEach(form => form.classList.remove('busy'));
  setTimeout(() => { if (root.matches('.waits')) $('[data-said]').textContent = say.wait; }, 1500);         // for a screen reader
  patience = setTimeout(waiting, 30000, false);                     // no answer at all: everything can be pressed again
}
addEventListener('pageshow', () => waiting(false));                 // the browser went back to a page that was already gone

/* The answer does not fit into this page. */
function withoutSwap(form, answer) {
  if (!answer || answer.status >= 500) {                            // no internet, or our server has a problem. What was typed stays,
    if (/dose|slot|photo/.test(form.dataset.swap)) {                // a tick that came too early goes
      $('#page').replaceChildren(...new DOMParser().parseFromString(seen, 'text/html').body.childNodes);
      window.sky?.rest();
      start();
    }
    return showToast(answer ? say.broken : say.unsaved);
  }
  if (form.dataset.swap !== 'page') return location.reload();       // it has changed meanwhile
  if (answer.redirected) location.href = answer.url;                // a page with another frame, like the log in page
  else form.submit();                                               // an error: the browser shows the page that explains it
}

/* The form came back with a mistake: go to it. */
const mistake = '[aria-invalid="true"], .error, .error-box';
function goToMistake() {
  const wrong = $(mistake);
  if (!wrong) return;
  wrong.tabIndex = wrong.matches('input, select, textarea') ? 0 : -1;
  wrong.focus({ preventScroll: true });
  wrong.scrollIntoView({ block: 'center' });
}

/* Takes #page out of the answer and puts it in place of the old one. With an address it can be another page: then the title, the menus
   and the look of the frame change too. When something was saved, it sounds. */
function swapPage(next, { address, moved = address && address !== location.href.split('#')[0], saved, message } = {}) {
  const now = $('#page'), fresh = $('#page', next);
  if (!now || !fresh) return false;
  if (saved && !$('.sorry, ' + mistake, next)) +fresh.dataset.alert ? play.alert(+fresh.dataset.alert) : play.saved();

  const change = () => {
    const open = $$('details[open][id]', now).map(details => details.id);
    const held = now.contains(document.activeElement) && document.activeElement.closest('[id]')?.id;
    seen = fresh.innerHTML;
    now.replaceWith(fresh);
    window.sky?.rest(+next.documentElement.dataset.minute);           // the sun goes on (js/sky.js)
    open.forEach(id => document.getElementById(id)?.setAttribute('open', ''));
    const spot = moved ? $('h1', fresh) : held && (document.getElementById(held) ?? fresh);      // what was pressed can be gone, like a medicine that was bought
    if (spot) { spot.tabIndex = -1; spot.focus({ preventScroll: true }); }
    if (moved) scrollTo(0, 0);
    $$('[data-toast]').forEach(toast => toast.remove());
    const toast = $('[data-toast]', next);
    if (toast) document.body.append(toast);
    if (message) showToast(message);
    if (address) {
      history.replaceState(null, '', address);                      // a reload shows this page, and "back" does not lead to the form again
      document.title = next.title;
      document.body.className = next.body.className;
      const frame = $$('.who, #menu, .side nav, .tabs', next);
      $$('.who, #menu, .side nav, .tabs').forEach((part, i) => frame[i] && part.replaceWith(frame[i]));
    }
    start();
    if (address) goToMistake();
  };
  if (document.startViewTransition && !calm) document.startViewTransition(change); else change();
  return true;
}

/* Delete one reading with DELETE and read the JSON answer. The page stays where it is. */
async function removeRow(event, form) {
  event.preventDefault();
  const response = await fetch(form.action, {
    method: 'DELETE',
    headers: { Accept: 'application/json', 'X-CSRF-TOKEN': form.elements._token.value },
  }).catch(() => null);
  if (!response) return showToast(say.unsaved);
  if (!response.ok) return location.reload();

  const { message } = await response.json();
  if (!calm) await form.closest('li').animate({ opacity: 0, transform: 'translateX(40px)' }, 220).finished;
  const page = await fetch(location.href, { headers: { Accept: 'text/html' } }).catch(() => null);        // the average and the chart change too
  if (!page?.ok || !swapPage(await readPage(page), { message })) location.reload();
}

/* The tick and the part of the ring come at once. The server answers a moment later. */
function showTaken(form) {
  const card = form.closest('.now-card');
  if (!card || form.elements._method) return;
  const tapped = form.dataset.swap === 'dose' ? [$('button', form)] : $$('.pills button', card);       // one medicine, or all of this time
  tapped.forEach(button => button.classList.add('pop'));
  navigator.vibrate?.(18);
  if ($('.pills button:not(.pop, [aria-pressed="true"])', card)) return;
  const part = ['morning', 'noon', 'evening', 'night'].indexOf(card.id.replace('slot-', ''));
  $(`.hello [data-part="${part}"]`)?.setAttribute('class', 'part done');
}

/* Every half minute, and when somebody comes back to the app: may this page still be seen? After a log out, or when the permission ended,
   it closes by itself. The Today page also shows what another family member has marked on their own phone. */
async function look() {
  const page = $('body:is(.with-side, .easy, .staff) #page');               // the pages behind the login
  if (!page || sending || document.hidden || $(':is(:popover-open, dialog[open], .menu.open)')) return;
  const answer = await fetch(location.href, { headers: { Accept: 'text/html' } }).catch(() => null);
  if (sending || !page.isConnected) return;                                 // a form was faster, its answer is newer
  if (answer?.redirected && answer.url.endsWith('/login')) return loggedOut(page);
  if (answer?.redirected || [401, 403, 404].includes(answer?.status)) return location.reload();
  if (!answer?.ok || !page.matches('[data-live]')) return;
  const next = await readPage(answer);
  if (!sending && page.isConnected && $('#page', next)?.innerHTML !== seen) swapPage(next);
}
setInterval(look, 30000);
document.addEventListener('visibilitychange', look);

/* Words that somebody has typed go to the server once more. It keeps them until the log in is done (KeepTyped.php). */
function loggedOut(page) {
  const typed = $$('form[method="post"]', page).find(form => $$('textarea, input:not([type="hidden"], [type="file"], [type="password"])', form).some(box => box.value !== box.defaultValue));
  if (typed) typed.submit(); else location.reload();
}

/* A guest without an account hears after two minutes that an account keeps everything, or sooner when he has written two things of his own.
   "Later" means five more minutes. Never while he types, while something else is open, or while the page is not looked at. */
function offerAccount(box) {
  const minute = 60000, memory = { get: key => { try { return +sessionStorage.getItem(key); } catch { return 0; } }, set: (key, value) => { try { sessionStorage.setItem(key, value); } catch { /* then it counts from this page */ } } };
  let at = memory.get('offer-at') || Date.now() + 2 * minute;
  const next = time => { at = time; memory.set('offer-at', at); };
  next(+box.dataset.written > 1 && !memory.get('offer-seen') ? Math.min(at, Date.now() + 4000) : at);
  box.addEventListener('close', () => { memory.set('offer-seen', 1); next(Date.now() + 5 * minute); });
  setInterval(() => {
    if (Date.now() < at || sending || document.hidden || $(':popover-open, dialog[open]') || document.activeElement?.matches('input, textarea, select')) return;
    box.showModal();
    $('h2', box).focus();                                                  // it is read out loud, and no button is pressed by accident
  }, 1000);
}

/* "Are you sure?" The answer is true or false. */
const ask = question => new Promise(answer => {
  const button = (text, look, value) => element('button', { className: 'btn ' + look, textContent: text, autofocus: !value, onclick: () => { box.close(); answer(value); } });
  const box = element('dialog', { className: 'menu ask', onclose: () => { answer(false); box.remove(); } },
    element('h3', { textContent: question }),
    element('div', { className: 'row wrap' }, button(say.yes, 'red', true), button(say.no, 'line', false)));
  document.body.append(box);
  box.showModal();
});

/* ---------------------------------------------------------------- 4 Write a pressure */

/* Big number buttons. The next box opens by itself when a number is complete. */
function keypad(form) {
  const boxes = $$('.bp-entry input', form), tag = $('[data-live-tag]', form), next = $('[data-key="next"]', form);
  let current = 0, fresh = true, timer;

  const go = i => { current = Math.min(i, boxes.length - 1); fresh = true; boxes[current].focus(); };
  const isFull = value => value.length === 3 || (value.length === 2 && value[0] > 2);          // 186 or 86, but 18 may become 186

  const changed = () => {                                                // the server knows the groups, so there is only one set of rules
    clearTimeout(timer);
    const [high, low] = boxes.map(box => +latin(box.value));
    timer = setTimeout(async () => {
      const data = low >= 20 && high > low ? await askServer(`/check?systolic=${high}&diastolic=${low}`) : null;
      tag.textContent = data?.label ?? '';
      tag.className = 'live-tag' + (data?.label ? ' tag is-' + data.group : '');
    }, 250);
  };

  $('[data-keys]', form).hidden = false;
  boxes.forEach((box, i) => {
    box.removeAttribute('maxlength');                                     // or " 128" from a message would arrive as " 12"
    if (matchMedia('(pointer: coarse)').matches) box.inputMode = 'none';  // our own keys instead of the keyboard of the phone
    box.addEventListener('focus', () => {
      current = i;
      box.select();
      const ready = i === boxes.length - 1 && boxes[0].value && boxes[1].value;
      next.textContent = ready ? next.dataset.save : next.dataset.next;
      next.classList.toggle('save', !!ready);
    });
    box.addEventListener('input', () => {
      const numbers = latin(box.value).match(/\d+/g) ?? [''];                // "128/84" out of a message fills two boxes
      numbers.slice(0, boxes.length - i).forEach((number, n) => { boxes[i + n].value = digits(number.slice(0, 3)); });
      changed();
      if (i < 2 && (numbers[1] || isFull(latin(box.value)))) go(i + numbers.length);
    });
  });

  form.addEventListener('click', event => {
    const key = event.target.closest('[data-key]')?.dataset.key, box = boxes[current];
    if (!key) return;
    navigator.vibrate?.(8);
    if (key === 'next') return next.classList.contains('save') ? form.requestSubmit() : go((current + 1) % boxes.length);
    if (key === 'back' && !box.value && current) return go(current - 1);

    box.value = key === 'back' ? box.value.slice(0, -1) : ((fresh ? '' : box.value) + digits(key)).slice(0, 3);
    fresh = false;
    boxes.forEach(b => b.setCustomValidity(''));
    changed();
    if (key !== 'back' && isFull(latin(box.value)) && current < 2) go(current + 1);
  });
  go(0);
}

/* Five quiet minutes: breathe in and out with the circle */
function breathe(button) {
  const word = element('p'), count = element('p', { className: 'count' }), air = element('div', { className: 'air' });
  const box = element('dialog', { className: 'breathe', onclose: () => { clearInterval(timer); box.remove(); } },
    air, word, count, element('button', { textContent: say.stop, onclick: () => box.close() }));
  document.body.append(box);
  box.showModal();

  let left = +button.dataset.breathe;
  const tick = () => {
    word.textContent = left % 8 >= 4 ? button.dataset.in : button.dataset.out;
    count.textContent = clock(left);
    if (left-- > 0) return;
    clearInterval(timer);
    word.textContent = button.dataset.end;
    air.getAnimations().forEach(animation => animation.pause());
    ring();
  };
  const timer = setInterval(tick, 1000);
  tick();
}

/* ---------------------------------------------------------------- 5 Measure again */

/* Counts down to the next measurement and keeps the screen awake until then. */
function measureAgain(box) {
  const at = +box.dataset.again * 1000, left = $('[data-left]', box), button = $('[data-remind]', box);
  const tick = () => {
    if (!box.isConnected) return clearInterval(timer);
    const seconds = Math.round((at - Date.now()) / 1000);
    left.textContent = seconds > 0 && seconds < 3600 ? clock(seconds) : '';       // the time stands above, so a long wait needs no clock
    if (seconds > 0) return;
    clearInterval(timer);
    box.classList.add('now');
    $('h2', box).textContent = box.dataset.ring;
    $('[data-help]', box).hidden = button.hidden = true;
    if (seconds > -5) ring(note);
  };
  const timer = setInterval(tick, 1000);
  tick();
  if (at > Date.now()) navigator.wakeLock?.request('screen').catch(() => {});
  if (mute) $('[data-help]', box).textContent = '';                         // "then it rings" would not be true

  remindButton(box);
  if (at < Date.now()) button.hidden = true;
}

/* "Remind me": the phone asks once, then our server wakes it at the right time (js/remind.js). */
function remindButton(box) {
  const button = $('[data-remind]', box);
  button.hidden = !button.dataset.key || !canRemind();
  button.addEventListener('click', async () => {
    const done = await remindThisPhone(button.dataset.key);
    $('[data-help]', box).textContent = done ? button.dataset.ok : button.dataset.no;
    button.hidden = true;
  });
}

/* ---------------------------------------------------------------- 6 Medicine form */

/* Plus and minus, reading "1+0+1", and a picture of the tablet */
function doseForm(form) {
  const quick = $('[data-quick]', form), words = $('[data-say]', form), hint = words.textContent, save = $('.btn.big', form);
  const steps = [0, .5, 1, 1.5, 2, 3, 4, 5];
  form.dataset.swap ??= 'page';                                             // with the sound of everything that is saved
  const show = n => {                                                        // 1.5 becomes 1½
    const part = { .5: '½', .25: '¼', .75: '¾' }[n % 1];
    if (!part) return digits(n);
    return (n > 1 ? digits(Math.floor(n)) : '') + part;
  };
  const set = (slot, value) => {
    const box = form.elements[slot].closest('[data-dose]');
    form.elements[slot].value = value;
    $('output', box).textContent = show(value);
    box.classList.toggle('on', value > 0);
  };

  $$('[data-dose]', form).forEach(box => {
    const input = $('input', box);
    const move = by => {
      const now = Math.max(0, steps.findLastIndex(step => step <= input.value));
      quick.value = '';                                                     // a tap decides, the text above does not count any more
      words.textContent = hint;
      save.disabled = false;
      set(input.name, steps[Math.min(steps.length - 1, Math.max(0, now + by))]);
    };
    $('[data-more]', box).onclick = () => move(+input.value === 0 ? 2 : 1);     // from 0 to 1, half tablets are rare
    $('[data-less]', box).onclick = () => move(+input.value === 1 ? -2 : -1);
  });

  let timer;
  quick.addEventListener('keydown', event => event.key === 'Enter' && event.preventDefault());
  quick.addEventListener('input', () => {
    clearTimeout(timer);
    words.textContent = hint;
    const text = quick.value;
    save.disabled = !!text.trim();                                          // no saving before the answer is here
    if (!text.trim()) return;
    timer = setTimeout(async () => {
      const dose = await askServer(form.dataset.read + '?text=' + encodeURIComponent(text));
      if (text !== quick.value) return;                                     // somebody typed on
      save.disabled = false;
      words.textContent = dose?.say ?? dose?.error ?? say.offline;
      ['morning', 'noon', 'evening', 'night'].forEach(slot => set(slot, dose?.[slot] ?? 0));      // not clear: empty boxes, never a guess
      if (!dose?.say) return;
      form.elements.days.value = dose.days ? digits(dose.days) : '';
      $(`[name="food"][value="${dose.food}"]`, form).checked = true;
      const every = $(`[name="every"][value="${dose.every}"]`, form);
      if (every) every.checked = true;
    }, 300);
  });

  $('[data-look]', form).addEventListener('change', () => {
    const colour = 'pill c-' + form.elements.colour.value;
    const pill = $(`.shapes input[value="${form.elements.shape.value}"] + .pill`, form).cloneNode(true);
    $('[data-look-pill]', form).replaceChildren(pill);
    $$('.look .pill', form).forEach(one => one.setAttribute('class', colour));
  });
}

/* The photo of a prescription: show it at once, make it smaller, send it. It stays only in this browser. */
let myPhoto;
function takePhoto(input) {
  input.addEventListener('change', async () => {
    const [file] = input.files;
    if (!file) return;
    if (myPhoto) URL.revokeObjectURL(myPhoto);
    myPhoto = URL.createObjectURL(file);
    input.closest('.snap').append(element('img', { src: myPhoto, alt: '' }));
    input.form.classList.add('is-reading');
    $('[data-reading]', input.form).hidden = false;
    await shrink(input);
    input.form.requestSubmit();
  });
}

/* A phone makes photos of 10 MB, the site takes 4. So the browser puts a smaller copy into the form. */
async function shrink(input) {
  try {
    const [file] = input.files, small = new DataTransfer();
    small.items.add(new File([await smallCopy(file)], file.name.replace(/\.\w+$/, '') + '.jpg', { type: 'image/jpeg' }));
    input.files = small.files;
  } catch { /* an old browser sends the photo as it is */ }
}
async function smallCopy(file) {
  const photo = await createImageBitmap(file), scale = Math.min(1, 2200 / Math.max(photo.width, photo.height));
  const canvas = element('canvas', { width: photo.width * scale, height: photo.height * scale });
  canvas.getContext('2d').drawImage(photo, 0, 0, canvas.width, canvas.height);
  return new Promise(done => canvas.toBlob(done, 'image/jpeg', .85));
}

/* The list that was read: a changed dose is explained again, and what is not ticked turns pale */
function foundList(form) {
  form.addEventListener('change', ({ target }) => { if (target.type === 'checkbox') target.closest('li').classList.toggle('off', !target.checked); });
  let timer;
  form.addEventListener('input', ({ target }) => {
    if (!target.matches('[data-dose-text]')) return;
    clearTimeout(timer);
    timer = setTimeout(async () => {
      const text = target.value, dose = await askServer(form.dataset.found + '?text=' + encodeURIComponent(text));
      if (text === target.value) $('.say', target.closest('li')).textContent = dose?.say ?? dose?.error ?? say.offline;
    }, 300);
  });
}

/* ---------------------------------------------------------------- 7 Charts */

/* "range" draws a bar from the lower to the upper pressure, "line" a point for each sugar or weight. */
function drawChart(figure) {
  const points = JSON.parse(figure.dataset.points), board = $('svg', figure), readout = $('.readout', figure);
  const width = Math.max(260, figure.clientWidth), height = +figure.dataset.height, range = figure.dataset.chart === 'range';
  const goals = (figure.dataset.goal || '').split(',').filter(Boolean).map(Number), goalText = (figure.dataset.goalText || '').split(',');
  const [left, right, top, bottom] = [30, goals.length ? 34 : 8, 10, 24];

  const all = points.flatMap(p => range ? [p.high, p.low] : [p.high]).concat(goals);
  const pad = range ? 8 : Math.max(.5, (Math.max(...all) - Math.min(...all)) * .15);
  const [min, max] = [Math.min(...all) - pad, Math.max(...all) + pad];
  const y = value => top + (max - value) / (max - min) * (height - top - bottom);
  const step = (width - left - right) / points.length, x = i => left + step * (i + .5);

  board.setAttribute('viewBox', `0 0 ${width} ${height}`);
  board.replaceChildren();

  const jump = [.5, 1, 2, 5, 10, 20, 40].find(j => (max - min) / j <= 5) || 50;
  for (let v = Math.ceil(min / jump) * jump; v <= max; v += jump) {
    board.append(svg('line', { class: 'grid', x1: left, x2: width - right, y1: y(v), y2: y(v) }), svg('text', { x: left - 6, y: y(v) + 4, 'text-anchor': 'end' }, digits(v)));
  }
  goals.forEach((v, i) => board.append(
    svg('line', { class: 'goal', x1: left, x2: width - right, y1: y(v), y2: y(v) }),
    svg('text', { x: width - right + 5, y: y(v) + 4 }, goalText[i])));
  if (!range) board.append(svg('path', { class: 'line', d: points.map((p, i) => (i ? 'L' : 'M') + x(i).toFixed(1) + ' ' + y(p.high).toFixed(1)).join('') }));

  const thick = Math.max(3, Math.min(14, step * .55)), every = Math.ceil(points.length / Math.max(2, Math.floor((width - left) / 52)));
  const marks = points.map((p, i) => {
    const mark = range
      ? svg('line', { class: 'bar-' + p.look, x1: x(i), x2: x(i), y1: y(p.high) + thick / 2, y2: y(p.low) - thick / 2, 'stroke-width': thick, 'stroke-linecap': 'round' })
      : svg('circle', { class: 'spot', cx: x(i), cy: y(p.high), r: 5 });
    board.append(mark);
    if (i % every === 0 && points[i - 1]?.short !== p.short) board.append(svg('text', { x: x(i), y: height - 6, 'text-anchor': 'middle' }, p.short));
    return mark;
  });

  const quiet = figure.matches('[data-quiet]');                             // the small chart speaks only when it is touched
  const show = (i, touched) => {
    const p = points[i];
    readout.replaceChildren(element('b', { className: 'num', textContent: p.text }), element('span', { className: 'soft', textContent: [p.word, p.label].filter(Boolean).join(', ') }));
    marks.forEach((mark, n) => mark.classList.toggle('dim', touched && n !== i));
  };
  const rest = () => { show(points.length - 1, false); if (quiet) readout.replaceChildren(); };
  rest();
  board.onpointermove = board.onpointerdown = event => {
    const box = board.getBoundingClientRect(), i = Math.floor(((event.clientX - box.left) * width / box.width - left) / step);
    show(Math.max(0, Math.min(points.length - 1, i)), true);
  };
  board.onpointerleave = () => { if (matchMedia('(hover: hover)').matches) rest(); };
}

const resized = new ResizeObserver(entries => entries.forEach(({ target }) => {
  if (target.dataset.width !== String(target.clientWidth)) { target.dataset.width = target.clientWidth; drawChart(target); }
}));

/* ---------------------------------------------------------------- 8 Settings of this phone */

/* What only this phone knows. A button with data-set="size" and a value chooses it. The colours are in js/theme.js, they are needed earlier. */
const root = document.documentElement, sizes = ['', 'large', 'huge'];
const settings = {
  size: {
    now: () => root.dataset.size,
    set: size => {
      root.dataset.size = size;
      document.cookie = `size=${size}; path=/; max-age=${size ? 31536000 : 0}; samesite=lax`;       // the server writes it into the next page
    },
  },
  sound: {
    now: () => mute ? 'off' : 'on',
    set: choice => {
      mute = choice === 'off';
      try { localStorage.setItem('sound', choice); } catch { /* it still works on this page */ }
    },
  },
  theme: { now: chosenTheme, set: setTheme },
};
function showSettings() {
  $$('[data-set]').forEach(button => button.setAttribute('aria-pressed', button.value === settings[button.dataset.set].now()));
  $$('[data-size-toggle]').forEach(button => button.setAttribute('aria-pressed', root.dataset.size !== ''));
  $$('[data-hear]').forEach(button => { button.disabled = mute; });
}

/* ---------------------------------------------------------------- 9 Small things on many pages */

function showToast(text) {
  $$('[data-toast]').forEach(toast => toast.remove());
  const toast = element('div', { className: 'toast' }, element('span', { textContent: text }));
  toast.dataset.toast = '';
  document.body.append(toast);
  hideLater(toast);
}

/* A message stays for some seconds, longer when it has a button, and as long as somebody is on it. */
function hideLater(toast) {
  const said = $('[data-said]');
  said.textContent = '';                                                    // so that the same words are read a second time
  setTimeout(() => { said.textContent = $('span', toast).textContent; }, 150);     // read out loud by a screen reader
  const hide = () => {
    if (toast.matches(':hover, :focus-within')) return setTimeout(hide, 2000);
    toast.classList.add('gone');
    setTimeout(() => toast.remove(), 300);
  };
  setTimeout(hide, $('button', toast) ? 12000 : 6000);
}

document.addEventListener('click', async event => {
  const button = event.target.closest('button, a');
  if (!button) return;

  if (button.matches('[data-key], [data-more], [data-less]')) play.click();       // the number keys, plus and minus
  if (button.matches('[data-set]')) { settings[button.dataset.set].set(button.value); play.saved(); }
  if (button.matches('[data-size-toggle]')) settings.size.set(sizes[(sizes.indexOf(root.dataset.size) + 1) % sizes.length]);
  showSettings();
  if (button.matches('a[href^="http"]:not([target], [download], [href*="#"])') && !(event.defaultPrevented || event.ctrlKey || event.metaKey || event.shiftKey)) waiting(true);
  if (button.matches('[data-copy]')) {
    try { await navigator.clipboard.writeText(button.dataset.copy); showToast(button.dataset.done); } catch { showToast(say.hold); }
  }
  if (button.matches('[data-share]') && navigator.share) navigator.share({ title: button.dataset.title, url: button.dataset.share }).catch(() => {});
  if (button.matches('[data-share-text]') && navigator.share) {              // the share sheet of the phone, or WhatsApp on a computer
    event.preventDefault();
    navigator.share({ text: button.dataset.shareText }).catch(() => {});
  }
  if (button.matches('[data-peek]')) {
    const input = $('input', button.parentElement), hidden = input.type === 'password';
    input.type = hidden ? 'text' : 'password';
    button.setAttribute('aria-pressed', hidden);
  }
  if (button.matches('[data-print]')) { $$('.report details').forEach(details => { details.open = true; }); print(); }
  if (button.matches('[data-hear]')) {                                       // three keys, something saved, a warning
    for (const [name, pause] of [['click', 170], ['click', 170], ['click', 700], ['saved', 900], ['alert', 0]]) { play[name](1); await wait(pause); }
  }
});

/* An iPhone before iOS 17 does not know popover: there the button opens and closes its menu from here (app.css hides it until then) */
if (!('popover' in HTMLElement.prototype)) document.addEventListener('click', ({ target }) => {
  const menu = document.getElementById(target.closest('[popovertarget]')?.getAttribute('popovertarget'));
  $$('.menu.open').forEach(open => { if (open !== menu && !open.contains(target)) open.classList.remove('open'); });
  menu?.classList.toggle('open');
});

/* The first page: two sliders that say what a pressure means and what to do */
function tryPressure(section) {
  const high = $('[data-sys]', section), low = $('[data-dia]', section);
  let timer;
  high.oninput = low.oninput = () => {
    if (+low.value > high.value - 10) low.value = high.value - 10;
    $('[data-sys-out]', section).textContent = digits(high.value);
    $('[data-dia-out]', section).textContent = digits(low.value);
    clearTimeout(timer);
    timer = setTimeout(async () => {
      const data = await askServer(`${section.dataset.check}?systolic=${high.value}&diastolic=${low.value}`);
      const tag = $(`[data-group="${data?.group}"]`, section), steps = data?.steps ?? [say.offline];
      $('[data-verdict]', section).replaceChildren(tag?.cloneNode(true) ?? '');
      $('[data-steps]', section).replaceChildren(...steps.map(text => element('li', { textContent: text })));
    }, 180);
  };
}

/* A code to scan, drawn as one path */
function qr(box) {
  const draw = () => {
    const code = qrcode(0, 'M');
    code.addData(box.dataset.qr);
    code.make();
    const n = code.getModuleCount(), image = svg('svg', { viewBox: `0 0 ${n} ${n}`, 'shape-rendering': 'crispEdges' });
    let d = '';
    for (let y = 0; y < n; y++) for (let x = 0; x < n; x++) if (code.isDark(y, x)) d += `M${x} ${y}h1v1h-1z`;
    image.append(svg('path', { d, fill: '#000' }));
    box.replaceChildren(image);
  };
  if (window.qrcode) return draw();
  document.head.append(element('script', { src: '/js/qrcode.js', onload: draw }));
}

/* First aid: a beat for pressing the chest, a timer for burns and bites, and a voice that reads the steps */
function beat(button) {
  let timer;
  const label = $('span', button), words = label.textContent;
  button.addEventListener('click', () => {
    clearInterval(timer);
    const on = button.classList.toggle('on');
    label.textContent = on ? button.dataset.stop : words;
    if (on) timer = setInterval(() => { beep(0, .08, 700); navigator.vibrate?.(30); }, 60000 / button.dataset.beat);
  });
}
function countdown(button) {
  button.addEventListener('click', () => {
    let left = +button.dataset.timer;
    button.disabled = true;
    const timer = setInterval(() => {
      $('span', button).textContent = left > 0 ? clock(left) : button.dataset.end;
      if (left-- > 0) return;
      clearInterval(timer);
      ring();
    }, 1000);
  });
}
function listen(button) {
  if (!window.speechSynthesis) return;
  const voice = () => speechSynthesis.getVoices().find(v => v.lang.toLowerCase().startsWith(document.documentElement.lang));
  const show = () => { button.hidden = !voice(); };                         // only when the phone has a voice for this language
  speechSynthesis.addEventListener?.('voiceschanged', show);
  show();
  button.addEventListener('click', () => {
    if (speechSynthesis.speaking) return speechSynthesis.cancel();
    speechSynthesis.speak(Object.assign(new SpeechSynthesisUtterance(button.dataset.listen), { voice: voice(), lang: voice().lang, rate: .9 }));
  });
}
function search(input) {
  const plain = text => text.normalize().toLowerCase();                     // keyboards type ড় and য় in two ways, normalize() makes them the same
  const rows = $$('[data-find]').map(row => ({ row, text: plain(row.dataset.find) }));
  input.addEventListener('input', () => {
    const words = plain(input.value).trim().split(/\s+/), hits = ({ text }) => words.filter(word => text.includes(word)).length;
    const best = Math.max(1, ...rows.map(hits));                            // the topics with the most of these words stay
    rows.forEach(one => { one.row.hidden = hits(one) < best; });
    $$('.group').forEach(group => { group.hidden = !$('[data-find]:not([hidden])', group); });
    $('[data-nothing]').hidden = !!$('[data-find]:not([hidden])');
  });
}

/* The browser says "Please fill out this field" in the language of the phone. Say it in the language of the page. */
document.addEventListener('invalid', ({ target: field }) => {
  field.setCustomValidity('');
  const wrong = field.validity;
  if (wrong.valid) return;
  const empty = { checkbox: say.tick, radio: say.pick }[field.type] ?? say.fill;
  field.setCustomValidity(wrong.valueMissing ? empty : wrong.tooShort ? say.longer : say.check);
}, true);
for (const type of ['input', 'change']) {
  document.addEventListener(type, ({ target }) => { for (const field of target.form?.elements ?? []) field.setCustomValidity?.(''); }, true);
}

/* ---------------------------------------------------------------- 10 Start: which part of the page gets which function */

const parts = {
  '[data-keypad]': keypad,
  '[data-again]': measureAgain,
  '[data-reminders]': remindButton,
  '[data-join]': offerAccount,
  '[data-dose-form]': doseForm,
  '[data-photo]': takePhoto,
  '[data-shrink]': input => input.addEventListener('change', () => shrink(input)),
  '[data-found]': foundList,
  '[data-my-photo]': box => { if (myPhoto) { box.hidden = false; box.append(element('img', { src: myPhoto, alt: '' })); } },
  '[data-chart]': figure => resized.observe(figure),
  '[data-toast]': hideLater,
  '[data-check]': tryPressure,
  '[data-qr]': qr,
  '[data-beat]': beat,
  '[data-timer]': countdown,
  '[data-listen]': listen,
  '[data-search]': search,
  '[data-breathe]': button => button.addEventListener('click', () => breathe(button)),
  '[data-share]': button => { button.hidden = !navigator.share; },
  '[data-send]': select => select.addEventListener('change', () => select.form.requestSubmit()),
  '[data-hero]': box => {                                                    // the first page: pull the sun, and the day passes (js/sky.js)
    const range = $('[data-hour]', box), cards = $$('[data-from]', box);
    const show = () => cards.forEach(card => card.classList.toggle('now', +range.value >= +card.dataset.from && +range.value <= +card.dataset.to));
    range.addEventListener('input', () => { sky.show(+range.value); show(); box.classList.add('pulled'); });
    show();
  },
  '[data-code]': input => input.addEventListener('input', () => {            // the code from the mail: the sixth digit sends it
    if (latin(input.value).replace(/\D/g, '').length === 6) input.form.requestSubmit();
  }),
  '[data-joke]': button => {
    const jokes = JSON.parse(button.dataset.joke);
    let i = 0;
    button.addEventListener('click', () => { $('span', button).textContent = jokes[++i % jokes.length]; });
  },
  '[data-chips]': box => box.addEventListener('change', event => {          // a tapped symptom goes into the text
    const note = $('[name="note"]'), word = event.target.value, words = note.value.split(', ').filter(w => w && w !== word);
    note.value = (event.target.checked ? [...words, word] : words).join(', ');
  }),
  '[data-own-name]': form => form.addEventListener('change', ({ target }) => {      // "Me" is chosen: take the name of the account
    if (target.name === 'relation' && target.value === 'Me') form.elements.name.value ||= form.dataset.ownName;
  }),
  '[data-where]': button => button.addEventListener('click', () => {
    navigator.geolocation?.getCurrentPosition(({ coords }) => {
      const link = `https://maps.google.com/?q=${coords.latitude.toFixed(5)},${coords.longitude.toFixed(5)}`, out = $('[data-where-out]');
      $('[data-where-sms]', out).href = 'sms:?&body=' + encodeURIComponent(button.dataset.text + ' ' + link);
      $('[data-where-map]', out).href = link;
      out.hidden = false;
    }, () => showToast(button.dataset.fail), { enableHighAccuracy: true, timeout: 12000 });
  }),
  '[data-for]': el => {                                                      // iPhone buttons on an iPhone, Android buttons on Android, all on a computer
    const phone = /iphone|ipad|ipod/i.test(navigator.userAgent) ? 'ios' : /android/i.test(navigator.userAgent) ? 'android' : '';
    if (phone && el.dataset.for !== phone) el.hidden = true;
    if (phone === el.dataset.for && el.matches('details')) el.open = true;
  },
};

function start() {
  for (const selector in parts) $$(selector).filter(el => !el.dataset.ready).forEach(el => { el.dataset.ready = 'yes'; parts[selector](el); });
  showSettings();
}

root.classList.add('js');
start();
goToMistake();
