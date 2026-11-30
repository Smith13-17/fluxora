const currency = new Intl.NumberFormat('es-CO', {
    style: 'currency',
    currency: 'COP',
    maximumFractionDigits: 0,
});

export const money = (value) => currency.format(Number(value || 0));

export const number = (value) => new Intl.NumberFormat('es-CO').format(Number(value || 0));

export const dateTime = (iso) =>
    iso
        ? new Date(iso).toLocaleString('es-CO', { dateStyle: 'medium', timeStyle: 'short' })
        : '';

export const movementLabels = {
    entrada: { text: 'Entrada', classes: 'bg-emerald-100 text-emerald-700' },
    salida: { text: 'Salida', classes: 'bg-amber-100 text-amber-700' },
    traslado: { text: 'Traslado', classes: 'bg-sky-100 text-sky-700' },
    venta: { text: 'Venta', classes: 'bg-indigo-100 text-indigo-700' },
};
