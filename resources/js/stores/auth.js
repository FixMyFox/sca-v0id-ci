import { defineStore } from 'pinia';
import axios from 'axios';

export const useAuthStore = defineStore('auth', {
    state: () => ({
        authUser: null,
        errors: null,
    }),
    getters: {
        user: (state) => state.authUser,
        isAuthenticated: (state) => state.authUser !== null,
    },
    actions: {
        async getToken() {
            await axios.get('/sanctum/csrf-cookie');
        },
        async fetchUser() {
            try {
                const response = await axios.get('/api/user');
                this.authUser = response.data;
            } catch (error) {
                this.authUser = null;
            }
        },
        // Логин
        async login(credentials) {
            this.errors = null;
            await this.getToken();
            try {
                await axios.post('/api/login', credentials);
                await this.fetchUser();
            } catch (error) {
                if (error.response && error.response.status === 422) {
                    this.errors = error.response.data.errors;
                } else if (error.response && error.response.status === 401) {
                    this.errors = { general: 'Неверный email или пароль' };
                }
                throw error;
            }
        },
        // Регистрация
        async register(data) {
            this.errors = null;
            await this.getToken();
            try {
                await axios.post('/api/register', data);
                await this.fetchUser();
            } catch (error) {
                if (error.response && error.response.status === 422) {
                    this.errors = error.response.data.errors;
                }
                throw error;
            }
        },
        // Выход
        async logout() {
            try {
                await axios.post('/api/logout');
            } catch (error) {
                // 401, нам всё равно - просто идем дальше
            } finally {
                // зачищаем профиль на фронтенде в любом случае
                this.authUser = null;
            }
        },
        async updateProfile(formData) {
            const response = await axios.post('/api/user/profile', formData, {
                headers: { 'Content-Type': 'multipart/form-data' }
            });
            this.authUser = response.data;
        },
    }
});
