<template>
    <div class="caisse-tactile">
        <!-- BARRE HAUTE -->
        <div class="barre-haute">
            <div class="barre-left">
                <div class="caissier-info">
                    <span class="icon">👤</span>
                    <div>
                        <div class="caissier-name">{{ user?.name || 'Caissier' }}</div>
                        <div class="caissier-role">{{ user?.role || 'Vendeur' }}</div>
                    </div>
                </div>
                <div class="date-heure">
                    <div class="date">{{ dateActuelle }}</div>
                    <div class="heure">{{ heureActuelle }}</div>
                </div>
            </div>
            <div class="barre-center">
                <div class="etat-caisse" :class="{'ouverte': true}">
                    <span class="status-dot"></span>
                    <span>CAISSE OUVERTE</span>
                </div>
            </div>
            <div class="barre-right">
                <button @click="ouvrirModalClient" class="btn-action-header" :class="{'active': client}">
                    <span class="icon">👤</span>
                    <span>{{ client ? (client.nom_complet || client.nom) : 'Client' }}</span>
                    <button v-if="client" @click.stop="retirerClient" class="btn-remove-small">×</button>
                </button>
            </div>
        </div>

        <div class="caisse-content">
            <!-- SECTION ARTICLES (Grille tactile) -->
            <div class="articles-section">
                <div class="search-bar">
                    <input
                        ref="searchInput"
                        type="text"
                        v-model="recherche"
                        @input="rechercherArticles"
                        @keydown.enter="ajouterPremierArticle"
                        placeholder="🔍 Rechercher article (code, code-barres, nom)..."
                        class="search-input-tactile"
                        autofocus
                    />
                </div>

                <!-- Grille d'articles favoris/rapides -->
                <div v-if="articlesFavoris.length > 0 && !recherche" class="articles-grid">
                    <div
                        v-for="article in articlesFavoris"
                        :key="article.id"
                        @click="ajouterAuPanier(article)"
                        class="article-card"
                        :class="{
                            'stock-faible': article.stock_actuel <= article.stock_minimum,
                            'stock-normal': article.stock_actuel > article.stock_minimum
                        }"
                    >
                        <div class="article-card-top">
                            <div class="article-icon-large">{{ getArticleIcon(article) }}</div>
                            <div v-if="article.categorie" class="article-categorie-badge">{{ article.categorie.nom.toUpperCase() }}</div>
                        </div>
                        <div class="article-card-content">
                            <div class="article-name-large">{{ article.designation }}</div>
                            <div class="article-code-display" v-if="article.code">{{ article.code }}</div>
                        </div>
                        <div class="article-card-bottom">
                            <div class="article-price-display">
                                <span class="price-amount">{{ formatMoney(article.prix_vente) }}</span>
                                <span class="stock-badge">
                                    <span class="stock-icon-small">📦</span>
                                    <span>{{ article.stock_actuel }} {{ article.unite || 'unité' }}</span>
                                </span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Résultats de recherche -->
                <div v-else-if="articlesRecherches.length > 0" class="articles-grid">
                    <div
                        v-for="article in articlesRecherches"
                        :key="article.id"
                        @click="ajouterAuPanier(article)"
                        class="article-card"
                        :class="{
                            'stock-faible': article.stock_actuel <= article.stock_minimum,
                            'stock-normal': article.stock_actuel > article.stock_minimum
                        }"
                    >
                        <div class="article-card-top">
                            <div class="article-icon-large">{{ getArticleIcon(article) }}</div>
                            <div v-if="article.categorie" class="article-categorie-badge">{{ article.categorie.nom.toUpperCase() }}</div>
                        </div>
                        <div class="article-card-content">
                            <div class="article-name-large">{{ article.designation }}</div>
                            <div class="article-code-display" v-if="article.code">{{ article.code }}</div>
                        </div>
                        <div class="article-card-bottom">
                            <div class="article-price-display">
                                <span class="price-amount">{{ formatMoney(article.prix_vente) }}</span>
                                <span class="stock-badge">
                                    <span class="stock-icon-small">📦</span>
                                    <span>{{ article.stock_actuel }} {{ article.unite || 'unité' }}</span>
                                </span>
                            </div>
                        </div>
                    </div>
                </div>

                <div v-else-if="recherche.length >= 2" class="no-articles">
                    Aucun article trouvé
                </div>
            </div>

            <!-- SECTION PANIER / TICKET -->
            <div class="panier-section">
                <div class="panier-header">
                    <h2>🛒 PANIER ({{ nombreArticles }} articles)</h2>
                    <button @click="viderPanier" class="btn-vider-tactile" v-if="panier.length > 0">🗑️ Vider</button>
                </div>

                <div class="panier-items-tactile">
                    <div v-for="(item, index) in panier" :key="index" class="panier-item-tactile">
                        <div class="item-main">
                            <div class="item-name">{{ item.article.designation }}</div>
                            <div class="item-controls-tactile">
                                <button @click="modifierQuantite(index, item.quantite - 1)" class="btn-qty-tactile">−</button>
                                <input
                                    type="number"
                                    v-model.number="item.quantite"
                                    @change="modifierQuantite(index, item.quantite)"
                                    min="1"
                                    :max="item.article.stock_actuel"
                                    class="qty-input-tactile"
                                />
                                <button @click="modifierQuantite(index, item.quantite + 1)" class="btn-qty-tactile">+</button>
                            </div>
                        </div>
                        <div class="item-price-tactile">
                            <div class="price-line">
                                <span>{{ item.quantite }} × {{ formatMoney(item.prix_unitaire) }}</span>
                                <span class="item-total">{{ formatMoney((item.prix_unitaire * item.quantite) - (item.remise || 0)) }}</span>
                            </div>
                            <button @click="supprimerDuPanier(index)" class="btn-remove-tactile">🗑️</button>
                        </div>
                    </div>
                    <div v-if="panier.length === 0" class="empty-panier-tactile">
                        <p>🛒 Panier vide</p>
                        <p class="hint">Recherchez et ajoutez des articles</p>
                    </div>
                </div>

                <!-- Totaux -->
                <div class="totaux-section">
                    <div class="total-line-tactile">
                        <span>Total HT:</span>
                        <span>{{ formatMoney(totalHT) }}</span>
                    </div>
                    <div class="total-line-tactile">
                        <span>TVA:</span>
                        <span>{{ formatMoney(totalTVA) }}</span>
                    </div>
                    <div class="total-line-tactile total-ttc-tactile">
                        <span>TOTAL TTC:</span>
                        <span class="total-amount-tactile">{{ formatMoney(totalTTC) }}</span>
                    </div>
                </div>

                <!-- ACTIONS -->
                <div class="actions-section">
                    <div class="actions-grid">
                        <button @click="ouvrirModalClient" class="btn-action-tactile" :class="{'active': client}">
                            👤 Client
                        </button>
                        <button @click="showModalRemise = true" class="btn-action-tactile" :class="{'active': remiseGlobale > 0}">
                            💰 Remise
                        </button>
                        <button @click="showModalPaiement = true" class="btn-action-tactile" :disabled="panier.length === 0">
                            💳 Paiement
                        </button>
                        <button @click="annulerVente" class="btn-action-tactile danger" :disabled="panier.length === 0">
                            ❌ Annuler
                        </button>
                    </div>

                    <!-- Bouton validation principal -->
                    <button 
                        @click="validerVente" 
                        class="btn-valider-tactile" 
                        :disabled="panier.length === 0 || !paiementValide"
                    >
                        ✅ VALIDER LA VENTE
                    </button>
                </div>
            </div>
        </div>

        <!-- Modal Client -->
        <div v-if="showModalClient" class="modal-overlay-tactile" @click="fermerModalClient">
            <div class="modal-content-tactile" @click.stop>
                <div class="modal-header-tactile">
                    <h2>👤 Sélectionner un client</h2>
                    <button @click="fermerModalClient" class="btn-close-tactile">×</button>
                </div>
                <div class="modal-body-tactile">
                    <input
                        type="text"
                        v-model="rechercheClient"
                        @input="rechercherClient"
                        placeholder="Rechercher par nom, téléphone..."
                        class="search-client-input-tactile"
                    />
                    <div v-if="clientsRecherches.length > 0" class="clients-list-tactile">
                        <div
                            v-for="clientItem in clientsRecherches"
                            :key="clientItem.id"
                            @click="selectionnerClient(clientItem)"
                            class="client-item-tactile"
                        >
                            <div class="client-name-tactile">{{ clientItem.nom_complet || clientItem.nom }}</div>
                            <div class="client-details-tactile">
                                <span v-if="clientItem.telephone">📞 {{ clientItem.telephone }}</span>
                                <span v-if="clientItem.solde" :class="{'solde-positif': clientItem.solde >= 0, 'solde-negatif': clientItem.solde < 0}">
                                    Solde: {{ formatMoney(clientItem.solde) }}
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal Paiement -->
        <div v-if="showModalPaiement" class="modal-overlay-tactile" @click="fermerModalPaiement">
            <div class="modal-content-tactile large" @click.stop>
                <div class="modal-header-tactile">
                    <h2>💳 Paiement</h2>
                    <button @click="fermerModalPaiement" class="btn-close-tactile">×</button>
                </div>
                <div class="modal-body-tactile">
                    <div class="paiement-total">
                        <div class="total-label">Total à payer:</div>
                        <div class="total-value-tactile">{{ formatMoney(totalTTC) }}</div>
                    </div>

                    <div class="mode-paiement-selector-tactile">
                        <label>Mode de paiement:</label>
                        <div class="mode-buttons">
                            <button 
                                @click="modePaiement = 'especes'; caisseStore.modePaiement = 'especes'"
                                class="btn-mode-tactile"
                                :class="{'active': modePaiement === 'especes'}"
                            >
                                💵 Espèces
                            </button>
                            <button 
                                @click="modePaiement = 'carte'; caisseStore.modePaiement = 'carte'"
                                class="btn-mode-tactile"
                                :class="{'active': modePaiement === 'carte'}"
                            >
                                💳 Carte
                            </button>
                            <button 
                                @click="modePaiement = 'mixte'; caisseStore.modePaiement = 'mixte'"
                                class="btn-mode-tactile"
                                :class="{'active': modePaiement === 'mixte'}"
                            >
                                💰 Mixte
                            </button>
                        </div>
                    </div>

                    <!-- Paiement espèces -->
                    <div v-if="modePaiement === 'especes'" class="paiement-form-tactile">
                        <label>Montant reçu:</label>
                        <input
                            type="number"
                            v-model.number="montantRecu"
                            @input="caisseStore.montantRecu = montantRecu"
                            step="0.001"
                            min="0"
                            class="montant-input-tactile"
                            placeholder="0.000"
                            autofocus
                        />
                        <div v-if="montantRecu > 0" class="monnaie-info-tactile">
                            <div class="monnaie-line-tactile" :class="{'positive': monnaieARendre >= 0, 'negative': monnaieARendre < 0}">
                                <span>Monnaie à rendre:</span>
                                <span class="monnaie-value-tactile">{{ formatMoney(monnaieARendre) }}</span>
                            </div>
                            <div v-if="resteAPayer > 0" class="monnaie-line-tactile warning">
                                <span>Reste à payer:</span>
                                <span>{{ formatMoney(resteAPayer) }}</span>
                            </div>
                        </div>
                    </div>

                    <!-- Paiement mixte -->
                    <div v-if="modePaiement === 'mixte'" class="paiement-form-tactile">
                        <div class="mixte-row-tactile">
                            <label>Espèces:</label>
                            <input
                                type="number"
                                v-model.number="montantEspeces"
                                @input="caisseStore.montantEspeces = montantEspeces"
                                step="0.001"
                                min="0"
                                class="montant-input-tactile"
                            />
                        </div>
                        <div class="mixte-row-tactile">
                            <label>Carte:</label>
                            <input
                                type="number"
                                v-model.number="montantCarte"
                                @input="caisseStore.montantCarte = montantCarte"
                                step="0.001"
                                min="0"
                                class="montant-input-tactile"
                            />
                        </div>
                        <div v-if="resteAPayer > 0" class="monnaie-line-tactile warning">
                            <span>Reste à payer:</span>
                            <span>{{ formatMoney(resteAPayer) }}</span>
                        </div>
                    </div>

                    <!-- Notes -->
                    <div class="notes-section-tactile">
                        <label>Notes (optionnel):</label>
                        <textarea
                            v-model="notes"
                            @input="caisseStore.notes = notes"
                            rows="3"
                            placeholder="Notes sur la vente..."
                            class="notes-input-tactile"
                        ></textarea>
                    </div>

                    <button @click="validerVente" class="btn-valider-modal-tactile" :disabled="!paiementValide">
                        ✅ Valider
                    </button>
                </div>
            </div>
        </div>

        <!-- Modal Remise -->
        <div v-if="showModalRemise" class="modal-overlay-tactile" @click="fermerModalRemise">
            <div class="modal-content-tactile" @click.stop>
                <div class="modal-header-tactile">
                    <h2>💰 Remise globale</h2>
                    <button @click="fermerModalRemise" class="btn-close-tactile">×</button>
                </div>
                <div class="modal-body-tactile">
                    <label>Montant de la remise:</label>
                    <input
                        type="number"
                        v-model.number="remiseGlobale"
                        @input="caisseStore.remiseGlobale = remiseGlobale"
                        step="0.001"
                        min="0"
                        class="montant-input-tactile"
                        placeholder="0.000"
                    />
                    <div class="remise-preview">
                        <div>Total avant remise: {{ formatMoney(totalTTC + remiseGlobale) }}</div>
                        <div class="remise-amount">Remise: -{{ formatMoney(remiseGlobale) }}</div>
                        <div class="total-after">Total après remise: {{ formatMoney(totalTTC) }}</div>
                    </div>
                    <button @click="fermerModalRemise" class="btn-confirm-tactile">Confirmer</button>
                </div>
            </div>
        </div>
    </div>
