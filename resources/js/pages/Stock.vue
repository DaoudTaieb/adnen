<template>
    <div class="stock-page">
        <div class="page-header">
            <h1>Gestion du Stock</h1>
            <div class="header-actions">
                <input
                    type="text"
                    v-model="search"
                    @input="rechercher"
                    placeholder="Rechercher (code, référence, désignation)..."
                    class="search-input"
                />
                <button @click="showAlerteStock = !showAlerteStock" class="btn-alerte">
                    {{ showAlerteStock ? 'Masquer' : 'Afficher' }} alertes stock faible
                </button>
            </div>
        </div>

        <!-- Barre de contrôle avec Groupe et Imprimer -->
        <div class="control-bar">
            <div class="control-group">
                <label class="control-label">Groupe:</label>
                <select v-model="selectedGroupe" class="control-select">
                    <option value="">Tous</option>
                    <option v-for="cat in categories" :key="cat.id" :value="cat.id">
                        {{ cat.nom }}
                    </option>
                </select>
            </div>
            <button @click="imprimer" class="btn-imprimer">
                🖨️ Imprimer
            </button>
        </div>

        <div v-if="showAlerteStock" class="alertes-section">
            <h2>Alertes Stock Faible</h2>
            <div v-if="alertes.length === 0" class="no-alerte">
                Aucune alerte stock faible
            </div>
            <div v-else class="alertes-list">
                <div v-for="article in alertes" :key="article.id" class="alerte-item">
                    <strong>{{ article.designation }}</strong>
                    <span class="stock-faible">Stock: {{ article.stock_actuel }} / Min: {{ article.stock_minimum }}</span>
                </div>
            </div>
        </div>

        <div class="stock-table-container">
            <table class="stock-table">
                <thead>
                    <tr>
                        <th @click="trier('code')" class="sortable">
                            Code
                            <span v-if="sortBy === 'code'" class="sort-icon">
                                {{ sortOrder === 'asc' ? '▲' : '▼' }}
                            </span>
                        </th>
                        <th @click="trier('reference')" class="sortable">
                            Reference
                            <span v-if="sortBy === 'reference'" class="sort-icon">
                                {{ sortOrder === 'asc' ? '▲' : '▼' }}
                            </span>
                        </th>
                        <th>Site</th>
                        <th @click="trier('designation')" class="sortable">
                            Désignation
                            <span v-if="sortBy === 'designation'" class="sort-icon">
                                {{ sortOrder === 'asc' ? '▲' : '▼' }}
                            </span>
                        </th>
                        <th @click="trier('stock_actuel')" class="sortable active">
                            Q.Stk
                            <span v-if="sortBy === 'stock_actuel'" class="sort-icon">
                                {{ sortOrder === 'asc' ? '▲' : '▼' }}
                            </span>
                        </th>
                        <th>Date Départ</th>
                        <th>VenTTC</th>
                        <th>V.G.TTC</th>
                        <th>Famille</th>
                        <th>SousFamille</th>
                        <th>valeurachatht</th>
                        <th>StockHT</th>
                        <th>StockTTC</th>
                        <th>valeurachatttc</th>
                        <th class="actions-column">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <!-- Ligne de totaux juste après les en-têtes -->
                    <tr class="totals-row">
                        <td><strong>{{ totalArticles }}</strong></td>
                        <td></td>
                        <td></td>
                        <td></td>
                        <td class="stock-quantity"><strong>{{ totalQStk }} {{ uniteTotal || 'unité' }}</strong></td>
                        <td></td>
                        <td></td>
                        <td></td>
                        <td></td>
                        <td></td>
                        <td><strong>{{ formatMoney(totalValeurAchatHt) }}</strong></td>
                        <td><strong>{{ formatMoney(totalStockHt) }}</strong></td>
                        <td><strong>{{ formatMoney(totalStockTtc) }}</strong></td>
                        <td><strong>{{ formatMoney(totalValeurAchatTtc) }}</strong></td>
                        <td></td>
                    </tr>
                    <!-- Séparateur visuel -->
                    <tr class="separator-row">
                        <td colspan="15"></td>
                    </tr>
                    <tr v-if="loading">
                        <td colspan="15" class="loading-cell">Chargement...</td>
                    </tr>
                    <tr v-else-if="articles.length === 0">
                        <td colspan="15" class="empty-cell">Aucun article trouvé</td>
                    </tr>
                    <tr v-else v-for="article in articles" :key="article.id" 
                        :class="{'stock-faible-row': article.stock_actuel <= article.stock_minimum}">
                        <td>{{ article.code }}</td>
                        <td>{{ article.reference || '-' }}</td>
                        <td>{{ article.site || '-' }}</td>
                        <td>{{ article.designation }}</td>
                        <td class="stock-quantity">{{ article.stock_actuel }} {{ article.unite || 'unité' }}</td>
                        <td>{{ article.date_depart ? formatDate(article.date_depart) : '-' }}</td>
                        <td>{{ formatMoney(article.ven_ttc || 0) }}</td>
                        <td>{{ formatMoney(article.vente_globale_ttc || 0) }}</td>
                        <td>{{ article.categorie?.nom || '-' }}</td>
                        <td>{{ article.sousCategorie?.nom || article.sous_categorie?.nom || '-' }}</td>
                        <td>{{ formatMoney(article.valeur_achat_ht || 0) }}</td>
                        <td>{{ formatMoney(article.stock_ht || 0) }}</td>
                        <td>{{ formatMoney(article.stock_ttc || 0) }}</td>
                        <td>{{ formatMoney(article.valeur_achat_ttc || 0) }}</td>
                        <td class="actions-column">
                            <button @click="ouvrirModalAjustement(article)" class="btn-ajuster-small">
                                Ajuster
                            </button>
                        </td>
                    </tr>
                </tbody>
            </table>

            <!-- Pagination -->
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
        </div>

        <!-- Modal d'ajustement -->
        <div v-if="showModal" class="modal-overlay" @click="fermerModal">
            <div class="modal-content" @click.stop>
                <h2>Ajuster le stock - {{ articleSelectionne?.designation }}</h2>
                <form @submit.prevent="ajusterStock">
                    <div class="form-group">
                        <label>Type d'ajustement</label>
                        <select v-model="ajustement.type" required>
                            <option value="entree">Entrée</option>
                            <option value="sortie">Sortie</option>
                            <option value="ajustement">Ajustement</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Quantité</label>
                        <input type="number" v-model.number="ajustement.quantite" required min="1" />
                    </div>
                    <div class="form-group">
                        <label>Motif</label>
                        <textarea v-model="ajustement.motif" required></textarea>
                    </div>
                    <div class="modal-actions">
                        <button type="button" @click="fermerModal" class="btn-cancel">Annuler</button>
                        <button type="submit" class="btn-submit">Valider</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</template>

