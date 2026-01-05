<template>
    <div class="statistiques-page">
        <h1>États & Journaux</h1>

        <div class="stats-tabs">
            <button 
                @click="ongletActif = 'journee'" 
                :class="['tab', ongletActif === 'journee' ? 'active' : '']"
            >
                État Journée
            </button>
            <button 
                @click="ongletActif = 'caisse'" 
                :class="['tab', ongletActif === 'caisse' ? 'active' : '']"
            >
                Journal de Caisse
            </button>
            <button 
                @click="ongletActif = 'produits'" 
                :class="['tab', ongletActif === 'produits' ? 'active' : '']"
            >
                Journal Produits
            </button>
        </div>

        <!-- État Journée -->
        <div v-if="ongletActif === 'journee'" class="stats-content">
            <div class="filters">
                <input type="date" v-model="filtersJournee.date" @change="chargerJournee" class="filter-input" />
            </div>
            <div v-if="loadingJournee" class="loading">
                Chargement...
            </div>
            <div v-else-if="etatJournee" class="stats-grid">
                <div class="stat-card stat-card-revenue">
                    <div class="stat-icon">💰</div>
                    <h3>Chiffre d'affaires</h3>
                    <p class="stat-value">{{ formatMoney(etatJournee.chiffre_affaires) }}</p>
                </div>
                <div class="stat-card stat-card-sales">
                    <div class="stat-icon">📊</div>
                    <h3>Nombre de ventes</h3>
                    <p class="stat-value">{{ etatJournee.nombre_ventes }}</p>
                </div>
                <div class="stat-card stat-card-expenses">
                    <div class="stat-icon">💸</div>
                    <h3>Dépenses</h3>
                    <p class="stat-value">{{ formatMoney(etatJournee.depenses) }}</p>
                </div>
                <div class="stat-card stat-card-profit">
                    <div class="stat-icon">📈</div>
                    <h3>Bénéfice</h3>
                    <p class="stat-value" :class="{'negative': etatJournee.benefice < 0}">
                        {{ formatMoney(etatJournee.benefice) }}
                    </p>
                </div>
            </div>
            <div v-else class="no-data">
                Aucune donnée disponible pour cette date
            </div>
        </div>

        <!-- Journal de Caisse -->
        <div v-if="ongletActif === 'caisse'" class="stats-content">
            <div class="filters">
                <input type="date" v-model="filtersCaisse.date_debut" class="filter-input" />
                <input type="date" v-model="filtersCaisse.date_fin" class="filter-input" />
                <button @click="chargerJournalCaisse" class="btn-search">Rechercher</button>
            </div>
            <div v-if="loadingCaisse" class="loading">
                Chargement...
            </div>
            <div v-else-if="journalCaisse.length === 0" class="no-data">
                Aucune vente trouvée pour cette période
            </div>
            <div v-else class="journal-list">
                <div v-for="vente in journalCaisse" :key="vente.id" class="journal-item">
                    <div class="journal-header">
                        <div class="journal-number">
                            <span class="journal-icon">🎫</span>
                            <strong>#{{ vente.numero }}</strong>
                        </div>
                        <div class="journal-amount">{{ formatMoney(vente.montant_total) }}</div>
                    </div>
                    <div class="journal-details">
                        <div class="detail-item">
                            <span class="detail-icon">📅</span>
                            {{ formatDate(vente.created_at) }}
                        </div>
                        <div class="detail-item">
                            <span class="detail-icon">👤</span>
                            Vendeur: {{ vente.user?.name || 'N/A' }}
                        </div>
                        <div v-if="vente.client" class="detail-item">
                            <span class="detail-icon">🏢</span>
                            Client: {{ vente.client.nom_complet || vente.client.nom }}
                        </div>
                        <div class="detail-item">
                            <span class="detail-icon">💳</span>
                            Paiement: {{ formatModePaiement(vente.mode_paiement) }}
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Journal Produits -->
        <div v-if="ongletActif === 'produits'" class="stats-content">
            <div class="filters">
                <input type="date" v-model="filtersProduits.date_debut" class="filter-input" />
                <input type="date" v-model="filtersProduits.date_fin" class="filter-input" />
                <button @click="chargerJournalProduits" class="btn-search">Rechercher</button>
            </div>
            <div v-if="loadingProduits" class="loading">
                Chargement...
            </div>
            <div v-else-if="journalProduits.length === 0" class="no-data">
                Aucun produit vendu pour cette période
            </div>
            <div v-else class="produits-list">
                <div v-for="produit in journalProduits" :key="produit.article_id" class="produit-item">
                    <div class="produit-header">
                        <div class="produit-info">
                            <span class="produit-icon">📦</span>
                            <strong>{{ produit.article?.designation || 'Article supprimé' }}</strong>
                        </div>
                        <div class="produit-quantity">
                            <span class="quantity-badge">{{ produit.quantite_vendue }}</span>
                            <span class="quantity-label">unités</span>
                        </div>
                    </div>
                    <div class="produit-amount">{{ formatMoney(produit.chiffre_affaires) }}</div>
                </div>
            </div>
        </div>
    </div>