</template>

<script>
import { ref, computed, watch, onMounted, onUnmounted, nextTick } from 'vue';
import { useCaisseStore } from '../stores/caisse';
import { useAuthStore } from '../stores/auth';
import axios from 'axios';

export default {
    name: 'Caisse',
    setup() {
        const caisseStore = useCaisseStore();
        const authStore = useAuthStore();
        const recherche = ref('');
        const searchInput = ref(null);
        const rechercheClient = ref('');
        const showModalClient = ref(false);
        const showModalPaiement = ref(false);
        const showModalRemise = ref(false);
        const remiseGlobale = ref(0);
        const montantRecu = ref(0);
        const montantEspeces = ref(0);
        const montantCarte = ref(0);
        const notes = ref('');
        const modePaiement = ref('especes');
        const dateActuelle = ref('');
        const heureActuelle = ref('');
        const articlesFavoris = ref([]);

        const panier = computed(() => caisseStore.panier);
        const articlesRecherches = computed(() => caisseStore.articlesRecherches);
        const nombreArticles = computed(() => caisseStore.nombreArticles);
        const totalHT = computed(() => caisseStore.totalHT);
        const totalTVA = computed(() => caisseStore.totalTVA);
        const totalTTC = computed(() => caisseStore.totalTTC);
        const client = computed(() => caisseStore.client);
        const clientsRecherches = computed(() => caisseStore.clientsRecherches);
        const monnaieARendre = computed(() => caisseStore.monnaieARendre);
        const resteAPayer = computed(() => caisseStore.resteAPayer);
        const user = computed(() => authStore.user);

        const paiementValide = computed(() => {
            if (panier.value.length === 0) return false;
            if (modePaiement.value === 'especes') {
                return montantRecu.value >= totalTTC.value;
            }
            if (modePaiement.value === 'carte') {
                return true;
            }
            if (modePaiement.value === 'mixte') {
                return (montantEspeces.value + montantCarte.value) >= totalTTC.value;
            }
            return false;
        });

        // Mise à jour date/heure
        const updateDateTime = () => {
            const now = new Date();
            dateActuelle.value = now.toLocaleDateString('fr-FR', { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' });
            heureActuelle.value = now.toLocaleTimeString('fr-FR', { hour: '2-digit', minute: '2-digit', second: '2-digit' });
        };

        // Synchroniser les valeurs avec le store
        watch(() => caisseStore.remiseGlobale, (val) => remiseGlobale.value = val);
        watch(() => caisseStore.montantRecu, (val) => montantRecu.value = val);
        watch(() => caisseStore.montantEspeces, (val) => montantEspeces.value = val);
        watch(() => caisseStore.montantCarte, (val) => montantCarte.value = val);
        watch(() => caisseStore.modePaiement, (val) => modePaiement.value = val);
        watch(() => caisseStore.notes, (val) => notes.value = val);

        const rechercherArticles = async () => {
            if (recherche.value.length >= 2 || (recherche.value.length >= 8 && /^\d+$/.test(recherche.value))) {
                await caisseStore.rechercherArticle(recherche.value);
            } else {
                caisseStore.articlesRecherches = [];
            }
        };

        const chargerArticlesFavoris = async () => {
            try {
                const response = await axios.get('/api/articles', { params: { actif: 1, per_page: 20 } });
                articlesFavoris.value = response.data.data || response.data;
            } catch (error) {
                console.error('Erreur chargement articles favoris:', error);
            }
        };

        const ajouterPremierArticle = () => {
            if (articlesRecherches.value.length > 0) {
                ajouterAuPanier(articlesRecherches.value[0]);
            }
        };

        const ajouterAuPanier = (article) => {
            caisseStore.ajouterAuPanier(article);
            recherche.value = '';
            caisseStore.articlesRecherches = [];
            nextTick(() => {
                if (searchInput.value) {
                    searchInput.value.focus();
                }
            });
        };

        const modifierQuantite = (index, quantite) => {
            caisseStore.modifierQuantite(index, quantite);
        };

        const supprimerDuPanier = (index) => {
            caisseStore.supprimerDuPanier(index);
        };

        const viderPanier = () => {
            if (confirm('Voulez-vous vider le panier ?')) {
                caisseStore.viderPanier();
                remiseGlobale.value = 0;
                montantRecu.value = 0;
                montantEspeces.value = 0;
                montantCarte.value = 0;
                notes.value = '';
            }
        };

        const rechercherClient = async () => {
            if (rechercheClient.value.length >= 2) {
                await caisseStore.rechercherClient(rechercheClient.value);
            } else {
                caisseStore.clientsRecherches = [];
            }
        };

        const ouvrirModalClient = () => {
            showModalClient.value = true;
            rechercheClient.value = '';
            caisseStore.clientsRecherches = [];
        };

        const fermerModalClient = () => {
            showModalClient.value = false;
            rechercheClient.value = '';
        };

        const selectionnerClient = (clientItem) => {
            caisseStore.selectionnerClient(clientItem);
            fermerModalClient();
        };

        const retirerClient = () => {
            caisseStore.retirerClient();
        };

        const fermerModalPaiement = () => {
            showModalPaiement.value = false;
        };

        const fermerModalRemise = () => {
            showModalRemise.value = false;
        };

        const annulerVente = () => {
            if (confirm('Voulez-vous annuler cette vente et vider le panier ?')) {
                viderPanier();
            }
        };

        const formatMoney = (amount) => {
            return new Intl.NumberFormat('fr-FR', {
                style: 'currency',
                currency: 'TND',
                minimumFractionDigits: 3,
                maximumFractionDigits: 3
            }).format(amount || 0);
        };

        const calculerMarge = (prixAchat, prixVente) => {
            if (!prixAchat || prixAchat <= 0) return '0.0';
            const marge = ((prixVente - prixAchat) / prixAchat) * 100;
            return marge.toFixed(1);
        };

        const getArticleIcon = (article) => {
            const designation = article.designation?.toLowerCase() || '';
            if (designation.includes('café') || designation.includes('cafe')) return '☕';
            if (designation.includes('jus')) return '🧃';
            if (designation.includes('eau')) return '💧';
            if (designation.includes('sandwich')) return '🥪';
            if (designation.includes('chips')) return '🍟';
            if (designation.includes('gâteau') || designation.includes('gateau')) return '🍰';
            if (designation.includes('chocolat')) return '🍫';
            if (designation.includes('bonbon')) return '🍬';
            if (designation.includes('boisson')) return '🥤';
            if (designation.includes('pain')) return '🥖';
            if (designation.includes('lait')) return '🥛';
            if (designation.includes('fromage')) return '🧀';
            return '📦';
        };

        const validerVente = async () => {
            if (panier.value.length === 0) return;

            if (!paiementValide.value) {
                alert('Le paiement est incomplet');
                return;
            }

            const result = await caisseStore.creerVente();
            if (result.success) {
                showModalPaiement.value = false;
                alert('✅ Vente effectuée avec succès !');
                if (result.vente) {
                    const imprimer = confirm('Voulez-vous imprimer le ticket ?');
                    if (imprimer) {
                        window.open(`/tickets/${result.vente.id}/imprimer`, '_blank');
                    }
                }
            } else {
                alert('❌ Erreur: ' + result.message);
            }
        };

        // Mise à jour date/heure toutes les secondes
        let dateTimeInterval;
        onMounted(() => {
            updateDateTime();
            dateTimeInterval = setInterval(updateDateTime, 1000);
            chargerArticlesFavoris();

            // Raccourcis clavier
            const handleKeyPress = (e) => {
                if ((e.ctrlKey || e.metaKey) && e.key === 'Enter') {
                    e.preventDefault();
                    if (panier.value.length > 0 && !showModalPaiement.value) {
                        showModalPaiement.value = true;
                    }
                }
                if (e.key === 'F1') {
                    e.preventDefault();
                    ouvrirModalClient();
                }
            };
            window.addEventListener('keydown', handleKeyPress);
            return () => {
                window.removeEventListener('keydown', handleKeyPress);
                if (dateTimeInterval) clearInterval(dateTimeInterval);
            };
        });

        onUnmounted(() => {
            if (dateTimeInterval) clearInterval(dateTimeInterval);
        });

        return {
            caisseStore,
            recherche,
            searchInput,
            panier,
            articlesRecherches,
            articlesFavoris,
            nombreArticles,
            totalHT,
            totalTVA,
            totalTTC,
            modePaiement,
            client,
            rechercheClient,
            showModalClient,
            showModalPaiement,
            showModalRemise,
            clientsRecherches,
            remiseGlobale,
            montantRecu,
            montantEspeces,
            montantCarte,
            notes,
            monnaieARendre,
            resteAPayer,
            paiementValide,
            user,
            dateActuelle,
            heureActuelle,
            rechercherArticles,
            ajouterPremierArticle,
            ajouterAuPanier,
            modifierQuantite,
            supprimerDuPanier,
            viderPanier,
            rechercherClient,
            ouvrirModalClient,
            fermerModalClient,
            selectionnerClient,
            retirerClient,
            fermerModalPaiement,
            fermerModalRemise,
            annulerVente,
            formatMoney,
            validerVente,
            getArticleIcon,
            calculerMarge
        };
    }
}
</script>

<style scoped>
.caisse-tactile {
    height: 100vh;
    display: flex;
    flex-direction: column;
    background: #f5f5f5;
    overflow: hidden;
}

/* BARRE HAUTE */
.barre-haute {
    background: linear-gradient(135deg, #2c3e50 0%, #34495e 100%);
    color: white;
    padding: 1rem 2rem;
    display: flex;
    justify-content: space-between;
    align-items: center;
    box-shadow: 0 2px 10px rgba(0,0,0,0.2);
    z-index: 100;
}

.barre-left {
    display: flex;
    gap: 2rem;
    align-items: center;
}

.caissier-info {
    display: flex;
    align-items: center;
    gap: 0.75rem;
}

.caissier-info .icon {
    font-size: 2rem;
}

.caissier-name {
    font-weight: bold;
    font-size: 1.1rem;
}

.caissier-role {
    font-size: 0.85rem;
    opacity: 0.9;
}

.date-heure {
    display: flex;
    flex-direction: column;
    gap: 0.25rem;
}

.date {
    font-size: 0.9rem;
    opacity: 0.9;
}

.heure {
    font-size: 1.2rem;
    font-weight: bold;
    font-family: 'Courier New', monospace;
}

.barre-center {
    flex: 1;
    text-align: center;
}

.etat-caisse {
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
    padding: 0.5rem 1.5rem;
    background: rgba(255,255,255,0.2);
    border-radius: 20px;
    font-weight: bold;
    font-size: 1.1rem;
}

.status-dot {
    width: 12px;
    height: 12px;
    border-radius: 50%;
    background: #27ae60;
    animation: pulse 2s infinite;
}

@keyframes pulse {
    0%, 100% { opacity: 1; }
    50% { opacity: 0.5; }
}

.barre-right {
    display: flex;
    gap: 1rem;
}

.btn-action-header {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    padding: 0.75rem 1.5rem;
    background: rgba(255,255,255,0.2);
    border: 2px solid rgba(255,255,255,0.3);
    border-radius: 8px;
    color: white;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.3s;
}

.btn-action-header:hover {
    background: rgba(255,255,255,0.3);
}

.btn-action-header.active {
    background: #27ae60;
    border-color: #27ae60;
}

.btn-remove-small {
    background: rgba(255,255,255,0.3);
    border: none;
    color: white;
    width: 24px;
    height: 24px;
    border-radius: 50%;
    cursor: pointer;
    font-size: 1.2rem;
    margin-left: 0.5rem;
}

/* CONTENU PRINCIPAL */
.caisse-content {
    flex: 1;
    display: grid;
    grid-template-columns: 1.5fr 1fr;
    gap: 1rem;
    padding: 1rem;
    overflow: hidden;
}

/* SECTION ARTICLES */
.articles-section {
    background: white;
    border-radius: 10px;
    padding: 1rem;
    display: flex;
    flex-direction: column;
    overflow: hidden;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
}

.search-bar {
    margin-bottom: 1rem;
}

.search-input-tactile {
    width: 100%;
    padding: 1rem;
    font-size: 1.2rem;
    border: 3px solid #3498db;
    border-radius: 8px;
    font-weight: 600;
}

.articles-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
    gap: 1.5rem;
    overflow-y: auto;
    flex: 1;
    padding: 0.5rem;
}

.article-card {
    background: white;
    border-radius: 12px;
    padding: 1rem;
    cursor: pointer;
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    box-shadow: 0 2px 12px rgba(0, 0, 0, 0.08);
    border: 2px solid #e8e8e8;
    display: flex;
    flex-direction: column;
    aspect-ratio: 1 / 1;
    position: relative;
    overflow: hidden;
}

.article-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 6px 20px rgba(0, 0, 0, 0.12);
    border-color: #3498db;
}

.article-card.stock-normal {
    background: white;
}

.article-card.stock-faible {
    background: #fff5f5;
    border-color: #e74c3c;
}

.article-card-top {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    margin-bottom: 0.5rem;
    flex-shrink: 0;
}

.article-icon-large {
    font-size: 2rem;
    line-height: 1;
    opacity: 0.85;
    filter: drop-shadow(0 2px 4px rgba(0,0,0,0.1));
}

.article-categorie-badge {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    padding: 0.25rem 0.6rem;
    border-radius: 12px;
    font-size: 0.6rem;
    font-weight: 700;
    letter-spacing: 0.5px;
    box-shadow: 0 2px 6px rgba(102, 126, 234, 0.25);
    white-space: nowrap;
    text-transform: uppercase;
}

.article-card-content {
    flex: 1;
    display: flex;
    flex-direction: column;
    gap: 0.4rem;
    margin-bottom: 0.5rem;
    overflow: hidden;
    min-height: 0;
}

.article-name-large {
    font-weight: 600;
    font-size: 0.9rem;
    color: #2c3e50;
    line-height: 1.3;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
    flex-shrink: 0;
}

.article-code-display {
    font-size: 0.75rem;
    color: #7f8c8d;
    font-family: 'Courier New', monospace;
    background: #f5f5f5;
    padding: 0.25rem 0.5rem;
    border-radius: 4px;
    display: inline-block;
    align-self: flex-start;
    font-weight: 500;
    letter-spacing: 0.3px;
    flex-shrink: 0;
}

.article-card-bottom {
    padding-top: 0.5rem;
    border-top: 1px solid #f0f0f0;
    flex-shrink: 0;
}

.article-price-display {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 0.5rem;
    flex-wrap: wrap;
}

.price-amount {
    font-size: 1rem;
    font-weight: 700;
    color: #27ae60;
    line-height: 1.2;
    flex: 1;
    min-width: 0;
}

.stock-badge {
    display: flex;
    align-items: center;
    gap: 0.25rem;
    font-size: 0.7rem;
    color: #7f8c8d;
    background: #f8f9fa;
    padding: 0.25rem 0.5rem;
    border-radius: 5px;
    white-space: nowrap;
    flex-shrink: 0;
}

.article-card.stock-faible .stock-badge {
    background: #fff3cd;
    color: #856404;
    font-weight: 600;
}

.stock-icon-small {
    font-size: 0.8rem;
}

/* SECTION PANIER */
.panier-section {
    background: white;
    border-radius: 10px;
    padding: 1rem;
    display: flex;
    flex-direction: column;
    overflow: hidden;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
}

.panier-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 1rem;
    padding-bottom: 1rem;
    border-bottom: 2px solid #eee;
}

