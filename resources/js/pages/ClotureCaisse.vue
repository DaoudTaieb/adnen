<template>
    <div class="cloture-page">
        <div class="page-header">
            <h1>Clôture Caisse</h1>
        </div>

        <div class="cloture-container">
            <!-- Dates -->
            <div class="dates-section">
                <div class="date-group">
                    <label>Date d'ouverture</label>
                    <input 
                        type="datetime-local" 
                        v-model="dateOuverture" 
                        class="date-input"
                    />
                </div>
                <div class="date-group">
                    <label>Date Clôture</label>
                    <input 
                        type="datetime-local" 
                        v-model="dateCloture" 
                        @change="preparerCloture"
                        class="date-input"
                    />
                </div>
            </div>

            <!-- Préparation -->
            <div v-if="preparation" class="preparation-section">
                <h2>Préparation de la clôture</h2>
                <div class="preparation-stats">
                    <div class="stat-item">
                        <span class="stat-label">Nombre de ventes:</span>
                        <span class="stat-value">{{ preparation.nombre_ventes || 0 }}</span>
                    </div>
                    <div class="stat-item">
                        <span class="stat-label">Total dépenses:</span>
                        <span class="stat-value">{{ formatMoney(preparation.total_depenses || 0) }}</span>
                    </div>
                </div>
            </div>

            <!-- Tableau des modes de paiement -->
            <div class="modes-paiement-section">
                <h2>Modes de paiement</h2>
                <table class="modes-table">
                    <thead>
                        <tr>
                            <th>Mode</th>
                            <th>TOTAL</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td>Font de Caisse</td>
                            <td>
                                <input 
                                    type="number" 
                                    v-model.number="cloture.font_caisse" 
                                    step="0.001"
                                    class="montant-input"
                                    placeholder="0.000"
                                />
                            </td>
                        </tr>
                        <tr>
                            <td>Espèce</td>
                            <td>
                                <input 
                                    type="number" 
                                    v-model.number="cloture.montant_reel_especes" 
                                    step="0.001"
                                    class="montant-input"
                                    placeholder="0.000"
                                />
                                <span v-if="preparation" class="theorique">
                                    (Théorique: {{ formatMoney(preparation.montant_theorique_especes || 0) }})
                                </span>
                            </td>
                        </tr>
                        <tr>
                            <td>Chèque</td>
                            <td>
                                <input 
                                    type="number" 
                                    v-model.number="cloture.montant_reel_cheque" 
                                    step="0.001"
                                    class="montant-input"
                                    placeholder="0.000"
                                />
                            </td>
                        </tr>
                        <tr>
                            <td>Carte Bancaire</td>
                            <td>
                                <input 
                                    type="number" 
                                    v-model.number="cloture.montant_reel_carte" 
                                    step="0.001"
                                    class="montant-input"
                                    placeholder="0.000"
                                />
                                <span v-if="preparation" class="theorique">
                                    (Théorique: {{ formatMoney(preparation.montant_theorique_carte || 0) }})
                                </span>
                            </td>
                        </tr>
                        <tr>
                            <td>Chèque Cadeaux</td>
                            <td>
                                <input 
                                    type="number" 
                                    v-model.number="cloture.montant_reel_cheque_cadeaux" 
                                    step="0.001"
                                    class="montant-input"
                                    placeholder="0.000"
                                />
                            </td>
                        </tr>
                        <tr>
                            <td>Ticket Resto</td>
                            <td>
                                <input 
                                    type="number" 
                                    v-model.number="cloture.montant_reel_ticket_resto" 
                                    step="0.001"
                                    class="montant-input"
                                    placeholder="0.000"
                                />
                            </td>
                        </tr>
                        <tr>
                            <td>Avoir</td>
                            <td>
                                <input 
                                    type="number" 
                                    v-model.number="cloture.montant_reel_avoir" 
                                    step="0.001"
                                    class="montant-input"
                                    placeholder="0.000"
                                />
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Observations -->
            <div class="observations-section">
                <label>Observations</label>
                <textarea 
                    v-model="cloture.observations" 
                    rows="3"
                    placeholder="Notes optionnelles..."
                ></textarea>
            </div>

            <!-- Actions -->
            <div class="actions-section">
                <button @click="enregistrerCloture" class="btn-cloturer" :disabled="saving">
                    💾 {{ saving ? 'Enregistrement...' : 'Cloturer' }}
                </button>
                <button @click="annuler" class="btn-annuler">✕</button>
            </div>
        </div>

        <!-- Historique -->
        <div class="historique-section">
            <h2>Historique des clôtures</h2>
            <div v-if="loadingHistorique" class="loading">Chargement...</div>
            <div v-else-if="clotures.length === 0" class="no-results">
                Aucune clôture enregistrée
            </div>
            <div v-else class="clotures-list">
                <div v-for="cloture in clotures" :key="cloture.id" class="cloture-card">
                    <div class="cloture-header">
                        <div>
                            <strong>{{ formatDate(cloture.date) }}</strong>
                            <div class="cloture-user">Par {{ cloture.user?.name }}</div>
                        </div>
                        <div class="cloture-total">
                            Total: {{ formatMoney(calculerTotal(cloture)) }}
                        </div>
                    </div>
                    <div class="cloture-modes">
                        <div class="mode-item">
                            <span>Font de Caisse:</span>
                            <span>{{ formatMoney(cloture.font_caisse || 0) }}</span>
                        </div>
                        <div class="mode-item">
                            <span>Espèce:</span>
                            <span>{{ formatMoney(cloture.montant_reel_especes || 0) }}</span>
                        </div>
                        <div class="mode-item">
                            <span>Chèque:</span>
                            <span>{{ formatMoney(cloture.montant_reel_cheque || 0) }}</span>
                        </div>
                        <div class="mode-item">
                            <span>Carte Bancaire:</span>
                            <span>{{ formatMoney(cloture.montant_reel_carte || 0) }}</span>
                        </div>
                        <div class="mode-item">
                            <span>Chèque Cadeaux:</span>
                            <span>{{ formatMoney(cloture.montant_reel_cheque_cadeaux || 0) }}</span>
                        </div>
                        <div class="mode-item">
                            <span>Ticket Resto:</span>
                            <span>{{ formatMoney(cloture.montant_reel_ticket_resto || 0) }}</span>
                        </div>
                        <div class="mode-item">
                            <span>Avoir:</span>
                            <span>{{ formatMoney(cloture.montant_reel_avoir || 0) }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>

<script>
import { ref, onMounted, computed } from 'vue';
import axios from 'axios';

export default {
    name: 'ClotureCaisse',
    setup() {
        const dateCloture = ref(new Date().toISOString().slice(0, 16));
        const dateOuverture = ref(new Date().toISOString().slice(0, 16));
        const preparation = ref(null);
        const clotures = ref([]);
        const loadingHistorique = ref(false);
        const saving = ref(false);
        const cloture = ref({
            font_caisse: 0,
            montant_reel_especes: 0,
            montant_reel_carte: 0,
            montant_reel_cheque: 0,
            montant_reel_cheque_cadeaux: 0,
            montant_reel_ticket_resto: 0,
            montant_reel_avoir: 0,
            observations: ''
        });

        const formatMoney = (amount) => {
            return new Intl.NumberFormat('fr-FR', {
                style: 'currency',
                currency: 'TND',
                minimumFractionDigits: 3,
                maximumFractionDigits: 3
            }).format(amount || 0);
        };

        const formatDate = (date) => {
            return new Date(date).toLocaleString('fr-FR');
        };

        const calculerTotal = (cloture) => {
            return (cloture.font_caisse || 0) +
                   (cloture.montant_reel_especes || 0) +
                   (cloture.montant_reel_carte || 0) +
                   (cloture.montant_reel_cheque || 0) +
                   (cloture.montant_reel_cheque_cadeaux || 0) +
                   (cloture.montant_reel_ticket_resto || 0) +
                   (cloture.montant_reel_avoir || 0);
        };

        const preparerCloture = async () => {
            try {
                const dateOnly = dateCloture.value.split('T')[0];
                const response = await axios.get('/api/cloture-caisse/preparer', {
                    params: { date: dateOnly }
                });
                preparation.value = response.data;
                
                // Pré-remplir avec les montants théoriques
                cloture.value.montant_reel_especes = response.data.montant_theorique_especes || 0;
                cloture.value.montant_reel_carte = response.data.montant_theorique_carte || 0;
            } catch (error) {
                console.error('Erreur préparation:', error);
                alert('Erreur lors de la préparation de la clôture');
            }
        };

        const enregistrerCloture = async () => {
            saving.value = true;
            try {
                const dateOnly = dateCloture.value.split('T')[0];
                const dateOuvertureFormatted = dateOuverture.value ? new Date(dateOuverture.value).toISOString() : null;
                
                await axios.post('/api/cloture-caisse', {
                    date: dateOnly,
                    date_ouverture: dateOuvertureFormatted,
                    font_caisse: cloture.value.font_caisse || 0,
                    montant_reel_especes: cloture.value.montant_reel_especes || 0,
                    montant_reel_carte: cloture.value.montant_reel_carte || 0,
                    montant_reel_cheque: cloture.value.montant_reel_cheque || 0,
                    montant_reel_cheque_cadeaux: cloture.value.montant_reel_cheque_cadeaux || 0,
                    montant_reel_ticket_resto: cloture.value.montant_reel_ticket_resto || 0,
                    montant_reel_avoir: cloture.value.montant_reel_avoir || 0,
                    observations: cloture.value.observations
                });
                
                alert('Clôture enregistrée avec succès');
                
                // Réinitialiser le formulaire
                cloture.value = {
                    font_caisse: 0,
                    montant_reel_especes: 0,
                    montant_reel_carte: 0,
                    montant_reel_cheque: 0,
                    montant_reel_cheque_cadeaux: 0,
                    montant_reel_ticket_resto: 0,
                    montant_reel_avoir: 0,
                    observations: ''
                };
                
                chargerHistorique();
                preparerCloture();
            } catch (error) {
                console.error('Erreur enregistrement:', error);
                alert('Erreur: ' + (error.response?.data?.message || 'Erreur lors de l\'enregistrement'));
            } finally {
                saving.value = false;
            }
        };

        const annuler = () => {
            if (confirm('Voulez-vous annuler la clôture en cours ?')) {
                cloture.value = {
                    font_caisse: 0,
                    montant_reel_especes: 0,
                    montant_reel_carte: 0,
                    montant_reel_cheque: 0,
                    montant_reel_cheque_cadeaux: 0,
                    montant_reel_ticket_resto: 0,
                    montant_reel_avoir: 0,
                    observations: ''
                };
            }
        };

        const chargerHistorique = async () => {
            loadingHistorique.value = true;
            try {
                const response = await axios.get('/api/cloture-caisse');
                clotures.value = response.data.data || response.data;
            } catch (error) {
                console.error('Erreur chargement historique:', error);
            } finally {
                loadingHistorique.value = false;
            }
        };

        onMounted(() => {
            preparerCloture();
            chargerHistorique();
        });

        return {
            dateCloture,
            dateOuverture,
            preparation,
            clotures,
            loadingHistorique,
            saving,
            cloture,
            formatMoney,
            formatDate,
            calculerTotal,
            preparerCloture,
            enregistrerCloture,
            annuler
        };
    }
}
</script>

<style scoped>
.cloture-page {
    max-width: 1200px;
    margin: 0 auto;
    padding: 2rem;
}

.page-header {
    margin-bottom: 2rem;
}

.page-header h1 {
    font-size: 2rem;
    color: #2c3e50;
}

.cloture-container {
    background: white;
    padding: 2rem;
    border-radius: 10px;
    box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
    margin-bottom: 2rem;
}

.dates-section {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 1.5rem;
    margin-bottom: 2rem;
    padding-bottom: 1.5rem;
    border-bottom: 2px solid #eee;
}

.date-group {
    display: flex;
    flex-direction: column;
}

.date-group label {
    font-weight: 600;
    margin-bottom: 0.5rem;
    color: #2c3e50;
}

.date-input {
    padding: 0.75rem;
    border: 2px solid #ddd;
    border-radius: 5px;
    font-size: 1rem;
    transition: border-color 0.3s;
}

.date-input:focus {
    outline: none;
    border-color: #3498db;
}

.preparation-section {
    margin-bottom: 2rem;
    padding: 1rem;
    background: #f8f9fa;
    border-radius: 8px;
}

.preparation-section h2 {
    margin-top: 0;
    margin-bottom: 1rem;
    font-size: 1.2rem;
    color: #2c3e50;
}

.preparation-stats {
    display: flex;
    gap: 2rem;
}

.stat-item {
    display: flex;
    flex-direction: column;
    gap: 0.25rem;
}

.stat-label {
    font-size: 0.9rem;
    color: #7f8c8d;
}

.stat-value {
    font-size: 1.2rem;
    font-weight: bold;
    color: #2c3e50;
}

.modes-paiement-section {
    margin-bottom: 2rem;
}

.modes-paiement-section h2 {
    margin-bottom: 1rem;
    font-size: 1.2rem;
    color: #2c3e50;
}

.modes-table {
    width: 100%;
    border-collapse: collapse;
    background: white;
    border-radius: 8px;
    overflow: hidden;
    box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
}

.modes-table thead {
    background: #3498db;
    color: white;
}

.modes-table th {
    padding: 1rem;
    text-align: left;
    font-weight: 600;
}

.modes-table td {
    padding: 1rem;
    border-bottom: 1px solid #eee;
}

.modes-table tbody tr:hover {
    background: #f8f9fa;
}

.montant-input {
    width: 150px;
    padding: 0.5rem;
    border: 1px solid #ddd;
    border-radius: 4px;
    font-size: 1rem;
    text-align: right;
}

.montant-input:focus {
    outline: none;
    border-color: #3498db;
}

.theorique {
    font-size: 0.85rem;
    color: #7f8c8d;
    margin-left: 0.5rem;
    font-style: italic;
}

.observations-section {
    margin-bottom: 2rem;
}

.observations-section label {
    display: block;
    font-weight: 600;
    margin-bottom: 0.5rem;
    color: #2c3e50;
}

.observations-section textarea {
    width: 100%;
    padding: 0.75rem;
    border: 2px solid #ddd;
    border-radius: 5px;
    font-size: 1rem;
    font-family: inherit;
    resize: vertical;
}

.observations-section textarea:focus {
    outline: none;
    border-color: #3498db;
}

.actions-section {
    display: flex;
    gap: 1rem;
    justify-content: flex-end;
}

.btn-cloturer {
    padding: 0.75rem 2rem;
    background: #27ae60;
    color: white;
    border: none;
    border-radius: 5px;
    font-size: 1rem;
    font-weight: bold;
    cursor: pointer;
    transition: background 0.3s;
}

.btn-cloturer:hover:not(:disabled) {
    background: #229954;
}

.btn-cloturer:disabled {
    opacity: 0.6;
    cursor: not-allowed;
}

.btn-annuler {
    padding: 0.75rem 1.5rem;
    background: #e74c3c;
    color: white;
    border: none;
    border-radius: 5px;
    font-size: 1rem;
    font-weight: bold;
    cursor: pointer;
    transition: background 0.3s;
}

.btn-annuler:hover {
    background: #c0392b;
}

.historique-section {
    background: white;
    padding: 2rem;
    border-radius: 10px;
    box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
}

.historique-section h2 {
    margin-bottom: 1.5rem;
    color: #2c3e50;
}

.loading {
    text-align: center;
    padding: 2rem;
    color: #7f8c8d;
}

.no-results {
    text-align: center;
    padding: 2rem;
    color: #7f8c8d;
    background: #f8f9fa;
    border-radius: 8px;
}

.clotures-list {
    display: grid;
    gap: 1rem;
}

.cloture-card {
    background: #f8f9fa;
    padding: 1.5rem;
    border-radius: 8px;
    border-left: 4px solid #3498db;
}

.cloture-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 1rem;
    padding-bottom: 1rem;
    border-bottom: 1px solid #ddd;
}

.cloture-user {
    font-size: 0.85rem;
    color: #7f8c8d;
    margin-top: 0.25rem;
}

.cloture-total {
    font-size: 1.2rem;
    font-weight: bold;
    color: #27ae60;
}

.cloture-modes {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 0.75rem;
}

.mode-item {
    display: flex;
    justify-content: space-between;
    padding: 0.5rem;
    background: white;
    border-radius: 4px;
    font-size: 0.9rem;
}

.mode-item span:first-child {
    color: #7f8c8d;
}

.mode-item span:last-child {
    font-weight: 600;
    color: #2c3e50;
}
</style>
