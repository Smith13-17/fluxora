<script setup>
import { dateTime, money } from '../format';

defineProps({ sale: { type: Object, required: true } });

const paymentLabels = { efectivo: 'Efectivo', tarjeta: 'Tarjeta', transferencia: 'Transferencia' };
</script>

<template>
    <div class="text-sm">
        <div class="mb-4 flex flex-wrap justify-between gap-2">
            <div>
                <div class="text-lg font-semibold">{{ sale.number }}</div>
                <div class="text-slate-500">{{ dateTime(sale.created_at) }}</div>
            </div>
            <div class="text-right text-slate-600">
                <div>{{ sale.warehouse }}</div>
                <div>Vendedor: {{ sale.seller }}</div>
            </div>
        </div>
        <p class="mb-3 text-slate-600">
            Cliente: <span class="font-medium text-slate-900">{{ sale.customer_name || 'Consumidor final' }}</span>
            · Pago: <span class="font-medium text-slate-900">{{ paymentLabels[sale.payment_method] ?? sale.payment_method }}</span>
        </p>
        <table class="table-base">
            <thead>
                <tr><th>Producto</th><th class="text-right">Cant.</th><th class="text-right">Precio</th><th class="text-right">Subtotal</th></tr>
            </thead>
            <tbody>
                <tr v-for="(item, i) in sale.items" :key="i">
                    <td>
                        <div>{{ item.product }}</div>
                        <div class="font-mono text-xs text-slate-400">{{ item.sku }}</div>
                    </td>
                    <td class="text-right">{{ item.quantity }}</td>
                    <td class="text-right">{{ money(item.unit_price) }}</td>
                    <td class="text-right font-medium">{{ money(item.subtotal) }}</td>
                </tr>
            </tbody>
        </table>
        <div class="mt-4 flex justify-end text-lg font-semibold">Total: {{ money(sale.total) }}</div>
    </div>
</template>