</template>

<script>
import { ref, onMounted } from 'vue';
import axios from 'axios';

export default {
    name: 'Statistiques',
    setup() {
        const ongletActif = ref('journee');
        const etatJournee = ref(null);
        const journalCaisse = ref([]);
        const journalProduits = ref([]);
        const loadingJournee = ref(false);
        const loadingCaisse = ref(false);
        const loadingProduits = ref(false);
        const filtersJournee = ref({ date: new Date().toISOString().split('T')[0] });
        const filtersCaisse = ref({
            date_debut: new Date().toISOString().split('T')[0],
            date_fin: new Date().toISOString().split('T')[0]
        });
        const filtersProduits = ref({
            date_debut: new Date().toISOString().split('T')[0],
            date_fin: new Date().toISOString().split('T')[0]
        });

        const formatMoney = (amount) => {
            return new Intl.NumberFormat('fr-FR', {
                style: 'currency',
                currency: 'TND'
            }).format(amount);
        };

        const formatDate = (date) => {
            return new Date(date).toLocaleString('fr-FR');
        };

        const formatModePaiement = (mode) => {
            const modes = {
                'especes': 'Espèces',
                'carte': 'Carte',
                'mixte': 'Mixte'
            };
            return modes[mode] || mode || 'N/A';
        };

        const chargerJournee = async () => {
            loadingJournee.value = true;
            try {
                const response = await axios.get('/api/statistiques/journee', {
                    params: { date: filtersJournee.value.date }
                });
                etatJournee.value = response.data;
            } catch (error) {
                console.error('Erreur chargement journée:', error);
                etatJournee.value = null;
            } finally {
                loadingJournee.value = false;
            }
        };

        const chargerJournalCaisse = async () => {
            loadingCaisse.value = true;
            try {
                const response = await axios.get('/api/statistiques/journal-caisse', {
                    params: filtersCaisse.value
                });
                journalCaisse.value = response.data.data || response.data;
            } catch (error) {
                console.error('Erreur chargement journal caisse:', error);
                journalCaisse.value = [];
            } finally {
                loadingCaisse.value = false;
            }
        };

        const chargerJournalProduits = async () => {
            loadingProduits.value = true;
            try {
                const response = await axios.get('/api/statistiques/journal-produits', {
                    params: filtersProduits.value
                });
                journalProduits.value = response.data.data || response.data;
            } catch (error) {
                console.error('Erreur chargement journal produits:', error);
                journalProduits.value = [];
            } finally {
                loadingProduits.value = false;
            }
        };

        onMounted(() => {
            chargerJournee();
        });

        return {
            ongletActif,
            etatJournee,
            journalCaisse,
            journalProduits,
            loadingJournee,
            loadingCaisse,
            loadingProduits,
            filtersJournee,
            filtersCaisse,
            filtersProduits,
            formatMoney,
            formatDate,
            formatModePaiement,
            chargerJournee,
            chargerJournalCaisse,
            chargerJournalProduits
        };
    }
}
</script>

<style scoped>
.statistiques-page h1 {
    margin-bottom: 2rem;
    font-size: 2rem;
    color: #2c3e50;
}

.stats-tabs {
    display: flex;
    gap: 0.5rem;
    margin-bottom: 2rem;
    border-bottom: 2px solid #eee;
    background: white;
    padding: 0.5rem;
    border-radius: 10px 10px 0 0;
}

