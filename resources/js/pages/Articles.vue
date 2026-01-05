<template>
    <div class="articles-page">
        <div class="page-header">
            <h1>Articles</h1>
            <router-link to="/articles/create" class="btn-primary">+ Nouvel article</router-link>
        </div>

        <div class="filters-section">
            <div class="search-box">
                <input
                    type="text"
                    v-model="filters.search"
                    @input="rechercher"
                    placeholder="Rechercher par code, code-barres ou désignation..."
                    class="search-input"
                />
            </div>
            <div class="filters-row">
                <select v-model="filters.categorie_id" @change="rechercher" class="filter-select">
                    <option value="">Toutes les catégories</option>
                    <option v-for="cat in categories" :key="cat.id" :value="cat.id">
                        {{ cat.nom }}
                    </option>
                </select>
                <select v-model="filters.actif" @change="rechercher" class="filter-select">
                    <option value="">Tous</option>
                    <option value="1">Actifs uniquement</option>
                    <option value="0">Inactifs uniquement</option>
                </select>
                <label class="checkbox-label">
                    <input type="checkbox" v-model="filters.stock_faible" @change="rechercher" />
                    Stock faible uniquement
                </label>
            </div>
        </div>

        <div v-if="loading" class="loading">
            Chargement...
        </div>

        <div v-else-if="articles.length === 0" class="no-results">
            Aucun article trouvé
        </div>

        <div v-else class="articles-list">
            <div v-for="article in articles" :key="article.id" class="article-card">
                <div class="article-header">
                    <h3>{{ article.designation }}</h3>
                    <span :class="['badge', article.actif ? 'badge-success' : 'badge-danger']">
                        {{ article.actif ? 'Actif' : 'Inactif' }}
                    </span>
                </div>
                <p class="article-code">Code: {{ article.code }}</p>
                <div v-if="article.categorie" class="article-categorie">
                    Catégorie: {{ article.categorie.nom }}
                </div>
                <div class="article-details">
                    <div>
                        <strong>Prix vente:</strong> {{ formatMoney(article.prix_vente) }}
                    </div>
                    <div>
                        <strong>Stock:</strong> 
                        <span :class="{'stock-faible': article.stock_actuel <= article.stock_minimum}">
                            {{ article.stock_actuel }} {{ article.unite }}
                        </span>
                    </div>
                </div>
                <div v-if="article.stock_actuel <= article.stock_minimum" class="alerte-stock">
                    ⚠️ Stock minimum atteint ({{ article.stock_minimum }})
                </div>
                <div class="article-actions">
                    <router-link :to="`/articles/${article.id}/edit`" class="btn-edit">Modifier</router-link>
                    <button 
                        v-if="article.code_barre" 
                        @click="imprimerCodeBarre(article)" 
                        class="btn-print-barcode"
                        title="Imprimer le code-barres"
                    >
                        🏷️ Code-barres
                    </button>
                    <button @click="supprimerArticle(article)" class="btn-delete">Supprimer</button>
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
    </div>
</template>

<script>
import { ref, onMounted, watch } from 'vue';
import axios from 'axios';

