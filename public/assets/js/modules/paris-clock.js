/**
 * Horloge de la page L'agence : place les aiguilles à l'heure de Paris, le CSS les fait ensuite tourner.
 * La rotation posée sur chaque aiguille garde l'heure juste quand les animations sont coupées.
 */
const HOUR_TURN = 43200;
const MINUTE_TURN = 3600;

const readParisTime = () => {
  const parts = new Intl.DateTimeFormat('en-GB', {
    timeZone: 'Europe/Paris',
    hour: '2-digit',
    minute: '2-digit',
    second: '2-digit',
    hourCycle: 'h23',
  }).formatToParts(new Date());
  const read = (type) => Number(parts.find((part) => part.type === type)?.value ?? 0);

  return { hours: read('hour'), minutes: read('minute'), seconds: read('second') };
};

const placeHand = (hand, elapsed, turn) => {
  hand.style.animationDelay = `-${elapsed}s`;
  hand.style.transform = `rotate(${(elapsed / turn) * 360}deg)`;
};

export default function initParisClock(clock) {
  const hourHand = clock.querySelector('[data-clock-hour]');
  const minuteHand = clock.querySelector('[data-clock-minute]');
  if (!hourHand || !minuteHand) {
    return;
  }

  const { hours, minutes, seconds } = readParisTime();
  const minuteElapsed = minutes * 60 + seconds;
  placeHand(hourHand, (hours % 12) * 3600 + minuteElapsed, HOUR_TURN);
  placeHand(minuteHand, minuteElapsed, MINUTE_TURN);
}
