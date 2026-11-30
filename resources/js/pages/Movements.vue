<script setup>
import { computed, onMounted, reactive, ref } from 'vue';
import api, { errorMessage } from '../api';
import { auth } from '../auth';
import { dateTime, movementLabels } from '../format';

const movements = ref([]);
const meta = ref(null);
const warehouses = ref([]);
const products = ref([]);
const typeFilter = ref('');
const page = ref(1);

const form = reactive({ type: 'entrada', product_id: '', from_warehouse_id: '', to_warehouse_id: '', quantity: 1, note: '' });
const error = ref('');
const success = ref('');
const saving = ref(false);

const needsFrom = computed(() => ['salida', 'traslado'].includes(form.type));
const needsTo = computed(() => ['entrada', 'traslado'].includes(form.type));

const selectedProduct = computed(() => products.value.find((p) => p.id === form.product_id));
const availableInOrigin = computed(() => {
    if (!selectedProduct.value || !form.from_warehouse_id) return null;
    return selectedProduct.value.stocks.find((s) => s.warehouse_id === form.from_warehouse_id)?.quantity ?? 0;
});

async function loadMovements() {
    const { data } = await api.get('/movements', { params: { type: typeFilter.value || undefined, page: page.value } });
    movements.value = data.data;
    meta.value = data.meta;
}

async function loadProducts() {
    const { data } = await api.get('/products', { params: { per_page: 200, only_active: 1 } });
    products.value = data.data;
}

async function submit() {
    error.value = '';
    success.value = '';
    saving.value = true;
    try {
        const payload = {
            type: form.type,
            product_id: form.product_id,
            quantity: form.quantity,
            note: form.note || null,
            from_warehouse_id: needsFrom.value ? form.from_warehouse_id : null,
            to_warehouse_id: needsTo.value ? form.to_warehouse_id : null,
        };
        await api.post('/movements', payload);
        success.value = 'Movimiento registrado correctamente.';
        Object.assign(form, { quantity: 1, note: '' });
        page.value = 1;
        await Promise.all([loadMovements(), loadProducts()]);
    } catch (e) {
        error.value = errorMessage(e);
    } finally {
        saving.value = false;
    }
}

function changePage(p) {
    page.value = p;
    loadMovements();
}

onMounted(async () => {
    warehouses.value = (await api.get('/warehouses')).data;
    await Promise.all([loadMovements(), loadProducts()]);
});
</script>

<template>
    <div class="space-y-6">
        <div>
            <h1 class="text-2xl font-semibold">Movimientos de inventario</h1>
            <p class="text-sm text-slate-500">Entradas, salidas y traslados entre bodegas. Las ventas se registran solas.</p>
        </div>

        <section v-if="auth.isAdmin" class="card p-5">
            <h2 class="mb-4 font-semibold">Registrar movimiento</h2>
            <form class="grid gap-4 md:grid-cols-3" @submit.prevent="submit">
                <div>
                    <label class="label">Tipo</label>
                    <select v-model="form.type" class="input">
                        <option value="entrada">Entrada (compra / devolución)</option>
                        <option value="salida">Salida (daño / ajuste)</option>
                        <option value="traslado">Traslado entre bodegas</option>
                    </select>
                </div>
                <div class="md:col-span-2">
                    <label class="label">Producto</label>
                    <select v-model="form.product_id" class="input" required>
                        <option value="" disabled>Selecciona un producto</option>
                        <option v-for="p in products" :key="p.id" :value="p.id">{{ p.sku }} · {{ p.name }} (stock {{ p.total_stock }})</option>
                    </select>
                </div>
                <div v-if="needsFrom">
                    <label class="label">Bodega de origen</label>
                    <select v-model="form.from_warehouse_id" class="input" required>
                        <option value="" disabled>Selecciona</option>
                        <option v-for="w in warehouses" :key="w.id" :value="w.id">{{ w.name }}</option>
                    </select>
                    <p v-if="availableInOrigin !== null" class="mt-1 text-xs text-slate-500">Disponible: {{ availableInOrigin }}</p>
                </div>
                <div v-if="needsTo">
                    <label class="label">Bodega de destino</label>
                    <select v-model="form.to_warehouse_id" class="input" required>
                        <option value="" disabled>Selecciona</option>
                        <option v-for="w in warehouses" :key="w.id" :value="w.id">{{ w.name }}</option>
                    </select>
                </div>
                <div>
                    <label class="label">Cantidad</label>
                    <input v-model.number="form.quantity" type="number" min="1" class="input" required />
                </div>
                <div class="md:col-span-2">
                    <label class="label">Nota (opcional)</label>
                    <input v-model="form.note" class="input" maxlength="255" placeholder="Ej: Factura de proveedor 1234" />
                </div>
                <div class="flex items-end">
                    <button class="btn-primary w-full" :disabled="saving">{{ saving ? 'Guardando…' : 'Registrar' }}</button>
                </div>
                <p v-if="error" class="rounded-lg bg-rose-50 px-3 py-2 text-sm text-rose-700 md:col-span-3">{{ error }}</p>
                <p v-if="success" class="rounded-lg bg-emerald-50 px-3 py-2 text-sm text-emerald-700 md:col-span-3">{{ success }}</p>
            </form>
        </section>
        <p v-else class="rounded-lg bg-amber-50 px-4 py-2 text-sm text-amber-800">Solo el administrador puede registrar movimientos manuales.</p>

        <section class="card overflow-hidden">
            <div class="flex flex-wrap items-center justify-between gap-3 px-5 py-4">
                <h2 class="font-semibold">Historial</h2>
                <select v-model="typeFilter" class="input w-auto" @change="changePage(1)">
                    <option value="">Todos los tipos</option>
                    <option v-for="(label, key) in movementLabels" :key="key" :value="key">{{ label.text }}</option>
                </select>
            </div>
            <div class="overflow-x-auto">
                <table class="table-base">
                    <thead>
                        <tr><th>Fecha</th><th>Tipo</th><th>Producto</th><th class="text-right">Cantidad</th><th>Origen → Destino</th><th>Nota</th><th>Usuario</th></tr>
                    </thead>
                    <tbody>
                        <tr v-for="m in movements" :key="m.id">
                            <td class="whitespace-nowrap">{{ dateTime(m.created_at) }}</td>
                            <td><span class="badge" :class="movementLabels[m.type].classes">{{ movementLabels[m.type].text }}</span></td>
                            <td>{{ m.product?.name }}</td>
                            <td class="text-right font-medium">{{ m.quantity }}</td>
                            <td class="whitespace-nowrap text-slate-500">{{ m.from_warehouse || '—' }} → {{ m.to_warehouse || '—' }}</td>
                            <td class="whitespace-nowrap text-slate-500">{{ m.note }}</td>
                            <td class="whitespace-nowrap text-slate-500">{{ m.user }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div v-if="meta && meta.last_page > 1" class="flex items-center justify-between px-4 py-3 text-sm text-slate-600">
                <span>Página {{ meta.current_page }} de {{ meta.last_page }}</span>
                <div class="flex gap-2">
                    <button class="btn-secondary" :disabled="meta.current_page === 1" @click="changePage(meta.current_page - 1)">Anterior</button>
                    <button class="btn-secondary" :disabled="meta.current_page === meta.last_page" @click="changePage(meta.current_page + 1)">Siguiente</button>
                </div>
            </div>
        </section>
    </div>
</template>
