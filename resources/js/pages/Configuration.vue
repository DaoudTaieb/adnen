<template>
    <div class="configuration-page">
        <h1>Configuration</h1>
        
        <div v-if="loading" class="loading">
            Chargement de la configuration...
        </div>

        <div v-else>
            <div class="config-section">
                <div class="section-header">
                    <h2>📋 Informations du magasin</h2>
                </div>
                <form @submit.prevent="sauvegarderMagasin">
                    <div class="form-group">
                        <label>Nom du magasin</label>
                        <input 
                            type="text" 
                            v-model="config.nom_magasin" 
                            placeholder="Entrez le nom du magasin"
                            class="form-input"
                        />
                    </div>
                    <div class="form-group">
                        <label>Adresse</label>
                        <textarea 
                            v-model="config.adresse" 
                            rows="3"
                            placeholder="Adresse complète du magasin"
                            class="form-input"
                        ></textarea>
                    </div>
                    <div class="form-group">
                        <label>Téléphone</label>
                        <input 
                            type="text" 
                            v-model="config.telephone" 
                            placeholder="Ex: +33 1 23 45 67 89"
                            class="form-input"
                        />
                    </div>
                    <div class="form-group">
                        <label>Email</label>
                        <input 
                            type="email" 
                            v-model="config.email" 
                            placeholder="contact@magasin.com"
                            class="form-input"
                        />
                    </div>
                    <div v-if="errorMagasin" class="error-message">{{ errorMagasin }}</div>
                    <div v-if="successMagasin" class="success-message">{{ successMagasin }}</div>
                    <button type="submit" :disabled="savingMagasin" class="btn-save">
                        <span v-if="savingMagasin">⏳</span>
                        <span v-else>💾</span>
                        {{ savingMagasin ? 'Enregistrement...' : 'Enregistrer' }}
                    </button>
                </form>
            </div>

            <div class="config-section">
                <div class="section-header">
                    <h2>⚙️ Paramètres généraux</h2>
                </div>
                <form @submit.prevent="sauvegarderParametres">
                    <div class="form-group">
                        <label>TVA par défaut (%)</label>
                        <input 
                            type="number" 
                            v-model.number="config.tva_defaut" 
                            step="0.01" 
                            min="0" 
                            max="100"
                            placeholder="20"
                            class="form-input"
                        />
                        <small class="form-help">Taux de TVA appliqué par défaut aux articles</small>
                    </div>
                    <div class="form-group">
                        <label>Devise</label>
                        <select v-model="config.devise" class="form-input">
                            <option value="TND">TND (DT)</option>
                            <option value="EUR">EUR (€)</option>
                            <option value="USD">USD ($)</option>
                            <option value="GBP">GBP (£)</option>
                            <option value="DZD">DZD (د.ج)</option>
                            <option value="MAD">MAD (د.م)</option>
                        </select>
                        <small class="form-help">Devise utilisée pour les montants</small>
                    </div>
                    <div v-if="errorParametres" class="error-message">{{ errorParametres }}</div>
                    <div v-if="successParametres" class="success-message">{{ successParametres }}</div>
                    <button type="submit" :disabled="savingParametres" class="btn-save">
                        <span v-if="savingParametres">⏳</span>
                        <span v-else>💾</span>
                        {{ savingParametres ? 'Enregistrement...' : 'Enregistrer' }}
                    </button>
                </form>
            </div>
        </div>
    </div>
</template>

<script>
import { ref, onMounted } from 'vue';
import axios from 'axios';

