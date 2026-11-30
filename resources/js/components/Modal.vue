<script setup>
defineProps({
    title: { type: String, required: true },
    wide: { type: Boolean, default: false },
});
defineEmits(['close']);
</script>

<template>
    <div class="fixed inset-0 z-40 flex items-center justify-center bg-black/40 p-4" @click.self="$emit('close')">
        <div :class="wide ? 'max-w-3xl' : 'max-w-lg'" class="card max-h-[90vh] w-full overflow-y-auto">
            <div class="flex items-center justify-between border-b border-slate-200 px-5 py-3">
                <h2 class="font-semibold">{{ title }}</h2>
                <button class="text-slate-400 hover:text-slate-700" @click="$emit('close')">✕</button>
            </div>
            <div class="p-5">
                <slot />
            </div>
        </div>
    </div>
</template>
