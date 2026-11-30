<script setup>
import { computed, onMounted, reactive, ref } from 'vue';
import api, { errorMessage } from '../api';
import Modal from '../components/Modal.vue';
import Receipt from '../components/Receipt.vue';
import { money } from '../format';

const warehouses = ref([]);
const products = ref([]);
const warehouseId = ref(null);
const search = ref('');
const cart = ref([]); // [{ product, quantity }]
const checkout = reactive({ customer_name: '', payment_method: 'efectivo' });
const error = ref('');
const paying = ref(false);
const receipt = ref(null);

const stockIn = (product) =>
    product.stocks.find((s) => s.warehouse_id === warehouseId.value)?.quantity ?? 0;

const visibleProducts = computed(() => {
    const term = search.value.trim().toLowerCase();
    return products.value.filter(
        (p) => !term || p.name.toLowerCase().includes(term) || p.sku.toLowerCase().includes(term),
    );
});

const total = computed(() => cart.value.reduce((sum, line) => sum + line.product.price * line.quantity, 0));
const units = computed(() => cart.value.reduce((sum, line) => sum + line.quantity, 0));

function inCart(product) {
    return cart.value.find((line) => line.product.id === product.id);
}

function add(product) {
    error.value = '';
    const line = inCart(product);
    const available = stockIn(product);
    if ((line?.quantity ?? 0) >= available) {
        error.value = `No hay más unidades de ${product.name} en esta bodega.`;
        return;
    }
    if (line) line.quantity++;
    else cart.value.push({ product, quantity: 1 });
}

function setQuantity(line, value) {
    const qty = Math.floor(Number(value) || 0);
    if (qty <= 0) {
        cart.value = cart.value.filter((l) => l !== line);
        return;
    }
    line.quantity = Math.min(qty, stockIn(line.product));
}

function changeWarehouse(event) {
    const next = Number(event.target.value);
    if (cart.value.length && !window.confirm('Cambiar de bodega vacía el carrito. ¿Continuar?')) {
        event.target.value = warehouseId.value;
        return;
    }
    warehouseId.value = next;
    cart.value = [];
    error.value = '';
}

async function loadProducts() {
    const { data } = await api.get('/products', { params: { per_page: 200, only_active: 1 } });
    products.value = data.data;
}

async function pay() {
    if (!cart.value.length) return;
    error.value = '';
    paying.value = true;
    try {
        const { data } = await api.post('/sales', {
            warehouse_id: warehouseId.value,
            customer_name: checkout.customer_name || null,
            payment_method: checkout.payment_method,
            items: cart.value.map((line) => ({ product_id: line.product.id, quantity: line.quantity })),
        });
        receipt.value = data.data;
        cart.value = [];
        checkout.customer_name = '';
        checkout.payment_method = 'efectivo';
        await loadProducts();
    } catch (e) {
        error.value = errorMessage(e);
    } finally {
        paying.value = false;
    }
}

onMounted(async () => {
    warehouses.value = (await api.get('/warehouses')).data;
    // Por defecto se vende desde la primera tienda (no desde la bodega principal).
    warehouseId.value = (warehouses.value.find((w) => w.name.startsWith('Tienda')) ?? warehouses.value[0])?.id;
    await loadProducts();
});
</script>