<script>
import { ref, computed, onMounted, watch } from 'vue';
import axios from 'axios';

export default {
    name: 'Stock',
    setup() {
        const articles = ref([]);
        const alertes = ref([]);
        const categories = ref([]);
        const showAlerteStock = ref(false);
        const showModal = ref(false);
        const articleSelectionne = ref(null);
        const loading = ref(false);
        const search = ref('');
        const selectedGroupe = ref('');
        const sortBy = ref('stock_actuel');
        const sortOrder = ref('asc');
        const pagination = ref(null);
        const ajustement = ref({
            type: 'entree',
            quantite: 1,
            motif: ''
        });

        // Totaux calculés
        const totalArticles = computed(() => {
            return articles.value.length;
        });

        const totalQStk = computed(() => {
            return articles.value.reduce((sum, article) => sum + (article.stock_actuel || 0), 0);
        });

        const totalValeurAchatHt = computed(() => {
            return articles.value.reduce((sum, article) => sum + (article.valeur_achat_ht || 0), 0);
        });

        const totalStockHt = computed(() => {
            return articles.value.reduce((sum, article) => sum + (article.stock_ht || 0), 0);
        });

        const totalStockTtc = computed(() => {
            return articles.value.reduce((sum, article) => sum + (article.stock_ttc || 0), 0);
        });

        const totalValeurAchatTtc = computed(() => {
            return articles.value.reduce((sum, article) => sum + (article.valeur_achat_ttc || 0), 0);
        });

        const uniteTotal = computed(() => {
            // Prendre l'unité du premier article ou 'unité' par défaut
            return articles.value.length > 0 ? (articles.value[0].unite || 'unité') : 'unité';
        });

        const formatMoney = (amount) => {
            return new Intl.NumberFormat('fr-FR', {
                style: 'currency',
                currency: 'TND',
                minimumFractionDigits: 2
            }).format(amount || 0);
        };

        const formatDate = (date) => {
            if (!date) return '-';
            return new Date(date).toLocaleDateString('fr-FR');
        };

        const chargerArticles = async (page = 1) => {
            loading.value = true;
            try {
                const params = {
                    page,
                    per_page: 50,
                    sort_by: sortBy.value,
                    sort_order: sortOrder.value
                };
                if (search.value) {
                    params.search = search.value;
                }
                if (selectedGroupe.value) {
                    params.categorie_id = selectedGroupe.value;
                }
                const response = await axios.get('/api/stock', { params });
                articles.value = response.data.data || response.data;
                pagination.value = response.data;
            } catch (error) {
                console.error('Erreur chargement stock:', error);
                articles.value = [];
            } finally {
                loading.value = false;
            }
        };

        const chargerAlertes = async () => {
            try {
                const response = await axios.get('/api/stock/alertes');
                alertes.value = response.data;
            } catch (error) {
                console.error('Erreur chargement alertes:', error);
            }
        };

        const chargerCategories = async () => {
            try {
                const response = await axios.get('/api/categories');
                categories.value = response.data;
            } catch (error) {
                console.error('Erreur chargement catégories:', error);
            }
        };

        const imprimer = () => {
            window.print();
        };

        const trier = (colonne) => {
            if (sortBy.value === colonne) {
                sortOrder.value = sortOrder.value === 'asc' ? 'desc' : 'asc';
            } else {
                sortBy.value = colonne;
                sortOrder.value = 'asc';
            }
            chargerArticles(pagination.value?.current_page || 1);
        };

        const rechercher = () => {
            chargerArticles(1);
        };

        const changerPage = (page) => {
            chargerArticles(page);
        };

        const ouvrirModalAjustement = (article) => {
            articleSelectionne.value = article;
            ajustement.value = {
                type: 'entree',
                quantite: 1,
                motif: ''
            };
            showModal.value = true;
        };

        const fermerModal = () => {
            showModal.value = false;
            articleSelectionne.value = null;
        };

        const ajusterStock = async () => {
            try {
                await axios.post(`/api/stock/${articleSelectionne.value.id}/ajuster`, ajustement.value);
                alert('Stock ajusté avec succès');
                fermerModal();
                chargerArticles(pagination.value?.current_page || 1);
            } catch (error) {
                alert('Erreur: ' + (error.response?.data?.message || 'Erreur lors de l\'ajustement'));
            }
        };

        onMounted(() => {
            chargerCategories();
            chargerArticles();
            chargerAlertes();
        });

        // Watch pour filtrer par groupe
        watch(selectedGroupe, () => {
            chargerArticles(1);
        });

        return {
            articles,
            alertes,
            categories,
            showAlerteStock,
            showModal,
            articleSelectionne,
            ajustement,
            loading,
            search,
            selectedGroupe,
            sortBy,
            sortOrder,
            pagination,
            totalArticles,
            totalQStk,
            totalValeurAchatHt,
            totalStockHt,
            totalStockTtc,
            totalValeurAchatTtc,
            uniteTotal,
            formatMoney,
            formatDate,
            trier,
            rechercher,
            changerPage,
            ouvrirModalAjustement,
            fermerModal,
            ajusterStock,
            imprimer
        };
    }
}
</script>

