<script setup>
import { onMounted, ref, watch } from 'vue';
import api from '../api';
import Modal from '../components/Modal.vue';
import Receipt from '../components/Receipt.vue';
import { dateTime, money } from '../format';

const sales = ref([]);
const meta = ref(null);
const search = ref('');
const page = ref(1);
const selected = ref(null);
const loading = ref(false);

async function load() {
    loading.value = true;
    const { data } = await api.get('/sales', { params: { search: search.value || undefined, page: page.value } });
    sales.value = data.data;
    meta.value = data.meta;
    loading.value = false;
}

async function open(sale) {
    const { data } = await api.get(`/sales/${sale.id}`);
    selected.value = data.data;
}

function goTo(p) {
    page.value = p;
    load();
}

let debounce;
watch(search, () => {
    clearTimeout(debounce);
    debounce = setTimeout(() => goTo(1), 300);
});

onMounted(load);
</script>

<template>
    <div class="space-y-6">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <h1 class="text-2xl font-semibold">Ventas</h1>
                <p class="text-sm text-slate-500">Historial de ventas registradas en el punto de venta.</p>
            </div>
            <RouterLink to="/punto-de-venta" class="btn-primary">+ Nueva venta</RouterLink>
        </div>

        <div class="card overflow-hidden">
            <div class="px-5 py-4">
                <input v-model="search" class="input max-w-sm" placeholder="Buscar por número o cliente…" />
            </div>
            <div class="overflow-x-auto">
                <table class="table-base">
                    <thead>
                        <tr>
                            <th>Número</th><th>Fecha</th><th>Cliente</th><th>Bodega</th><th>Vendedor</th>
                            <th class="text-right">Ítems</th><th>Pago</th><th class="text-right">Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-if="loading"><td colspan="8" class="text-center text-slate-500">Cargando…</td></tr>
                        <tr v-else-if="!sales.length"><td colspan="8" class="text-center text-slate-500">No hay ventas.</td></tr>
                        <tr v-for="s in sales" v-else :key="s.id" class="cursor-pointer hover:bg-slate-50" @click="open(s)">
                            <td class="font-mono text-xs font-medium text-indigo-700">{{ s.number }}</td>
                            <td class="whitespace-nowrap">{{ dateTime(s.created_at) }}</td>
                            <td>{{ s.customer_name || 'Consumidor final' }}</td>
                            <td class="whitespace-nowrap">{{ s.warehouse }}</td>
                            <td class="whitespace-nowrap">{{ s.seller }}</td>
                            <td class="text-right">{{ s.items_count }}</td>
                            <td class="capitalize">{{ s.payment_method }}</td>
                            <td class="text-right font-medium">{{ money(s.total) }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div v-if="meta && meta.last_page > 1" class="flex items-center justify-between px-4 py-3 text-sm text-slate-600">
                <span>Página {{ meta.current_page }} de {{ meta.last_page }} · {{ meta.total }} ventas</span>
                <div class="flex gap-2">
                    <button class="btn-secondary" :disabled="meta.current_page === 1" @click="goTo(meta.current_page - 1)">Anterior</button>
                    <button class="btn-secondary" :disabled="meta.current_page === meta.last_page" @click="goTo(meta.current_page + 1)">Siguiente</button>
                </div>
            </div>
        </div>

        <Modal v-if="selected" :title="`Venta ${selected.number}`" @close="selected = null">
            <Receipt :sale="selected" />
        </Modal>
    </div>
</template>
