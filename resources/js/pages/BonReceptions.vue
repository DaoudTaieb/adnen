<template>
    <div class="bon-receptions-page">
        <div class="page-header">
            <h1>Bons de Réception</h1>
            <button @click="showModal = true" class="btn-primary">+ Nouveau bon</button>
        </div>

        <div class="stats-bar">
            <div class="stat-item">
                <div class="stat-label">Total bons</div>
                <div class="stat-value">{{ totalBons }}</div>
            </div>
            <div class="stat-item">
                <div class="stat-label">Montant total</div>
                <div class="stat-value">{{ formatMoney(montantTotal) }}</div>
            </div>
            <div class="stat-item">
                <div class="stat-label">Ce mois</div>
                <div class="stat-value">{{ bonsCeMois }}</div>
            </div>
        </div>

        <div class="filters-section">
            <div class="search-box">
                <input
                    type="text"
                    v-model="filters.search"
                    @input="rechercher"
                    placeholder="Rechercher par numéro, fournisseur..."
                    class="search-input"
                />
            </div>
            <div class="filters-row">
                <select v-model="filters.fournisseur_id" @change="rechercher" class="filter-select">
                    <option value="">Tous les fournisseurs</option>
                    <option v-for="fournisseur in fournisseurs" :key="fournisseur.id" :value="fournisseur.id">
                        {{ fournisseur.nom }}
                    </option>
                </select>
                <input
                    type="date"
                    v-model="filters.date_debut"
                    @change="rechercher"
                    placeholder="Date début"
                    class="filter-input"
                />
                <input
                    type="date"
                    v-model="filters.date_fin"
                    @change="rechercher"
                    placeholder="Date fin"
                    class="filter-input"
                />
            </div>
        </div>

        <div v-if="loading" class="loading">
            Chargement...
        </div>

        <div v-else-if="bons.length === 0" class="no-results">
            Aucun bon de réception trouvé
        </div>

        <div v-else class="bons-list">
            <div v-for="bon in bons" :key="bon.id" class="bon-card">
                <div class="bon-header">
                    <div class="bon-info">
                        <div class="bon-number">
                            <span class="bon-icon">📦</span>
                            <strong>Bon #{{ bon.numero || bon.id }}</strong>
                        </div>
                        <div class="bon-date">
                            <span class="date-icon">📅</span>
                            {{ formatDate(bon.date_reception) }}
                        </div>
                    </div>
                    <div class="bon-amount">
                        <div class="amount-label">Montant total</div>
                        <div class="amount-value">{{ formatMoney(bon.montant_total) }}</div>
                    </div>
                </div>
                <div class="bon-details">
                    <div class="detail-row">
                        <span class="detail-icon">🏢</span>
                        <span><strong>Fournisseur:</strong> {{ bon.fournisseur?.nom || 'N/A' }}</span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-icon">👤</span>
                        <span><strong>Créé par:</strong> {{ bon.user?.name || 'N/A' }}</span>
                    </div>
                    <div class="detail-row" v-if="bon.bon_reception_articles && bon.bon_reception_articles.length > 0">
                        <span class="detail-icon">📋</span>
                        <span><strong>Articles:</strong> {{ bon.bon_reception_articles.length }} article(s)</span>
                    </div>
                </div>
                <div class="bon-actions">
                    <button @click="voirDetails(bon)" class="btn-details">
                        <span>👁️</span> Voir détails
                    </button>
                </div>
            </div>
        </div>

        <div v-if="pagination && pagination.last_page > 1" class="pagination">
            <button 
                @click="changerPage(pagination.current_page - 1)"
                :disabled="pagination.current_page === 1"
                class="btn-pagination"
            >
                Précédent
            </button>
            <span class="page-info">
                Page {{ pagination.current_page }} sur {{ pagination.last_page }}
            </span>
            <button 
                @click="changerPage(pagination.current_page + 1)"
                :disabled="pagination.current_page === pagination.last_page"
                class="btn-pagination"
            >
                Suivant
            </button>
        </div>

        <!-- Modal création -->
        <div v-if="showModal" class="modal-overlay" @click="showModal = false">
            <div class="modal-content" @click.stop>
                <h2>Nouveau bon de réception</h2>
                <form @submit.prevent="creerBon">
                    <div class="form-group">
                        <label>Fournisseur</label>
                        <select v-model="nouveauBon.fournisseur_id" required>
                            <option value="">Sélectionner un fournisseur</option>
                            <option v-for="fournisseur in fournisseurs" :key="fournisseur.id" :value="fournisseur.id">
                                {{ fournisseur.nom }}
                            </option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Date de réception</label>
                        <input type="date" v-model="nouveauBon.date_reception" required />
                    </div>
                    <div class="form-group">
                        <label>Articles</label>
                        <div v-for="(article, index) in nouveauBon.articles" :key="index" class="article-row">
                            <select v-model="article.article_id" required>
                                <option value="">Sélectionner</option>
                                <option v-for="art in articles" :key="art.id" :value="art.id">
                                    {{ art.designation }} ({{ art.code }})
                                </option>
                            </select>
                            <input type="number" v-model.number="article.quantite" placeholder="Qté" required min="1" style="width: 80px;" />
                            <input type="number" v-model.number="article.prix_unitaire" placeholder="Prix unitaire" required step="0.01" style="width: 120px;" />
                            <button type="button" @click="supprimerArticle(index)" class="btn-remove" :disabled="nouveauBon.articles.length === 1">×</button>
                        </div>
                        <button type="button" @click="ajouterArticle" class="btn-add">+ Ajouter article</button>
                    </div>
                    <div class="form-group">
                        <label>Notes</label>
                        <textarea v-model="nouveauBon.notes" rows="3" placeholder="Notes optionnelles"></textarea>
                    </div>
                    <div class="modal-actions">
                        <button type="button" @click="showModal = false" class="btn-cancel">Annuler</button>
                        <button type="submit" class="btn-submit">Enregistrer</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal détails -->
        <div v-if="showDetailsModal && bonSelectionne" class="modal-overlay" @click="fermerDetailsModal">
            <div class="modal-content large" @click.stop>
                <h2>Détails du bon de réception #{{ bonSelectionne.numero || bonSelectionne.id }}</h2>
                <div class="details-section">
                    <div class="detail-item highlight">
                        <div class="detail-label">Numéro</div>
                        <div class="detail-value">{{ bonSelectionne.numero || bonSelectionne.id }}</div>
                    </div>
                    <div class="detail-item">
                        <div class="detail-label">Date de réception</div>
                        <div class="detail-value">{{ formatDate(bonSelectionne.date_reception) }}</div>
                    </div>
                    <div class="detail-item">
                        <div class="detail-label">Fournisseur</div>
                        <div class="detail-value">{{ bonSelectionne.fournisseur?.nom || 'N/A' }}</div>
                    </div>
                    <div class="detail-item">
                        <div class="detail-label">Créé par</div>
                        <div class="detail-value">{{ bonSelectionne.user?.name || 'N/A' }}</div>
                    </div>
                    <div class="detail-item highlight">
                        <div class="detail-label">Montant total</div>
                        <div class="detail-value amount">{{ formatMoney(bonSelectionne.montant_total) }}</div>
                    </div>
                    <div v-if="bonSelectionne.notes" class="detail-item full-width">
                        <div class="detail-label">Notes</div>
                        <div class="detail-value">{{ bonSelectionne.notes }}</div>
                    </div>
                </div>
                <div v-if="bonSelectionne.bon_reception_articles && bonSelectionne.bon_reception_articles.length > 0" class="articles-section">
                    <h3>Articles</h3>
                    <table class="articles-table">
                        <thead>
                            <tr>
                                <th>Article</th>
                                <th>Quantité</th>
                                <th>Prix unitaire</th>
                                <th>Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="item in bonSelectionne.bon_reception_articles" :key="item.id">
                                <td>{{ item.article?.designation || 'N/A' }}</td>
                                <td>{{ item.quantite }}</td>
                                <td>{{ formatMoney(item.prix_unitaire) }}</td>
                                <td>{{ formatMoney(item.montant_total) }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <div class="modal-actions">
                    <button @click="fermerDetailsModal" class="btn-cancel">Fermer</button>
                </div>
            </div>
        </div>
    </div>
</template>

<script>
import { ref, computed, onMounted } from 'vue';
import axios from 'axios';

export default {
    name: 'BonReceptions',
    setup() {
        const bons = ref([]);
        const fournisseurs = ref([]);
        const articles = ref([]);
        const loading = ref(false);
        const showModal = ref(false);
        const showDetailsModal = ref(false);
        const bonSelectionne = ref(null);
        const pagination = ref(null);
        const filters = ref({
            search: '',
            fournisseur_id: '',
            date_debut: '',
            date_fin: ''
        });
        const nouveauBon = ref({
            fournisseur_id: '',
            date_reception: new Date().toISOString().split('T')[0],
            articles: [{ article_id: '', quantite: 1, prix_unitaire: 0 }],
            notes: ''
        });

        const formatMoney = (amount) => {
            return new Intl.NumberFormat('fr-FR', {
                style: 'currency',
                currency: 'TND'
            }).format(amount);
        };

        const formatDate = (date) => {
            return new Date(date).toLocaleDateString('fr-FR');
        };

        const chargerBons = async (page = 1) => {
            loading.value = true;
            try {
                const params = {
                    page: page,
                    per_page: 12
                };

                if (filters.value.search) {
                    // Recherche côté client pour l'instant
                }
                if (filters.value.fournisseur_id) {
                    params.fournisseur_id = filters.value.fournisseur_id;
                }
                if (filters.value.date_debut && filters.value.date_fin) {
                    params.date_debut = filters.value.date_debut;
                    params.date_fin = filters.value.date_fin;
                }

                const response = await axios.get('/api/bon-receptions', { params });
                
                if (response.data.data) {
                    let filtered = response.data.data;
                    
                    // Filtre de recherche côté client
                    if (filters.value.search) {
                        const searchLower = filters.value.search.toLowerCase();
                        filtered = filtered.filter(bon => 
                            (bon.numero && bon.numero.toLowerCase().includes(searchLower)) ||
                            (bon.fournisseur?.nom && bon.fournisseur.nom.toLowerCase().includes(searchLower))
                        );
                    }
                    
                    bons.value = filtered;
                    pagination.value = {
                        current_page: response.data.current_page,
                        last_page: response.data.last_page,
                        per_page: response.data.per_page,
                        total: response.data.total
                    };
                } else {
                    bons.value = response.data;
                    pagination.value = null;
                }
            } catch (error) {
                console.error('Erreur chargement bons:', error);
                bons.value = [];
            } finally {
                loading.value = false;
            }
        };

        const rechercher = () => {
            chargerBons(1);
        };

        const changerPage = (page) => {
            chargerBons(page);
        };

        const totalBons = computed(() => {
            return pagination.value?.total || bons.value.length;
        });

        const montantTotal = computed(() => {
            return bons.value.reduce((sum, bon) => sum + (parseFloat(bon.montant_total) || 0), 0);
        });

        const bonsCeMois = computed(() => {
            const now = new Date();
            const firstDay = new Date(now.getFullYear(), now.getMonth(), 1);
            return bons.value.filter(bon => {
                const dateBon = new Date(bon.date_reception);
                return dateBon >= firstDay;
            }).length;
        });

        const chargerFournisseurs = async () => {
            try {
                const response = await axios.get('/api/fournisseurs');
                fournisseurs.value = response.data.data || response.data;
            } catch (error) {
                console.error('Erreur chargement fournisseurs:', error);
            }
        };

        const chargerArticles = async () => {
            try {
                const response = await axios.get('/api/articles');
                articles.value = response.data.data || response.data;
            } catch (error) {
                console.error('Erreur chargement articles:', error);
            }
        };

        const ajouterArticle = () => {
            nouveauBon.value.articles.push({ article_id: '', quantite: 1, prix_unitaire: 0 });
        };

        const supprimerArticle = (index) => {
            nouveauBon.value.articles.splice(index, 1);
        };

        const creerBon = async () => {
            try {
                await axios.post('/api/bon-receptions', nouveauBon.value);
                alert('Bon de réception créé avec succès');
                showModal.value = false;
                nouveauBon.value = {
                    fournisseur_id: '',
                    date_reception: new Date().toISOString().split('T')[0],
                    articles: [{ article_id: '', quantite: 1, prix_unitaire: 0 }],
                    notes: ''
                };
                chargerBons();
            } catch (error) {
                alert('Erreur: ' + (error.response?.data?.message || 'Erreur lors de la création'));
            }
        };

        const voirDetails = async (bon) => {
            try {
                const response = await axios.get(`/api/bon-receptions/${bon.id}`);
                bonSelectionne.value = response.data;
                showDetailsModal.value = true;
            } catch (error) {
                console.error('Erreur chargement détails:', error);
            }
        };

        const fermerDetailsModal = () => {
            showDetailsModal.value = null;
            showDetailsModal.value = false;
        };

        onMounted(() => {
            chargerBons();
            chargerFournisseurs();
            chargerArticles();
        });

        return {
            bons,
            fournisseurs,
            articles,
            loading,
            showModal,
            showDetailsModal,
            bonSelectionne,
            pagination,
            filters,
            nouveauBon,
            totalBons,
            montantTotal,
            bonsCeMois,
            formatMoney,
            formatDate,
            ajouterArticle,
            supprimerArticle,
            creerBon,
            voirDetails,
            fermerDetailsModal,
            rechercher,
            changerPage
        };
    }
}
</script>

<style scoped>
.page-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 2rem;
}

