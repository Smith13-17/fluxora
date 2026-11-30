<script setup>
import { onMounted, reactive, ref, watch } from 'vue';
import api, { errorMessage } from '../api';
import { auth } from '../auth';
import Modal from '../components/Modal.vue';
import { money } from '../format';

const products = ref([]);
const meta = ref(null);
const categories = ref([]);
const filters = reactive({ search: '', category_id: '', low_stock: false, page: 1 });
const loading = ref(false);
const notice = ref('');

const editing = ref(null); // null = cerrado, {} = nuevo, {...} = edición
const form = reactive({});
const formError = ref('');
const saving = ref(false);
const detail = ref(null);

async function load() {
    loading.value = true;
    const { data } = await api.get('/products', {
        params: {
            search: filters.search || undefined,
            category_id: filters.category_id || undefined,
            low_stock: filters.low_stock ? 1 : undefined,
            page: filters.page,
        },
    });
    products.value = data.data;
    meta.value = data.meta;
    loading.value = false;
}

let debounce;
watch(
    () => [filters.search, filters.category_id, filters.low_stock],
    () => {
        clearTimeout(debounce);
        debounce = setTimeout(() => {
            filters.page = 1;
            load();
        }, 300);
    },
);

function goTo(page) {
    filters.page = page;
    load();
}

function openForm(product = null) {
    formError.value = '';
    Object.assign(form, {
        sku: product?.sku ?? '',
        name: product?.name ?? '',
        description: product?.description ?? '',
        category_id: product?.category?.id ?? categories.value[0]?.id ?? '',
        price: product?.price ?? '',
        cost: product?.cost ?? '',
        min_stock: product?.min_stock ?? 5,
        active: product?.active ?? true,
    });
    editing.value = product ?? {};
}

async function save() {
    saving.value = true;
    formError.value = '';
    try {
        if (editing.value?.id) {
            await api.put(`/products/${editing.value.id}`, form);
            notice.value = 'Producto actualizado.';
        } else {
            await api.post('/products', form);
            notice.value = 'Producto creado.';
        }
        editing.value = null;
        load();
    } catch (e) {
        formError.value = errorMessage(e);
    } finally {
        saving.value = false;
    }
}

async function remove(product) {
    if (!window.confirm(`¿Eliminar ${product.name}?`)) return;
    try {
        const { data } = await api.delete(`/products/${product.id}`);
        notice.value = data.message;
        load();
    } catch (e) {
        notice.value = errorMessage(e);
    }
}

onMounted(async () => {
    categories.value = (await api.get('/categories')).data;
    load();
});
</script>

