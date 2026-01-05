<template>
    <div class="depenses-page">
        <div class="page-header">
            <h1>Dépenses Vendeur</h1>
            <button @click="ouvrirModal()" class="btn-primary">+ Nouvelle dépense</button>
        </div>

        <div class="filters">
            <input type="date" v-model="filters.date_debut" class="filter-input" />
            <input type="date" v-model="filters.date_fin" class="filter-input" />
            <button @click="rechercher" class="btn-search">Rechercher</button>
        </div>

        <div v-if="loading" class="loading">
            Chargement...
        </div>

        <div v-else-if="depenses.length === 0" class="no-results">
            Aucune dépense trouvée
        </div>

        <div v-else class="depenses-list">
            <div v-for="depense in depenses" :key="depense.id" class="depense-card">
                <div class="depense-header">
                    <div class="depense-info">
                        <div class="depense-motif">
                            <span class="depense-icon">💸</span>
                            <strong>{{ depense.motif }}</strong>
                        </div>
                        <div class="depense-date">
                            <span class="date-icon">📅</span>
                            {{ formatDate(depense.date) }}
                        </div>
                    </div>
                    <div class="depense-amount">
                        <div class="amount-label">Montant</div>
                        <div class="amount-value">{{ formatMoney(depense.montant) }}</div>
                    </div>
                </div>
                <div class="depense-details">
                    <div class="detail-row">
                        <span class="detail-icon">👤</span>
                        <span><strong>Vendeur:</strong> {{ depense.user?.name || 'N/A' }}</span>
                    </div>
                    <div v-if="depense.justification" class="detail-row">
                        <span class="detail-icon">📝</span>
                        <span><strong>Justification:</strong> {{ depense.justification }}</span>
                    </div>
                </div>
                <div class="depense-actions">
                    <button @click="editerDepense(depense)" class="btn-edit">Modifier</button>
                    <button @click="supprimerDepense(depense)" class="btn-delete">Supprimer</button>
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

        <!-- Modal création/édition -->
        <div v-if="showModal" class="modal-overlay" @click="fermerModal">
            <div class="modal-content" @click.stop>
                <h2>{{ depenseEdite ? 'Modifier' : 'Nouvelle' }} dépense</h2>
                <form @submit.prevent="creerDepense">
                    <div class="form-group">
                        <label>Date</label>
                        <input type="date" v-model="nouvelleDepense.date" required />
                    </div>
                    <div class="form-group">
                        <label>Montant</label>
                        <input type="number" v-model.number="nouvelleDepense.montant" step="0.01" required min="0" />
                    </div>
                    <div class="form-group">
                        <label>Motif</label>
                        <input type="text" v-model="nouvelleDepense.motif" required />
                    </div>
                    <div class="form-group">
                        <label>Justification</label>
                        <textarea v-model="nouvelleDepense.justification"></textarea>
                    </div>
                    <div v-if="error" class="error-message">{{ error }}</div>
                    <div class="modal-actions">
                        <button type="button" @click="fermerModal" class="btn-cancel">Annuler</button>
                        <button type="submit" :disabled="saving" class="btn-submit">
                            {{ saving ? 'Enregistrement...' : 'Enregistrer' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</template>

<script>
import { ref, onMounted } from 'vue';
import axios from 'axios';

export default {
    name: 'DepensesVendeur',
    setup() {
        const depenses = ref([]);
        const loading = ref(false);
        const saving = ref(false);
        const error = ref('');
        const pagination = ref(null);
        const showModal = ref(false);
        const depenseEdite = ref(null);
        const filters = ref({
            date_debut: '',
            date_fin: ''
        });
        const nouvelleDepense = ref({
            date: new Date().toISOString().split('T')[0],
            montant: 0,
            motif: '',
            justification: ''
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

        const rechercher = async (page = 1) => {
            loading.value = true;
            try {
                const params = {
                    page: page,
                    per_page: 12
                };
                if (filters.value.date_debut) params.date_debut = filters.value.date_debut;
                if (filters.value.date_fin) params.date_fin = filters.value.date_fin;

                const response = await axios.get('/api/depense-vendeurs', { params });
                
                if (response.data.data) {
                    depenses.value = response.data.data;
                    pagination.value = {
                        current_page: response.data.current_page,
                        last_page: response.data.last_page,
                        per_page: response.data.per_page,
                        total: response.data.total
                    };
                } else {
                    depenses.value = response.data;
                    pagination.value = null;
                }
            } catch (error) {
                console.error('Erreur recherche dépenses:', error);
                depenses.value = [];
            } finally {
                loading.value = false;
            }
        };

        const changerPage = (page) => {
            rechercher(page);
        };

        const ouvrirModal = (depense = null) => {
            depenseEdite.value = depense;
            if (depense) {
                nouvelleDepense.value = { ...depense };
            } else {
                nouvelleDepense.value = {
                    date: new Date().toISOString().split('T')[0],
                    montant: 0,
                    motif: '',
                    justification: ''
                };
            }
            showModal.value = true;
            error.value = '';
        };

        const fermerModal = () => {
            showModal.value = false;
            depenseEdite.value = null;
            error.value = '';
        };

        const creerDepense = async () => {
            saving.value = true;
            error.value = '';

            try {
                if (depenseEdite.value) {
                    await axios.put(`/api/depense-vendeurs/${depenseEdite.value.id}`, nouvelleDepense.value);
                } else {
                    await axios.post('/api/depense-vendeurs', nouvelleDepense.value);
                }
                alert(depenseEdite.value ? 'Dépense modifiée avec succès' : 'Dépense enregistrée avec succès');
                fermerModal();
                rechercher(pagination.value?.current_page || 1);
            } catch (err) {
                if (err.response?.data?.message) {
                    error.value = err.response.data.message;
                } else if (err.response?.data?.errors) {
                    const errors = err.response.data.errors;
                    error.value = Object.values(errors).flat().join(', ');
                } else {
                    error.value = 'Erreur lors de l\'enregistrement';
                }
            } finally {
                saving.value = false;
            }
        };

        const editerDepense = (depense) => {
            ouvrirModal(depense);
        };

        const supprimerDepense = async (depense) => {
            if (!confirm(`Êtes-vous sûr de vouloir supprimer la dépense "${depense.motif}" ?`)) {
                return;
            }

            try {
                await axios.delete(`/api/depense-vendeurs/${depense.id}`);
                alert('Dépense supprimée avec succès');
                rechercher(pagination.value?.current_page || 1);
            } catch (error) {
                alert('Erreur lors de la suppression');
            }
        };

        onMounted(() => {
            rechercher();
        });

        return {
            depenses,
            loading,
            saving,
            error,
            pagination,
            showModal,
            depenseEdite,
            filters,
            nouvelleDepense,
            formatMoney,
            formatDate,
            rechercher,
            changerPage,
            ouvrirModal,
            fermerModal,
            creerDepense,
            editerDepense,
            supprimerDepense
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

.filters {
    display: flex;
    gap: 1rem;
    margin-bottom: 2rem;
}

.filter-input {
    padding: 0.75rem;
    border: 1px solid #ddd;
    border-radius: 5px;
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

.depenses-list {
    display: grid;
    gap: 1rem;
}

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
}

.btn-primary:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 20px rgba(102, 126, 234, 0.6);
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

.depense-card {
    background: white;
    padding: 1.5rem;
    border-radius: 10px;
    box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
    border-left: 4px solid #e74c3c;
    transition: transform 0.2s, box-shadow 0.2s;
}

.depense-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 15px rgba(0, 0, 0, 0.15);
}

.depense-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    margin-bottom: 1rem;
    padding-bottom: 1rem;
    border-bottom: 1px solid #eee;
}

.depense-info {
    flex: 1;
}

.depense-motif {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    margin-bottom: 0.5rem;
    font-size: 1.2rem;
}

.depense-icon {
    font-size: 1.5rem;
}

.depense-date {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    color: #7f8c8d;
    font-size: 0.9rem;
}

.date-icon {
    font-size: 1rem;
}

.depense-amount {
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
    color: #e74c3c;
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
    background: linear-gradient(135deg, #95a5a6 0%, #7f8c8d 100%);
    color: white;
    border: none;
    border-radius: 8px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.3s ease;
    box-shadow: 0 2px 8px rgba(149, 165, 166, 0.3);
}

.btn-cancel:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(149, 165, 166, 0.5);
}

.btn-cancel:active {
    transform: translateY(0);
}

.btn-submit {
    padding: 0.75rem 1.5rem;
    background: linear-gradient(135deg, #27ae60 0%, #229954 100%);
    color: white;
    border: none;
    border-radius: 8px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.3s ease;
    box-shadow: 0 4px 15px rgba(39, 174, 96, 0.4);
}

.btn-submit:hover:not(:disabled) {
    transform: translateY(-2px);
    box-shadow: 0 6px 20px rgba(39, 174, 96, 0.6);
}

.btn-submit:active:not(:disabled) {
    transform: translateY(0);
}

.btn-submit:disabled {
    opacity: 0.6;
    cursor: not-allowed;
    transform: none;
    box-shadow: 0 2px 8px rgba(39, 174, 96, 0.2);
}

.depense-actions {
    display: flex;
    gap: 0.5rem;
    margin-top: 1rem;
    padding-top: 1rem;
    border-top: 1px solid #eee;
}

.btn-edit,
.btn-delete {
    flex: 1;
    padding: 0.75rem;
    border: none;
    border-radius: 8px;
    font-size: 0.9rem;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.3s ease;
}

.btn-edit {
    background: linear-gradient(135deg, #f39c12 0%, #e67e22 100%);
    color: white;
    box-shadow: 0 2px 8px rgba(243, 156, 18, 0.3);
}

.btn-edit:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(243, 156, 18, 0.5);
}

.btn-edit:active {
    transform: translateY(0);
}

.btn-delete {
    background: linear-gradient(135deg, #e74c3c 0%, #c0392b 100%);
    color: white;
    box-shadow: 0 2px 8px rgba(231, 76, 60, 0.3);
}

.btn-delete:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(231, 76, 60, 0.5);
}

.btn-delete:active {
    transform: translateY(0);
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
    background: linear-gradient(135deg, #3498db 0%, #2980b9 100%);
    color: white;
    border: none;
    border-radius: 8px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.3s ease;
    box-shadow: 0 2px 8px rgba(52, 152, 219, 0.3);
}

.btn-pagination:hover:not(:disabled) {
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(52, 152, 219, 0.5);
}

.btn-pagination:active:not(:disabled) {
    transform: translateY(0);
}

.btn-pagination:disabled {
    opacity: 0.5;
    cursor: not-allowed;
    transform: none;
    box-shadow: none;
}

.page-info {
    font-weight: 500;
    color: #2c3e50;
}

.error-message {
    background: #fee;
    color: #c33;
    padding: 1rem;
    border-radius: 5px;
    margin-bottom: 1rem;
}
</style>