.page-header h1 {
    margin: 0;
    font-size: 2rem;
    color: #2c3e50;
}

.btn-primary {
    padding: 0.75rem 1.5rem;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    border: none;
    border-radius: 8px;
    font-weight: 600;
    font-size: 1rem;
    cursor: pointer;
    transition: all 0.3s ease;
    box-shadow: 0 4px 15px rgba(102, 126, 234, 0.4);
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.btn-primary:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 20px rgba(102, 126, 234, 0.6);
}

.btn-primary:active {
    transform: translateY(0);
}

.bons-list {
    display: grid;
    gap: 1rem;
}

.bon-card {
    background: white;
    padding: 1.5rem;
    border-radius: 10px;
    box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
}

.bon-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 1rem;
}

.bon-amount {
    font-size: 1.5rem;
    font-weight: bold;
    color: #27ae60;
}

.article-row {
    display: flex;
    gap: 0.5rem;
    margin-bottom: 0.5rem;
    align-items: center;
}

.article-row select,
.article-row input {
    flex: 1;
    padding: 0.5rem;
    border: 1px solid #ddd;
    border-radius: 5px;
}

.btn-add {
    padding: 0.5rem 1rem;
    background: #3498db;
    color: white;
    border: none;
    border-radius: 5px;
    cursor: pointer;
    margin-top: 0.5rem;
}

