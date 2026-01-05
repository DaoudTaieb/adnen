<template>
    <div class="login-container">
        <div class="login-box">
            <h1>Gestion de Caisse</h1>
            <form @submit.prevent="handleLogin">
                <div class="form-group">
                    <label>Email</label>
                    <input
                        type="email"
                        v-model="email"
                        required
                        placeholder="vendeur@example.com"
                    />
                </div>
                <div class="form-group">
                    <label>Mot de passe</label>
                    <input
                        type="password"
                        v-model="password"
                        required
                        placeholder="••••••••"
                    />
                </div>
                <div v-if="error" class="error-message">{{ error }}</div>
                <button type="submit" :disabled="loading" class="btn-primary">
                    {{ loading ? 'Connexion...' : 'Se connecter' }}
                </button>
            </form>
        </div>
    </div>
</template>

<script>
import { ref } from 'vue';
import { useRouter } from 'vue-router';
import { useAuthStore } from '../stores/auth';

export default {
    name: 'Login',
    setup() {
        const router = useRouter();
        const authStore = useAuthStore();
        const email = ref('');
        const password = ref('');
        const error = ref('');
        const loading = ref(false);

        const handleLogin = async () => {
            error.value = '';
            loading.value = true;

            const result = await authStore.login({
                email: email.value,
                password: password.value
            });

            loading.value = false;

            if (result.success) {
                router.push({ name: 'Dashboard' });
            } else {
                error.value = result.message || 'Erreur de connexion';
            }
        };

        return {
            email,
            password,
            error,
            loading,
            handleLogin
        };
    }
}
</script>

<style scoped>
.login-container {
    display: flex;
    justify-content: center;
    align-items: center;
    min-height: 100vh;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
}

.login-box {
    background: white;
    padding: 2rem;
    border-radius: 10px;
    box-shadow: 0 10px 25px rgba(0, 0, 0, 0.2);
    width: 100%;
    max-width: 400px;
}

h1 {
    text-align: center;
    margin-bottom: 2rem;
    color: #333;
}

.form-group {
    margin-bottom: 1.5rem;
}

label {
    display: block;
    margin-bottom: 0.5rem;
    color: #555;
    font-weight: 500;
}

input {
    width: 100%;
    padding: 0.75rem;
    border: 1px solid #ddd;
    border-radius: 5px;
    font-size: 1rem;
}

input:focus {
    outline: none;
    border-color: #667eea;
}

.btn-primary {
    width: 100%;
    padding: 0.75rem;
    background: #667eea;
    color: white;
    border: none;
    border-radius: 5px;
    font-size: 1rem;
    font-weight: 600;
    cursor: pointer;
    transition: background 0.3s;
}

.btn-primary:hover:not(:disabled) {
    background: #5568d3;
}

.btn-primary:disabled {
    opacity: 0.6;
    cursor: not-allowed;
}

.error-message {
    color: #e74c3c;
    margin-bottom: 1rem;
    text-align: center;
}
</style>

