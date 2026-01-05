<template>
    <div class="app-layout">
        <button class="menu-toggle" @click="toggleSidebar" :class="{ active: sidebarOpen }">
            <span></span>
            <span></span>
            <span></span>
        </button>
        <div class="sidebar-overlay" v-if="sidebarOpen" @click="toggleSidebar"></div>
        <nav class="sidebar" :class="{ open: sidebarOpen }">
            <div class="logo">
                <h2>LEXPERT</h2>
            </div>
            <ul class="menu">
                <li>
                    <router-link to="/" class="menu-item">
                        <span>📊</span> Tableau de bord
                    </router-link>
                </li>
                <li>
                    <router-link to="/caisse" class="menu-item">
                        <span>💰</span> Caisse
                    </router-link>
                </li>
                <li>
                    <router-link to="/articles" class="menu-item">
                        <span>📦</span> Articles
                    </router-link>
                </li>
                <li>
                    <router-link to="/stock" class="menu-item">
                        <span>📊</span> Stock
                    </router-link>
                </li>
                <li>
                    <router-link to="/clients" class="menu-item">
                        <span>👥</span> Clients
                    </router-link>
                </li>
                <li>
                    <router-link to="/tickets" class="menu-item">
                        <span>🎫</span> Tickets
                    </router-link>
                </li>
                <li>
                    <router-link to="/fournisseurs" class="menu-item">
                        <span>🏢</span> Fournisseurs
                    </router-link>
                </li>
                <li>
                    <router-link to="/bon-receptions" class="menu-item">
                        <span>📋</span> Bons de réception
                    </router-link>
                </li>
                <li>
                    <router-link to="/cloture-caisse" class="menu-item">
                        <span>🔒</span> Clôture
                    </router-link>
                </li>
                <li>
                    <router-link to="/depenses-vendeur" class="menu-item">
                        <span>💸</span> Dépenses
                    </router-link>
                </li>
                <li>
                    <router-link to="/configuration" class="menu-item">
                        <span>⚙️</span> Configuration
                    </router-link>
                </li>
                <li>
                    <router-link to="/statistiques" class="menu-item">
                        <span>📈</span> Statistiques
                    </router-link>
                </li>
                <li>
                    <router-link to="/vendeurs" class="menu-item">
                        <span>👤</span> Vendeurs
                    </router-link>
                </li>
            </ul>
            <div class="user-section">
                <div class="user-info">
                    <strong>{{ user?.name }}</strong>
                    <small>{{ user?.role }}</small>
                </div>
                <button @click="handleLogout" class="btn-logout">Déconnexion</button>
            </div>
        </nav>
        <main class="main-content">
            <router-view />
        </main>
    </div>
</template>

<script>
import { computed, ref } from 'vue';
import { useRouter } from 'vue-router';
import { useAuthStore } from '../stores/auth';

export default {
    name: 'AppLayout',
    setup() {
        const router = useRouter();
        const authStore = useAuthStore();
        const sidebarOpen = ref(false);

        const user = computed(() => authStore.user);

        const handleLogout = async () => {
            await authStore.logout();
            router.push({ name: 'Login' });
        };

        const toggleSidebar = () => {
            sidebarOpen.value = !sidebarOpen.value;
        };

        return {
            user,
            sidebarOpen,
            handleLogout,
            toggleSidebar
        };
    }
}
</script>

<style scoped>
.app-layout {
    display: flex;
    min-height: 100vh;
}

.sidebar {
    width: 250px;
    background: #2c3e50;
    color: white;
    display: flex;
    flex-direction: column;
}

.logo {
    padding: 1.5rem;
    text-align: center;
    border-bottom: 1px solid rgba(255, 255, 255, 0.1);
}

.logo h2 {
    font-size: 1.5rem;
    font-weight: bold;
}

.menu {
    list-style: none;
    flex: 1;
    padding: 1rem 0;
}

.menu-item {
    display: flex;
    align-items: center;
    padding: 1rem 1.5rem;
    color: white;
    text-decoration: none;
    transition: background 0.3s;
}

.menu-item:hover {
    background: rgba(255, 255, 255, 0.1);
}

.menu-item.router-link-active {
    background: #3498db;
}

.menu-item span {
    margin-right: 0.75rem;
    font-size: 1.2rem;
}

.user-section {
    padding: 1rem;
    border-top: 1px solid rgba(255, 255, 255, 0.1);
}

.user-info {
    margin-bottom: 0.5rem;
}

.user-info strong {
    display: block;
    font-size: 0.9rem;
}

.user-info small {
    display: block;
    font-size: 0.75rem;
    opacity: 0.8;
}

.btn-logout {
    width: 100%;
    padding: 0.5rem;
    background: #e74c3c;
    color: white;
    border: none;
    border-radius: 5px;
    cursor: pointer;
    font-size: 0.9rem;
}

.btn-logout:hover {
    background: #c0392b;
}

.main-content {
    flex: 1;
    background: #f5f5f5;
    padding: 2rem;
    overflow-y: auto;
    transition: margin-left 0.3s ease;
}

/* Menu hamburger */
.menu-toggle {
    display: none;
    position: fixed;
    top: 1rem;
    left: 1rem;
    z-index: 1001;
    background: #2c3e50;
    border: none;
    width: 50px;
    height: 50px;
    border-radius: 5px;
    flex-direction: column;
    justify-content: center;
    align-items: center;
    gap: 5px;
    cursor: pointer;
    box-shadow: 0 2px 10px rgba(0,0,0,0.2);
}

.menu-toggle span {
    width: 25px;
    height: 3px;
    background: white;
    border-radius: 2px;
    transition: all 0.3s ease;
}

.menu-toggle.active span:nth-child(1) {
    transform: rotate(45deg) translate(8px, 8px);
}

.menu-toggle.active span:nth-child(2) {
    opacity: 0;
}

.menu-toggle.active span:nth-child(3) {
    transform: rotate(-45deg) translate(7px, -8px);
}

.sidebar-overlay {
    display: none;
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: rgba(0, 0, 0, 0.5);
    z-index: 999;
}

/* Responsive Design */
@media (max-width: 768px) {
    .menu-toggle {
        display: flex;
    }

    .sidebar-overlay {
        display: block;
    }

    .sidebar {
        position: fixed;
        left: -250px;
        top: 0;
        bottom: 0;
        z-index: 1000;
        transition: left 0.3s ease;
        box-shadow: 2px 0 10px rgba(0,0,0,0.2);
    }

    .sidebar.open {
        left: 0;
    }

    .main-content {
        margin-left: 0;
        padding: 1rem;
        padding-top: 4rem;
    }

    .logo h2 {
        font-size: 1.2rem;
    }

    .menu-item {
        padding: 0.75rem 1rem;
        font-size: 0.9rem;
    }

    .menu-item span {
        font-size: 1rem;
    }
}

@media (max-width: 480px) {
    .main-content {
        padding: 0.5rem;
        padding-top: 4rem;
    }

    .logo {
        padding: 1rem;
    }

    .logo h2 {
        font-size: 1rem;
    }

    .menu-item {
        padding: 0.6rem 0.75rem;
        font-size: 0.85rem;
    }

    .user-section {
        padding: 0.75rem;
    }

    .btn-logout {
        font-size: 0.8rem;
        padding: 0.4rem;
    }
}
</style>