.panier-header h2 {
    margin: 0;
    color: #2c3e50;
    font-size: 1.3rem;
}

.btn-vider-tactile {
    padding: 0.5rem 1rem;
    background: #e74c3c;
    color: white;
    border: none;
    border-radius: 5px;
    cursor: pointer;
    font-weight: 600;
}

.panier-items-tactile {
    flex: 1;
    overflow-y: auto;
    margin-bottom: 1rem;
}

.panier-item-tactile {
    display: flex;
    justify-content: space-between;
    padding: 1rem;
    background: #f8f9fa;
    border-radius: 8px;
    margin-bottom: 0.5rem;
    border-left: 4px solid #3498db;
}

.item-main {
    flex: 1;
}

.item-name {
    font-weight: bold;
    margin-bottom: 0.5rem;
    font-size: 1.1rem;
}

.item-controls-tactile {
    display: flex;
    gap: 0.5rem;
    align-items: center;
}

.btn-qty-tactile {
    background: #3498db;
    color: white;
    border: none;
    width: 40px;
    height: 40px;
    border-radius: 5px;
    font-size: 1.5rem;
    cursor: pointer;
    font-weight: bold;
}

.qty-input-tactile {
    width: 80px;
    padding: 0.5rem;
    border: 2px solid #ddd;
    border-radius: 5px;
    text-align: center;
    font-size: 1.1rem;
    font-weight: bold;
}

