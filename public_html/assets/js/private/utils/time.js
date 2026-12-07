// Unified time helpers for Asia/Jakarta
// Usage: import { formatJakartaDateTime, formatJakartaTime, nowEpoch } from '../utils/time.js';

const ID_LOCALE = 'id-ID';
const JAKARTA_TZ = 'Asia/Jakarta';

export function formatJakartaDateTime(epochSecOrDate, opts = {}) {
  const date = epochToDate(epochSecOrDate);
  const formatter = new Intl.DateTimeFormat(ID_LOCALE, {
    timeZone: JAKARTA_TZ,
    year: 'numeric', month: '2-digit', day: '2-digit',
    hour: '2-digit', minute: '2-digit', second: '2-digit',
    hour12: false,
    ...opts,
  });
  return formatter.format(date);
}

export function formatJakartaTime(epochSecOrDate, opts = {}) {
  const date = epochToDate(epochSecOrDate);
  // Force colon separators regardless of locale (id-ID uses dot by default)
  const { includeSeconds = true } = opts;
  const { h, m, s } = getJakartaHMS(date);
  return includeSeconds ? `${h}:${m}:${s}` : `${h}:${m}`;
}

export function formatJakartaDate(epochSecOrDate, opts = {}) {
  const date = epochToDate(epochSecOrDate);
  const formatter = new Intl.DateTimeFormat(ID_LOCALE, {
    timeZone: JAKARTA_TZ,
    year: 'numeric', month: '2-digit', day: '2-digit',
    ...opts,
  });
  return formatter.format(date);
}

// Indonesian datetime like PHP indo_datetime():
// e.g. "Senin, 2 Januari 2025, 14:05"
export function formatIndoDateTime(epochSecOrDate) {
  const date = epochToDate(epochSecOrDate);
  // Build Indonesian date with weekday long and month long in Asia/Jakarta
  const dateParts = new Intl.DateTimeFormat(ID_LOCALE, {
    timeZone: JAKARTA_TZ,
    weekday: 'long',
    day: 'numeric',
    month: 'long',
    year: 'numeric',
  }).format(date);
  // Time with colon and no seconds to match PHP helper
  const { h, m } = (() => {
    const parts = new Intl.DateTimeFormat('en-GB', {
      timeZone: JAKARTA_TZ,
      hour12: false,
      hour: '2-digit', minute: '2-digit',
    }).formatToParts(date);
    const map = Object.fromEntries(parts.map(p => [p.type, p.value]));
    const pad = (v) => String(v).padStart(2, '0');
    return { h: pad(map.hour ?? '00'), m: pad(map.minute ?? '00') };
  })();
  return `${dateParts}, ${h}:${m}`;
}

export function nowEpoch() {
  return Math.floor(Date.now() / 1000);
}

function epochToDate(input) {
  if (input instanceof Date) return input;
  if (typeof input === 'number') return new Date(input * 1000);
  if (typeof input === 'string') return new Date(input);
  return new Date();
}

function getJakartaHMS(date) {
  // Convert date to Jakarta components by using Intl parts
  const parts = new Intl.DateTimeFormat('en-GB', {
    timeZone: JAKARTA_TZ,
    hour12: false,
    hour: '2-digit', minute: '2-digit', second: '2-digit',
  }).formatToParts(date);
  const map = Object.fromEntries(parts.map(p => [p.type, p.value]));
  const pad = (v) => String(v).padStart(2, '0');
  return {
    h: pad(map.hour ?? '00'),
    m: pad(map.minute ?? '00'),
    s: pad(map.second ?? '00'),
  };
}

export function formatJakartaHM(epochSecOrDate) {
  return formatJakartaTime(epochSecOrDate, { includeSeconds: false });
}

export function formatJakartaDateTimeColon(epochSecOrDate) {
  const date = epochToDate(epochSecOrDate);
  // Keep Indonesian date format, but append colon-based time
  const d = new Intl.DateTimeFormat(ID_LOCALE, {
    timeZone: JAKARTA_TZ,
    year: 'numeric', month: '2-digit', day: '2-digit',
  }).format(date);
  const t = formatJakartaTime(epochSecOrDate);
  return `${d} ${t}`;
}
