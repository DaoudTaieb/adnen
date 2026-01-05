<template>
    <div class="clients-page">
        <div class="page-header">
            <h1>Clients</h1>
            <button @click="showModal = true" class="btn-primary">+ Nouveau client</button>
        </div>

        <div class="filters-section">
            <div class="search-box">
                <input
                    type="text"
                    v-model="filters.search"
                    @input="rechercher"
                    placeholder="Rechercher par nom, prénom, téléphone ou email..."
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

        <div v-else-if="clients.length === 0" class="no-results">
            Aucun client trouvé
        </div>

        <div v-else class="clients-list">
            <div v-for="client in clients" :key="client.id" class="client-card">
                <div class="client-header">
                    <div>
                        <h3>{{ client.nom_complet || client.nom }}</h3>
                        <span :class="['badge', client.actif ? 'badge-success' : 'badge-danger']">
                            {{ client.actif ? 'Actif' : 'Inactif' }}
                        </span>
                    </div>
                    <div class="client-solde" :class="{'solde-positif': client.solde >= 0, 'solde-negatif': client.solde < 0}">
                        {{ formatMoney(client.solde) }}
                    </div>
                </div>
                <div class="client-details">
                    <div v-if="client.telephone">
                        <strong>📞</strong> {{ client.telephone }}
                    </div>
                    <div v-if="client.email">
                        <strong>✉️</strong> {{ client.email }}
                    </div>
                    <div v-if="client.adresse">
                        <strong>📍</strong> {{ client.adresse }}
                    </div>
                </div>
                <div class="client-actions">
                    <button @click="voirDetails(client)" class="btn-details">Détails</button>
                    <button @click="voirArchive(client)" class="btn-archive">📋 Archive</button>
                    <button @click="editerClient(client)" class="btn-edit">Modifier</button>
                    <button @click="supprimerClient(client)" class="btn-delete">Supprimer</button>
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
            <div class="modal-content large" @click.stop>
                <h2>{{ clientEdite ? 'Modifier' : 'Nouveau' }} client</h2>
                <form @submit.prevent="sauvegarderClient" class="client-form">
                    <div class="form-sections">
                        <!-- Section Informations de base -->
                        <div class="form-section">
                            <h3>Informations de base</h3>
                            <div class="form-grid">
                                <div class="form-group">
                                    <label>Code</label>
                                    <input type="text" v-model="nouveauClient.code" :disabled="!!clientEdite" />
                                </div>
                                <div class="form-group">
                                    <label>Raison Social</label>
                                    <input type="text" v-model="nouveauClient.raison_social" />
                                </div>
                                <div class="form-group">
                                    <label>Nom *</label>
                                    <input type="text" v-model="nouveauClient.nom" required />
                                </div>
                                <div class="form-group">
                                    <label>Prénom</label>
                                    <input type="text" v-model="nouveauClient.prenom" />
                                </div>
                            </div>
                        </div>

                        <!-- Section Contact -->
                        <div class="form-section">
                            <h3>Contact</h3>
                            <div class="form-grid">
                                <div class="form-group">
                                    <label>Téléphone</label>
                                    <input type="text" v-model="nouveauClient.telephone" />
                                </div>
                                <div class="form-group">
                                    <label>Fax</label>
                                    <input type="text" v-model="nouveauClient.fax" />
                                </div>
                                <div class="form-group">
                                    <label>Email</label>
                                    <input type="email" v-model="nouveauClient.email" />
                                </div>
                                <div class="form-group">
                                    <label>Ville</label>
                                    <input type="text" v-model="nouveauClient.ville" />
                                </div>
                            </div>
                            <div class="form-group full-width">
                                <label>Adresse</label>
                                <textarea v-model="nouveauClient.adresse" rows="2"></textarea>
                            </div>
                            <div class="form-group full-width">
                                <label>Adresse Facturation</label>
                                <textarea v-model="nouveauClient.adresse_facturation" rows="2"></textarea>
                            </div>
                            <div class="form-group full-width">
                                <label>Adresse Livraison</label>
                                <textarea v-model="nouveauClient.adresse_livraison" rows="2"></textarea>
                            </div>
                        </div>

                        <!-- Section Commercial -->
                        <div class="form-section">
                            <h3>Informations commerciales</h3>
                            <div class="form-grid">
                                <div class="form-group">
                                    <label>Tarif</label>
                                    <input type="text" v-model="nouveauClient.tarif" />
                                </div>
                                <div class="form-group">
                                    <label>Famille</label>
                                    <input type="text" v-model="nouveauClient.famille" />
                                </div>
                                <div class="form-group">
                                    <label>%Rcm</label>
                                    <input type="number" v-model.number="nouveauClient.pourcentage_rcm" step="0.01" min="0" max="100" />
                                </div>
                                <div class="form-group">
                                    <label>Code TVA</label>
                                    <input type="text" v-model="nouveauClient.code_tva" />
                                </div>
                                <div class="form-group">
                                    <label>En cours</label>
                                    <input type="number" v-model.number="nouveauClient.en_cours" step="0.01" min="0" />
                                </div>
                                <div class="form-group">
                                    <label>Solde Dép</label>
                                    <input type="number" v-model.number="nouveauClient.solde_dep" step="0.01" min="0" />
                                </div>
                            </div>
                        </div>

                        <!-- Section Fidélité -->
                        <div class="form-section">
                            <h3>Fidélité</h3>
                            <div class="form-grid">
                                <div class="form-group">
                                    <label>Fidélité</label>
                                    <input type="number" v-model.number="nouveauClient.fidelite" min="0" />
                                </div>
                                <div class="form-group">
                                    <label>Cumul Fidélité</label>
                                    <input type="number" v-model.number="nouveauClient.cumul_fidelite" min="0" />
                                </div>
                                <div class="form-group">
                                    <label>Date S.D</label>
                                    <input type="date" v-model="nouveauClient.date_sd" />
                                </div>
                                <div class="form-group">
                                    <label>R.Commerce</label>
                                    <input type="text" v-model="nouveauClient.registre_commerce" />
                                </div>
                            </div>
                        </div>

                        <!-- Section Statut -->
                        <div class="form-section">
                            <h3>Statut</h3>
                            <div class="form-grid">
                                <div class="form-group">
                                    <label class="checkbox-label">
                                        <input type="checkbox" v-model="nouveauClient.actif" />
                                        Client actif
                                    </label>
                                </div>
                                <div class="form-group">
                                    <label class="checkbox-label">
                                        <input type="checkbox" v-model="nouveauClient.bloquer" />
                                        Bloquer
                                    </label>
                                </div>
                            </div>
                        </div>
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
        <div v-if="showDetailsModal && clientSelectionne" class="modal-overlay" @click="fermerDetailsModal">
            <div class="modal-content large" @click.stop>
                <h2>Détails du client - {{ clientSelectionne.nom_complet || clientSelectionne.nom }}</h2>
                <div class="details-sections">
                    <!-- Section Informations de base -->
                    <div class="details-section">
                        <h3>Informations de base</h3>
                        <div class="details-grid">
                            <div class="detail-item">
                                <strong>Code:</strong> {{ clientSelectionne.code || 'N/A' }}
                            </div>
                            <div class="detail-item">
                                <strong>Raison Social:</strong> {{ clientSelectionne.raison_social || 'N/A' }}
                            </div>
                            <div class="detail-item">
                                <strong>Nom:</strong> {{ clientSelectionne.nom }}
                            </div>
                            <div class="detail-item">
                                <strong>Prénom:</strong> {{ clientSelectionne.prenom || 'N/A' }}
                            </div>
                            <div class="detail-item">
                                <strong>Statut:</strong> 
                                <span :class="['badge', clientSelectionne.actif ? 'badge-success' : 'badge-danger']">
                                    {{ clientSelectionne.actif ? 'Actif' : 'Inactif' }}
                                </span>
                            </div>
                            <div class="detail-item">
                                <strong>Bloquer:</strong> 
                                <span :class="['badge', clientSelectionne.bloquer ? 'badge-danger' : 'badge-success']">
                                    {{ clientSelectionne.bloquer ? 'Oui' : 'Non' }}
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- Section Contact -->
                    <div class="details-section">
                        <h3>Contact</h3>
                        <div class="details-grid">
                            <div class="detail-item">
                                <strong>Téléphone:</strong> {{ clientSelectionne.telephone || 'N/A' }}
                            </div>
                            <div class="detail-item">
                                <strong>Fax:</strong> {{ clientSelectionne.fax || 'N/A' }}
                            </div>
                            <div class="detail-item">
                                <strong>Email:</strong> {{ clientSelectionne.email || 'N/A' }}
                            </div>
                            <div class="detail-item">
                                <strong>Ville:</strong> {{ clientSelectionne.ville || 'N/A' }}
                            </div>
                            <div class="detail-item full-width">
                                <strong>Adresse:</strong> {{ clientSelectionne.adresse || 'N/A' }}
                            </div>
                            <div class="detail-item full-width">
                                <strong>Adresse Facturation:</strong> {{ clientSelectionne.adresse_facturation || 'N/A' }}
                            </div>
                            <div class="detail-item full-width">
                                <strong>Adresse Livraison:</strong> {{ clientSelectionne.adresse_livraison || 'N/A' }}
                            </div>
                        </div>
                    </div>

                    <!-- Section Commercial -->
                    <div class="details-section">
                        <h3>Informations commerciales</h3>
                        <div class="details-grid">
                            <div class="detail-item">
                                <strong>Solde:</strong> 
                                <span :class="{'solde-positif': clientSelectionne.solde >= 0, 'solde-negatif': clientSelectionne.solde < 0}">
                                    {{ formatMoney(clientSelectionne.solde || 0) }}
                                </span>
                            </div>
                            <div class="detail-item">
                                <strong>En cours:</strong> {{ formatMoney(clientSelectionne.en_cours || 0) }}
                            </div>
                            <div class="detail-item">
                                <strong>Solde Dép:</strong> {{ formatMoney(clientSelectionne.solde_dep || 0) }}
                            </div>
                            <div class="detail-item">
                                <strong>Tarif:</strong> {{ clientSelectionne.tarif || 'N/A' }}
                            </div>
                            <div class="detail-item">
                                <strong>Famille:</strong> {{ clientSelectionne.famille || 'N/A' }}
                            </div>
                            <div class="detail-item">
                                <strong>%Rcm:</strong> {{ clientSelectionne.pourcentage_rcm || 0 }}%
                            </div>
                            <div class="detail-item">
                                <strong>Code TVA:</strong> {{ clientSelectionne.code_tva || 'N/A' }}
                            </div>
                            <div class="detail-item">
                                <strong>R.Commerce:</strong> {{ clientSelectionne.registre_commerce || 'N/A' }}
                            </div>
                        </div>
                    </div>

                    <!-- Section Fidélité -->
                    <div class="details-section">
                        <h3>Fidélité</h3>
                        <div class="details-grid">
                            <div class="detail-item">
                                <strong>Fidélité:</strong> {{ clientSelectionne.fidelite || 0 }}
                            </div>
                            <div class="detail-item">
                                <strong>Cumul Fidélité:</strong> {{ clientSelectionne.cumul_fidelite || 0 }}
                            </div>
                            <div class="detail-item">
                                <strong>Date S.D:</strong> {{ clientSelectionne.date_sd ? formatDate(clientSelectionne.date_sd) : 'N/A' }}
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-actions">
                    <button @click="imprimerReleve(clientSelectionne)" class="btn-print-modal">📄 Imprimer relevé</button>
                    <button @click="fermerDetailsModal" class="btn-cancel">Fermer</button>
                </div>
            </div>
        </div>

        <!-- Modal Archive -->
        <div v-if="showArchiveModal && clientArchive" class="modal-overlay" @click="fermerArchiveModal">
            <div class="modal-content xlarge" @click.stop>
                <div class="archive-header">
                    <h2>📋 Archive - {{ clientArchive.client?.nom_complet || clientArchive.client?.nom }}</h2>
                    <div class="archive-header-actions">
                        <button @click="imprimerReleve(clientArchive.client)" class="btn-print-archive" title="Imprimer le relevé">
                            📄 Relevé
                        </button>
                        <button @click="fermerArchiveModal" class="btn-close">×</button>
                    </div>
                </div>
                
                <!-- Statistiques -->
                <div class="archive-stats">
                    <div class="stat-card">
                        <div class="stat-label">Solde actuel</div>
                        <div class="stat-value" :class="{'solde-positif': clientArchive.statistiques?.solde_actuel >= 0, 'solde-negatif': clientArchive.statistiques?.solde_actuel < 0}">
                            {{ formatMoney(clientArchive.statistiques?.solde_actuel || 0) }}
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-label">Total ventes</div>
                        <div class="stat-value positive">{{ formatMoney(clientArchive.statistiques?.total_ventes || 0) }}</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-label">Total paiements</div>
                        <div class="stat-value negative">{{ formatMoney(clientArchive.statistiques?.total_paiements || 0) }}</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-label">Nombre ventes</div>
                        <div class="stat-value">{{ clientArchive.statistiques?.nombre_ventes || 0 }}</div>
                    </div>
                </div>

                <!-- Formulaire nouveau paiement -->
                <div class="nouveau-paiement-section">
                    <h3>💳 Nouveau paiement (acompte)</h3>
                    <form @submit.prevent="ajouterPaiement" class="paiement-form">
                        <div class="form-row">
                            <div class="form-group">
                                <label>Date *</label>
                                <input type="date" v-model="nouveauPaiement.date" required />
                            </div>
                            <div class="form-group">
                                <label>Montant (DT) *</label>
                                <input type="number" v-model="nouveauPaiement.montant" step="0.01" min="0.01" required />
                            </div>
                            <div class="form-group">
                                <label>Mode de paiement *</label>
                                <select v-model="nouveauPaiement.mode_paiement" required>
                                    <option value="especes">Espèces</option>
                                    <option value="carte">Carte bancaire</option>
                                    <option value="cheque">Chèque</option>
                                    <option value="virement">Virement</option>
                                </select>
                            </div>
                        </div>
                        <div class="form-group">
                            <label>Notes</label>
                            <textarea v-model="nouveauPaiement.notes" rows="2" placeholder="Notes optionnelles..."></textarea>
                        </div>
                        <button type="submit" :disabled="savingPaiement" class="btn-submit-paiement">
                            {{ savingPaiement ? 'Enregistrement...' : 'Enregistrer le paiement' }}
                        </button>
                    </form>
                </div>

                <!-- Historique -->
                <div class="historique-section">
                    <h3>📜 Historique des transactions</h3>
                    <div v-if="loadingArchive" class="loading">Chargement de l'archive...</div>
                    <div v-else-if="clientArchive.historique && clientArchive.historique.length === 0" class="no-results">
                        Aucune transaction enregistrée
                    </div>
                    <div v-else class="historique-list">
                        <div 
                            v-for="(transaction, index) in clientArchive.historique" 
                            :key="`${transaction.type}-${transaction.id}`"
                            class="transaction-item"
                            :class="{'transaction-vente': transaction.type === 'vente', 'transaction-paiement': transaction.type === 'paiement', 'transaction-annulee': transaction.annulee}"
                        >
                            <div class="transaction-icon">
                                <span v-if="transaction.type === 'vente'">🛒</span>
                                <span v-else>💳</span>
                            </div>
                            <div class="transaction-content">
                                <div class="transaction-header">
                                    <strong>{{ transaction.description }}</strong>
                                    <span class="transaction-montant" :class="{'montant-positif': !transaction.montant_negatif, 'montant-negatif': transaction.montant_negatif}">
                                        {{ transaction.montant_negatif ? '-' : '+' }}{{ formatMoney(transaction.montant) }}
                                    </span>
                                </div>
                                <div class="transaction-details">
                                    <span class="transaction-date">📅 {{ formatDate(transaction.date) }}</span>
                                    <span v-if="transaction.user">👤 {{ transaction.user.name }}</span>
                                    <span v-if="transaction.type === 'paiement' && transaction.details?.mode_paiement">
                                        💰 {{ formatModePaiement(transaction.details.mode_paiement) }}
                                    </span>
                                    <span v-if="transaction.annulee" class="badge-annulee">Annulée</span>
                                </div>
                                <div v-if="transaction.notes" class="transaction-notes">
                                    📝 {{ transaction.notes }}
                                </div>
                                <div class="transaction-solde">
                                    Solde après: 
                                    <strong :class="{'solde-positif': transaction.solde_apres >= 0, 'solde-negatif': transaction.solde_apres < 0}">
                                        {{ formatMoney(transaction.solde_apres) }}
                                    </strong>
                                </div>
                            </div>
                            <div v-if="transaction.type === 'paiement'" class="transaction-actions">
                                <button @click="supprimerPaiement(transaction.id)" class="btn-delete-small" title="Supprimer">
                                    🗑️
                                </button>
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
import { ref, onMounted } from 'vue';
import axios from 'axios';

