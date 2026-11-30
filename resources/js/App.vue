<script setup>
import { computed, ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import api from './api';
import { auth } from './auth';
import Logo from './components/Logo.vue';

const route = useRoute();
const router = useRouter();
const menuOpen = ref(false);

const links = [
    { to: '/', label: 'Panel', icon: '📊' },
    { to: '/punto-de-venta', label: 'Punto de venta', icon: '🛒' },
    { to: '/productos', label: 'Productos', icon: '📦' },
    { to: '/movimientos', label: 'Movimientos', icon: '🔁' },
    { to: '/ventas', label: 'Ventas', icon: '🧾' },
];

const showLayout = computed(() => !route.meta.guest);

async function logout() {
    try {
        await api.post('/logout');
    } catch {
        /* si el token ya expiró, igual cerramos sesión localmente */
    }
    auth.clear();
    router.push('/login');
}
</script>

<template>
    <div v-if="showLayout" class="min-h-screen lg:flex">
        <aside
            :class="menuOpen ? 'translate-x-0' : '-translate-x-full'"
            class="fixed inset-y-0 left-0 z-30 w-64 transform bg-slate-900 text-slate-200 transition lg:static lg:translate-x-0"
        >
            <div class="flex h-16 items-center gap-3 px-6">
                <Logo :size="32" />
                <div class="leading-tight">
                    <div class="text-lg font-semibold tracking-tight text-white">Fluxora</div>
                    <div class="text-[11px] text-slate-400">El flujo de tu inventario</div>
                </div>
            </div>
            <nav class="mt-4 space-y-1 px-3">
                <RouterLink
                    v-for="link in links"
                    :key="link.to"
                    :to="link.to"
                    class="flex items-center gap-3 rounded-lg px-3 py-2 text-sm hover:bg-slate-800"
                    active-class="bg-slate-800 text-white"
                    :exact-active-class="link.to === '/' ? 'bg-slate-800 text-white' : ''"
                    @click="menuOpen = false"
                >
                    <span>{{ link.icon }}</span> {{ link.label }}
                </RouterLink>
            </nav>
        </aside>

        <div class="flex min-h-screen flex-1 flex-col">
            <header class="flex h-16 items-center justify-between border-b border-slate-200 bg-white px-4 lg:px-8">
                <button class="btn-secondary lg:hidden" @click="menuOpen = !menuOpen">☰</button>
                <div class="hidden text-sm text-slate-500 lg:block">Inventario y punto de venta</div>
                <div class="flex items-center gap-3">
                    <div class="text-right">
                        <div class="text-sm font-medium">{{ auth.user?.name }}</div>
                        <div class="text-xs capitalize text-slate-500">{{ auth.user?.role }}</div>
                    </div>
                    <button class="btn-secondary" @click="logout">Salir</button>
                </div>
            </header>
            <main class="flex-1 p-4 lg:p-8">
                <RouterView />
            </main>
        </div>
        <div v-if="menuOpen" class="fixed inset-0 z-20 bg-black/40 lg:hidden" @click="menuOpen = false"></div>
    </div>

    <RouterView v-else />
</template>