<style scoped>
.stock-page {
    padding: 2rem;
}

.page-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 1rem;
    flex-wrap: wrap;
    gap: 1rem;
}

.control-bar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    background: #e3f2fd;
    padding: 1rem 1.5rem;
    border-radius: 5px;
    margin-bottom: 2rem;
}

.control-group {
    display: flex;
    align-items: center;
    gap: 0.75rem;
}

.control-label {
    background: #1976d2;
    color: white;
    padding: 0.5rem 1rem;
    border-radius: 4px;
    font-weight: bold;
    white-space: nowrap;
}

.control-select {
    background: #f5f5f5;
    border: 1px solid #ddd;
    border-radius: 4px;
    padding: 0.5rem 2rem 0.5rem 1rem;
    font-size: 1rem;
    color: #2c3e50;
    cursor: pointer;
    min-width: 200px;
    appearance: none;
    background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 12 12'%3E%3Cpath fill='%232c3e50' d='M6 9L1 4h10z'/%3E%3C/svg%3E");
    background-repeat: no-repeat;
    background-position: right 0.75rem center;
}

.control-select:focus {
    outline: none;
    border-color: #1976d2;
    box-shadow: 0 0 0 2px rgba(25, 118, 210, 0.2);
}

.btn-imprimer {
    background: #1976d2;
    color: white;
    border: none;
    border-radius: 4px;
    padding: 0.5rem 1.5rem;
    font-weight: bold;
    font-size: 1rem;
    cursor: pointer;
    display: flex;
    align-items: center;
    gap: 0.5rem;
    transition: background 0.3s;
}