.item-price-tactile {
    display: flex;
    flex-direction: column;
    align-items: flex-end;
    gap: 0.5rem;
}

.price-line {
    display: flex;
    flex-direction: column;
    align-items: flex-end;
    gap: 0.25rem;
}

.item-total {
    font-weight: bold;
    font-size: 1.1rem;
    color: #27ae60;
}

.btn-remove-tactile {
    background: #e74c3c;
    color: white;
    border: none;
    padding: 0.5rem;
    border-radius: 5px;
    cursor: pointer;
    font-size: 1.2rem;
}

.totaux-section {
    border-top: 2px solid #eee;
    padding-top: 1rem;
    margin-bottom: 1rem;
}

.total-line-tactile {
    display: flex;
    justify-content: space-between;
    margin-bottom: 0.5rem;
    font-size: 1.1rem;
}

.total-ttc-tactile {
    font-size: 1.5rem;
    font-weight: bold;
    border-top: 3px solid #2c3e50;
    padding-top: 0.5rem;
    margin-top: 0.5rem;
}

.total-amount-tactile {
    font-size: 1.8rem;
    color: #27ae60;
}

/* ACTIONS */
.actions-section {
    border-top: 2px solid #eee;
    padding-top: 1rem;
}

.actions-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 0.5rem;
    margin-bottom: 1rem;
}

