/*
  Reminders on this phone, also when the app is closed.
  The browser gives an address, our server keeps it and wakes the phone when something is due. Then sw.js shows the message.
  An iPhone allows this only for an app that was added to the home screen.
*/
const canRemind = () => location.protocol === 'https:' && 'serviceWorker' in navigator && 'PushManager' in window && 'Notification' in window;

async function remindThisPhone(key) {
  if (await Notification.requestPermission() !== 'granted') return false;
  try {
    const worker = await navigator.serviceWorker.ready;
    const bytes = Uint8Array.from(atob(key.replace(/-/g, '+').replace(/_/g, '/')), letter => letter.charCodeAt(0));
    const device = await worker.pushManager.getSubscription() ?? await worker.pushManager.subscribe({ userVisibleOnly: true, applicationServerKey: bytes });
    const answer = await fetch('/reminders', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': document.querySelector('[name="_token"]').value },
      body: JSON.stringify({ address: device.endpoint }),
    });
    return answer.ok;
  } catch {
    return false;                                                     // no internet, or the browser said no
  }
}

if ('serviceWorker' in navigator && location.protocol === 'https:') navigator.serviceWorker.register('/sw.js?' + document.documentElement.lang);
