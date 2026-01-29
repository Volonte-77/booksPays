# 🚀 Déploiement BooksPays sur AlwaysData

## Étape 1: Créer un compte AlwaysData

1. Aller sur https://www.alwaysdata.com
2. Créer un compte gratuit (100 Mo suffisent pour tester)
3. Choisir un nom de compte (ex: `bookspays`)
4. Votre site sera accessible à: `https://bookspays.alwaysdata.net`

## Étape 2: Configuration du site

### Via le panneau d'administration AlwaysData:

1. **Sites** → **Ajouter un site**
   - Nom: `bookspays`
   - Type: `PHP`
   - Adresses: `bookspays.alwaysdata.net`
   - Répertoire racine: `/www/bookspays/`

2. **Configuration PHP** → 
   - Version PHP: `8.1` ou supérieur
   - Extensions activées: `curl`, `json`, `mbstring`

## Étape 3: Déploiement des fichiers

### Option A: Via Git (Recommandé)

```bash
# Dans le terminal SSH d'AlwaysData
cd ~/www
git clone https://github.com/VOTRE_REPO/booksPays.git
cd bookspays
```

### Option B: Via FTP

1. Connexion FTP:
   - Serveur: `ftp-bookspays.alwaysdata.net`
   - Utilisateur: `bookspays`
   - Mot de passe: (celui de votre compte)
   - Port: `21`

2. Uploader tous les fichiers dans `/www/bookspays/`

### Option C: Via SSH + rsync

```bash
# Depuis votre machine locale
rsync -avz --exclude='.git' --exclude='.env' \
  ./ bookspays@ssh-bookspays.alwaysdata.net:~/www/bookspays/
```

## Étape 4: Configuration de l'environnement

### Créer le fichier .env sur le serveur:

Via SSH:
```bash
cd ~/www/bookspays
nano .env
```

Contenu du `.env`:
```env
APP_ENV=production
APP_DEBUG=false
APP_NAME=BooksPays
APP_URL=https://bookspays.alwaysdata.net

MAISHAPAY_API_URL=https://api.maishapay.net/v2
MAISHAPAY_API_KEY=MP-LIVEPK-9IZz4/ovmfzuMj$Vslva$w112rFpxdQQc.6akSu40kU$k$QD4Mm2zu$eiGH8tmFFstdR3wOW5leco8ZXkgTRYhkx812F/nMy2G0kA5Yvqxv.IMzyw$IWF7qL
MAISHAPAY_SECRET_KEY=MP-LIVEPK-POAeDDs704iHzeOFQvCqvc0qJ0FU19DFOGbhEuiKpy$OWNKlU2SM$GtITKaDcHlL0qSLoz.ov35ucmxs$UidTiqWx.wXT1t4w$MzHlPz8g$2J1LF27Pg$0yO
MAISHAPAY_MERCHANT_ID=002172
MAISHAPAY_MODE=production

DB_ENABLED=false
APP_TIMEZONE=Africa/Kinshasa
```

## Étape 5: Permissions des dossiers

```bash
cd ~/www/bookspays
chmod -R 755 .
chmod -R 777 storage/
chmod -R 777 storage/logs/
```

## Étape 6: Vérification

1. Accéder à: `https://bookspays.alwaysdata.net/api/payment/`
   - Doit afficher: `{"success":true,"message":"BooksPays Payment API is running"...}`

2. Tester l'interface: `https://bookspays.alwaysdata.net/public/test-payment.php`

## Étape 7: Configurer MaishaPay Webhook

Dans votre dashboard MaishaPay, configurer l'URL de callback:
```
https://bookspays.alwaysdata.net/api/payment/callback
```

## 🔧 Commandes utiles SSH

```bash
# Connexion SSH
ssh bookspays@ssh-bookspays.alwaysdata.net

# Voir les logs
tail -f ~/www/bookspays/storage/logs/app.log

# Voir les erreurs PHP
tail -f ~/admin/logs/sites/bookspays/error.log

# Tester PHP
cd ~/www/bookspays && php test_maishapay.php

# Mettre à jour depuis Git
cd ~/www/bookspays && git pull origin main
```

## 📋 Checklist finale

- [ ] Compte AlwaysData créé
- [ ] Site configuré avec PHP 8.x
- [ ] Fichiers uploadés
- [ ] Fichier .env créé avec les bonnes clés
- [ ] Permissions storage/ correctes
- [ ] API accessible et fonctionnelle
- [ ] Interface de test accessible
- [ ] Webhook MaishaPay configuré

## 🆘 Dépannage

### Erreur 500
- Vérifier les logs: `~/admin/logs/sites/bookspays/error.log`
- Vérifier les permissions du dossier `storage/`

### API ne répond pas
- Vérifier que le `.htaccess` est bien uploadé
- Vérifier que mod_rewrite est activé (par défaut sur AlwaysData)

### Paiement échoue
- Vérifier les clés API dans `.env`
- Vérifier les logs: `storage/logs/app.log`
- Tester avec un vrai numéro Airtel RDC
