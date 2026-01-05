import { createRouter, createWebHistory } from 'vue-router';
import { useAuthStore } from '../stores/auth';

const routes = [
    {
        path: '/login',
        name: 'Login',
        component: () => import('../pages/Login.vue'),
        meta: { requiresGuest: true }
    },
    {
        path: '/',
        component: () => import('../layouts/AppLayout.vue'),
        meta: { requiresAuth: true },
        children: [
            {
                path: '',
                name: 'Dashboard',
                component: () => import('../pages/Dashboard.vue')
            },
            {
                path: '/caisse',
                name: 'Caisse',
                component: () => import('../pages/Caisse.vue')
            },
            {
                path: '/articles',
                name: 'Articles',
                component: () => import('../pages/Articles.vue')
            },
            {
                path: '/articles/create',
                name: 'ArticleCreate',
                component: () => import('../pages/ArticleForm.vue')
            },
            {
                path: '/articles/:id/edit',
                name: 'ArticleEdit',
                component: () => import('../pages/ArticleForm.vue')
            },
            {
                path: '/stock',
                name: 'Stock',
                component: () => import('../pages/Stock.vue')
            },
            {
                path: '/clients',
                name: 'Clients',
                component: () => import('../pages/Clients.vue')
            },
            {
                path: '/tickets',
                name: 'Tickets',
                component: () => import('../pages/Tickets.vue')
            },
            {
                path: '/fournisseurs',
                name: 'Fournisseurs',
                component: () => import('../pages/Fournisseurs.vue')
            },
            {
                path: '/bon-receptions',
                name: 'BonReceptions',
                component: () => import('../pages/BonReceptions.vue')
            },
            {
                path: '/cloture-caisse',
                name: 'ClotureCaisse',
                component: () => import('../pages/ClotureCaisse.vue')
            },
            {
                path: '/depenses-vendeur',
                name: 'DepensesVendeur',
                component: () => import('../pages/DepensesVendeur.vue')
            },
            {
                path: '/configuration',
                name: 'Configuration',
                component: () => import('../pages/Configuration.vue')
            },
            {
                path: '/statistiques',
                name: 'Statistiques',
                component: () => import('../pages/Statistiques.vue')
            },
            {
                path: '/vendeurs',
                name: 'Vendeurs',
                component: () => import('../pages/Vendeurs.vue')
            }
        ]
    }
];

const router = createRouter({
    history: createWebHistory(),
    routes
});

router.beforeEach((to, from, next) => {
    const authStore = useAuthStore();

    if (to.meta.requiresAuth && !authStore.isAuthenticated) {
        next({ name: 'Login' });
    } else if (to.meta.requiresGuest && authStore.isAuthenticated) {
        next({ name: 'Dashboard' });
    } else {
        next();
    }
});

export default router;

