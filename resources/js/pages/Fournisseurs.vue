<template>
    <div class="fournisseurs-page">
        <div class="page-header">
            <h1>Fournisseurs</h1>
            <button @click="showModal = true" class="btn-primary">+ Nouveau fournisseur</button>
        </div>

        <div class="filters-section">
            <div class="search-box">
                <input
                    type="text"
                    v-model="filters.search"
                    @input="rechercher"
                    placeholder="Rechercher par nom, contact, téléphone ou email..."
                    class="search-input"
                />
            </div>
            <div class="filters-row">
                <select v-model="filters.actif" @change="rechercher" class="filter-select">
                    <option value="">Tous</option>
                    <option value="1">Actifs uniquement</option>
                    <option value="0">Inactifs uniquement</option>
                </select>
            </div>
        </div>

        <div v-if="loading" class="loading">
            Chargement...
        </div>

        <div v-else-if="fournisseurs.length === 0" class="no-results">
            Aucun fournisseur trouvé
        </div>

        <div v-else class="fournisseurs-table-container">
            <table class="fournisseurs-table">
                <thead>
                    <tr>
                        <th>Code</th>
                        <th>Fournisseur</th>
                        <th @click="trier('solde')" class="sortable">
                            Solde
                            <span v-if="sortBy === 'solde'" class="sort-icon">
                                {{ sortOrder === 'asc' ? '▲' : '▼' }}
                            </span>
                        </th>
                        <th>Code TVA</th>
                        <th>Registre Commerce</th>
                        <th>Adresse</th>
                        <th>Téléphone</th>
                        <th>Email</th>
                        <th>ID</th>
                        <th class="actions-column">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <!-- Ligne de totaux juste après les en-têtes -->
                    <tr v-if="fournisseurs.length > 0" class="totals-row">
                        <td><strong>{{ totalFournisseurs }}</strong></td>
                        <td></td>
                        <td><strong>{{ formatMoney(totalSolde) }}</strong></td>
                        <td></td>
                        <td></td>
                        <td></td>
                        <td></td>
                        <td></td>
                        <td></td>
                        <td></td>
                    </tr>
                    <!-- Séparateur visuel -->
                    <tr v-if="fournisseurs.length > 0" class="separator-row">
                        <td colspan="10"></td>
                    </tr>
                    <!-- Données -->
                    <tr v-for="fournisseur in fournisseurs" :key="fournisseur.id">
                        <td>{{ fournisseur.code || '-' }}</td>
                        <td>{{ fournisseur.nom }}</td>
                        <td :class="{'solde-positif': fournisseur.solde >= 0, 'solde-negatif': fournisseur.solde < 0}">
                            {{ formatMoney(fournisseur.solde || 0) }}
                        </td>
                        <td>{{ fournisseur.code_tva || '-' }}</td>
                        <td>{{ fournisseur.registre_commerce || '-' }}</td>
                        <td>{{ fournisseur.adresse || '-' }}</td>
                        <td>{{ fournisseur.telephone || '-' }}</td>
                        <td>{{ fournisseur.email || '-' }}</td>
                        <td>{{ fournisseur.id }}</td>
                        <td class="actions-column">
                            <button @click="voirDetails(fournisseur)" class="btn-details-small">Détails</button>
                            <button @click="editerFournisseur(fournisseur)" class="btn-edit-small">Modifier</button>
                        </td>
                    </tr>
                </tbody>
            </table>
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
                <h2>{{ fournisseurEdite ? 'Modifier' : 'Nouveau' }} fournisseur</h2>
                <form @submit.prevent="sauvegarderFournisseur">
                    <div class="form-group">
                        <label>Code</label>
                        <input type="text" v-model="nouveauFournisseur.code" :disabled="!!fournisseurEdite" />
                    </div>
                    <div class="form-group">
                        <label>Nom *</label>
                        <input type="text" v-model="nouveauFournisseur.nom" required />
                    </div>
                    <div class="form-group">
                        <label>Contact</label>
                        <input type="text" v-model="nouveauFournisseur.contact" />
                    </div>
                    <div class="form-group">
                        <label>Téléphone</label>
                        <input type="text" v-model="nouveauFournisseur.telephone" />
                    </div>
                    <div class="form-group">
                        <label>Email</label>
                        <input type="email" v-model="nouveauFournisseur.email" />
                    </div>
                    <div class="form-group">
                        <label>Adresse</label>
                        <textarea v-model="nouveauFournisseur.adresse" rows="3"></textarea>
                    </div>
                    <div class="form-group">
                        <label>Code TVA</label>
                        <input type="text" v-model="nouveauFournisseur.code_tva" />
                    </div>
                    <div class="form-group">
                        <label>Registre Commerce</label>
                        <input type="text" v-model="nouveauFournisseur.registre_commerce" />
                    </div>
                    <div class="form-group">
                        <label class="checkbox-label">
                            <input type="checkbox" v-model="nouveauFournisseur.actif" />
                            Fournisseur actif
                        </label>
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

        <!-- Modal détails -->
        <div v-if="showDetailsModal && fournisseurSelectionne" class="modal-overlay" @click="fermerDetailsModal">
            <div class="modal-content large" @click.stop>
                <h2>Détails du fournisseur - {{ fournisseurSelectionne.nom }}</h2>
                <div class="details-grid">
                    <div class="detail-item">
                        <strong>Nom:</strong> {{ fournisseurSelectionne.nom }}
                    </div>
                    <div class="detail-item">
                        <strong>Contact:</strong> {{ fournisseurSelectionne.contact || 'N/A' }}
                    </div>
                    <div class="detail-item">
                        <strong>Téléphone:</strong> {{ fournisseurSelectionne.telephone || 'N/A' }}
                    </div>
                    <div class="detail-item">
                        <strong>Email:</strong> {{ fournisseurSelectionne.email || 'N/A' }}
                    </div>
                    <div class="detail-item">
                        <strong>Adresse:</strong> {{ fournisseurSelectionne.adresse || 'N/A' }}
                    </div>
                    <div class="detail-item">
                        <strong>Solde:</strong> 
                        <span :class="{'solde-positif': fournisseurSelectionne.solde >= 0, 'solde-negatif': fournisseurSelectionne.solde < 0}">
                            {{ formatMoney(fournisseurSelectionne.solde) }}
                        </span>
                    </div>
                    <div class="detail-item">
                        <strong>Statut:</strong> 
                        <span :class="['badge', fournisseurSelectionne.actif ? 'badge-success' : 'badge-danger']">
                            {{ fournisseurSelectionne.actif ? 'Actif' : 'Inactif' }}
                        </span>
                    </div>
                    <div class="detail-item" v-if="fournisseurSelectionne.bon_receptions">
                        <strong>Bons de réception:</strong> {{ fournisseurSelectionne.bon_receptions.length }}
                    </div>
                </div>
                <div class="modal-actions">
                    <button @click="fermerDetailsModal" class="btn-cancel">Fermer</button>
                </div>
            </div>
        </div>

        <!-- Modal Archive -->
        <div v-if="showArchiveModal && fournisseurArchive" class="modal-overlay" @click="fermerArchiveModal">
            <div class="modal-content xlarge" @click.stop>
                <div class="archive-header">
                    <h2>📋 Archive - {{ fournisseurArchive.fournisseur?.nom }}</h2>
                    <button @click="fermerArchiveModal" class="btn-close">×</button>
                </div>
                
                <!-- Statistiques -->
                <div class="archive-stats">
                    <div class="stat-card">
                        <div class="stat-label">Solde actuel</div>
                        <div class="stat-value solde-negatif">
                            {{ formatMoney(fournisseurArchive.statistiques?.solde_actuel || 0) }}
                        </div>
                        <div class="stat-hint">Dette envers le fournisseur</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-label">Total bons de réception</div>
                        <div class="stat-value positive">{{ formatMoney(fournisseurArchive.statistiques?.total_bons || 0) }}</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-label">Nombre de bons</div>
                        <div class="stat-value">{{ fournisseurArchive.statistiques?.nombre_bons || 0 }}</div>
                    </div>
                </div>

                <!-- Historique -->
                <div class="historique-section">
                    <h3>📜 Historique des bons de réception</h3>
                    <div v-if="loadingArchive" class="loading">Chargement de l'archive...</div>
                    <div v-else-if="fournisseurArchive.historique && fournisseurArchive.historique.length === 0" class="no-results">
                        Aucun bon de réception enregistré
                    </div>
                    <div v-else class="historique-list">
                        <div 
                            v-for="(transaction, index) in fournisseurArchive.historique" 
                            :key="`${transaction.type}-${transaction.id}`"
                            class="transaction-item transaction-bon"
                        >
                            <div class="transaction-icon">
                                📦
                            </div>
                            <div class="transaction-content">
                                <div class="transaction-header">
                                    <strong>{{ transaction.description }}</strong>
                                    <span class="transaction-montant montant-positif">
                                        +{{ formatMoney(transaction.montant) }}
                                    </span>
                                </div>
                                <div class="transaction-details">
                                    <span class="transaction-date">📅 {{ formatDate(transaction.date) }}</span>
                                    <span v-if="transaction.user">👤 {{ transaction.user.name }}</span>
                                    <span v-if="transaction.nombre_articles">
                                        📦 {{ transaction.nombre_articles }} article(s)
                                    </span>
                                </div>
                                <div v-if="transaction.notes" class="transaction-notes">
                                    📝 {{ transaction.notes }}
                                </div>
                                <div class="transaction-solde">
                                    Solde après: 
                                    <strong class="solde-negatif">
                                        {{ formatMoney(transaction.solde_apres) }}
                                    </strong>
                                </div>
                                <div v-if="transaction.details?.bon_reception_articles" class="transaction-articles">
                                    <details>
                                        <summary style="cursor: pointer; color: #3498db; margin-top: 0.5rem;">
                                            Voir les articles ({{ transaction.details.bon_reception_articles.length }})
                                        </summary>
                                        <div class="articles-list-mini">
                                            <div 
                                                v-for="item in transaction.details.bon_reception_articles" 
                                                :key="item.id"
                                                class="article-mini"
                                            >
                                                <span>{{ item.article?.designation || 'N/A' }}</span>
                                                <span>{{ item.quantite }} × {{ formatMoney(item.prix_unitaire) }} = {{ formatMoney(item.montant_total) }}</span>
                                            </div>
                                        </div>
                                    </details>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="modal-actions">
                    <button @click="fermerArchiveModal" class="btn-cancel">Fermer</button>
                </div>
            </div>
        </div>
    </div>
