<template>
    <div class="tickets-page">
        <h1>Tickets de Vente</h1>
        
        <div class="filters">
            <input
                type="date"
                v-model="filters.date_debut"
                placeholder="Date début"
                class="filter-input"
            />
            <input
                type="date"
                v-model="filters.date_fin"
                placeholder="Date fin"
                class="filter-input"
            />
            <input
                type="text"
                v-model="filters.numero"
                placeholder="Numéro de ticket"
                class="filter-input"
            />
            <button @click="rechercher" class="btn-search">Rechercher</button>
        </div>

        <div v-if="loading" class="loading">
            Chargement...
        </div>

        <div v-else-if="tickets.length === 0" class="no-results">
            Aucun ticket trouvé
        </div>

        <div v-else class="tickets-list">
            <div v-for="ticket in tickets" :key="ticket.id" class="ticket-card">
                <div class="ticket-header">
                    <div>
                        <strong>Ticket #{{ ticket.numero }}</strong>
                        <div class="ticket-date">{{ formatDate(ticket.created_at) }}</div>
                    </div>
                    <div class="ticket-amount">{{ formatMoney(ticket.montant_total) }}</div>
                </div>
                <div class="ticket-details">
                    <div><strong>Vendeur:</strong> {{ ticket.user?.name || 'N/A' }}</div>
                    <div v-if="ticket.client"><strong>Client:</strong> {{ ticket.client.nom_complet || ticket.client.nom }}</div>
                    <div v-else><strong>Client:</strong> Vente au comptoir</div>
                    <div><strong>Mode paiement:</strong> 
                        <span class="badge-paiement" :class="'badge-' + ticket.mode_paiement">
                            {{ formatModePaiement(ticket.mode_paiement) }}
                        </span>
                    </div>
                    <div v-if="ticket.vente_articles && ticket.vente_articles.length > 0">
                        <strong>Articles:</strong> {{ ticket.vente_articles.length }} article(s)
                    </div>
                </div>
                <div class="ticket-actions">
                    <button @click="voirDetails(ticket)" class="btn-details">Voir détails</button>
                    <button @click="imprimer(ticket)" class="btn-print">Imprimer</button>
                </div>
            </div>
        </div>

        <!-- Modal détails ticket -->
        <div v-if="showDetailsModal && ticketSelectionne" class="modal-overlay" @click="fermerDetailsModal">
            <div class="modal-content xlarge" @click.stop>
                <div class="modal-header">
                    <h2>📋 Détails du ticket #{{ ticketSelectionne.numero }}</h2>
                    <button @click="fermerDetailsModal" class="btn-close">×</button>
                </div>
                
                <div v-if="loadingDetails" class="loading">Chargement des détails...</div>
                
                <div v-else class="ticket-details-content">
                    <!-- Informations générales -->
                    <div class="details-section">
                        <h3>Informations générales</h3>
                        <div class="details-grid">
                            <div class="detail-item">
                                <strong>Numéro:</strong> {{ ticketSelectionne.numero }}
                            </div>
                            <div class="detail-item">
                                <strong>Date:</strong> {{ formatDate(ticketSelectionne.created_at) }}
                            </div>
                            <div class="detail-item">
                                <strong>Vendeur:</strong> {{ ticketSelectionne.user?.name || 'N/A' }}
                            </div>
                            <div class="detail-item">
                                <strong>Client:</strong> 
                                {{ ticketSelectionne.client ? (ticketSelectionne.client.nom_complet || ticketSelectionne.client.nom) : 'Vente au comptoir' }}
                            </div>
                            <div class="detail-item">
                                <strong>Mode de paiement:</strong> 
                                <span class="badge-paiement" :class="'badge-' + ticketSelectionne.mode_paiement">
                                    {{ formatModePaiement(ticketSelectionne.mode_paiement) }}
                                </span>
                            </div>
                            <div v-if="ticketSelectionne.annulee" class="detail-item annulee-badge">
                                <strong>Statut:</strong> 
                                <span style="color: #e74c3c; font-weight: bold;">⚠️ ANNULÉ</span>
                            </div>
                        </div>
                    </div>

                    <!-- Articles -->
                    <div class="details-section">
                        <h3>Articles ({{ ticketSelectionne.vente_articles?.length || 0 }})</h3>
                        <div class="articles-table">
                            <table>
                                <thead>
                                    <tr>
                                        <th>Article</th>
                                        <th>Qté</th>
                                        <th>Prix unitaire</th>
                                        <th>Remise</th>
                                        <th>TVA</th>
                                        <th>Total</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr v-for="item in ticketSelectionne.vente_articles" :key="item.id">
                                        <td>{{ item.article?.designation || 'N/A' }}</td>
                                        <td>{{ item.quantite }}</td>
                                        <td>{{ formatMoney(item.prix_unitaire) }}</td>
                                        <td>{{ formatMoney(item.remise || 0) }}</td>
                                        <td>{{ item.tva || 0 }}%</td>
                                        <td><strong>{{ formatMoney(item.montant_total) }}</strong></td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Totaux -->
                    <div class="details-section">
                        <h3>Totaux</h3>
                        <div class="totals-list">
                            <div class="total-line">
                                <span>Sous-total HT:</span>
                                <span>{{ formatMoney(ticketSelectionne.montant_ht) }}</span>
                            </div>
                            <div v-if="ticketSelectionne.remise > 0" class="total-line remise">
                                <span>Remise globale:</span>
                                <span>-{{ formatMoney(ticketSelectionne.remise) }}</span>
                            </div>
                            <div class="total-line">
                                <span>TVA totale:</span>
                                <span>{{ formatMoney(ticketSelectionne.tva_total) }}</span>
                            </div>
                            <div class="total-line total-final">
                                <span>TOTAL TTC:</span>
                                <span>{{ formatMoney(ticketSelectionne.montant_total) }}</span>
                            </div>
                        </div>
                    </div>

                    <!-- Paiement mixte -->
                    <div v-if="ticketSelectionne.mode_paiement === 'mixte'" class="details-section">
                        <h3>Détail du paiement</h3>
                        <div class="details-grid">
                            <div class="detail-item">
                                <strong>Espèces:</strong> {{ formatMoney(ticketSelectionne.montant_especes || 0) }}
                            </div>
                            <div class="detail-item">
                                <strong>Carte:</strong> {{ formatMoney(ticketSelectionne.montant_carte || 0) }}
                            </div>
                        </div>
                    </div>

                    <!-- Notes -->
                    <div v-if="ticketSelectionne.notes" class="details-section">
                        <h3>Notes</h3>
                        <div class="notes-box">
                            {{ ticketSelectionne.notes }}
                        </div>
                    </div>
                </div>

                <div class="modal-actions">
                    <button @click="imprimer(ticketSelectionne)" class="btn-print-modal">🖨️ Imprimer</button>
                    <button @click="fermerDetailsModal" class="btn-cancel">Fermer</button>
                </div>
            </div>
        </div>
    </div>