export default {
    name: 'Configuration',
    setup() {
        const loading = ref(false);
        const savingMagasin = ref(false);
        const savingParametres = ref(false);
        const errorMagasin = ref('');
        const errorParametres = ref('');
        const successMagasin = ref('');
        const successParametres = ref('');
        const config = ref({
            nom_magasin: '',
            adresse: '',
            telephone: '',
            email: '',
            tva_defaut: 20,
            devise: 'TND'
        });

        const chargerConfig = async () => {
            loading.value = true;
            try {
                const response = await axios.get('/api/configuration');
                // Mapper les valeurs depuis la réponse
                if (response.data) {
                    Object.keys(config.value).forEach(key => {
                        if (response.data[key] !== undefined && response.data[key] !== null) {
                            if (key === 'tva_defaut') {
                                config.value[key] = parseFloat(response.data[key]) || 20;
                            } else {
                                config.value[key] = response.data[key];
                            }
                        }
                    });
                }
            } catch (error) {
                console.error('Erreur chargement config:', error);
                // Utiliser les valeurs par défaut en cas d'erreur
            } finally {
                loading.value = false;
            }
        };

        const sauvegarderMagasin = async () => {
            savingMagasin.value = true;
            errorMagasin.value = '';
            successMagasin.value = '';

            try {
                const champsMagasin = ['nom_magasin', 'adresse', 'telephone', 'email'];
                for (const key of champsMagasin) {
                    await axios.post('/api/configuration', {
                        cle: key,
                        valeur: config.value[key] || '',
                        type: 'string'
                    });
                }
                successMagasin.value = 'Informations du magasin enregistrées avec succès';
                setTimeout(() => {
                    successMagasin.value = '';
                }, 3000);
            } catch (error) {
                errorMagasin.value = 'Erreur lors de l\'enregistrement des informations du magasin';
                console.error('Erreur sauvegarde magasin:', error);
            } finally {
                savingMagasin.value = false;
            }
        };

        const sauvegarderParametres = async () => {
            savingParametres.value = true;
            errorParametres.value = '';
            successParametres.value = '';

            try {
                // Sauvegarder TVA
                await axios.post('/api/configuration', {
                    cle: 'tva_defaut',
                    valeur: config.value.tva_defaut,
                    type: 'number'
                });

                // Sauvegarder devise
                await axios.post('/api/configuration', {
                    cle: 'devise',
                    valeur: config.value.devise,
                    type: 'string'
                });

                successParametres.value = 'Paramètres généraux enregistrés avec succès';
                setTimeout(() => {
                    successParametres.value = '';
                }, 3000);
            } catch (error) {
                errorParametres.value = 'Erreur lors de l\'enregistrement des paramètres';
                console.error('Erreur sauvegarde paramètres:', error);
            } finally {
                savingParametres.value = false;
            }
        };

        onMounted(() => {
            chargerConfig();
        });

        return {
            loading,
            savingMagasin,
            savingParametres,
            errorMagasin,
            errorParametres,
            successMagasin,
            successParametres,
            config,
            chargerConfig,
            sauvegarderMagasin,
            sauvegarderParametres
        };
    }
}
</script>

<style scoped>
.configuration-page h1 {
    margin-bottom: 2rem;
    font-size: 2rem;
    color: #2c3e50;
}

.loading {
    text-align: center;
    padding: 3rem;
    color: #7f8c8d;
    font-size: 1.2rem;
    background: white;
    border-radius: 10px;
}

.config-section {
    background: white;
    padding: 2rem;
    border-radius: 15px;
    margin-bottom: 2rem;
    box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
    border-top: 4px solid #3498db;
}

.section-header {
    margin-bottom: 2rem;
    padding-bottom: 1rem;
    border-bottom: 2px solid #f0f0f0;
}

.section-header h2 {
    margin: 0;
    font-size: 1.5rem;
    color: #2c3e50;
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.form-group {
    margin-bottom: 1.5rem;
}

.form-group label {
    display: block;
    margin-bottom: 0.5rem;
    font-weight: 600;
    color: #2c3e50;
}

.form-input {
    width: 100%;
    padding: 0.75rem;
    border: 2px solid #ddd;
    border-radius: 8px;
    font-size: 1rem;
    transition: all 0.3s ease;
}

.form-input:focus {
    outline: none;
    border-color: #3498db;
    box-shadow: 0 0 0 3px rgba(52, 152, 219, 0.1);
}

.form-help {
    display: block;
    margin-top: 0.5rem;
    font-size: 0.85rem;
    color: #7f8c8d;
    font-style: italic;
}

.error-message {
    background: #fee;
    color: #c33;
    padding: 1rem;
    border-radius: 8px;
    margin-bottom: 1rem;
    border-left: 4px solid #e74c3c;
}

.success-message {
    background: #efe;
    color: #3c3;
    padding: 1rem;
    border-radius: 8px;
    margin-bottom: 1rem;
    border-left: 4px solid #27ae60;
}

.btn-save {
    padding: 0.75rem 2rem;
    background: linear-gradient(135deg, #27ae60 0%, #229954 100%);
    color: white;
    border: none;
    border-radius: 8px;
    font-weight: 600;
    font-size: 1rem;
    cursor: pointer;
    transition: all 0.3s ease;
    box-shadow: 0 4px 15px rgba(39, 174, 96, 0.4);
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.btn-save:hover:not(:disabled) {
    transform: translateY(-2px);
    box-shadow: 0 6px 20px rgba(39, 174, 96, 0.6);
}

.btn-save:active:not(:disabled) {
    transform: translateY(0);
}

.btn-save:disabled {
    opacity: 0.6;
    cursor: not-allowed;
    transform: none;
}
</style>

