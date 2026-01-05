<template>
    <div class="vendeurs-page">
        <div class="page-header">
            <h1>Gestion des Vendeurs</h1>
            <button @click="ouvrirModal()" class="btn-primary">+ Nouveau vendeur</button>
        </div>

        <!-- Formulaire de création/édition -->
        <div class="form-section">
            <div class="form-row">
                <div class="form-group">
                    <label>Nom Prénom *</label>
                    <input 
                        type="text" 
                        v-model="nouveauVendeur.name" 
                        placeholder="Nom et prénom"
                        class="form-input"
                    />
                </div>
                <div class="form-group">
                    <label>Fonction</label>
                    <input 
                        type="text" 
                        v-model="nouveauVendeur.fonction" 
                        placeholder="Fonction"
                        class="form-input"
                    />
                </div>
                <div class="form-group">
                    <label>Site</label>
                    <select v-model="nouveauVendeur.site" class="form-select">
                        <option value="">Sélectionner un site</option>
                        <option value="ADM">ADM</option>
                        <option value="SITE1">Site 1</option>
                        <option value="SITE2">Site 2</option>
                    </select>
                </div>
                <div class="form-actions">
                    <button @click="sauvegarderVendeur" class="btn-save" :disabled="saving">
                        💾 {{ saving ? 'Enregistrement...' : 'Enregistrer' }}
                    </button>
                    <button @click="annulerForm" class="btn-cancel-form">✕</button>
                </div>
            </div>
        </div>

        <!-- Recherche -->
        <div class="search-section">
            <input
                type="text"
                v-model="filters.search"
                @input="rechercher"
                placeholder="Recherche multi-colonnes..."
                class="search-input"
            />
            <select v-model="filters.role" @change="rechercher" class="filter-select">
                <option value="">Tous les rôles</option>
                <option value="admin">Administrateur</option>
                <option value="vendeur">Vendeur</option>
            </select>
        </div>

        <!-- Tableau des vendeurs -->
        <div v-if="loading" class="loading">
            Chargement...
        </div>

        <div v-else-if="vendeurs.length === 0" class="no-results">
            Aucun vendeur trouvé
        </div>

        <div v-else class="table-container">
            <table class="vendeurs-table">
                <thead>
                    <tr>
                        <th>
                            Nom Prénom
                            <span class="sort-icon">ABC</span>
                        </th>
                        <th>
                            Fonction
                            <span class="sort-icon">ABC</span>
                        </th>
                        <th>Email</th>
                        <th>Rôle</th>
                        <th>Site</th>
                        <th>Ventes</th>
                        <th>Total Ventes</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="vendeur in vendeurs" :key="vendeur.id">
                        <td>{{ vendeur.name }}</td>
                        <td>{{ vendeur.fonction || '-' }}</td>
                        <td>{{ vendeur.email }}</td>
                        <td>
                            <span :class="['badge', vendeur.role === 'admin' ? 'badge-admin' : 'badge-vendeur']">
                                {{ vendeur.role === 'admin' ? 'Admin' : 'Vendeur' }}
                            </span>
                        </td>
                        <td>{{ vendeur.site || '-' }}</td>
                        <td>{{ vendeur.nombre_ventes || 0 }}</td>
                        <td>{{ formatMoney(vendeur.total_ventes || 0) }}</td>
                        <td class="actions-cell">
                            <button @click="editerVendeur(vendeur)" class="btn-edit-small" title="Modifier">
                                ✏️
                            </button>
                            <button @click="supprimerVendeur(vendeur)" class="btn-delete-small" title="Supprimer">
                                🗑️
                            </button>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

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

        <!-- Modal édition complète -->
        <div v-if="showEditModal && vendeurEdite" class="modal-overlay" @click="fermerEditModal">
            <div class="modal-content" @click.stop>
                <div class="modal-header">
                    <h2>{{ vendeurEdite.id ? 'Modifier' : 'Nouveau' }} vendeur</h2>
                    <button @click="fermerEditModal" class="btn-close">×</button>
                </div>
                <form @submit.prevent="sauvegarderVendeurModal">
                    <div class="form-group">
                        <label>Nom Prénom *</label>
                        <input type="text" v-model="vendeurEdite.name" required />
                    </div>
                    <div class="form-group">
                        <label>Email *</label>
                        <input type="email" v-model="vendeurEdite.email" required />
                    </div>
                    <div class="form-group">
                        <label>Fonction</label>
                        <input type="text" v-model="vendeurEdite.fonction" placeholder="Fonction du vendeur" />
                    </div>
                    <div class="form-group">
                        <label>Site</label>
                        <select v-model="vendeurEdite.site">
                            <option value="">Sélectionner un site</option>
                            <option value="ADM">ADM</option>
                            <option value="SITE1">Site 1</option>
                            <option value="SITE2">Site 2</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Rôle *</label>
                        <select v-model="vendeurEdite.role" required>
                            <option value="vendeur">Vendeur</option>
                            <option value="admin">Administrateur</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>{{ vendeurEdite.id ? 'Nouveau mot de passe (laisser vide pour ne pas changer)' : 'Mot de passe' }} *</label>
                        <input 
                            type="password" 
                            v-model="vendeurEdite.password" 
                            :required="!vendeurEdite.id"
                            :placeholder="vendeurEdite.id ? 'Laisser vide pour ne pas changer' : 'Mot de passe'"
                        />
                    </div>
                    <div v-if="error" class="error-message">{{ error }}</div>
                    <div class="modal-actions">
                        <button type="button" @click="fermerEditModal" class="btn-cancel">Annuler</button>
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
    name: 'Vendeurs',
    setup() {
        const vendeurs = ref([]);
        const loading = ref(false);
        const saving = ref(false);
        const error = ref('');
        const pagination = ref(null);
        const showEditModal = ref(false);
        const vendeurEdite = ref(null);
        const filters = ref({
            search: '',
            role: ''
        });
        const nouveauVendeur = ref({
            name: '',
            email: '',
            password: '',
            role: 'vendeur',
            fonction: '',
            site: ''
        });

        const formatMoney = (amount) => {
            return new Intl.NumberFormat('fr-FR', {
                style: 'currency',
                currency: 'TND'
            }).format(amount || 0);
        };

        const chargerVendeurs = async (page = 1) => {
            loading.value = true;
            try {
                const params = {
                    page: page,
                    per_page: 20
                };

                if (filters.value.search) {
                    params.search = filters.value.search;
                }
                if (filters.value.role) {
                    params.role = filters.value.role;
                }

                const response = await axios.get('/api/users', { params });
                
                if (response.data.data) {
                    vendeurs.value = response.data.data;
                    pagination.value = {
                        current_page: response.data.current_page,
                        last_page: response.data.last_page,
                        per_page: response.data.per_page,
                        total: response.data.total
                    };
                } else {
                    vendeurs.value = response.data;
                    pagination.value = null;
                }
            } catch (error) {
                console.error('Erreur chargement vendeurs:', error);
                vendeurs.value = [];
            } finally {
                loading.value = false;
            }
        };

        const rechercher = () => {
            chargerVendeurs(1);
        };

        const changerPage = (page) => {
            chargerVendeurs(page);
        };

        const ouvrirModal = (vendeur = null) => {
            if (vendeur) {
                vendeurEdite.value = { ...vendeur, password: '' };
            } else {
                vendeurEdite.value = {
                    name: '',
                    email: '',
                    password: '',
                    role: 'vendeur',
                    fonction: null,
                    site: null
                };
            }
            showEditModal.value = true;
            error.value = '';
        };

        const fermerEditModal = () => {
            showEditModal.value = false;
            vendeurEdite.value = null;
            error.value = '';
        };

        const sauvegarderVendeur = async () => {
            if (!nouveauVendeur.value.name || !nouveauVendeur.value.email) {
                alert('Veuillez remplir au moins le nom et l\'email');
                return;
            }

            saving.value = true;
            error.value = '';

            try {
                const data = {
                    name: nouveauVendeur.value.name,
                    email: nouveauVendeur.value.email,
                    role: nouveauVendeur.value.role || 'vendeur',
                    password: nouveauVendeur.value.password || 'password123',
                    fonction: nouveauVendeur.value.fonction || null,
                    site: nouveauVendeur.value.site || null,
                };

                await axios.post('/api/users', data);
                
                // Réinitialiser le formulaire
                nouveauVendeur.value = {
                    name: '',
                    email: '',
                    password: '',
                    role: 'vendeur',
                    fonction: '',
                    site: ''
                };
                
                chargerVendeurs(pagination.value?.current_page || 1);
                alert('Vendeur créé avec succès');
            } catch (err) {
                if (err.response?.data?.message) {
                    error.value = err.response.data.message;
                    alert(error.value);
                } else if (err.response?.data?.errors) {
                    const errors = err.response.data.errors;
                    error.value = Object.values(errors).flat().join(', ');
                    alert(error.value);
                } else {
                    error.value = 'Erreur lors de l\'enregistrement';
                    alert(error.value);
                }
            } finally {
                saving.value = false;
            }
        };

        const sauvegarderVendeurModal = async () => {
            saving.value = true;
            error.value = '';

            try {
                const data = {
                    name: vendeurEdite.value.name,
                    email: vendeurEdite.value.email,
                    role: vendeurEdite.value.role,
                    fonction: vendeurEdite.value.fonction || null,
                    site: vendeurEdite.value.site || null,
                };

                if (vendeurEdite.value.password) {
                    data.password = vendeurEdite.value.password;
                }

                if (vendeurEdite.value.id) {
                    await axios.put(`/api/users/${vendeurEdite.value.id}`, data);
                } else {
                    if (!vendeurEdite.value.password) {
                        alert('Le mot de passe est requis pour un nouvel utilisateur');
                        return;
                    }
                    data.password = vendeurEdite.value.password;
                    await axios.post('/api/users', data);
                }

                fermerEditModal();
                chargerVendeurs(pagination.value?.current_page || 1);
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

        const editerVendeur = (vendeur) => {
            ouvrirModal(vendeur);
        };

        const supprimerVendeur = async (vendeur) => {
            if (!confirm(`Êtes-vous sûr de vouloir supprimer le vendeur "${vendeur.name}" ?`)) {
                return;
            }

            try {
                await axios.delete(`/api/users/${vendeur.id}`);
                alert('Vendeur supprimé avec succès');
                chargerVendeurs(pagination.value?.current_page || 1);
            } catch (error) {
                if (error.response?.data?.message) {
                    alert(error.response.data.message);
                } else {
                    alert('Erreur lors de la suppression');
                }
            }
        };

        const annulerForm = () => {
            nouveauVendeur.value = {
                name: '',
                email: '',
                password: '',
                role: 'vendeur',
                fonction: '',
                site: ''
            };
        };

        onMounted(() => {
            chargerVendeurs();
        });

        return {
            vendeurs,
            loading,
            saving,
            error,
            pagination,
            showEditModal,
            vendeurEdite,
            filters,
            nouveauVendeur,
            formatMoney,
            rechercher,
            changerPage,
            ouvrirModal,
            fermerEditModal,
            sauvegarderVendeur,
            sauvegarderVendeurModal,
            editerVendeur,
            supprimerVendeur,
            annulerForm
        };
    }
}
</script>

<style scoped>
.vendeurs-page {
    max-width: 1400px;
    margin: 0 auto;
    padding: 2rem;
}

.page-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 2rem;
}

