# BooksPays - Plateforme E-Commerce de Livres Numériques

Plateforme de vente de livres numériques PDF avec système de paiement **MaishaPay RDC** (Airtel Money).

## 🎯 Objectif Principal

Mettre en place un système de paiement robuste et sécurisé via MaishaPay avant les autres fonctionnalités.

## 📋 Structure du Projet

```
booksPays/
├── src/
│   ├── bootstrap.php              # Initialisation de l'application
│   ├── Database.php               # Classe de gestion BD
│   ├── Logger.php                 # Système de logs
│   ├── Models/
│   │   ├── User.php              # Modèle utilisateur
│   │   ├── Product.php           # Modèle produit (livre)
│   │   └── Order.php             # Modèle commande
│   ├── Services/
│   │   └── Payment/
│   │       └── MaishaPayService.php  # Service paiement MaishaPay
│   └── Controllers/
│       └── Payment/
│           └── PaymentController.php # Contrôleur paiement
├── public/
│   └── index.php                 # Point d'entrée
├── config/
│   ├── app.php                   # Config générale
│   ├── database.php              # Config BD
│   └── maishapay.php             # Config MaishaPay
├── database/
│   └── migrations.php            # Script création tables
├── resources/
│   └── views/
│       └── home.php              # Page d'accueil
├── storage/
│   └── logs/                     # Fichiers logs
└── README.md
```

## 🚀 Installation

### 1. Prérequis
- PHP 7.0+ (recommandé 8.0+)
- MySQL 5.7+
- XAMPP ou serveur PHP
- Clés API MaishaPay

### 2. Configuration

#### Étape 1: Configurer la base de données
Modifier `config/database.php`:
```php
return [
    'host' => 'localhost',
    'user' => 'root',
    'password' => 'votre_mdp',
    'database' => 'bookspays',
    'charset' => 'utf8mb4'
];
```

#### Étape 2: Configurer MaishaPay
Modifier `config/maishapay.php`:
```php
return [
    'api_url' => 'https://api.maishapay.com/v1',
    'api_key' => 'VOTRE_CLE_API',
    'public_key' => 'VOTRE_CLE_PUBLIQUE',
    'merchant_id' => 'VOTRE_ID_MARCHAND',
    'mode' => 'test', // 'production' en production
    // ...
];
```

#### Étape 3: Créer les tables
Accéder à: `http://localhost/booksPays/database/migrations.php`

Ou via terminal:
```bash
php database/migrations.php
```

### 3. Configuration Apache (mod_rewrite)
Créer `.htaccess` à la racine:
```apache
<IfModule mod_rewrite.c>
    RewriteEngine On
    RewriteBase /booksPays/
    RewriteCond %{REQUEST_FILENAME} !-f
    RewriteCond %{REQUEST_FILENAME} !-d
    RewriteRule ^(.*)$ public/index.php?/$1 [QSA,L]
</IfModule>
```

## 📡 API Endpoints

### Initier un paiement
```
POST /api/payment/process
Content-Type: application/json

{
    "order_id": 1,
    "phone": "0810123456",
    "operator": "airtel"
}
```

Réponse:
```json
{
    "success": true,
    "message": "Paiement en cours...",
    "data": {
        "reference": "ORDER_1_1234567890"
    }
}
```

### Vérifier le statut
```
GET /api/payment/status/1
```

Réponse:
```json
{
    "success": true,
    "message": "Paiement reçu avec succès",
    "status": "completed"
}
```

### Webhook MaishaPay
```
POST /api/payment/webhook
Content-Type: application/json

{
    "reference": "ORDER_1_1234567890",
    "status": "success",
    "amount": 5000,
    "phone": "0810123456"
}
```

## 🔐 Fonctionnalités de Paiement

✅ **Validation du numéro de téléphone**
- Format Airtel RDC: 0810-0815, 0820-0825, etc.
- Conversion automatique +243 ↔ 0

✅ **Validation du montant**
- Montant minimum et maximum par opérateur
- Vérification en temps réel

✅ **Gestion des statuts de paiement**
- pending: Commande créée
- processing: Paiement en cours
- completed: Paiement reçu
- failed: Paiement échoué
- cancelled: Commande annulée

✅ **Sécurité**
- Logs complètes des transactions
- Gestion des erreurs CURL
- Validation des données
- Hash sécurisé des mots de passe (bcrypt)

✅ **Webhook MaishaPay**
- Mise à jour automatique des statuts
- Confirmation de paiement en temps réel

## 📊 Base de Données

### Table `users`
- id, email, name, password, phone, is_active

### Table `products`
- id, title, author, description, price, file_path, cover_image, is_active

### Table `orders`
- id, user_id, product_id, reference, amount, phone, operator, status, payment_method, transaction_id

### Table `downloads`
- id, user_id, product_id, order_id, download_count, last_download

### Table `payment_logs`
- id, order_id, action, status, response_data

## 📝 Logs

Les logs des transactions sont stockés dans `storage/logs/app.log`:
```
[2026-01-27 10:30:45] [INFO] Initiating payment for Order ID: 1, Amount: 5000, Phone: 0810123456
[2026-01-27 10:30:46] [INFO] Payment initiated successfully. Reference: ORDER_1_1234567890
```

## 🧪 Test

### Créer une commande de test
```php
$order = $GLOBALS['orderModel']->create(
    $userId = 1,
    $productId = 1,
    $amount = 5000,
    $phone = '0810123456',
    $operator = 'airtel'
);
```

### Initier le paiement
```php
$result = $GLOBALS['maishapayService']->initiatePayment(
    $order['id'],
    5000,
    '0810123456',
    'airtel'
);
```

## ⚡ Prochaines Étapes

1. ✅ Système de paiement MaishaPay
2. 🔄 Authentification utilisateur
3. 🔄 Gestion des produits
4. 🔄 Téléchargement des fichiers
5. 🔄 Système d'accès aux contenus
6. 🔄 Panel administrateur

## 🤝 Support MaishaPay

- Documentation: https://maishapay.com/docs
- Support: support@maishapay.com
- Mode test recommandé avant production

## 📄 Licence

Propriétaire - BooksPays 2026
