# Guide d'Installation - BooksPays

## ✅ Prérequis

- **XAMPP** (ou Apache + PHP 7.0+ + MySQL 5.7+)
- **PHP 7.0 minimum** (testé sur PHP 8.0+)
- **MySQL** 5.7 ou MariaDB 10.2+
- **curl** activé en PHP
- **GD Library** pour les images (optionnel)

## 📥 Installation Étape par Étape

### Étape 1: Télécharger les Fichiers

Les fichiers du projet se trouvent dans: `c:\xampp\htdocs\booksPays\`

### Étape 2: Configurer la Base de Données

#### 2.1 Créer la base de données MySQL
```bash
# Via PhpMyAdmin ou ligne de commande:
mysql -u root
CREATE DATABASE bookspays CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
EXIT;
```

#### 2.2 Éditer `config/database.php`
```php
return [
    'host' => 'localhost',
    'user' => 'root',           // Votre utilisateur MySQL
    'password' => '',           // Votre mot de passe
    'database' => 'bookspays',
    'charset' => 'utf8mb4'
];
```

### Étape 3: Configurer MaishaPay

#### 3.1 Obtenir les clés API
1. Allez sur: https://dashboard.maishapay.com
2. Créez un compte marchand RDC
3. Récupérez:
   - API Key
   - Public Key
   - Merchant ID

#### 3.2 Éditer `config/maishapay.php`
```php
return [
    'api_url' => 'https://api.maishapay.com/v1',
    'api_key' => 'votre_api_key_ici',
    'public_key' => 'votre_public_key_ici',
    'merchant_id' => 'votre_merchant_id_ici',
    'mode' => 'test',  // Ou 'production'
    // ...
];
```

### Étape 4: Créer les Tables de Base de Données

#### Option A: Via le navigateur
1. Accédez à: `http://localhost/booksPays/database/migrations.php`
2. Les tables sont créées automatiquement

#### Option B: Via terminal
```bash
cd c:\xampp\htdocs\booksPays
php database/migrations.php
```

### Étape 5: Configuration Apache (optionnel mais recommandé)

Créer un fichier `.htaccess` à la racine du projet:

```apache
<IfModule mod_rewrite.c>
    RewriteEngine On
    RewriteBase /booksPays/
    
    # Rediriger vers public/index.php
    RewriteCond %{REQUEST_FILENAME} !-f
    RewriteCond %{REQUEST_FILENAME} !-d
    RewriteRule ^(.*)$ public/index.php?/$1 [QSA,L]
</IfModule>
```

⚠️ **Important**: Activer `mod_rewrite` dans Apache
- Dans XAMPP: Décommenter la ligne dans `apache/conf/httpd.conf`:
```apache
LoadModule rewrite_module modules/mod_rewrite.so
```

## 🧪 Test du Système

### 1. Accès à la Page d'Accueil
```
http://localhost/booksPays/
```

### 2. Tester le Paiement
```
http://localhost/booksPays/resources/views/payment_test.php
```

### 3. Vérifier les Logs
```
c:\xampp\htdocs\booksPays\storage\logs\app.log
```

## 🔍 Vérification de Configuration

### Vérifier PHP
```bash
php -v
```

### Vérifier MySQL
```bash
mysql -u root -p
```

### Vérifier les Extensions PHP
```php
<?php
echo extension_loaded('curl') ? 'curl: OK' : 'curl: MANQUANT';
echo extension_loaded('mysqli') ? 'mysqli: OK' : 'mysqli: MANQUANT';
?>
```

## 🚨 Troubleshooting

### Erreur: "Cannot connect to database"
- Vérifier les identifiants dans `config/database.php`
- Vérifier que MySQL est démarré
- Vérifier que la BD `bookspays` existe

### Erreur: "CURL error"
- Vérifier que `curl` est activé dans PHP
- Dans `php.ini`: `extension=curl`

### Erreur: "404 Not Found"
- Vérifier que `mod_rewrite` est activé
- Vérifier le chemin du projet dans l'URL

### MaishaPay retourne une erreur
- Vérifier les clés API dans `config/maishapay.php`
- Vérifier que le mode est `'test'` pendant le développement
- Vérifier la validité du numéro de téléphone

## 📱 Format Numéro Téléphone Acceptés

**Airtel RDC:**
- `0810123456`
- `0811123456`
- `0812123456`
- `0813123456`
- `0814123456`
- `0815123456`
- `243810123456` (format international)
- `+243810123456` (avec +)

## 💾 Sauvegarde de la Base de Données

### Export
```bash
mysqldump -u root -p bookspays > backup_bookspays.sql
```

### Import
```bash
mysql -u root -p bookspays < backup_bookspays.sql
```

## 🔐 Mise en Production

1. **Changer le mode MaishaPay** dans `config/maishapay.php`:
   ```php
   'mode' => 'production'
   ```

2. **Désactiver le debug**:
   ```php
   'debug' => false  // dans config/app.php
   ```

3. **Utiliser HTTPS**: Essentiellement en production

4. **Sécuriser les fichiers**:
   - `.env` (si présent)
   - `config/` (limiter l'accès)
   - `storage/logs` (limiter l'accès)

5. **Configurer les webhooks MaishaPay**:
   - URL: `https://votredomaine.com/booksPays/api/payment/webhook`

## 📞 Support

- **Documentation MaishaPay**: https://maishapay.com/docs
- **Support MaishaPay**: support@maishapay.com
- **Forum**: https://community.maishapay.com

## 📝 Fichiers Importants

- **Logs**: `storage/logs/app.log`
- **Config BD**: `config/database.php`
- **Config MaishaPay**: `config/maishapay.php`
- **Models**: `src/Models/`
- **Services**: `src/Services/`
- **API**: `public/index.php`

---
**Dernière mise à jour**: Janvier 2026