</template>

<script>
import { ref, onMounted } from 'vue';
import axios from 'axios';

export default {
    name: 'Tickets',
    setup() {
        const tickets = ref([]);
        const loading = ref(false);
        const showDetailsModal = ref(false);
        const ticketSelectionne = ref(null);
        const loadingDetails = ref(false);
        const filters = ref({
            date_debut: '',
            date_fin: '',
            numero: ''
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
            return modes[mode] || mode;
        };

        const rechercher = async () => {
            loading.value = true;
            try {
                const params = {};
                if (filters.value.date_debut) params.date_debut = filters.value.date_debut;
                if (filters.value.date_fin) params.date_fin = filters.value.date_fin;
                if (filters.value.numero) params.numero = filters.value.numero;

                const response = await axios.get('/api/tickets', { params });
                tickets.value = response.data.data || response.data;
            } catch (error) {
                console.error('Erreur recherche tickets:', error);
                tickets.value = [];
            } finally {
                loading.value = false;
            }
        };

        const voirDetails = async (ticket) => {
            loadingDetails.value = true;
            showDetailsModal.value = true;
            try {
                const response = await axios.get(`/api/tickets/${ticket.id}`);
                ticketSelectionne.value = response.data;
            } catch (error) {
                console.error('Erreur chargement détails:', error);
                alert('Erreur lors du chargement des détails');
                showDetailsModal.value = false;
            } finally {
                loadingDetails.value = false;
            }
        };

        const fermerDetailsModal = () => {
            showDetailsModal.value = false;
            ticketSelectionne.value = null;
        };

        const imprimer = (ticket) => {
            // Ouvrir la page d'impression dans une nouvelle fenêtre
            window.open(`/tickets/${ticket.id}/imprimer`, '_blank');
        };

        onMounted(() => {
            rechercher();
        });

        return {
            tickets,
            loading,
            loadingDetails,
            showDetailsModal,
            ticketSelectionne,
            filters,
            formatMoney,
            formatDate,
            formatModePaiement,
            rechercher,
            voirDetails,
            fermerDetailsModal,
            imprimer
        };
    }
}
</script>

<style scoped>
.filters {
    display: flex;
    gap: 1rem;
    margin-bottom: 2rem;
    flex-wrap: wrap;
}

.filter-input {
    padding: 0.75rem;
    border: 1px solid #ddd;
    border-radius: 5px;
}

.btn-search {
    padding: 0.75rem 1.5rem;
    background: #3498db;
    color: white;
    border: none;
    border-radius: 5px;
    cursor: pointer;
}

.tickets-list {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
    gap: 1.5rem;
}

.ticket-card {
    background: white;
    padding: 1.5rem;
    border-radius: 10px;
    box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
}

.ticket-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 1rem;
    padding-bottom: 1rem;
    border-bottom: 1px solid #eee;
}