.btn-imprimer:hover {
    background: #1565c0;
}

.btn-imprimer:active {
    background: #0d47a1;
}

.header-actions {
    display: flex;
    gap: 1rem;
    align-items: center;
}

.search-input {
    padding: 0.75rem;
    border: 1px solid #ddd;
    border-radius: 5px;
    min-width: 300px;
}

.btn-alerte {
    padding: 0.75rem 1.5rem;
    background: #e74c3c;
    color: white;
    border: none;
    border-radius: 5px;
    cursor: pointer;
    white-space: nowrap;
}

.alertes-section {
    background: #fff3cd;
    padding: 1.5rem;
    border-radius: 10px;
    margin-bottom: 2rem;
    border: 2px solid #ffc107;
}

.alertes-list {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
    gap: 1rem;
    margin-top: 1rem;
}

.alerte-item {
    background: white;
    padding: 1rem;
    border-radius: 5px;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.stock-faible {
    color: #e74c3c;
    font-weight: bold;
}

.stock-table-container {
    background: white;
    border-radius: 10px;
    box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
    overflow-x: auto;
}

.stock-table {
    width: 100%;
    border-collapse: collapse;
    min-width: 1400px;
}

.stock-table thead {
    background: #3498db;
    color: white;
}

.stock-table th {
    padding: 1rem;
    text-align: left;
    font-weight: 600;
    white-space: nowrap;
    border-right: 1px solid rgba(255, 255, 255, 0.2);
}

.stock-table th:last-child {
    border-right: none;
}

.stock-table th.sortable {
    cursor: pointer;
    user-select: none;
    position: relative;
    padding-right: 2rem;
}

.stock-table th.sortable:hover {
    background: #2980b9;
}

.stock-table th.sortable.active {
    background: #2980b9;
}

.sort-icon {
    position: absolute;
    right: 0.5rem;
    font-size: 0.8rem;
}

.stock-table tbody tr {
    border-bottom: 1px solid #eee;
}

.stock-table tbody tr:hover {
    background: #f8f9fa;
}

.stock-table tbody tr.stock-faible-row {
    background: #fff3cd;
}

.stock-table tbody tr.stock-faible-row:hover {
    background: #ffeaa7;
}

.stock-table tbody .totals-row {
    background: #ecf0f1;
    border-top: 2px solid #3498db;
    border-bottom: 2px solid #3498db;
    font-weight: bold;
}

.stock-table tbody .totals-row:hover {
    background: #d5dbdb;
}

.stock-table tbody .totals-row td {
    padding: 1rem;
    border-right: 1px solid #bdc3c7;
    font-size: 1.05rem;
    font-weight: bold;
}

.stock-table tbody .separator-row {
    height: 3px;
    background: #3498db;
    padding: 0;
}

.stock-table tbody .separator-row td {
    padding: 0;
    border: none;
    height: 3px;
}

.stock-table td {
    padding: 0.75rem 1rem;
    border-right: 1px solid #eee;
}

.stock-table td:last-child {
    border-right: none;
}

.stock-quantity {
    font-weight: 600;
    color: #2c3e50;
}

.actions-column {
    text-align: center;
    width: 100px;
}

.btn-ajuster-small {
    padding: 0.5rem 1rem;
    background: #3498db;
    color: white;
    border: none;
    border-radius: 5px;
    cursor: pointer;
    font-size: 0.9rem;
}

.btn-ajuster-small:hover {
    background: #2980b9;
}

.loading-cell,
.empty-cell {
    text-align: center;
    padding: 3rem;
    color: #7f8c8d;
}

.pagination {
    display: flex;
    justify-content: center;
    align-items: center;
    gap: 1rem;
    padding: 1.5rem;
    border-top: 1px solid #eee;
}

.btn-pagination {
    padding: 0.5rem 1rem;
    background: #3498db;
    color: white;
    border: none;
    border-radius: 5px;
    cursor: pointer;
}

.btn-pagination:disabled {
    background: #bdc3c7;
    cursor: not-allowed;
}

.page-info {
    font-weight: 500;
    color: #2c3e50;
}

/* Responsive Design */
@media (max-width: 1200px) {
    .stock-table {
        font-size: 0.9rem;
    }

    .stock-table th,
    .stock-table td {
        padding: 0.5rem 0.75rem;
    }
}

@media (max-width: 768px) {
    .page-header {
        flex-direction: column;
        gap: 1rem;
        align-items: stretch;
    }

    .header-actions {
        flex-direction: column;
        gap: 0.5rem;
    }

    .search-input {
        width: 100%;
    }

    .control-bar {
        flex-direction: column;
        gap: 1rem;
    }

    .control-group {
        width: 100%;
    }

    .control-select {
        width: 100%;
    }

    .btn-imprimer {
        width: 100%;
    }

    .stock-table-container {
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
    }

    .stock-table {
        min-width: 1400px;
        font-size: 0.85rem;
    }

    .stock-table th,
    .stock-table td {
        padding: 0.5rem;
        white-space: nowrap;
    }

    .stock-table th.sortable {
        padding-right: 1.5rem;
    }
}

@media (max-width: 480px) {
    .stock-page {
        padding: 0.5rem;
    }

    .page-header h1 {
        font-size: 1.5rem;
    }

    .stock-table {
        min-width: 1200px;
        font-size: 0.75rem;
    }

    .stock-table th,
    .stock-table td {
        padding: 0.4rem;
    }

    .btn-ajuster-small {
        padding: 0.4rem 0.6rem;
        font-size: 0.8rem;
    }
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
    max-width: 500px;
}

.form-group {
    margin-bottom: 1.5rem;
}

.form-group label {
    display: block;
    margin-bottom: 0.5rem;
    font-weight: 500;
}

.form-group select,
.form-group input,
.form-group textarea {
    width: 100%;
    padding: 0.75rem;
    border: 1px solid #ddd;
    border-radius: 5px;
}

.modal-actions {
    display: flex;
    gap: 1rem;
    justify-content: flex-end;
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
</style>