<template>
    <div class="space-y-6">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <h1 class="text-2xl font-semibold">Productos</h1>
                <p class="text-sm text-slate-500">Catálogo y stock por bodega.</p>
            </div>
            <button v-if="auth.isAdmin" class="btn-primary" @click="openForm()">+ Nuevo producto</button>
        </div>

        <p v-if="notice" class="rounded-lg bg-emerald-50 px-4 py-2 text-sm text-emerald-700">{{ notice }}</p>

        <div class="card flex flex-wrap items-end gap-3 p-4">
            <div class="min-w-56 flex-1">
                <label class="label">Buscar</label>
                <input v-model="filters.search" class="input" placeholder="Nombre o SKU" />
            </div>
            <div>
                <label class="label">Categoría</label>
                <select v-model="filters.category_id" class="input">
                    <option value="">Todas</option>
                    <option v-for="c in categories" :key="c.id" :value="c.id">{{ c.name }}</option>
                </select>
            </div>
            <label class="flex items-center gap-2 pb-2 text-sm">
                <input v-model="filters.low_stock" type="checkbox" class="rounded" /> Solo stock bajo
            </label>
        </div>

        <div class="card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="table-base">
                    <thead>
                        <tr>
                            <th>SKU</th><th>Producto</th><th>Categoría</th><th class="text-right">Precio</th>
                            <th class="text-right">Stock</th><th>Estado</th><th></th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-if="loading"><td colspan="7" class="text-center text-slate-500">Cargando…</td></tr>
                        <tr v-else-if="!products.length"><td colspan="7" class="text-center text-slate-500">No hay productos con esos filtros.</td></tr>
                        <tr v-for="p in products" v-else :key="p.id" class="hover:bg-slate-50">
                            <td class="font-mono text-xs">{{ p.sku }}</td>
                            <td>
                                <button class="font-medium text-indigo-700 hover:underline" @click="detail = p">{{ p.name }}</button>
                            </td>
                            <td>{{ p.category?.name }}</td>
                            <td class="text-right">{{ money(p.price) }}</td>
                            <td class="text-right">
                                <span :class="p.low_stock ? 'badge bg-rose-100 text-rose-700' : 'font-medium'">
                                    {{ p.low_stock ? '⚠ ' : '' }}{{ p.total_stock }}
                                </span>
                            </td>
                            <td>
                                <span class="badge" :class="p.active ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-200 text-slate-600'">
                                    {{ p.active ? 'Activo' : 'Inactivo' }}
                                </span>
                            </td>
                            <td class="whitespace-nowrap text-right">
                                <template v-if="auth.isAdmin">
                                    <button class="text-sm text-indigo-600 hover:underline" @click="openForm(p)">Editar</button>
                                    <button class="ml-3 text-sm text-rose-600 hover:underline" @click="remove(p)">Eliminar</button>
                                </template>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div v-if="meta && meta.last_page > 1" class="flex items-center justify-between px-4 py-3 text-sm text-slate-600">
                <span>Página {{ meta.current_page }} de {{ meta.last_page }} · {{ meta.total }} productos</span>
                <div class="flex gap-2">
                    <button class="btn-secondary" :disabled="meta.current_page === 1" @click="goTo(meta.current_page - 1)">Anterior</button>
                    <button class="btn-secondary" :disabled="meta.current_page === meta.last_page" @click="goTo(meta.current_page + 1)">Siguiente</button>
                </div>
            </div>
        </div>

        <Modal v-if="detail" :title="detail.name" @close="detail = null">
            <p class="mb-4 text-sm text-slate-600">{{ detail.description }}</p>
            <dl class="mb-4 grid grid-cols-2 gap-2 text-sm">
                <dt class="text-slate-500">SKU</dt><dd class="font-mono">{{ detail.sku }}</dd>
                <dt class="text-slate-500">Precio</dt><dd>{{ money(detail.price) }}</dd>
                <dt class="text-slate-500">Costo</dt><dd>{{ money(detail.cost) }}</dd>
                <dt class="text-slate-500">Stock mínimo</dt><dd>{{ detail.min_stock }}</dd>
            </dl>
            <h3 class="mb-2 text-sm font-semibold">Stock por bodega</h3>
            <table class="table-base">
                <tbody>
                    <tr v-for="s in detail.stocks" :key="s.warehouse_id">
                        <td>{{ s.warehouse }}</td><td class="text-right font-medium">{{ s.quantity }}</td>
                    </tr>
                    <tr><td class="font-semibold">Total</td><td class="text-right font-semibold">{{ detail.total_stock }}</td></tr>
                </tbody>
            </table>
        </Modal>

        <Modal v-if="editing" :title="editing.id ? 'Editar producto' : 'Nuevo producto'" @close="editing = null">
            <form class="grid gap-4 sm:grid-cols-2" @submit.prevent="save">
                <div>
                    <label class="label">SKU</label>
                    <input v-model="form.sku" class="input" required />
                </div>
                <div>
                    <label class="label">Categoría</label>
                    <select v-model="form.category_id" class="input" required>
                        <option v-for="c in categories" :key="c.id" :value="c.id">{{ c.name }}</option>
                    </select>
                </div>
                <div class="sm:col-span-2">
                    <label class="label">Nombre</label>
                    <input v-model="form.name" class="input" required />
                </div>
                <div class="sm:col-span-2">
                    <label class="label">Descripción</label>
                    <textarea v-model="form.description" class="input" rows="2"></textarea>
                </div>
                <div>
                    <label class="label">Precio de venta</label>
                    <input v-model="form.price" type="number" min="0" step="100" class="input" required />
                </div>
                <div>
                    <label class="label">Costo</label>
                    <input v-model="form.cost" type="number" min="0" step="100" class="input" />
                </div>
                <div>
                    <label class="label">Stock mínimo</label>
                    <input v-model="form.min_stock" type="number" min="0" class="input" />
                </div>
                <label class="flex items-center gap-2 pt-6 text-sm">
                    <input v-model="form.active" type="checkbox" class="rounded" /> Activo
                </label>
                <p v-if="formError" class="rounded-lg bg-rose-50 px-3 py-2 text-sm text-rose-700 sm:col-span-2">{{ formError }}</p>
                <div class="flex justify-end gap-2 sm:col-span-2">
                    <button type="button" class="btn-secondary" @click="editing = null">Cancelar</button>
                    <button class="btn-primary" :disabled="saving">{{ saving ? 'Guardando…' : 'Guardar' }}</button>
                </div>
            </form>
        </Modal>
    </div>
</template>