</template>

<script>
import { ref, computed, onMounted } from 'vue';
import axios from 'axios';

export default {
    name: 'Fournisseurs',
    setup() {
        const fournisseurs = ref([]);
        const loading = ref(false);
        const saving = ref(false);
        const error = ref('');
        const pagination = ref(null);
        const showModal = ref(false);
        const showDetailsModal = ref(false);
        const showArchiveModal = ref(false);
        const fournisseurEdite = ref(null);
        const fournisseurSelectionne = ref(null);
        const fournisseurArchive = ref(null);
        const loadingArchive = ref(false);
        const filters = ref({
            search: '',
            actif: ''
        });
        const sortBy = ref('nom');
        const sortOrder = ref('asc');
        const nouveauFournisseur = ref({
            code: '',
            nom: '',
            contact: '',
            telephone: '',
            email: '',
            adresse: '',
            code_tva: '',
            registre_commerce: '',
            actif: true
        });

        // Totaux calculés
        const totalFournisseurs = computed(() => {
            return fournisseurs.value.length;
        });

        const totalSolde = computed(() => {
            return fournisseurs.value.reduce((sum, fournisseur) => {
                const solde = parseFloat(fournisseur.solde) || 0;
                return sum + solde;
            }, 0);
        });

        const formatMoney = (amount) => {
            const numAmount = parseFloat(amount) || 0;
            return new Intl.NumberFormat('fr-FR', {
                style: 'currency',
                currency: 'TND',
                minimumFractionDigits: 2
            }).format(numAmount);
        };

        const trier = (colonne) => {
            if (sortBy.value === colonne) {
                sortOrder.value = sortOrder.value === 'asc' ? 'desc' : 'asc';
            } else {
                sortBy.value = colonne;
                sortOrder.value = 'asc';
            }
            // Trier localement les fournisseurs
            fournisseurs.value.sort((a, b) => {
                let aVal = a[colonne] || 0;
                let bVal = b[colonne] || 0;
                if (typeof aVal === 'string') {
                    aVal = aVal.toLowerCase();
                    bVal = bVal.toLowerCase();
                }
                if (sortOrder.value === 'asc') {
                    return aVal > bVal ? 1 : -1;
                } else {
                    return aVal < bVal ? 1 : -1;
                }
            });
        };

        const chargerFournisseurs = async (page = 1) => {
            loading.value = true;
            try {
                const params = {
                    page: page,
                    per_page: 50
                };

                if (filters.value.search) {
                    params.search = filters.value.search;
                }
                if (filters.value.actif !== '') {
                    params.actif = filters.value.actif;
                }

                const response = await axios.get('/api/fournisseurs', { params });
                
                if (response.data.data) {
                    fournisseurs.value = response.data.data;
                    pagination.value = {
                        current_page: response.data.current_page,
                        last_page: response.data.last_page,
                        per_page: response.data.per_page,
                        total: response.data.total
                    };
                } else {
                    fournisseurs.value = response.data;
                    pagination.value = null;
                }
            } catch (error) {
                console.error('Erreur chargement fournisseurs:', error);
                fournisseurs.value = [];
            } finally {
                loading.value = false;
            }
        };

        const rechercher = () => {
            chargerFournisseurs(1);
        };

        const changerPage = (page) => {
            chargerFournisseurs(page);
        };

        const ouvrirModal = (fournisseur = null) => {
            fournisseurEdite.value = fournisseur;
            if (fournisseur) {
                nouveauFournisseur.value = { ...fournisseur };
            } else {
                nouveauFournisseur.value = {
                    code: '',
                    nom: '',
                    contact: '',
                    telephone: '',
                    email: '',
                    adresse: '',
                    code_tva: '',
                    registre_commerce: '',
                    actif: true
                };
            }
            showModal.value = true;
            error.value = '';
        };

        const fermerModal = () => {
            showModal.value = false;
            fournisseurEdite.value = null;
            error.value = '';
        };

        const sauvegarderFournisseur = async () => {
            saving.value = true;
            error.value = '';

            try {
                if (fournisseurEdite.value) {
                    await axios.put(`/api/fournisseurs/${fournisseurEdite.value.id}`, nouveauFournisseur.value);
                } else {
                    await axios.post('/api/fournisseurs', nouveauFournisseur.value);
                }

                fermerModal();
                chargerFournisseurs(pagination.value?.current_page || 1);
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

        const editerFournisseur = (fournisseur) => {
            ouvrirModal(fournisseur);
        };

        const voirDetails = async (fournisseur) => {
            try {
                const response = await axios.get(`/api/fournisseurs/${fournisseur.id}`);
                fournisseurSelectionne.value = response.data;
                showDetailsModal.value = true;
            } catch (error) {
                console.error('Erreur chargement détails:', error);
            }
        };

        const fermerDetailsModal = () => {
            showDetailsModal.value = false;
            fournisseurSelectionne.value = null;
        };

        const voirArchive = async (fournisseur) => {
            loadingArchive.value = true;
            showArchiveModal.value = true;
            try {
                const response = await axios.get(`/api/fournisseurs/${fournisseur.id}/archive`);
                fournisseurArchive.value = response.data;
            } catch (error) {
                console.error('Erreur chargement archive:', error);
                alert('Erreur lors du chargement de l\'archive');
            } finally {
                loadingArchive.value = false;
            }
        };

        const fermerArchiveModal = () => {
            showArchiveModal.value = false;
            fournisseurArchive.value = null;
        };

        const formatDate = (date) => {
            return new Date(date).toLocaleDateString('fr-FR', {
                year: 'numeric',
                month: '2-digit',
                day: '2-digit'
            });
        };

        const supprimerFournisseur = async (fournisseur) => {
            if (!confirm(`Êtes-vous sûr de vouloir supprimer le fournisseur "${fournisseur.nom}" ?`)) {
                return;
            }

            try {
                await axios.delete(`/api/fournisseurs/${fournisseur.id}`);
                alert('Fournisseur supprimé avec succès');
                chargerFournisseurs(pagination.value?.current_page || 1);
            } catch (error) {
                alert('Erreur lors de la suppression');
            }
        };

        onMounted(() => {
            chargerFournisseurs();
        });

        return {
            fournisseurs,
            loading,
            saving,
            error,
            pagination,
            sortBy,
            sortOrder,
            totalFournisseurs,
            totalSolde,
            showModal,
            showDetailsModal,
            showArchiveModal,
            fournisseurEdite,
            fournisseurSelectionne,
            fournisseurArchive,
            loadingArchive,
            filters,
            nouveauFournisseur,
            formatMoney,
            formatDate,
            trier,
            chargerFournisseurs,
            rechercher,
            changerPage,
            ouvrirModal,
            fermerModal,
            sauvegarderFournisseur,
            editerFournisseur,
            voirDetails,
            fermerDetailsModal,
            voirArchive,
            fermerArchiveModal,
            supprimerFournisseur
        };
    }
}
</script>

<style scoped>
.fournisseurs-page {
    max-width: 1400px;
    margin: 0 auto;
}

.page-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 2rem;
}

.btn-primary {
    padding: 0.75rem 1.5rem;
    background: #3498db;
    color: white;
    border: none;
    border-radius: 5px;
    font-weight: 600;
    cursor: pointer;
    transition: background 0.3s;
}

.btn-primary:hover {
    background: #2980b9;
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
    align-items: center;
}

.filter-select {
    padding: 0.5rem;
    border: 1px solid #ddd;
    border-radius: 5px;
    font-size: 0.9rem;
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

.fournisseurs-table-container {
    background: white;
    border-radius: 10px;
    box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
    overflow-x: auto;
}

.fournisseurs-table {
    width: 100%;
    border-collapse: collapse;
    min-width: 1200px;
}

.fournisseurs-table thead {
    background: #3498db;
    color: white;
}

.fournisseurs-table th {
    padding: 1rem;
    text-align: left;
    font-weight: 600;
    white-space: nowrap;
    border-right: 1px solid rgba(255, 255, 255, 0.2);
}

.fournisseurs-table th:last-child {
    border-right: none;
}

.fournisseurs-table th.sortable {
    cursor: pointer;
    user-select: none;
    position: relative;
    padding-right: 2rem;
}

.fournisseurs-table th.sortable:hover {
    background: #2980b9;
}

.sort-icon {
    position: absolute;
    right: 0.5rem;
    font-size: 0.8rem;
}

.fournisseurs-table tbody tr {
    border-bottom: 1px solid #eee;
}

.fournisseurs-table tbody tr:hover {
    background: #f8f9fa;
}

.fournisseurs-table tbody .totals-row {
    background: #ecf0f1;
    border-top: 2px solid #3498db;
    border-bottom: 2px solid #3498db;
    font-weight: bold;
}

.fournisseurs-table tbody .totals-row:hover {
    background: #d5dbdb;
}

.fournisseurs-table tbody .totals-row td {
    padding: 1rem;
    border-right: 1px solid #bdc3c7;
    font-size: 1.05rem;
    font-weight: bold;
}

.fournisseurs-table tbody .separator-row {
    height: 3px;
    background: #3498db;
    padding: 0;
}

.fournisseurs-table tbody .separator-row td {
    padding: 0;
    border: none;
    height: 3px;
}

.fournisseurs-table td {
    padding: 0.75rem 1rem;
    border-right: 1px solid #eee;
}

.fournisseurs-table td:last-child {
    border-right: none;
}

.actions-column {
    text-align: center;
    width: 150px;
}

.btn-details-small,
.btn-edit-small {
    padding: 0.4rem 0.8rem;
    margin: 0 0.25rem;
    border: none;
    border-radius: 4px;
    cursor: pointer;
    font-size: 0.85rem;
}

.btn-details-small {
    background: #3498db;
    color: white;
}

.btn-details-small:hover {
    background: #2980b9;
}

.btn-edit-small {
    background: #f39c12;
    color: white;
}

.btn-edit-small:hover {
    background: #e67e22;
}

.solde-positif {
    color: #27ae60;
}

.solde-negatif {
    color: #e74c3c;
}

.badge {
    padding: 0.25rem 0.75rem;
    border-radius: 20px;
    font-size: 0.8rem;
    font-weight: 600;
}

.badge-success {
    background: #27ae60;
    color: white;
}

.badge-danger {
    background: #e74c3c;
    color: white;
}

.fournisseur-details {
    margin-bottom: 1rem;
    color: #555;
}

.fournisseur-details div {
    margin-bottom: 0.5rem;
}

.fournisseur-actions {
    display: flex;
    gap: 0.5rem;
}

.btn-details,
.btn-edit,
.btn-delete {
    flex: 1;
    padding: 0.5rem;
    border: none;
    border-radius: 5px;
    font-size: 0.9rem;
    cursor: pointer;
    transition: background 0.3s;
}

.btn-details {
    background: #3498db;
    color: white;
}

.btn-details:hover {
    background: #2980b9;
}

.btn-edit {
    background: #f39c12;
    color: white;
}

.btn-edit:hover {
    background: #e67e22;
}

.btn-delete {
    background: #e74c3c;
    color: white;
}

.btn-delete:hover {
    background: #c0392b;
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
    max-height: 90vh;
    overflow-y: auto;
}

.modal-content.large {
    max-width: 700px;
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
    font-size: 1rem;
}

.checkbox-label {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    cursor: pointer;
}

.error-message {
    background: #fee;
    color: #c33;
    padding: 1rem;
    border-radius: 5px;
    margin-bottom: 1rem;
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

.btn-submit:disabled {
    opacity: 0.6;
    cursor: not-allowed;
}

.details-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 1rem;
    margin-bottom: 1rem;
}

.detail-item {
    padding: 0.75rem;
    background: #f8f9fa;
    border-radius: 5px;
}

.btn-archive {
    flex: 1;
    padding: 0.5rem;
    background: #9b59b6;
    color: white;
    border: none;
    border-radius: 5px;
    font-size: 0.9rem;
    cursor: pointer;
    transition: background 0.3s;
}

.btn-archive:hover {
    background: #8e44ad;
}

.modal-content.xlarge {
    max-width: 900px;
    max-height: 95vh;
}

.archive-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 1.5rem;
    padding-bottom: 1rem;
    border-bottom: 2px solid #eee;
}

.archive-header h2 {
    margin: 0;
}

.btn-close {
    background: #e74c3c;
    color: white;
    border: none;
    width: 35px;
    height: 35px;
    border-radius: 50%;
    font-size: 24px;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    line-height: 1;
}

.btn-close:hover {
    background: #c0392b;
}

.archive-stats {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
    gap: 1rem;
    margin-bottom: 2rem;
}

.stat-card {
    background: #f8f9fa;
    padding: 1rem;
    border-radius: 8px;
    text-align: center;
}

.stat-label {
    font-size: 0.85rem;
    color: #7f8c8d;
    margin-bottom: 0.5rem;
}

.stat-value {
    font-size: 1.3rem;
    font-weight: bold;
}

.stat-value.positive {
    color: #27ae60;
}

.stat-value.negative {
    color: #e74c3c;
}

.stat-hint {
    font-size: 0.75rem;
    color: #95a5a6;
    margin-top: 0.25rem;
}

.historique-section {
    margin-top: 2rem;
}

.historique-section h3 {
    margin-bottom: 1rem;
}

.historique-list {
    max-height: 500px;
    overflow-y: auto;
    border: 1px solid #ddd;
    border-radius: 8px;
    padding: 0.5rem;
}

.transaction-item {
    display: flex;
    gap: 1rem;
    padding: 1rem;
    margin-bottom: 0.5rem;
    background: white;
    border-radius: 8px;
    border-left: 4px solid #3498db;
    transition: transform 0.2s;
}

.transaction-item:hover {
    transform: translateX(5px);
}

.transaction-item.transaction-bon {
    border-left-color: #3498db;
}

.transaction-icon {
    font-size: 1.5rem;
}

.transaction-content {
    flex: 1;
}

.transaction-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 0.5rem;
}

