<script setup>
import { reactive, ref } from 'vue';
import { useRouter } from 'vue-router';
import api, { errorMessage } from '../api';
import { auth } from '../auth';
import Logo from '../components/Logo.vue';

const router = useRouter();
const form = reactive({ email: 'admin@fluxora.test', password: 'password' });
const error = ref('');
const loading = ref(false);

async function submit() {
    error.value = '';
    loading.value = true;
    try {
        const { data } = await api.post('/login', form);
        auth.set(data.token, data.user);
        router.push('/');
    } catch (e) {
        error.value = errorMessage(e);
    } finally {
        loading.value = false;
    }
}
</script>

<template>
    <div class="flex min-h-screen items-center justify-center bg-gradient-to-br from-slate-900 to-indigo-900 p-4">
        <form class="card w-full max-w-sm p-8" @submit.prevent="submit">
            <div class="mb-6 text-center">
                <Logo :size="52" class="mx-auto mb-3" />
                <h1 class="text-2xl font-semibold tracking-tight">Fluxora</h1>
                <p class="text-sm text-slate-500">El flujo de tu inventario, en tiempo real</p>
            </div>

            <div class="space-y-4">
                <div>
                    <label class="label" for="email">Correo</label>
                    <input id="email" v-model="form.email" type="email" class="input" required autocomplete="username" />
                </div>
                <div>
                    <label class="label" for="password">Contraseña</label>
                    <input id="password" v-model="form.password" type="password" class="input" required autocomplete="current-password" />
                </div>
                <p v-if="error" class="rounded-lg bg-rose-50 px-3 py-2 text-sm text-rose-700">{{ error }}</p>
                <button class="btn-primary w-full" :disabled="loading">{{ loading ? 'Ingresando…' : 'Ingresar' }}</button>
            </div>

            <div class="mt-6 rounded-lg bg-slate-50 p-3 text-xs text-slate-600">
                <p class="font-medium">Usuarios de demostración</p>
                <p>Admin: admin@fluxora.test / password</p>
                <p>Vendedor: vendedor@fluxora.test / password</p>
            </div>
        </form>
    </div>
</template>