.page-header h1 {
    font-size: 2rem;
    color: #2c3e50;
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

.form-section {
    background: white;
    padding: 1.5rem;
    border-radius: 10px;
    margin-bottom: 2rem;
    box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
}

.form-row {
    display: grid;
    grid-template-columns: 2fr 2fr 1.5fr auto;
    gap: 1rem;
    align-items: end;
}

.form-group {
    display: flex;
    flex-direction: column;
}

.form-group label {
    font-weight: 600;
    margin-bottom: 0.5rem;
    color: #2c3e50;
    font-size: 0.9rem;
}

.form-input,
.form-select {
    padding: 0.75rem;
    border: 2px solid #ddd;
    border-radius: 5px;
    font-size: 1rem;
    transition: border-color 0.3s;
}

.form-input:focus,
.form-select:focus {
    outline: none;
    border-color: #3498db;
}

.form-actions {
    display: flex;
    gap: 0.5rem;
}

.btn-save {
    padding: 0.75rem 1.5rem;
    background: #27ae60;
    color: white;
    border: none;
    border-radius: 5px;
    cursor: pointer;
    font-weight: 600;
    transition: background 0.3s;
}

.btn-save:hover:not(:disabled) {
    background: #229954;
}

.btn-save:disabled {
    opacity: 0.6;
    cursor: not-allowed;
}

.btn-cancel-form {
    padding: 0.75rem;
    background: #e74c3c;
    color: white;
    border: none;
    border-radius: 5px;
    cursor: pointer;
    font-size: 1.2rem;
    transition: background 0.3s;
}

.btn-cancel-form:hover {
    background: #c0392b;
}

.search-section {
    display: flex;
    gap: 1rem;
    margin-bottom: 1.5rem;
    background: white;
    padding: 1rem;
    border-radius: 10px;
    box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
}

.search-input {
    flex: 1;
    padding: 0.75rem;
    border: 2px solid #ddd;
    border-radius: 5px;
    font-size: 1rem;
    transition: border-color 0.3s;
}

.search-input:focus {
    outline: none;
    border-color: #3498db;
}

.filter-select {
    padding: 0.75rem;
    border: 2px solid #ddd;
    border-radius: 5px;
    font-size: 1rem;
    min-width: 150px;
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

.table-container {
    background: white;
    border-radius: 10px;
    overflow: hidden;
    box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
    margin-bottom: 2rem;
}

.vendeurs-table {
    width: 100%;
    border-collapse: collapse;
}

.vendeurs-table thead {
    background: #3498db;
    color: white;
}

.vendeurs-table th {
    padding: 1rem;
    text-align: left;
    font-weight: 600;
    position: relative;
}

.sort-icon {
    display: inline-block;
    margin-left: 0.5rem;
    font-size: 0.75rem;
    background: rgba(255, 255, 255, 0.2);
    padding: 0.15rem 0.3rem;
    border-radius: 3px;
    cursor: pointer;
}

.vendeurs-table tbody tr {
    border-bottom: 1px solid #eee;
    transition: background 0.2s;
}

.vendeurs-table tbody tr:hover {
    background: #f8f9fa;
}

.vendeurs-table td {
    padding: 1rem;
}

.badge {
    padding: 0.25rem 0.75rem;
    border-radius: 20px;
    font-size: 0.8rem;
    font-weight: 600;
    display: inline-block;
}

.badge-admin {
    background: #e74c3c;
    color: white;
}

.badge-vendeur {
    background: #27ae60;
    color: white;
}

.actions-cell {
    display: flex;
    gap: 0.5rem;
}

.btn-edit-small,
.btn-delete-small {
    padding: 0.5rem;
    border: none;
    border-radius: 5px;
    cursor: pointer;
    font-size: 1rem;
    transition: transform 0.2s;
}

.btn-edit-small:hover {
    background: #f39c12;
    transform: scale(1.1);
}

.btn-delete-small:hover {
    background: #e74c3c;
    transform: scale(1.1);
}

.pagination {
    display: flex;
    justify-content: center;
    align-items: center;
    gap: 1rem;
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

.modal-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 1.5rem;
    padding-bottom: 1rem;
    border-bottom: 2px solid #eee;
}

.modal-header h2 {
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

.form-group {
    margin-bottom: 1.5rem;
}

.form-group label {
    display: block;
    margin-bottom: 0.5rem;
    font-weight: 500;
}

.form-group input,
.form-group select {
    width: 100%;
    padding: 0.75rem;
    border: 1px solid #ddd;
    border-radius: 5px;
    font-size: 1rem;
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
    font-weight: 600;
}

.btn-submit:disabled {
    opacity: 0.6;
    cursor: not-allowed;
}
</style>

