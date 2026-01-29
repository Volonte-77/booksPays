<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BooksPays - Vente de Livres Numériques</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
        }
        
        .container {
            background: white;
            border-radius: 15px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.2);
            padding: 40px;
            max-width: 600px;
            width: 100%;
        }
        
        .header {
            text-align: center;
            margin-bottom: 30px;
        }
        
        .header h1 {
            color: #333;
            font-size: 2.5em;
            margin-bottom: 10px;
        }
        
        .header p {
            color: #666;
            font-size: 1.1em;
        }
        
        .logo {
            font-size: 3em;
            margin-bottom: 10px;
        }
        
        .info-box {
            background: #f8f9fa;
            border-left: 4px solid #667eea;
            padding: 15px;
            border-radius: 5px;
            margin: 20px 0;
            color: #555;
            line-height: 1.6;
        }
        
        .features {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
            margin: 30px 0;
        }
        
        .feature {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 8px;
            text-align: center;
        }
        
        .feature-icon {
            font-size: 2em;
            margin-bottom: 10px;
        }
        
        .feature-title {
            font-weight: bold;
            color: #333;
            margin-bottom: 5px;
        }
        
        .feature-text {
            font-size: 0.9em;
            color: #666;
        }
        
        .status {
            background: #d4edda;
            border: 1px solid #c3e6cb;
            color: #155724;
            padding: 15px;
            border-radius: 8px;
            margin: 20px 0;
            text-align: center;
        }
        
        .status.warning {
            background: #fff3cd;
            border-color: #ffc107;
            color: #856404;
        }
        
        .footer {
            text-align: center;
            margin-top: 30px;
            padding-top: 20px;
            border-top: 1px solid #eee;
            color: #999;
            font-size: 0.9em;
        }
        
        .config-info {
            background: #fff3cd;
            border: 1px solid #ffc107;
            color: #856404;
            padding: 15px;
            border-radius: 8px;
            margin: 20px 0;
            font-size: 0.9em;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <div class="logo">📚</div>
            <h1>BooksPays</h1>
            <p>Plateforme de Vente de Livres Numériques</p>
        </div>
        
        <div class="status">
            ✓ Système de paiement MaishaPay intégré
        </div>
        
        <div class="features">
            <div class="feature">
                <div class="feature-icon">🛒</div>
                <div class="feature-title">E-Commerce</div>
                <div class="feature-text">Vente de PDF</div>
            </div>
            <div class="feature">
                <div class="feature-icon">💳</div>
                <div class="feature-title">Paiement</div>
                <div class="feature-text">Airtel Money RDC</div>
            </div>
            <div class="feature">
                <div class="feature-icon">📱</div>
                <div class="feature-title">Mobile</div>
                <div class="feature-text">Responsive Design</div>
            </div>
            <div class="feature">
                <div class="feature-icon">📥</div>
                <div class="feature-title">Téléchargement</div>
                <div class="feature-text">Accès aux PDF</div>
            </div>
        </div>
        
        <div class="info-box">
            <strong>Configuration Requise:</strong><br>
            ✓ PHP 7.0+ (testé sur PHP 8.x)<br>
            ✓ MySQL 5.7+<br>
            ✓ Clés API MaishaPay RDC<br>
            ✓ Connexion HTTPS en production
        </div>
        
        <div class="config-info">
            <strong>⚠️ À Configurer:</strong><br>
            1. Modifier <code>config/maishapay.php</code> avec vos clés API<br>
            2. Modifier <code>config/database.php</code> avec vos identifiants DB<br>
            3. Exécuter <code>database/migrations.php</code> pour créer les tables<br>
            4. Activer mod_rewrite pour les URLs propres
        </div>
        
        <div class="info-box">
            <strong>Opérateurs Acceptés:</strong><br>
            🔗 Airtel Money RDC<br>
            (Autres opérateurs à ajouter)
        </div>
        
        <div class="footer">
            <p>BooksPays © 2026 | Plateforme de vente de livres numériques</p>
            <p>Système en développement</p>
        </div>
    </div>
</body>
</html>
