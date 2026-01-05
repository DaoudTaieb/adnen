<template>
    <div class="dashboard">
        <h1>Tableau de bord</h1>
        <div class="stats-grid">
            <div class="stat-card">
                <h3>Chiffre d'affaires aujourd'hui</h3>
                <p class="stat-value">{{ formatMoney(caAujourdhui) }}</p>
            </div>
            <div class="stat-card">
                <h3>Ventes aujourd'hui</h3>
                <p class="stat-value">{{ ventesAujourdhui }}</p>
            </div>
            <div class="stat-card">
                <h3>Stock faible</h3>
                <p class="stat-value">{{ stockFaible }}</p>
            </div>
            <div class="stat-card">
                <h3>Clients</h3>
                <p class="stat-value">{{ nombreClients }}</p>
            </div>
        </div>
    </div>
</template>

<script>
import { ref, onMounted } from 'vue';
import axios from 'axios';

export default {
    name: 'Dashboard',
    setup() {
        const caAujourdhui = ref(0);
        const ventesAujourdhui = ref(0);
        const stockFaible = ref(0);
        const nombreClients = ref(0);

        const formatMoney = (amount) => {
            return new Intl.NumberFormat('fr-FR', {
                style: 'currency',
                currency: 'TND'
            }).format(amount);
        };

        onMounted(async () => {
            // TODO: Charger les statistiques depuis l'API
            // Pour l'instant, valeurs par défaut
        });

        return {
            caAujourdhui,
            ventesAujourdhui,
            stockFaible,
            nombreClients,
            formatMoney
        };
    }
}
</script>

<style scoped>
.dashboard h1 {
    margin-bottom: 2rem;
    color: #2c3e50;
}

.stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 1.5rem;
}

.stat-card {
    background: white;
    padding: 1.5rem;
    border-radius: 10px;
    box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
}

.stat-card h3 {
    font-size: 0.9rem;
    color: #7f8c8d;
    margin-bottom: 0.5rem;
    text-transform: uppercase;
}

.stat-value {
    font-size: 2rem;
    font-weight: bold;
    color: #2c3e50;
}
</style>

