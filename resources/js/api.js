import axios from 'axios';
import { auth } from './auth';

const api = axios.create({
    baseURL: '/api',
    headers: { Accept: 'application/json' },
});

api.interceptors.request.use((config) => {
    if (auth.token) {
        config.headers.Authorization = `Bearer ${auth.token}`;
    }
    return config;
});

api.interceptors.response.use(
    (response) => response,
    (error) => {
        if (error.response?.status === 401 && auth.token) {
            auth.clear();
            window.location.href = '/login';
        }
        return Promise.reject(error);
    },
);

/** Devuelve el primer mensaje de error legible de una respuesta de Laravel. */
export function errorMessage(error) {
    const data = error.response?.data;
    if (data?.errors) {
        return Object.values(data.errors).flat()[0];
    }
    return data?.message || 'Ocurrió un error inesperado.';
}

export default api;
