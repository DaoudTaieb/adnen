import { defineStore } from 'pinia';
import axios from 'axios';

export const useCaisseStore = defineStore('caisse', {
    state: () => ({
        panier: [],
        client: null,
        remiseGlobale: 0,
        modePaiement: 'especes',
        montantEspeces: 0,
        montantCarte: 0,
        montantRecu: 0,
        recherche: '',
        articlesRecherches: [],
        rechercheClient: '',
        clientsRecherches: [],
        showModalClient: false,
        showModalPaiement: false,
        notes: '',
    }),

    getters: {
        totalHT: (state) => {
            return state.panier.reduce((sum, item) => {
                const prix = item.prix_unitaire * item.quantite - (item.remise || 0);
                return sum + prix;
            }, 0) - state.remiseGlobale;
        },

        totalTVA: (state) => {
            return state.panier.reduce((sum, item) => {
                const prix = item.prix_unitaire * item.quantite - (item.remise || 0);
                return sum + (prix * item.tva / 100);
            }, 0);
        },

        totalTTC: (state) => {
            return state.totalHT + state.totalTVA;
        },

        nombreArticles: (state) => {
            return state.panier.reduce((sum, item) => sum + item.quantite, 0);
        },

        monnaieARendre: (state) => {
            if (state.modePaiement === 'especes' && state.montantRecu > 0) {
                return Math.max(0, state.montantRecu - (state.totalTTC - (state.montantCarte || 0)));
            }
            return 0;
        },

        resteAPayer: (state) => {
            if (state.modePaiement === 'mixte') {
                const totalPaye = (state.montantEspeces || 0) + (state.montantCarte || 0);
                return Math.max(0, state.totalTTC - totalPaye);
            }
            if (state.modePaiement === 'especes' && state.montantRecu > 0) {
                return Math.max(0, state.totalTTC - state.montantRecu);
            }
            return 0;
        },
    },

    actions: {
        async rechercherArticle(search) {
            try {
                const response = await axios.get('/api/caisse/rechercher-article', {
                    params: { search }
                });
                this.articlesRecherches = response.data;
                return response.data;
            } catch (error) {
                console.error('Erreur recherche:', error);
                return [];
            }
        },

        ajouterAuPanier(article, quantite = 1) {
            const existing = this.panier.find(item => item.article_id === article.id);

            if (existing) {
                existing.quantite += quantite;
            } else {
                this.panier.push({
                    article_id: article.id,
                    article: article,
                    quantite: quantite,
                    prix_unitaire: article.prix_vente,
                    remise: 0,
                    tva: article.tva || 0,
                });
            }
        },

        modifierQuantite(index, quantite) {
            if (quantite <= 0) {
                this.panier.splice(index, 1);
            } else {
                this.panier[index].quantite = quantite;
            }
        },

        supprimerDuPanier(index) {
            this.panier.splice(index, 1);
        },

        viderPanier() {
            this.panier = [];
            this.client = null;
            this.remiseGlobale = 0;
            this.modePaiement = 'especes';
            this.montantEspeces = 0;
            this.montantCarte = 0;
            this.montantRecu = 0;
            this.notes = '';
        },

        async rechercherClient(search) {
            try {
                const response = await axios.get('/api/clients', {
                    params: { search, actif: 1, per_page: 10 }
                });
                this.clientsRecherches = response.data.data || response.data;
                return this.clientsRecherches;
            } catch (error) {
                console.error('Erreur recherche client:', error);
                return [];
            }
        },

        selectionnerClient(client) {
            this.client = client;
            this.showModalClient = false;
            this.rechercheClient = '';
        },

        retirerClient() {
            this.client = null;
        },

        modifierPrixUnitaire(index, nouveauPrix) {
            if (nouveauPrix >= 0) {
                this.panier[index].prix_unitaire = nouveauPrix;
            }
        },

        modifierRemise(index, remise) {
            if (remise >= 0) {
                this.panier[index].remise = remise;
            }
        },

        async creerVente() {
            try {
                const data = {
                    client_id: this.client?.id || null,
                    articles: this.panier.map(item => ({
                        article_id: item.article_id,
                        quantite: item.quantite,
                        remise: item.remise || 0,
                    })),
                    remise_globale: this.remiseGlobale,
                    mode_paiement: this.modePaiement,
                    montant_especes: this.modePaiement === 'especes' ? this.totalTTC : (this.montantEspeces || null),
                    montant_carte: this.modePaiement === 'carte' ? this.totalTTC : (this.montantCarte || null),
                    notes: this.notes || null,
                };

                const response = await axios.post('/api/caisse/vente', data);
                this.viderPanier();
                return { success: true, vente: response.data };
            } catch (error) {
                return {
                    success: false,
                    message: error.response?.data?.message || 'Erreur lors de la vente'
                };
            }
        },
    }
});

