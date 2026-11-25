/** Formatos de Argentina: $ 125.000 y 24/11/2026. */
export function money(amount: number): string {
  return '$ ' + Math.round(amount).toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.');
}

export function date(iso: string): string {
  const d = new Date(iso);
  return `${String(d.getDate()).padStart(2, '0')}/${String(d.getMonth() + 1).padStart(2, '0')}/${d.getFullYear()}`;
}

/** Quita tildes y pasa a minúsculas (para filtrar sin conexión). */
export function normalize(text: string): string {
  return text.normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase().trim();
}

/** Próximos días como opciones de fecha (evita un selector nativo distinto en cada plataforma). */
export function nextDays(count: number): { value: string; label: string }[] {
  const names = ['Dom', 'Lun', 'Mar', 'Mié', 'Jue', 'Vie', 'Sáb'];
  return Array.from({ length: count }, (_, i) => {
    const d = new Date();
    d.setDate(d.getDate() + i + 1);
    const value = `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
    return { value, label: `${names[d.getDay()]} ${d.getDate()}/${d.getMonth() + 1}` };
  });
}