.transaction-montant {
    font-weight: bold;
    font-size: 1.1rem;
}

.montant-positif {
    color: #e74c3c;
}

.montant-negatif {
    color: #27ae60;
}

.transaction-details {
    display: flex;
    gap: 1rem;
    flex-wrap: wrap;
    font-size: 0.9rem;
    color: #7f8c8d;
    margin-bottom: 0.5rem;
}

.transaction-notes {
    font-size: 0.9rem;
    color: #555;
    font-style: italic;
    margin-bottom: 0.5rem;
}

.transaction-solde {
    font-size: 0.85rem;
    color: #7f8c8d;
    margin-top: 0.5rem;
}

.transaction-articles {
    margin-top: 0.5rem;
}

.articles-list-mini {
    margin-top: 0.5rem;
    padding: 0.5rem;
    background: #f8f9fa;
    border-radius: 5px;
}

.article-mini {
    display: flex;
    justify-content: space-between;
    padding: 0.25rem 0;
    font-size: 0.85rem;
    border-bottom: 1px dotted #ddd;
}

.article-mini:last-child {
    border-bottom: none;
}

/* Responsive Design */
@media (max-width: 1200px) {
    .fournisseurs-table {
        font-size: 0.9rem;
    }

    .fournisseurs-table th,
    .fournisseurs-table td {
        padding: 0.5rem 0.75rem;
    }
}