.btn-remove {
    padding: 0.5rem;
    background: #e74c3c;
    color: white;
    border: none;
    border-radius: 5px;
    cursor: pointer;
    width: 35px;
    font-size: 1.2rem;
}

.btn-remove:disabled {
    opacity: 0.5;
    cursor: not-allowed;
}

.loading {
    text-align: center;
    padding: 3rem;
    color: #7f8c8d;
    font-size: 1.2rem;
}

.no-results {
    text-align: center;
    padding: 3rem;
    color: #7f8c8d;
    background: white;
    border-radius: 10px;
}

.stats-bar {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 1rem;
    margin-bottom: 2rem;
}

.stat-item {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    padding: 1.5rem;
    border-radius: 10px;
    color: white;
    text-align: center;
}

.stat-label {
    font-size: 0.9rem;
    opacity: 0.9;
    margin-bottom: 0.5rem;
}

.stat-value {
    font-size: 1.8rem;
    font-weight: bold;
}

.filters-section {
    background: white;
    padding: 1.5rem;
    border-radius: 10px;
    margin-bottom: 2rem;
    box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
}

.search-box {
    margin-bottom: 1rem;
}

.search-input {
    width: 100%;
    padding: 0.75rem;
    font-size: 1rem;
    border: 2px solid #ddd;
    border-radius: 5px;
    transition: border-color 0.3s;
}

