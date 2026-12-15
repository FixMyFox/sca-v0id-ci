import { createRouter, createWebHistory } from 'vue-router';
import Login from './views/Login.vue';
import Chat from './views/Chat.vue';
import { useAuthStore } from './stores/auth';

const routes = [
    { 
        path: '/login', 
        name: 'login', 
        component: Login,
        meta: { guest: true }
    },
    { 
        path: '/', 
        name: 'chat', 
        component: Chat,
        meta: { requiresAuth: true }
    },
    { 
        path: '/:pathMatch(.*)*', 
        redirect: '/' 
    }
];

const router = createRouter({
    history: createWebHistory(),
    routes,
});

router.beforeEach(async (to, from, next) => {
    const authStore = useAuthStore();

    if (authStore.authUser === null) {
        try {
            await authStore.fetchUser();
        } catch (e) {
        }
    }

    // Если страница требует авторизации, а юзер не вошел отправляем на логин
    if (to.meta.requiresAuth && !authStore.isAuthenticated) {
        return next({ name: 'login' });
    }

    // авторизованный пользователь ломится на страницу гостя - кидаем в чат
    if (to.meta.guest && authStore.isAuthenticated) {
        return next({ name: 'chat' });
    }

    // В остальных случаях свободный проход
    next();
});

export default router;