@media (max-width: 768px) {
    .fournisseurs-page {
        padding: 1rem;
    }

    .page-header {
        flex-direction: column;
        gap: 1rem;
        align-items: stretch;
    }

    .filters-section {
        flex-direction: column;
        gap: 1rem;
    }

    .search-box {
        width: 100%;
    }

    .search-input {
        width: 100%;
    }

    .filters-row {
        width: 100%;
    }

    .filter-select {
        width: 100%;
    }

    .fournisseurs-table-container {
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
    }

    .fournisseurs-table {
        min-width: 1000px;
        font-size: 0.85rem;
    }

    .fournisseurs-table th,
    .fournisseurs-table td {
        padding: 0.5rem;
        white-space: nowrap;
    }

    .modal-content.large {
        max-width: 95%;
        padding: 1rem;
    }
}

@media (max-width: 480px) {
    .fournisseurs-page {
        padding: 0.5rem;
    }

    .page-header h1 {
        font-size: 1.5rem;
    }

    .fournisseurs-table {
        min-width: 900px;
        font-size: 0.75rem;
    }

    .fournisseurs-table th,
    .fournisseurs-table td {
        padding: 0.4rem;
    }

    .btn-details-small,
    .btn-edit-small {
        padding: 0.3rem 0.5rem;
        font-size: 0.75rem;
        margin: 0.1rem;
    }

    .modal-content {
        padding: 1rem;
        max-width: 95%;
    }
}
</style>
