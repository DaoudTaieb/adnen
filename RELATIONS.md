# 📊 Schéma des Relations - Système LEXPERT

## Vue d'ensemble

```
Fournisseurs
      │
      ▼
Bons de réception ──► Articles ──► Stock
                              │
                              ▼
Caisse ──► Tickets ──► Clients
   │
   ├── Dépenses vendeur
   │
   └── Clôture de caisse
         
Configuration ──► Tous les modules

États & Journaux ◄── Tous les modules
```

## 📦 1. Articles (CENTRE DU SYSTÈME)

**Article = produit vendu et stocké**

### Relations implémentées :
- ✅ `Article ↔ Stock` (1-1 via `stock_actuel`)
- ✅ `Article ↔ Tickets` (N-N via `VenteArticle`)
- ✅ `Article ↔ Bons de réception` (N-N via `BonReceptionArticle`)
- ✅ `Article ↔ Catégorie` (N-1)
- ✅ `Article ↔ MouvementsStock` (1-N)

### Méthodes disponibles :
- `getStockDisponibleAttribute()` - Stock disponible
- `isStockFaible()` - Vérifie si stock faible
- `ventes()` - Relation avec les ventes
- `bonReceptions()` - Relation avec les bons de réception

## 🏬 2. Stock

**Représente la quantité réelle disponible**

### Implémentation :
- Stock intégré dans `Article` (champ `stock_actuel`)
- Mouvements de stock journalisés dans `MouvementStock`
- Mise à jour automatique via :
  - ✅ Bons de réception (entrée)
  - ✅ Tickets/Ventes (sortie)
  - ✅ Ajustements manuels

## 🧾 3. Fournisseurs

**Ceux qui fournissent les articles**

### Relations implémentées :
- ✅ `Fournisseur → Bons de réception` (1-N)
- ✅ `Fournisseur → Articles` (indirectement via bons)

### Méthodes disponibles :
- `getSoldeTotalAttribute()` - Solde total
- `articlesFournis()` - Articles fournis

## 📥 4. Bons de Réception

**Document d'entrée de stock**

### Relations implémentées :
- ✅ `Bon réception → Fournisseur` (N-1)
- ✅ `Bon réception → Articles` (N-N via `BonReceptionArticle`)
- ✅ `Bon réception → Stock` (mise à jour automatique)
- ✅ `Bon réception → MouvementsStock` (1-N)

### Logique métier :
- ✅ Chaque bon augmente le stock
- ✅ Met à jour le prix d'achat
- ✅ Met à jour le solde fournisseur
- ✅ Génère un mouvement de stock

## 💰 5. Caisse

**Session de vente (ouverte / fermée)**

### Implémentation :
- Caisse = Ventes d'une journée
- Gérée via `Vente` avec `user_id` et `created_at`

### Relations :
- ✅ `Caisse → Tickets` (1-N via `Vente` par date/user)
- ✅ `Caisse → Dépenses vendeur` (1-N via date)
- ✅ `Caisse → Clôture` (1-1 via date)

## 🎟️ 6. Tickets (Ventes)

**Vente réelle**

### Relations implémentées :
- ✅ `Ticket → Caisse` (N-1 via `user_id` et date)
- ✅ `Ticket → Articles` (N-N via `VenteArticle`)
- ✅ `Ticket → Client` (N-1, optionnel)
- ✅ `Ticket → User` (N-1, vendeur)
- ✅ `Ticket → Stock` (mise à jour automatique)

### Logique métier :
- ✅ Chaque ticket diminue le stock
- ✅ Met à jour le solde client si client associé
- ✅ Génère un mouvement de stock
- ✅ Peut être annulé (restaure le stock)

## 👤 7. Clients

**Acheteurs**

### Relations implémentées :
- ✅ `Client → Tickets` (1-N)
- ✅ `Client → Paiements` (1-N)
- ✅ `Client → Solde` (calculé)

### Méthodes disponibles :
- `getNomCompletAttribute()` - Nom complet
- `getSoldeTotalAttribute()` - Solde total (ventes - paiements)

## 🔐 8. Clôture de Caisse

**Résumé de fin de journée**

### Relations implémentées :
- ✅ `Clôture → User` (N-1)
- ✅ `Clôture → Ventes` (via date)
- ✅ `Clôture → Dépenses` (via date)

### Logique métier :
- ✅ Empêche toute nouvelle vente après fermeture (à implémenter)
- ✅ Calcule les écarts
- ✅ Enregistre les montants réels

## 💸 9. Dépenses Vendeur

**Argent sorti de la caisse**

### Relations implémentées :
- ✅ `Dépense → User` (N-1, vendeur)
- ✅ `Dépense → Clôture` (via date)

### Logique métier :
- ✅ Diminue le solde réel de la caisse
- ✅ Prise en compte dans la clôture

## ⚙️ 10. Configuration

**Paramètres globaux**

### Impacte :
- ✅ TVA (Tickets)
- ✅ Modes de paiement (Caisse)
- ✅ Infos magasin (Tickets, États)
- ✅ Impression

### Méthodes helper :
- `getTvaDefaut()` - TVA par défaut
- `getDevise()` - Devise utilisée
- `getNomMagasin()` - Nom du magasin
- `getAdresseMagasin()` - Adresse
- `getTelephoneMagasin()` - Téléphone
- `getEmailMagasin()` - Email

## 📊 11. États & Journaux

**Données calculées**

### Sources :
- ✅ Tickets → CA
- ✅ Articles → ventes
- ✅ Stock → mouvements
- ✅ Caisse → journal caisse
- ✅ Clients → relevé

## 🔄 Flux de données

### Entrée de stock :
```
Fournisseur → Bon de réception → Articles → Stock (augmente)
```

### Sortie de stock :
```
Caisse → Ticket → Articles → Stock (diminue)
```

### Annulation :
```
Ticket annulé → Articles → Stock (restauré)
```

### Clôture :
```
Ventes + Dépenses → Clôture de caisse
```

## ✅ Vérifications implémentées

- ✅ Stock insuffisant bloqué lors de la vente
- ✅ Mouvements de stock journalisés
- ✅ Solde client mis à jour automatiquement
- ✅ Solde fournisseur mis à jour automatiquement
- ✅ Prix d'achat mis à jour via bons de réception
- ✅ Annulation de vente restaure le stock

