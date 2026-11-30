import { createRouter, createWebHistory } from 'vue-router';
import { auth } from './auth';

const routes = [
    { path: '/login', name: 'login', component: () => import('./pages/Login.vue'), meta: { guest: true } },
    { path: '/', name: 'dashboard', component: () => import('./pages/Dashboard.vue') },
    { path: '/productos', name: 'products', component: () => import('./pages/Products.vue') },
    { path: '/movimientos', name: 'movements', component: () => import('./pages/Movements.vue') },
    { path: '/punto-de-venta', name: 'pos', component: () => import('./pages/Pos.vue') },
    { path: '/ventas', name: 'sales', component: () => import('./pages/Sales.vue') },
    { path: '/:pathMatch(.*)*', redirect: '/' },
];

const router = createRouter({
    history: createWebHistory(),
    routes,
});

router.beforeEach((to) => {
    if (!to.meta.guest && !auth.token) {
        return { name: 'login' };
    }
    if (to.meta.guest && auth.token) {
        return { name: 'dashboard' };
    }
});

export default router;