<template>
    <div class="space-y-6">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <h1 class="text-2xl font-semibold">Punto de venta</h1>
                <p class="text-sm text-slate-500">Toca un producto para agregarlo al carrito.</p>
            </div>
            <div>
                <label class="label" for="pos-warehouse">Vendiendo desde</label>
                <select id="pos-warehouse" class="input" :value="warehouseId" @change="changeWarehouse">
                    <option v-for="w in warehouses" :key="w.id" :value="w.id">{{ w.name }}</option>
                </select>
            </div>
        </div>

        <div class="grid gap-6 lg:grid-cols-5">
            <section class="lg:col-span-3">
                <input v-model="search" class="input mb-4" placeholder="Buscar por nombre o SKU…" />
                <div class="grid grid-cols-2 gap-3 sm:grid-cols-3">
                    <button
                        v-for="p in visibleProducts"
                        :key="p.id"
                        class="card p-3 text-left transition hover:border-indigo-400 hover:shadow disabled:cursor-not-allowed disabled:opacity-50"
                        :disabled="stockIn(p) === 0"
                        :aria-label="`Agregar ${p.name}, ${money(p.price)}, ${stockIn(p)} disponibles`"
                        @click="add(p)"
                    >
                        <div class="text-xs text-slate-400">{{ p.category?.name }}</div>
                        <div class="line-clamp-2 min-h-10 font-medium leading-5">{{ p.name }}</div>
                        <div class="mt-2 flex items-center justify-between">
                            <span class="font-semibold text-indigo-700">{{ money(p.price) }}</span>
                            <span class="text-xs" :class="stockIn(p) <= p.min_stock ? 'text-rose-600' : 'text-slate-500'">
                                {{ stockIn(p) }} disp.
                            </span>
                        </div>
                        <div v-if="inCart(p)" class="mt-1 text-xs font-medium text-emerald-600">En carrito: {{ inCart(p).quantity }}</div>
                    </button>
                </div>
                <p v-if="!visibleProducts.length" class="text-sm text-slate-500">No hay productos que coincidan.</p>
            </section>

            <section id="carrito" class="card h-fit scroll-mt-4 p-5 lg:sticky lg:top-6 lg:col-span-2">
                <h2 class="mb-3 font-semibold">Carrito <span class="text-sm font-normal text-slate-500">({{ units }} und.)</span></h2>
                <p v-if="!cart.length" class="py-6 text-center text-sm text-slate-500">El carrito está vacío.</p>
                <ul v-else class="mb-4 divide-y divide-slate-100">
                    <li v-for="line in cart" :key="line.product.id" class="flex items-center gap-3 py-2 text-sm">
                        <div class="flex-1">
                            <div class="font-medium">{{ line.product.name }}</div>
                            <div class="text-xs text-slate-500">{{ money(line.product.price) }} c/u</div>
                        </div>
                        <div class="flex items-center gap-1">
                            <button class="h-7 w-7 rounded border border-slate-300 hover:bg-slate-100" aria-label="Quitar una unidad" @click="setQuantity(line, line.quantity - 1)">−</button>
                            <input
                                :value="line.quantity"
                                type="number"
                                min="1"
                                class="w-12 rounded border border-slate-300 px-1 py-1 text-center"
                                aria-label="Cantidad"
                                @change="setQuantity(line, $event.target.value)"
                            />
                            <button class="h-7 w-7 rounded border border-slate-300 hover:bg-slate-100" aria-label="Agregar una unidad" @click="add(line.product)">+</button>
                        </div>
                        <div class="w-24 text-right font-medium">{{ money(line.product.price * line.quantity) }}</div>
                    </li>
                </ul>

                <div class="space-y-3 border-t border-slate-200 pt-4">
                    <div>
                        <label class="label" for="pos-customer">Cliente (opcional)</label>
                        <input id="pos-customer" v-model="checkout.customer_name" class="input" placeholder="Consumidor final" />
                    </div>
                    <div>
                        <label class="label" for="pos-payment">Medio de pago</label>
                        <select id="pos-payment" v-model="checkout.payment_method" class="input">
                            <option value="efectivo">Efectivo</option>
                            <option value="tarjeta">Tarjeta</option>
                            <option value="transferencia">Transferencia</option>
                        </select>
                    </div>
                    <div class="flex items-center justify-between text-lg font-semibold">
                        <span>Total</span><span>{{ money(total) }}</span>
                    </div>
                    <p v-if="error" class="rounded-lg bg-rose-50 px-3 py-2 text-sm text-rose-700">{{ error }}</p>
                    <button class="btn-primary w-full py-3 text-base" :disabled="!cart.length || paying" @click="pay">
                        {{ paying ? 'Procesando…' : `Cobrar ${money(total)}` }}
                    </button>
                </div>
            </section>
        </div>

        <!-- En celular el carrito queda debajo del catálogo: este botón lleva directo a él. -->
        <a
            v-if="cart.length"
            href="#carrito"
            class="btn-primary fixed inset-x-4 bottom-4 z-20 py-3 text-base shadow-lg lg:hidden"
        >
            Ver carrito ({{ units }}) · {{ money(total) }}
        </a>

        <Modal v-if="receipt" title="Venta registrada ✅" @close="receipt = null">
            <Receipt :sale="receipt" />
            <div class="mt-5 flex justify-end">
                <button class="btn-primary" @click="receipt = null">Nueva venta</button>
            </div>
        </Modal>
    </div>
</template>
