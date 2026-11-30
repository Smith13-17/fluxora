import { reactive } from 'vue';

const TOKEN_KEY = 'fluxora_token';
const USER_KEY = 'fluxora_user';

function read(key) {
    try {
        return localStorage.getItem(key);
    } catch {
        return null;
    }
}

export const auth = reactive({
    token: read(TOKEN_KEY),
    user: JSON.parse(read(USER_KEY) || 'null'),

    get isAdmin() {
        return this.user?.role === 'admin';
    },

    set(token, user) {
        this.token = token;
        this.user = user;
        try {
            localStorage.setItem(TOKEN_KEY, token);
            localStorage.setItem(USER_KEY, JSON.stringify(user));
        } catch {
            /* almacenamiento no disponible */
        }
    },

    clear() {
        this.token = null;
        this.user = null;
        try {
            localStorage.removeItem(TOKEN_KEY);
            localStorage.removeItem(USER_KEY);
        } catch {
            /* almacenamiento no disponible */
        }
    },
});