.tab {
    padding: 1rem 2rem;
    background: none;
    border: none;
    border-bottom: 3px solid transparent;
    cursor: pointer;
    font-size: 1rem;
    font-weight: 500;
    color: #7f8c8d;
    transition: all 0.3s ease;
    border-radius: 5px 5px 0 0;
}

.tab:hover {
    background: #f8f9fa;
    color: #3498db;
}

.tab.active {
    color: #3498db;
    border-bottom-color: #3498db;
    background: #f0f8ff;
}

.stats-content {
    background: white;
    padding: 2rem;
    border-radius: 10px;
    box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
}

.filters {
    display: flex;
    gap: 1rem;
    margin-bottom: 2rem;
}

.filter-input {
    padding: 0.75rem;
    border: 2px solid #ddd;
    border-radius: 8px;
    font-size: 1rem;
    transition: border-color 0.3s;
}

.filter-input:focus {
    outline: none;
    border-color: #3498db;
}

.btn-search {
    padding: 0.75rem 1.5rem;
    background: linear-gradient(135deg, #3498db 0%, #2980b9 100%);
    color: white;
    border: none;
    border-radius: 8px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.3s ease;
    box-shadow: 0 4px 15px rgba(52, 152, 219, 0.4);
}

.btn-search:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 20px rgba(52, 152, 219, 0.6);
}

.btn-search:active {
    transform: translateY(0);
}

.loading {
    text-align: center;
    padding: 3rem;
    color: #7f8c8d;
    font-size: 1.2rem;
}

.no-data {
    text-align: center;
    padding: 3rem;
    color: #7f8c8d;
    background: #f8f9fa;
    border-radius: 10px;
}

.stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 1.5rem;
}

.stat-card {
    background: white;
    padding: 2rem;
    border-radius: 15px;
    box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
    position: relative;
    overflow: hidden;
    transition: transform 0.3s, box-shadow 0.3s;
}

.stat-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 6px 20px rgba(0, 0, 0, 0.15);
}

.stat-card::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 4px;
}

.stat-card-revenue::before {
    background: linear-gradient(90deg, #667eea 0%, #764ba2 100%);
}

.stat-card-sales::before {
    background: linear-gradient(90deg, #f093fb 0%, #f5576c 100%);
}

.stat-card-expenses::before {
    background: linear-gradient(90deg, #fa709a 0%, #fee140 100%);
}

.stat-card-profit::before {
    background: linear-gradient(90deg, #30cfd0 0%, #330867 100%);
}

.stat-icon {
    font-size: 3rem;
    margin-bottom: 1rem;
    display: block;
}

.stat-card h3 {
    font-size: 0.9rem;
    color: #7f8c8d;
    margin-bottom: 1rem;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.stat-value {
    font-size: 2.5rem;
    font-weight: bold;
    color: #2c3e50;
}

.stat-value.negative {
    color: #e74c3c;
}

.journal-list,
.produits-list {
    display: grid;
    gap: 1rem;
}

.journal-item,
.produit-item {
    background: white;
    padding: 1.5rem;
    border-radius: 10px;
    border-left: 4px solid #3498db;
    box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
    transition: transform 0.2s, box-shadow 0.2s;
    margin-bottom: 1rem;
}

.journal-item:hover,
.produit-item:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 15px rgba(0, 0, 0, 0.15);
}

.journal-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 1rem;
    padding-bottom: 1rem;
    border-bottom: 1px solid #eee;
}

.journal-number {
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.journal-icon {
    font-size: 1.5rem;
}

.journal-amount {
    font-size: 1.5rem;
    font-weight: bold;
    color: #27ae60;
}

.journal-details {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 0.75rem;
}

.detail-item {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    color: #555;
}

.detail-icon {
    font-size: 1.2rem;
}

.produit-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 1rem;
    padding-bottom: 1rem;
    border-bottom: 1px solid #eee;
}

.produit-info {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    flex: 1;
}

.produit-icon {
    font-size: 1.5rem;
}

.produit-quantity {
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.quantity-badge {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    padding: 0.5rem 1rem;
    border-radius: 20px;
    font-weight: bold;
    font-size: 1.1rem;
}

.quantity-label {
    color: #7f8c8d;
    font-size: 0.9rem;
}

.produit-amount {
    font-size: 1.5rem;
    font-weight: bold;
    color: #27ae60;
    text-align: right;
}
</style>