export default {
    name: 'Clients',
    setup() {
        const clients = ref([]);
        const loading = ref(false);
        const saving = ref(false);
        const error = ref('');
        const pagination = ref(null);
        const showModal = ref(false);
        const showDetailsModal = ref(false);
        const showArchiveModal = ref(false);
        const clientEdite = ref(null);
        const clientSelectionne = ref(null);
        const clientArchive = ref(null);
        const loadingArchive = ref(false);
        const savingPaiement = ref(false);
        const nouveauPaiement = ref({
            date: new Date().toISOString().split('T')[0],
            montant: '',
            mode_paiement: 'especes',
            notes: ''
        });
        const filters = ref({
            search: '',
            actif: ''
        });
        const nouveauClient = ref({
            nom: '',
            prenom: '',
            telephone: '',
            email: '',
            adresse: '',
            actif: true
        });

        const formatMoney = (amount) => {
            return new Intl.NumberFormat('fr-FR', {
                style: 'currency',
                currency: 'TND'
            }).format(amount || 0);
        };

        const formatDate = (date) => {
            return new Date(date).toLocaleString('fr-FR', {
                year: 'numeric',
                month: '2-digit',
                day: '2-digit',
                hour: '2-digit',
                minute: '2-digit'
            });
        };

        const formatModePaiement = (mode) => {
            const modes = {
                'especes': 'Espèces',
                'carte': 'Carte bancaire',
                'cheque': 'Chèque',
                'virement': 'Virement'
            };
            return modes[mode] || mode;
        };

        const chargerClients = async (page = 1) => {
            loading.value = true;
            try {
                const params = {
                    page: page,
                    per_page: 12
                };

                if (filters.value.search) {
                    params.search = filters.value.search;
                }
                if (filters.value.actif !== '') {
                    params.actif = filters.value.actif;
                }

                const response = await axios.get('/api/clients', { params });
                
                if (response.data.data) {
                    clients.value = response.data.data;
                    pagination.value = {
                        current_page: response.data.current_page,
                        last_page: response.data.last_page,
                        per_page: response.data.per_page,
                        total: response.data.total
                    };
                } else {
                    clients.value = response.data;
                    pagination.value = null;
                }
            } catch (error) {
                console.error('Erreur chargement clients:', error);
                clients.value = [];
            } finally {
                loading.value = false;
            }
        };

        const rechercher = () => {
            chargerClients(1);
        };

        const changerPage = (page) => {
            chargerClients(page);
        };

        const ouvrirModal = (client = null) => {
            clientEdite.value = client;
            if (client) {
                nouveauClient.value = { ...client };
            } else {
                nouveauClient.value = {
                    code: '',
                    nom: '',
                    raison_social: '',
                    prenom: '',
                    telephone: '',
                    fax: '',
                    email: '',
                    adresse: '',
                    ville: '',
                    adresse_facturation: '',
                    adresse_livraison: '',
                    en_cours: 0,
                    solde_dep: 0,
                    tarif: '',
                    famille: '',
                    bloquer: false,
                    pourcentage_rcm: 0,
                    fidelite: 0,
                    cumul_fidelite: 0,
                    code_tva: '',
                    date_sd: null,
                    registre_commerce: '',
                    actif: true
                };
            }
            showModal.value = true;
            error.value = '';
        };

        const fermerModal = () => {
            showModal.value = false;
            clientEdite.value = null;
            error.value = '';
        };

        const sauvegarderClient = async () => {
            saving.value = true;
            error.value = '';

            try {
                if (clientEdite.value) {
                    await axios.put(`/api/clients/${clientEdite.value.id}`, nouveauClient.value);
                } else {
                    await axios.post('/api/clients', nouveauClient.value);
                }

                fermerModal();
                chargerClients(pagination.value?.current_page || 1);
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

        const editerClient = (client) => {
            ouvrirModal(client);
        };

        const voirDetails = async (client) => {
            try {
                const response = await axios.get(`/api/clients/${client.id}`);
                clientSelectionne.value = response.data;
                showDetailsModal.value = true;
            } catch (error) {
                console.error('Erreur chargement détails:', error);
            }
        };

        const fermerDetailsModal = () => {
            showDetailsModal.value = false;
            clientSelectionne.value = null;
        };

        const voirArchive = async (client) => {
            loadingArchive.value = true;
            showArchiveModal.value = true;
            try {
                const response = await axios.get(`/api/clients/${client.id}/archive`);
                clientArchive.value = response.data;
            } catch (error) {
                console.error('Erreur chargement archive:', error);
                alert('Erreur lors du chargement de l\'archive');
            } finally {
                loadingArchive.value = false;
            }
        };

        const fermerArchiveModal = () => {
            showArchiveModal.value = false;
            clientArchive.value = null;
            nouveauPaiement.value = {
                date: new Date().toISOString().split('T')[0],
                montant: '',
                mode_paiement: 'especes',
                notes: ''
            };
        };

        const ajouterPaiement = async () => {
            if (!clientArchive.value) return;
            
            savingPaiement.value = true;
            try {
                await axios.post(`/api/clients/${clientArchive.value.client.id}/archive/paiements`, nouveauPaiement.value);
                
                // Recharger l'archive
                await voirArchive(clientArchive.value.client);
                
                // Réinitialiser le formulaire
                nouveauPaiement.value = {
                    date: new Date().toISOString().split('T')[0],
                    montant: '',
                    mode_paiement: 'especes',
                    notes: ''
                };
            } catch (error) {
                console.error('Erreur ajout paiement:', error);
                alert('Erreur lors de l\'enregistrement du paiement');
            } finally {
                savingPaiement.value = false;
            }
        };

        const supprimerPaiement = async (paiementId) => {
            if (!confirm('Êtes-vous sûr de vouloir supprimer ce paiement ?')) {
                return;
            }

            if (!clientArchive.value) return;

            try {
                await axios.delete(`/api/clients/${clientArchive.value.client.id}/archive/paiements/${paiementId}`);
                
                // Recharger l'archive
                await voirArchive(clientArchive.value.client);
            } catch (error) {
                console.error('Erreur suppression paiement:', error);
                alert('Erreur lors de la suppression du paiement');
            }
        };

        const supprimerClient = async (client) => {
            if (!confirm(`Êtes-vous sûr de vouloir supprimer le client "${client.nom_complet || client.nom}" ?`)) {
                return;
            }

            try {
                await axios.delete(`/api/clients/${client.id}`);
                alert('Client supprimé avec succès');
                chargerClients(pagination.value?.current_page || 1);
            } catch (error) {
                alert('Erreur lors de la suppression');
            }
        };

        const imprimerReleve = (client) => {
            if (!client || !client.id) {
                alert('Client invalide');
                return;
            }
            // Ouvrir la page d'impression dans une nouvelle fenêtre
            window.open(`/clients/${client.id}/releve`, '_blank');
        };

        onMounted(() => {
            chargerClients();
        });

        return {
            clients,
            loading,
            saving,
            error,
            pagination,
            showModal,
            showDetailsModal,
            showArchiveModal,
            clientEdite,
            clientSelectionne,
            clientArchive,
            loadingArchive,
            savingPaiement,
            nouveauPaiement,
            filters,
            nouveauClient,
            formatMoney,
            formatDate,
            formatModePaiement,
            rechercher,
            changerPage,
            ouvrirModal,
            fermerModal,
            sauvegarderClient,
            editerClient,
            voirDetails,
            fermerDetailsModal,
            voirArchive,
            fermerArchiveModal,
            ajouterPaiement,
            supprimerPaiement,
            supprimerClient,
            imprimerReleve
        };
    }
}
</script>

<style scoped>
.clients-page {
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

.clients-list {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
    gap: 1.5rem;
}

.client-card {
    background: white;
    padding: 1.5rem;
    border-radius: 10px;
    box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
    transition: transform 0.2s, box-shadow 0.2s;
}

.client-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 15px rgba(0, 0, 0, 0.15);
}

.client-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    margin-bottom: 1rem;
    padding-bottom: 1rem;
    border-bottom: 1px solid #eee;
}

.client-header h3 {
    margin: 0 0 0.5rem 0;
}

.client-solde {
    font-size: 1.3rem;
    font-weight: bold;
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

.client-details {
    margin-bottom: 1rem;
    color: #555;
}

.client-details div {
    margin-bottom: 0.5rem;
}

.client-actions {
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
    max-width: 1000px;
}

.client-form {
    padding: 1rem 0;
}

.form-sections {
    display: flex;
    flex-direction: column;
    gap: 2rem;
}

.form-section {
    border: 1px solid #e0e0e0;
    border-radius: 8px;
    padding: 1.5rem;
    background: #fafafa;
}

.form-section h3 {
    margin: 0 0 1.5rem 0;
    color: #2c3e50;
    font-size: 1.1rem;
    border-bottom: 2px solid #3498db;
    padding-bottom: 0.5rem;
}

.client-form .form-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 1rem;
}

.client-form .form-group.full-width {
    grid-column: 1 / -1;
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

.details-sections {
    display: flex;
    flex-direction: column;
    gap: 1.5rem;
}

.details-section {
    border: 1px solid #e0e0e0;
    border-radius: 8px;
    padding: 1.5rem;
    background: #fafafa;
}

.details-section h3 {
    margin: 0 0 1rem 0;
    color: #2c3e50;
    font-size: 1.1rem;
    border-bottom: 2px solid #3498db;
    padding-bottom: 0.5rem;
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

.detail-item.full-width {
    grid-column: 1 / -1;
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

.archive-header-actions {
    display: flex;
    gap: 0.5rem;
    align-items: center;
}

.btn-print-archive {
    padding: 0.5rem 1rem;
    background: #3498db;
    color: white;
    border: none;
    border-radius: 5px;
    font-size: 0.9rem;
    cursor: pointer;
    transition: background 0.3s;
    font-weight: 600;
}

.btn-print-archive:hover {
    background: #2980b9;
}

.btn-print-modal {
    padding: 0.75rem 1.5rem;
    background: #3498db;
    color: white;
    border: none;
    border-radius: 5px;
    cursor: pointer;
    font-weight: 600;
    transition: background 0.3s;
}

.btn-print-modal:hover {
    background: #2980b9;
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

.nouveau-paiement-section {
    background: #fff3cd;
    padding: 1.5rem;
    border-radius: 8px;
    margin-bottom: 2rem;
    border: 1px solid #ffc107;
}

.nouveau-paiement-section h3 {
    margin-top: 0;
    margin-bottom: 1rem;
    color: #856404;
}

.paiement-form {
    display: flex;
    flex-direction: column;
    gap: 1rem;
}

.form-row {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
    gap: 1rem;
}

.btn-submit-paiement {
    padding: 0.75rem 1.5rem;
    background: #27ae60;
    color: white;
    border: none;
    border-radius: 5px;
    cursor: pointer;
    font-weight: 600;
}

.btn-submit-paiement:hover:not(:disabled) {
    background: #229954;
}

.btn-submit-paiement:disabled {
    opacity: 0.6;
    cursor: not-allowed;
}

.historique-section {
    margin-top: 2rem;
}

.historique-section h3 {
    margin-bottom: 1rem;
}

.historique-list {
    max-height: 400px;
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

.transaction-item.transaction-vente {
    border-left-color: #3498db;
}

.transaction-item.transaction-paiement {
    border-left-color: #27ae60;
}

.transaction-item.transaction-annulee {
    opacity: 0.6;
    border-left-color: #95a5a6;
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
}

.badge-annulee {
    background: #95a5a6;
    color: white;
    padding: 0.25rem 0.5rem;
    border-radius: 4px;
    font-size: 0.75rem;
}

.transaction-actions {
    display: flex;
    align-items: center;
}

.btn-delete-small {
    background: #e74c3c;
    color: white;
    border: none;
    padding: 0.5rem;
    border-radius: 5px;
    cursor: pointer;
    font-size: 1rem;
}

.btn-delete-small:hover {
    background: #c0392b;
}

/* Responsive Design */
@media (max-width: 1200px) {
    .clients-list {
        grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
    }

    .form-grid {
        grid-template-columns: 1fr;
    }
}

@media (max-width: 768px) {
    .clients-page {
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

    .clients-list {
        grid-template-columns: 1fr;
    }

    .client-card {
        padding: 1rem;
    }

    .client-actions {
        flex-direction: column;
    }

    .btn-details,
    .btn-edit,
    .btn-delete {
        width: 100%;
    }

    .modal-content.large {
        max-width: 95%;
        padding: 1rem;
    }

    .form-grid {
        grid-template-columns: 1fr;
    }

    .form-section {
        padding: 1rem;
    }

    .details-grid {
        grid-template-columns: 1fr;
    }
}

@media (max-width: 480px) {
    .clients-page {
        padding: 0.5rem;
    }

    .page-header h1 {
        font-size: 1.5rem;
    }

    .modal-content {
        padding: 1rem;
        max-width: 95%;
    }

    .modal-content.large {
        max-width: 98%;
        padding: 0.75rem;
    }

    .form-section h3 {
        font-size: 1rem;
    }
}
</style>