.search-input:focus {
    outline: none;
    border-color: #3498db;
}

.filters-row {
    display: flex;
    gap: 1rem;
    flex-wrap: wrap;
}

.filter-select,
.filter-input {
    padding: 0.5rem;
    border: 1px solid #ddd;
    border-radius: 5px;
    font-size: 0.9rem;
}

.bon-card {
    transition: transform 0.2s, box-shadow 0.2s;
    border-left: 4px solid #3498db;
}

.bon-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 15px rgba(0, 0, 0, 0.15);
}

.bon-info {
    flex: 1;
}

.bon-number {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    margin-bottom: 0.5rem;
    font-size: 1.2rem;
}

.bon-icon {
    font-size: 1.5rem;
}

.bon-date {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    color: #7f8c8d;
    font-size: 0.9rem;
}

.date-icon {
    font-size: 1rem;
}

.bon-amount {
    text-align: right;
}

.amount-label {
    font-size: 0.8rem;
    color: #7f8c8d;
    margin-bottom: 0.25rem;
}

.amount-value {
    font-size: 1.8rem;
    font-weight: bold;
    color: #27ae60;
}

.detail-row {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    margin-bottom: 0.75rem;
}

.detail-icon {
    font-size: 1.2rem;
}

.bon-actions {
    margin-top: 1rem;
    padding-top: 1rem;
    border-top: 1px solid #eee;
}

