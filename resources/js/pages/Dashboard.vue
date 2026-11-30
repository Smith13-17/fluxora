<script setup>
import { computed, onMounted, ref } from 'vue';
import api from '../api';
import { dateTime, money, movementLabels, number } from '../format';

const data = ref(null);
const hovered = ref(null);

onMounted(async () => {
    const response = await api.get('/dashboard');
    data.value = response.data;
});

const maxSale = computed(() => Math.max(1, ...(data.value?.sales_last_7_days ?? []).map((d) => d.total)));

const dayLabel = (iso) =>
    new Date(`${iso}T12:00:00`).toLocaleDateString('es-CO', { weekday: 'short', day: 'numeric' });

const tiles = computed(() =>
    data.value
        ? [
              { label: 'Productos activos', value: number(data.value.products) },
              { label: 'Unidades en stock', value: number(data.value.units_in_stock) },
              { label: 'Valor del inventario (costo)', value: money(data.value.inventory_value) },
              {
                  label: 'Ventas de hoy',
                  value: money(data.value.sales_today.total),
                  hint: `${data.value.sales_today.count} transacciones`,
              },
          ]
        : [],
);
</script>

<template>
    <div class="space-y-6">
        <div>
            <h1 class="text-2xl font-semibold">Panel</h1>
            <p class="text-sm text-slate-500">Resumen del inventario y las ventas.</p>
        </div>

        <div v-if="!data" class="text-sm text-slate-500">Cargando…</div>

        <template v-else>
            <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <div v-for="tile in tiles" :key="tile.label" class="card p-5">
                    <div class="text-xs font-medium uppercase tracking-wide text-slate-500">{{ tile.label }}</div>
                    <div class="mt-2 text-2xl font-semibold text-slate-900">{{ tile.value }}</div>
                    <div v-if="tile.hint" class="mt-1 text-xs text-slate-500">{{ tile.hint }}</div>
                </div>
            </div>

            <div class="grid gap-6 xl:grid-cols-3">
                <section class="card p-5 xl:col-span-2">
                    <h2 class="font-semibold">Ventas de los últimos 7 días</h2>
                    <p class="mb-4 text-xs text-slate-500">Total vendido por día (COP)</p>

                    <div class="relative" role="img" aria-label="Gráfica de barras de ventas por día">
                        <div class="flex h-52 items-end gap-2 border-b border-slate-200 sm:gap-4">
                            <div
                                v-for="day in data.sales_last_7_days"
                                :key="day.date"
                                class="relative flex h-full flex-1 cursor-default items-end justify-center"
                                @mouseenter="hovered = day"
                                @mouseleave="hovered = null"
                            >
                                <div
                                    class="w-full max-w-10 rounded-t bg-indigo-500 transition-opacity"
                                    :class="hovered && hovered !== day ? 'opacity-50' : ''"
                                    :style="{ height: `${Math.max((day.total / maxSale) * 100, day.total ? 2 : 0)}%` }"
                                ></div>
                                <div
                                    v-if="hovered === day"
                                    class="pointer-events-none absolute bottom-full mb-2 whitespace-nowrap rounded-md bg-slate-900 px-2 py-1 text-xs text-white shadow"
                                >
                                    {{ dayLabel(day.date) }} · {{ money(day.total) }}
                                </div>
                            </div>
                        </div>
                        <div class="mt-2 flex gap-2 sm:gap-4">
                            <div v-for="day in data.sales_last_7_days" :key="day.date" class="flex-1 text-center text-xs capitalize text-slate-500">
                                {{ dayLabel(day.date) }}
                            </div>
                        </div>
                    </div>

                    <table class="sr-only">
                        <caption>Ventas por día</caption>
                        <tr v-for="day in data.sales_last_7_days" :key="day.date">
                            <td>{{ day.date }}</td>
                            <td>{{ money(day.total) }}</td>
                        </tr>
                    </table>
                </section>

                <section class="card p-5">
                    <h2 class="font-semibold">Stock bajo</h2>
                    <p class="mb-3 text-xs text-slate-500">Productos en o por debajo del mínimo</p>
                    <p v-if="!data.low_stock.length" class="text-sm text-slate-500">Todo el inventario está por encima del mínimo. ✅</p>
                    <ul class="divide-y divide-slate-100">
                        <li v-for="product in data.low_stock" :key="product.id" class="flex items-center justify-between py-2 text-sm">
                            <div>
                                <div class="font-medium">{{ product.name }}</div>
                                <div class="text-xs text-slate-500">{{ product.sku }} · mínimo {{ product.min_stock }}</div>
                            </div>
                            <span class="badge bg-rose-100 text-rose-700">⚠ {{ product.total_stock }} und.</span>
                        </li>
                    </ul>
                </section>
            </div>

            <section class="card overflow-hidden">
                <div class="flex items-center justify-between px-5 py-4">
                    <h2 class="font-semibold">Últimos movimientos</h2>
                    <RouterLink to="/movimientos" class="text-sm text-indigo-600 hover:underline">Ver todos</RouterLink>
                </div>
                <div class="overflow-x-auto">
                    <table class="table-base">
                        <thead>
                            <tr><th>Fecha</th><th>Tipo</th><th>Producto</th><th>Cantidad</th><th>Origen → Destino</th></tr>
                        </thead>
                        <tbody>
                            <tr v-for="m in data.recent_movements" :key="m.id">
                                <td class="whitespace-nowrap">{{ dateTime(m.created_at) }}</td>
                                <td><span class="badge" :class="movementLabels[m.type].classes">{{ movementLabels[m.type].text }}</span></td>
                                <td>{{ m.product?.name }}</td>
                                <td>{{ m.quantity }}</td>
                                <td class="text-slate-500">{{ m.from_warehouse || '—' }} → {{ m.to_warehouse || '—' }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>
        </template>
    </div>
</template>