.ticket-date {
    font-size: 0.9rem;
    color: #7f8c8d;
    margin-top: 0.25rem;
}

.ticket-amount {
    font-size: 1.5rem;
    font-weight: bold;
    color: #27ae60;
}

.ticket-details {
    margin-bottom: 1rem;
    color: #555;
}

.ticket-actions {
    display: flex;
    gap: 0.5rem;
}

.btn-details,
.btn-print {
    flex: 1;
    padding: 0.5rem;
    border: none;
    border-radius: 5px;
    cursor: pointer;
}

.btn-details {
    background: #3498db;
    color: white;
}

.btn-print {
    background: #f39c12;
    color: white;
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

.badge-paiement {
    padding: 0.25rem 0.75rem;
    border-radius: 20px;
    font-size: 0.8rem;
    font-weight: 600;
    display: inline-block;
    margin-left: 0.5rem;
}

.badge-especes {
    background: #27ae60;
    color: white;
}

.badge-carte {
    background: #3498db;
    color: white;
}

.badge-mixte {
    background: #f39c12;
    color: white;
}

.ticket-card {
    transition: transform 0.2s, box-shadow 0.2s;
}

.ticket-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 15px rgba(0, 0, 0, 0.15);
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
    max-width: 800px;
    max-height: 90vh;
    overflow-y: auto;
}

.modal-content.xlarge {
    max-width: 1000px;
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

.ticket-details-content {
    display: flex;
    flex-direction: column;
    gap: 1.5rem;
}

.details-section {
    background: #f8f9fa;
    padding: 1.5rem;
    border-radius: 8px;
}

.details-section h3 {
    margin-top: 0;
    margin-bottom: 1rem;
    color: #2c3e50;
    border-bottom: 2px solid #3498db;
    padding-bottom: 0.5rem;
}

.details-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 1rem;
}

.detail-item {
    padding: 0.75rem;
    background: white;
    border-radius: 5px;
}

.annulee-badge {
    background: #fee;
    border: 1px solid #e74c3c;
}

.articles-table {
    overflow-x: auto;
}

.articles-table table {
    width: 100%;
    border-collapse: collapse;
    background: white;
    border-radius: 5px;
    overflow: hidden;
}

.articles-table th {
    background: #3498db;
    color: white;
    padding: 0.75rem;
    text-align: left;
    font-size: 0.9rem;
}

.articles-table td {
    padding: 0.75rem;
    border-bottom: 1px solid #eee;
}

.articles-table tr:hover {
    background: #f8f9fa;
}

.totals-list {
    background: white;
    padding: 1rem;
    border-radius: 5px;
}

.total-line {
    display: flex;
    justify-content: space-between;
    padding: 0.5rem 0;
    border-bottom: 1px solid #eee;
}

.total-line.remise {
    color: #e74c3c;
}

.total-line.total-final {
    border-top: 2px solid #3498db;
    border-bottom: 2px solid #3498db;
    margin-top: 0.5rem;
    padding: 0.75rem 0;
    font-size: 1.2rem;
    font-weight: bold;
    color: #27ae60;
}

.notes-box {
    background: white;
    padding: 1rem;
    border-radius: 5px;
    border-left: 4px solid #f39c12;
    font-style: italic;
    color: #555;
}

.modal-actions {
    display: flex;
    gap: 1rem;
    justify-content: flex-end;
    margin-top: 1.5rem;
    padding-top: 1.5rem;
    border-top: 2px solid #eee;
}

.btn-print-modal {
    padding: 0.75rem 1.5rem;
    background: #f39c12;
    color: white;
    border: none;
    border-radius: 5px;
    cursor: pointer;
    font-weight: 600;
}

.btn-print-modal:hover {
    background: #e67e22;
}

.btn-cancel {
    padding: 0.75rem 1.5rem;
    background: #95a5a6;
    color: white;
    border: none;
    border-radius: 5px;
    cursor: pointer;
}
</style>