.btn-details {
    padding: 0.75rem 1rem;
    background: #3498db;
    color: white;
    border: none;
    border-radius: 5px;
    cursor: pointer;
    width: 100%;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 0.5rem;
    font-weight: 600;
    transition: background 0.3s;
}

.btn-details:hover {
    background: #2980b9;
}

.pagination {
    display: flex;
    justify-content: center;
    align-items: center;
    gap: 1rem;
    margin-top: 2rem;
    padding: 1rem;
    background: white;
    border-radius: 10px;
}

.btn-pagination {
    padding: 0.5rem 1rem;
    background: #3498db;
    color: white;
    border: none;
    border-radius: 5px;
    cursor: pointer;
    transition: background 0.3s;
}

.btn-pagination:hover:not(:disabled) {
    background: #2980b9;
}

.btn-pagination:disabled {
    opacity: 0.5;
    cursor: not-allowed;
}

.page-info {
    font-weight: 500;
    color: #2c3e50;
}

.modal-overlay {
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: rgba(0, 0, 0, 0.5);
    display: flex;
    justify-content: center;
    align-items: center;
    z-index: 1000;
}

.modal-content {
    background: white;
    padding: 2rem;
    border-radius: 10px;
    width: 90%;
    max-width: 600px;
    max-height: 90vh;
    overflow-y: auto;
}

.modal-content.large {
    max-width: 800px;
}

.form-group {
    margin-bottom: 1.5rem;
}

.form-group label {
    display: block;
    margin-bottom: 0.5rem;
    font-weight: 500;
}

.form-group input,
.form-group select,
.form-group textarea {
    width: 100%;
    padding: 0.75rem;
    border: 1px solid #ddd;
    border-radius: 5px;
    font-size: 1rem;
}

.modal-actions {
    display: flex;
    gap: 1rem;
    justify-content: flex-end;
    margin-top: 1.5rem;
}

.btn-cancel {
    padding: 0.75rem 1.5rem;
    background: #95a5a6;
    color: white;
    border: none;
    border-radius: 5px;
    cursor: pointer;
}

.btn-submit {
    padding: 0.75rem 1.5rem;
    background: #27ae60;
    color: white;
    border: none;
    border-radius: 5px;
    cursor: pointer;
}

.details-grid {
    display: grid;
    gap: 1rem;
    margin-bottom: 1rem;
}

.detail-item {
    padding: 0.75rem;
    background: #f8f9fa;
    border-radius: 5px;
}

.details-section {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 1rem;
    margin-bottom: 2rem;
}

.detail-item {
    padding: 1rem;
    background: #f8f9fa;
    border-radius: 5px;
}

.detail-item.highlight {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
}

.detail-item.full-width {
    grid-column: 1 / -1;
}

.detail-label {
    font-size: 0.85rem;
    opacity: 0.8;
    margin-bottom: 0.5rem;
}

.detail-value {
    font-size: 1.1rem;
    font-weight: 600;
}

.detail-value.amount {
    font-size: 1.5rem;
    color: #27ae60;
}

.articles-section {
    margin-top: 2rem;
}

.articles-section h3 {
    margin-bottom: 1rem;
}

.articles-table {
    width: 100%;
    border-collapse: collapse;
    background: white;
}

.articles-table thead {
    background: #f8f9fa;
}

.articles-table th,
.articles-table td {
    padding: 0.75rem;
    text-align: left;
    border-bottom: 1px solid #eee;
}

.articles-table th {
    font-weight: 600;
    color: #2c3e50;
}
</style>