.btn-action-tactile {
    padding: 1rem;
    background: #3498db;
    color: white;
    border: none;
    border-radius: 8px;
    font-size: 1.1rem;
    font-weight: bold;
    cursor: pointer;
    transition: all 0.3s;
}

.btn-action-tactile:hover:not(:disabled) {
    transform: translateY(-2px);
    box-shadow: 0 4px 10px rgba(52, 152, 219, 0.4);
}

.btn-action-tactile.active {
    background: #27ae60;
}

.btn-action-tactile.danger {
    background: #e74c3c;
}

.btn-action-tactile:disabled {
    opacity: 0.5;
    cursor: not-allowed;
}

.btn-valider-tactile {
    width: 100%;
    padding: 1.5rem;
    background: linear-gradient(135deg, #27ae60 0%, #229954 100%);
    color: white;
    border: none;
    border-radius: 10px;
    font-size: 1.5rem;
    font-weight: bold;
    cursor: pointer;
    box-shadow: 0 4px 15px rgba(39, 174, 96, 0.4);
    transition: all 0.3s;
}

.btn-valider-tactile:hover:not(:disabled) {
    transform: translateY(-3px);
    box-shadow: 0 6px 20px rgba(39, 174, 96, 0.6);
}

.btn-valider-tactile:disabled {
    opacity: 0.5;
    cursor: not-allowed;
}

/* MODALS */
.modal-overlay-tactile {
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: rgba(0, 0, 0, 0.7);
    display: flex;
    justify-content: center;
    align-items: center;
    z-index: 1000;
}

.modal-content-tactile {
    background: white;
    padding: 2rem;
    border-radius: 15px;
    width: 90%;
    max-width: 500px;
    max-height: 90vh;
    overflow-y: auto;
    box-shadow: 0 10px 40px rgba(0,0,0,0.3);
}

.modal-content-tactile.large {
    max-width: 700px;
}

.modal-header-tactile {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 1.5rem;
    padding-bottom: 1rem;
    border-bottom: 2px solid #eee;
}

.modal-header-tactile h2 {
    margin: 0;
    color: #2c3e50;
}

.btn-close-tactile {
    background: #e74c3c;
    color: white;
    border: none;
    width: 40px;
    height: 40px;
    border-radius: 50%;
    cursor: pointer;
    font-size: 1.5rem;
    font-weight: bold;
}

.search-client-input-tactile {
    width: 100%;
    padding: 1rem;
    border: 2px solid #ddd;
    border-radius: 8px;
    font-size: 1.1rem;
    margin-bottom: 1rem;
}

.clients-list-tactile {
    max-height: 400px;
    overflow-y: auto;
}

.client-item-tactile {
    padding: 1rem;
    border: 1px solid #ddd;
    border-radius: 8px;
    margin-bottom: 0.5rem;
    cursor: pointer;
    transition: all 0.3s;
}

.client-item-tactile:hover {
    background: #f8f9fa;
    transform: translateX(5px);
}

.client-name-tactile {
    font-weight: bold;
    margin-bottom: 0.5rem;
    font-size: 1.1rem;
}

.client-details-tactile {
    display: flex;
    gap: 1rem;
    font-size: 0.9rem;
    color: #7f8c8d;
}

.paiement-total {
    text-align: center;
    padding: 1.5rem;
    background: #f8f9fa;
    border-radius: 10px;
    margin-bottom: 1.5rem;
}

.total-label {
    font-size: 1rem;
    color: #7f8c8d;
    margin-bottom: 0.5rem;
}

.total-value-tactile {
    font-size: 2.5rem;
    font-weight: bold;
    color: #27ae60;
}

.mode-paiement-selector-tactile {
    margin-bottom: 1.5rem;
}

.mode-paiement-selector-tactile label {
    display: block;
    margin-bottom: 0.75rem;
    font-weight: 600;
    font-size: 1.1rem;
}

.mode-buttons {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 0.5rem;
}

.btn-mode-tactile {
    padding: 1rem;
    background: #ecf0f1;
    border: 3px solid #bdc3c7;
    border-radius: 10px;
    font-size: 1.1rem;
    font-weight: bold;
    cursor: pointer;
    transition: all 0.3s;
}

.btn-mode-tactile.active {
    background: #3498db;
    color: white;
    border-color: #2980b9;
}

.paiement-form-tactile {
    margin-bottom: 1.5rem;
}

.paiement-form-tactile label {
    display: block;
    margin-bottom: 0.5rem;
    font-weight: 600;
}

.montant-input-tactile {
    width: 100%;
    padding: 1rem;
    border: 3px solid #3498db;
    border-radius: 8px;
    font-size: 1.5rem;
    font-weight: bold;
    text-align: center;
}

.mixte-row-tactile {
    margin-bottom: 1rem;
}

.monnaie-info-tactile {
    margin-top: 1rem;
    padding: 1rem;
    background: #f8f9fa;
    border-radius: 8px;
}

.monnaie-line-tactile {
    display: flex;
    justify-content: space-between;
    font-size: 1.2rem;
    font-weight: bold;
    margin-bottom: 0.5rem;
}

.monnaie-line-tactile.positive {
    color: #27ae60;
}

.monnaie-line-tactile.negative,
.monnaie-line-tactile.warning {
    color: #e74c3c;
}

.monnaie-value-tactile {
    font-size: 1.5rem;
}

.notes-section-tactile {
    margin-bottom: 1.5rem;
}

.notes-section-tactile label {
    display: block;
    margin-bottom: 0.5rem;
    font-weight: 600;
}

.notes-input-tactile {
    width: 100%;
    padding: 0.75rem;
    border: 2px solid #ddd;
    border-radius: 8px;
    font-family: inherit;
    resize: vertical;
}

.btn-valider-modal-tactile {
    width: 100%;
    padding: 1.25rem;
    background: linear-gradient(135deg, #27ae60 0%, #229954 100%);
    color: white;
    border: none;
    border-radius: 10px;
    font-size: 1.3rem;
    font-weight: bold;
    cursor: pointer;
}

.btn-valider-modal-tactile:disabled {
    opacity: 0.5;
    cursor: not-allowed;
}

.remise-preview {
    margin: 1rem 0;
    padding: 1rem;
    background: #fff3cd;
    border-radius: 8px;
}

.remise-amount {
    color: #e74c3c;
    font-weight: bold;
    font-size: 1.2rem;
}

.total-after {
    font-weight: bold;
    font-size: 1.3rem;
    color: #27ae60;
    margin-top: 0.5rem;
}

.btn-confirm-tactile {
    width: 100%;
    padding: 1rem;
    background: #3498db;
    color: white;
    border: none;
    border-radius: 8px;
    font-size: 1.2rem;
    font-weight: bold;
    cursor: pointer;
    margin-top: 1rem;
}

.empty-panier-tactile {
    text-align: center;
    padding: 3rem;
    color: #7f8c8d;
}

.hint {
    font-size: 0.9rem;
    margin-top: 0.5rem;
}

.no-articles {
    text-align: center;
    padding: 3rem;
    color: #7f8c8d;
}

.solde-positif {
    color: #e74c3c;
    font-weight: bold;
}

.solde-negatif {
    color: #27ae60;
    font-weight: bold;
}

/* Responsive Design */
@media (max-width: 1024px) {
    .caisse-tactile {
        height: auto;
        min-height: 100vh;
    }

    .contenu-principal {
        flex-direction: column;
    }

    .zone-articles {
        width: 100%;
        max-height: 50vh;
    }

    .zone-panier {
        width: 100%;
        max-height: 50vh;
    }

    .barre-haute {
        padding: 0.75rem 1rem;
        flex-wrap: wrap;
        gap: 1rem;
    }

    .barre-left {
        gap: 1rem;
    }

    .caissier-info .icon {
        font-size: 1.5rem;
    }

    .recherche-box {
        flex: 1;
        min-width: 200px;
    }
}

@media (max-width: 768px) {
    .caisse-tactile {
        height: auto;
        min-height: 100vh;
    }

    .barre-haute {
        padding: 0.5rem;
        flex-direction: column;
        align-items: stretch;
    }

    .barre-left {
        flex-direction: column;
        gap: 0.5rem;
        width: 100%;
    }

    .caissier-info {
        width: 100%;
        justify-content: center;
    }

    .recherche-box {
        width: 100%;
    }

    .recherche-input {
        font-size: 1rem;
    }

    .contenu-principal {
        flex-direction: column;
        height: auto;
    }

    .zone-articles {
        width: 100%;
        max-height: 40vh;
        padding: 0.5rem;
    }

    .zone-panier {
        width: 100%;
        max-height: 60vh;
        padding: 0.5rem;
    }

    .panier-header {
        padding: 0.75rem;
    }

    .panier-header h2 {
        font-size: 1.2rem;
    }

    .panier-items {
        padding: 0.5rem;
    }

    .panier-item {
        padding: 0.75rem;
        margin-bottom: 0.5rem;
    }

    .panier-footer {
        padding: 0.75rem;
    }

    .totaux-section {
        padding: 0.75rem;
    }

    .total-line {
        font-size: 0.9rem;
    }

    .total-grand {
        font-size: 1.2rem;
    }

    .actions-panier {
        flex-direction: column;
        gap: 0.5rem;
    }

    .btn-action {
        width: 100%;
        padding: 0.75rem;
        font-size: 1rem;
    }

    .articles-grid {
        grid-template-columns: repeat(auto-fill, minmax(120px, 1fr));
        gap: 0.5rem;
    }

    .article-card {
        padding: 0.75rem;
    }

    .article-card h3 {
        font-size: 0.9rem;
    }

    .article-card .prix {
        font-size: 0.85rem;
    }

    .modal-content {
        width: 95%;
        max-width: 95%;
        padding: 1rem;
    }
}

@media (max-width: 480px) {
    .barre-haute {
        padding: 0.5rem;
    }

    .caissier-info .icon {
        font-size: 1.2rem;
    }

    .date-heure {
        font-size: 0.8rem;
    }

    .zone-articles {
        max-height: 35vh;
        padding: 0.25rem;
    }

    .zone-panier {
        max-height: 65vh;
        padding: 0.25rem;
    }

    .articles-grid {
        grid-template-columns: repeat(auto-fill, minmax(100px, 1fr));
        gap: 0.25rem;
    }

    .article-card {
        padding: 0.5rem;
    }

    .article-card h3 {
        font-size: 0.8rem;
    }

    .article-card .prix {
        font-size: 0.75rem;
    }

    .panier-item {
        padding: 0.5rem;
        flex-direction: column;
        gap: 0.5rem;
    }

    .item-info {
        width: 100%;
    }

    .item-actions {
        width: 100%;
        justify-content: space-between;
    }

    .btn-quantity {
        padding: 0.4rem 0.6rem;
        font-size: 0.9rem;
    }

    .modal-content {
        width: 98%;
        padding: 0.75rem;
    }

    .form-group {
        margin-bottom: 1rem;
    }

    .form-actions {
        flex-direction: column;
    }

    .btn-cancel,
    .btn-submit {
        width: 100%;
    }
}
</style>
