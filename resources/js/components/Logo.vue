<script setup>
import { useId } from 'vue';

defineProps({ size: { type: Number, default: 36 } });

const gradientId = `fluxora-${useId()}`;
</script>

<template>
    <!-- Marca de Fluxora: una "F" cuyo trazo fluye hacia la derecha (mercancía en movimiento). -->
    <svg :width="size" :height="size" viewBox="0 0 40 40" fill="none" aria-hidden="true">
        <defs>
            <linearGradient :id="gradientId" x1="0" y1="0" x2="40" y2="40" gradientUnits="userSpaceOnUse">
                <stop stop-color="#4F46E5" />
                <stop offset="1" stop-color="#C026D3" />
            </linearGradient>
        </defs>
        <rect width="40" height="40" rx="11" :fill="`url(#${gradientId})`" />
        <path d="M13 29V15a4 4 0 0 1 4-4h11" stroke="#fff" stroke-width="4" stroke-linecap="round" />
        <path d="M13 20.5h8" stroke="#fff" stroke-width="4" stroke-linecap="round" />
        <circle cx="27.5" cy="20.5" r="2.25" fill="#fff" fill-opacity=".75" />
    </svg>
</template>