export default {
    name: 'Articles',
    setup() {
        const articles = ref([]);
        const categories = ref([]);
        const loading = ref(false);
        const pagination = ref(null);
        const filters = ref({
            search: '',
            categorie_id: '',
            actif: '',
            stock_faible: false
        });

        const formatMoney = (amount) => {
            return new Intl.NumberFormat('fr-FR', {
                style: 'currency',
                currency: 'TND'
            }).format(amount);
        };

        const chargerCategories = async () => {
            try {
                const response = await axios.get('/api/categories');
                categories.value = response.data;
            } catch (error) {
                console.error('Erreur chargement catégories:', error);
            }
        };

        const chargerArticles = async (page = 1) => {
            loading.value = true;
            try {
                const params = {
                    page: page,
                    per_page: 12
                };

                if (filters.value.search) {
                    params.search = filters.value.search;
                }
                if (filters.value.categorie_id) {
                    params.categorie_id = filters.value.categorie_id;
                }
                if (filters.value.actif !== '') {
                    params.actif = filters.value.actif;
                }
                if (filters.value.stock_faible) {
                    params.stock_faible = true;
                }

                const response = await axios.get('/api/articles', { params });
                
                if (response.data.data) {
                    articles.value = response.data.data;
                    pagination.value = {
                        current_page: response.data.current_page,
                        last_page: response.data.last_page,
                        per_page: response.data.per_page,
                        total: response.data.total
                    };
                } else {
                    articles.value = response.data;
                    pagination.value = null;
                }
            } catch (error) {
                console.error('Erreur chargement articles:', error);
                articles.value = [];
            } finally {
                loading.value = false;
            }
        };

        const rechercher = () => {
            chargerArticles(1);
        };

        const changerPage = (page) => {
            chargerArticles(page);
        };

        const supprimerArticle = async (article) => {
            if (!confirm(`Êtes-vous sûr de vouloir supprimer l'article "${article.designation}" ?`)) {
                return;
            }

            try {
                await axios.delete(`/api/articles/${article.id}`);
                alert('Article supprimé avec succès');
                chargerArticles(pagination.value?.current_page || 1);
            } catch (error) {
                alert('Erreur lors de la suppression');
            }
        };

        const imprimerCodeBarre = (article) => {
            if (!article.code_barre) {
                alert('Cet article n\'a pas de code-barres');
                return;
            }
            // Ouvrir la page d'impression dans une nouvelle fenêtre
            window.open(`/articles/${article.id}/imprimer-code-barre`, '_blank');
        };

        onMounted(() => {
            chargerCategories();
            chargerArticles();
        });

        return {
            articles,
            categories,
            loading,
            pagination,
            filters,
            formatMoney,
            rechercher,
            changerPage,
            supprimerArticle,
            imprimerCodeBarre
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
    background: #3498db;
    color: white;
    text-decoration: none;
    border-radius: 5px;
    font-weight: 600;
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
    flex-wrap: wrap;
}

.filter-select {
    padding: 0.5rem;
    border: 1px solid #ddd;
    border-radius: 5px;
    font-size: 0.9rem;
}

.checkbox-label {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    cursor: pointer;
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

.articles-list {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
    gap: 1.5rem;
}

.article-card {
    background: white;
    padding: 1.5rem;
    border-radius: 10px;
    box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
    transition: transform 0.2s, box-shadow 0.2s;
}

.article-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 15px rgba(0, 0, 0, 0.15);
}

.article-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 1rem;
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

.article-code {
    color: #7f8c8d;
    margin-bottom: 0.5rem;
    font-size: 0.9rem;
}

.article-categorie {
    color: #3498db;
    font-size: 0.9rem;
    margin-bottom: 1rem;
}

.article-details {
    display: flex;
    gap: 1rem;
    margin-bottom: 1rem;
    flex-wrap: wrap;
}

.stock-faible {
    color: #e74c3c;
    font-weight: bold;
}

.alerte-stock {
    background: #fff3cd;
    color: #856404;
    padding: 0.5rem;
    border-radius: 5px;
    margin-bottom: 1rem;
    font-size: 0.9rem;
}

.article-actions {
    margin-top: 1rem;
    display: flex;
    gap: 0.5rem;
}

.btn-edit {
    padding: 0.5rem 1rem;
    background: #f39c12;
    color: white;
    text-decoration: none;
    border-radius: 5px;
    font-size: 0.9rem;
    transition: background 0.3s;
}

.btn-edit:hover {
    background: #e67e22;
}

.btn-delete {
    padding: 0.5rem 1rem;
    background: #e74c3c;
    color: white;
    border: none;
    border-radius: 5px;
    font-size: 0.9rem;
    cursor: pointer;
    transition: background 0.3s;
}

.btn-delete:hover {
    background: #c0392b;
}

.btn-print-barcode {
    padding: 0.5rem 1rem;
    background: #9b59b6;
    color: white;
    border: none;
    border-radius: 5px;
    font-size: 0.9rem;
    cursor: pointer;
    transition: background 0.3s;
}

.btn-print-barcode:hover {
    background: #8e44ad;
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

.page-info {
    font-weight: 500;
    color: #2c3e50;
}
</style>

