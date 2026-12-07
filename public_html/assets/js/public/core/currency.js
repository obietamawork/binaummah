// assets/js/public/core/currency.js
export function parseAmount(value) {
  if (typeof value === 'number') return Math.floor(value);
  if (!value) return 0;
  const digits = String(value).replace(/[^0-9]/g, '');
  return digits ? parseInt(digits, 10) : 0;
}

export function formatRupiah(value) {
  const n = parseAmount(value);
  if (!n) return '';
  return n.toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.');
}
