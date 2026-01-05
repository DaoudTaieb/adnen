<template>
    <div class="article-form-page">
        <div class="page-header">
            <h1>{{ isEdit ? 'Modifier' : 'Créer' }} un article</h1>
            <router-link to="/articles" class="btn-back">← Retour</router-link>
        </div>

        <div v-if="loading" class="loading">
            Chargement...
        </div>

        <form v-else @submit.prevent="sauvegarder" class="article-form">
            <div class="form-grid">
                <div class="form-group">
                    <label>Code *</label>
                    <input
                        type="text"
                        v-model="article.code"
                        required
                        :disabled="isEdit"
                        placeholder="ART001"
                    />
                </div>

                <div class="form-group">
                    <label>Code-barres</label>
                    <input
                        type="text"
                        v-model="article.code_barre"
                        placeholder="1234567890123"
                    />
                </div>

                <div class="form-group">
                    <label>Référence</label>
                    <input
                        type="text"
                        v-model="article.reference"
                        placeholder="REF001"
                    />
                </div>

                <div class="form-group">
                    <label>Site</label>
                    <input
                        type="text"
                        v-model="article.site"
                        placeholder="Site"
                    />
                </div>

                <div class="form-group full-width">
                    <label>Désignation *</label>
                    <input
                        type="text"
                        v-model="article.designation"
                        required
                        placeholder="Nom de l'article"
                    />
                </div>

                <div class="form-group full-width">
                    <label>Description</label>
                    <textarea
                        v-model="article.description"
                        rows="3"
                        placeholder="Description détaillée de l'article"
                    ></textarea>
                </div>

                <div class="form-group">
                    <label>Famille (Catégorie)</label>
                    <select v-model="article.categorie_id">
                        <option value="">Aucune catégorie</option>
                        <option v-for="cat in categories" :key="cat.id" :value="cat.id">
                            {{ cat.nom }}
                        </option>
                    </select>
                </div>

                <div class="form-group">
                    <label>Sous-famille (Sous-catégorie)</label>
                    <select v-model="article.sous_categorie_id">
                        <option value="">Aucune sous-catégorie</option>
                        <option v-for="cat in categories" :key="cat.id" :value="cat.id">
                            {{ cat.nom }}
                        </option>
                    </select>
                </div>

                <div class="form-group">
                    <label>Unité</label>
                    <input
                        type="text"
                        v-model="article.unite"
                        placeholder="unité"
                    />
                </div>

                <div class="form-group">
                    <label>AchHT (Prix d'achat HT) *</label>
                    <input
                        type="number"
                        v-model.number="article.prix_achat"
                        required
                        step="0.01"
                        min="0"
                        placeholder="0.00"
                        @input="calculerMontants"
                    />
                </div>

                <div class="form-group">
                    <label>VenHT (Prix de vente HT) *</label>
                    <input
                        type="number"
                        v-model.number="article.prix_vente"
                        required
                        step="0.01"
                        min="0"
                        placeholder="0.00"
                        @input="calculerMontants"
                    />
                </div>

                <div class="form-group">
                    <label>F.Taxe (TVA %) *</label>
                    <input
                        type="number"
                        v-model.number="article.tva"
                        step="0.01"
                        min="0"
                        max="100"
                        placeholder="20"
                        @input="calculerMontants"
                    />
                </div>

                <div class="form-group">
                    <label>AchTTC (Achat TTC)</label>
                    <input
                        type="text"
                        :value="formatMoney(achTTC)"
                        readonly
                        class="readonly-field"
                    />
                </div>

                <div class="form-group">
                    <label>VenTTC (Vente TTC)</label>
                    <input
                        type="text"
                        :value="formatMoney(venTTC)"
                        readonly
                        class="readonly-field"
                    />
                </div>

                <div class="form-group">
                    <label>%Marge</label>
                    <input
                        type="text"
                        :value="margePourcentage + '%'"
                        readonly
                        class="readonly-field"
                    />
                </div>

                <div class="form-group">
                    <label>Stock</label>
                    <input
                        type="number"
                        v-model.number="article.stock_actuel"
                        min="0"
                        placeholder="0"
                    />
                </div>

                <div class="form-group">
                    <label>Stock minimum</label>
                    <input
                        type="number"
                        v-model.number="article.stock_minimum"
                        min="0"
                        placeholder="0"
                    />
                </div>

                <div class="form-group">
                    <label>Date Départ</label>
                    <input
                        type="date"
                        v-model="article.date_depart"
                    />
                </div>

                <div class="form-group" v-if="isEdit && article.quantite_vendue !== undefined">
                    <label>Vente (Quantité vendue)</label>
                    <input
                        type="text"
                        :value="article.quantite_vendue || 0"
                        readonly
                        class="readonly-field"
                    />
                </div>

                <div class="form-group" v-if="isEdit && article.quantite_achetee !== undefined">
                    <label>Achat (Quantité achetée)</label>
                    <input
                        type="text"
                        :value="article.quantite_achetee || 0"
                        readonly
                        class="readonly-field"
                    />
                </div>

                <div class="form-group" v-if="isEdit && article.prix_achat_moyen !== undefined">
                    <label>PAchMoy (Prix Achat Moyen)</label>
                    <input
                        type="text"
                        :value="formatMoney(article.prix_achat_moyen)"
                        readonly
                        class="readonly-field"
                    />
                </div>

                <div class="form-group" v-if="isEdit && article.dernier_achat_ht !== undefined">
                    <label>Der.Ach.HT (Dernier Achat HT)</label>
                    <input
                        type="text"
                        :value="formatMoney(article.dernier_achat_ht)"
                        readonly
                        class="readonly-field"
                    />
                </div>

                <div class="form-group full-width">
                    <label class="checkbox-label">
                        <input
                            type="checkbox"
                            v-model="article.actif"
                        />
                        Article actif
                    </label>
                </div>
            </div>

            <div v-if="error" class="error-message">
                {{ error }}
            </div>

            <div class="form-actions">
                <router-link to="/articles" class="btn-cancel">Annuler</router-link>
                <button type="submit" :disabled="saving" class="btn-submit">
                    {{ saving ? 'Enregistrement...' : 'Enregistrer' }}
                </button>
            </div>
        </form>
    </div>
</template>

<script>
import { ref, computed, onMounted } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import axios from 'axios';

export default {
    name: 'ArticleForm',
    setup() {
        const route = useRoute();
        const router = useRouter();
        const isEdit = computed(() => !!route.params.id);
        const loading = ref(false);
        const saving = ref(false);
        const error = ref('');
        const categories = ref([]);
        const article = ref({
            code: '',
            code_barre: '',
            reference: '',
            site: '',
            designation: '',
            description: '',
            categorie_id: null,
            sous_categorie_id: null,
            prix_achat: 0,
            prix_vente: 0,
            stock_actuel: 0,
            stock_minimum: 0,
            date_depart: null,
            unite: 'unité',
            tva: 20,
            actif: true
        });

        // Calculs automatiques
        const achTTC = computed(() => {
            if (!article.value.prix_achat || !article.value.tva) return 0;
            return article.value.prix_achat * (1 + article.value.tva / 100);
        });

        const venTTC = computed(() => {
            if (!article.value.prix_vente || !article.value.tva) return 0;
            return article.value.prix_vente * (1 + article.value.tva / 100);
        });

        const margePourcentage = computed(() => {
            if (!article.value.prix_achat || article.value.prix_achat === 0) return 0;
            return (((article.value.prix_vente - article.value.prix_achat) / article.value.prix_achat) * 100).toFixed(2);
        });

        const formatMoney = (amount) => {
            return new Intl.NumberFormat('fr-FR', {
                style: 'currency',
                currency: 'TND'
            }).format(amount || 0);
        };

        const calculerMontants = () => {
            // Les calculs sont automatiques via les computed properties
        };

        const chargerCategories = async () => {
            try {
                const response = await axios.get('/api/categories');
                categories.value = response.data;
            } catch (error) {
                console.error('Erreur chargement catégories:', error);
            }
        };

        const chargerArticle = async () => {
            if (!isEdit.value) return;

            loading.value = true;
            try {
                const response = await axios.get(`/api/articles/${route.params.id}`);
                article.value = response.data;
            } catch (error) {
                console.error('Erreur chargement article:', error);
                router.push('/articles');
            } finally {
                loading.value = false;
            }
        };

        const sauvegarder = async () => {
            saving.value = true;
            error.value = '';

            try {
                if (isEdit.value) {
                    await axios.put(`/api/articles/${route.params.id}`, article.value);
                } else {
                    await axios.post('/api/articles', article.value);
                }

                router.push('/articles');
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

        onMounted(() => {
            chargerCategories();
            if (isEdit.value) {
                chargerArticle();
            }
        });

        return {
            isEdit,
            loading,
            saving,
            error,
            categories,
            article,
            achTTC,
            venTTC,
            margePourcentage,
            formatMoney,
            calculerMontants,
            sauvegarder
        };
    }
}
</script>

<style scoped>
.article-form-page {
    max-width: 1000px;
    margin: 0 auto;
}

.page-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 2rem;
}

.btn-back {
    padding: 0.75rem 1.5rem;
    background: #95a5a6;
    color: white;
    text-decoration: none;
    border-radius: 5px;
    font-weight: 600;
    transition: background 0.3s;
}

.btn-back:hover {
    background: #7f8c8d;
}

.loading {
    text-align: center;
    padding: 3rem;
    color: #7f8c8d;
    font-size: 1.2rem;
}

.article-form {
    background: white;
    padding: 2rem;
    border-radius: 10px;
    box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
}

.form-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 1.5rem;
    margin-bottom: 2rem;
}

.form-group {
    display: flex;
    flex-direction: column;
}

.form-group.full-width {
    grid-column: 1 / -1;
}

.form-group label {
    margin-bottom: 0.5rem;
    font-weight: 500;
    color: #2c3e50;
}

.form-group input,
.form-group select,
.form-group textarea {
    padding: 0.75rem;
    border: 1px solid #ddd;
    border-radius: 5px;
    font-size: 1rem;
    transition: border-color 0.3s;
}

.form-group input:focus,
.form-group select:focus,
.form-group textarea:focus {
    outline: none;
    border-color: #3498db;
}

.form-group input:disabled {
    background: #f5f5f5;
    cursor: not-allowed;
}

.readonly-field {
    background: #f8f9fa;
    color: #6c757d;
    cursor: not-allowed;
    font-weight: 500;
}

.checkbox-label {
    flex-direction: row;
    align-items: center;
    gap: 0.5rem;
    cursor: pointer;
}

.checkbox-label input[type="checkbox"] {
    width: auto;
    cursor: pointer;
}

.error-message {
    background: #fee;
    color: #c33;
    padding: 1rem;
    border-radius: 5px;
    margin-bottom: 1rem;
    border-left: 4px solid #e74c3c;
}

.form-actions {
    display: flex;
    justify-content: flex-end;
    gap: 1rem;
    padding-top: 2rem;
    border-top: 1px solid #eee;
}

.btn-cancel {
    padding: 0.75rem 2rem;
    background: #95a5a6;
    color: white;
    text-decoration: none;
    border-radius: 5px;
    font-weight: 600;
    transition: background 0.3s;
}

.btn-cancel:hover {
    background: #7f8c8d;
}

.btn-submit {
    padding: 0.75rem 2rem;
    background: #27ae60;
    color: white;
    border: none;
    border-radius: 5px;
    font-weight: 600;
    font-size: 1rem;
    cursor: pointer;
    transition: background 0.3s;
}

.btn-submit:hover:not(:disabled) {
    background: #229954;
}

.btn-submit:disabled {
    opacity: 0.6;
    cursor: not-allowed;
}

/* Responsive Design */
@media (max-width: 768px) {
    .article-form-page {
        padding: 1rem;
    }

    .page-header {
        flex-direction: column;
        gap: 1rem;
        align-items: stretch;
    }

    .form-grid {
        grid-template-columns: 1fr;
    }

    .form-group.full-width {
        grid-column: 1;
    }
}

@media (max-width: 480px) {
    .article-form-page {
        padding: 0.5rem;
    }

    .page-header h1 {
        font-size: 1.5rem;
    }

    .form-actions {
        flex-direction: column;
    }

    .btn-back,
    .btn-submit {
        width: 100%;
    }
}
</style>
