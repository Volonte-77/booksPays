<?php
// Déterminer l'URL de base dynamiquement
$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'];
$scriptPath = dirname($_SERVER['SCRIPT_NAME']);
$basePath = rtrim(dirname($scriptPath), '/');
$baseUrl = $protocol . '://' . $host . $basePath;
$apiBase = $baseUrl . '/api/payment';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Test Paiement MaishaPay - BooksPays</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #1a1a2e 0%, #16213e 50%, #0f3460 100%);
            min-height: 100vh;
            padding: 20px;
            color: #fff;
        }
        
        .container {
            max-width: 800px;
            margin: 0 auto;
        }
        
        .header {
            text-align: center;
            margin-bottom: 30px;
        }
        
        .header h1 {
            font-size: 2.5em;
            margin-bottom: 10px;
            background: linear-gradient(135deg, #e94560, #ff6b6b);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        
        .header p {
            color: #888;
            font-size: 1.1em;
        }
        
        .card {
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 15px;
            padding: 30px;
            margin-bottom: 20px;
            backdrop-filter: blur(10px);
        }
        
        .card h2 {
            color: #e94560;
            margin-bottom: 20px;
            font-size: 1.3em;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        label {
            display: block;
            margin-bottom: 8px;
            color: #ccc;
            font-weight: 500;
        }
        
        input, select {
            width: 100%;
            padding: 15px;
            border: 1px solid rgba(255, 255, 255, 0.2);
            border-radius: 10px;
            font-size: 1em;
            background: rgba(255, 255, 255, 0.05);
            color: #fff;
            transition: all 0.3s;
        }
        
        input:focus, select:focus {
            outline: none;
            border-color: #e94560;
            box-shadow: 0 0 0 3px rgba(233, 69, 96, 0.2);
        }
        
        input::placeholder {
            color: #666;
        }
        
        .btn {
            width: 100%;
            padding: 15px;
            border: none;
            border-radius: 10px;
            font-size: 1em;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            margin-bottom: 10px;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #e94560, #ff6b6b);
            color: white;
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 30px rgba(233, 69, 96, 0.3);
        }
        
        .btn-secondary {
            background: rgba(255, 255, 255, 0.1);
            color: #fff;
            border: 1px solid rgba(255, 255, 255, 0.2);
        }
        
        .btn-secondary:hover {
            background: rgba(255, 255, 255, 0.2);
        }
        
        .btn:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }
        
        .alert {
            padding: 15px 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            display: none;
        }
        
        .alert-success {
            background: rgba(46, 204, 113, 0.2);
            border: 1px solid rgba(46, 204, 113, 0.5);
            color: #2ecc71;
        }
        
        .alert-error {
            background: rgba(231, 76, 60, 0.2);
            border: 1px solid rgba(231, 76, 60, 0.5);
            color: #e74c3c;
        }
        
        .alert-info {
            background: rgba(52, 152, 219, 0.2);
            border: 1px solid rgba(52, 152, 219, 0.5);
            color: #3498db;
        }
        
        .status-badge {
            display: inline-block;
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 0.85em;
            font-weight: 600;
        }
        
        .status-pending { background: #f39c12; color: #000; }
        .status-processing { background: #3498db; color: #fff; }
        .status-completed { background: #2ecc71; color: #fff; }
        .status-failed { background: #e74c3c; color: #fff; }
        
        .response-box {
            background: rgba(0, 0, 0, 0.3);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 10px;
            padding: 15px;
            margin-top: 20px;
            font-family: 'Courier New', monospace;
            font-size: 0.85em;
            max-height: 300px;
            overflow-y: auto;
            display: none;
        }
        
        .response-box pre {
            white-space: pre-wrap;
            word-wrap: break-word;
            color: #0f0;
        }
        
        .loading {
            display: none;
            text-align: center;
            padding: 20px;
        }
        
        .loading .spinner {
            width: 40px;
            height: 40px;
            border: 3px solid rgba(255, 255, 255, 0.1);
            border-top-color: #e94560;
            border-radius: 50%;
            animation: spin 1s linear infinite;
            margin: 0 auto 10px;
        }
        
        @keyframes spin {
            to { transform: rotate(360deg); }
        }
        
        .steps {
            display: flex;
            justify-content: space-between;
            margin-bottom: 30px;
            position: relative;
        }
        
        .steps::before {
            content: '';
            position: absolute;
            top: 15px;
            left: 50px;
            right: 50px;
            height: 2px;
            background: rgba(255, 255, 255, 0.1);
        }
        
        .step {
            text-align: center;
            position: relative;
            z-index: 1;
        }
        
        .step-number {
            width: 30px;
            height: 30px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 10px;
            font-weight: bold;
            transition: all 0.3s;
        }
        
        .step.active .step-number {
            background: #e94560;
        }
        
        .step.completed .step-number {
            background: #2ecc71;
        }
        
        .step-label {
            font-size: 0.85em;
            color: #888;
        }
        
        .order-info {
            background: rgba(233, 69, 96, 0.1);
            border: 1px solid rgba(233, 69, 96, 0.3);
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
        }
        
        .order-info h3 {
            color: #e94560;
            margin-bottom: 15px;
        }
        
        .order-detail {
            display: flex;
            justify-content: space-between;
            padding: 10px 0;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }
        
        .order-detail:last-child {
            border-bottom: none;
        }
        
        .airtel-logo {
            width: 50px;
            height: 50px;
            background: #ff0000;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            font-size: 0.7em;
        }
        
        .operator-info {
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 15px;
            background: rgba(255, 0, 0, 0.1);
            border-radius: 10px;
            margin-bottom: 20px;
        }
        
        .two-cols {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
        }
        
        @media (max-width: 600px) {
            .two-cols {
                grid-template-columns: 1fr;
            }
            .steps {
                flex-direction: column;
                gap: 10px;
            }
            .steps::before {
                display: none;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>📚 BooksPays</h1>
            <p>Test de paiement MaishaPay - Airtel Money RDC</p>
        </div>
        
        <!-- Étapes -->
        <div class="steps">
            <div class="step active" id="step1">
                <div class="step-number">1</div>
                <div class="step-label">Créer commande</div>
            </div>
            <div class="step" id="step2">
                <div class="step-number">2</div>
                <div class="step-label">Payer</div>
            </div>
            <div class="step" id="step3">
                <div class="step-number">3</div>
                <div class="step-label">Confirmer</div>
            </div>
        </div>
        
        <!-- Alertes -->
        <div id="alert-success" class="alert alert-success"></div>
        <div id="alert-error" class="alert alert-error"></div>
        <div id="alert-info" class="alert alert-info"></div>
        
        <!-- Section 1: Créer une commande -->
        <div class="card" id="section-order">
            <h2>📝 Étape 1: Créer une commande de test</h2>
            
            <form id="orderForm">
                <div class="two-cols">
                    <div class="form-group">
                        <label for="amount">Montant (CDF)</label>
                        <input type="number" id="amount" name="amount" value="1000" min="100" max="5000000" required>
                    </div>
                    <div class="form-group">
                        <label for="email">Email (optionnel)</label>
                        <input type="email" id="email" name="email" placeholder="client@email.com">
                    </div>
                </div>
                <div class="form-group">
                    <label for="description">Description</label>
                    <input type="text" id="description" name="description" value="Achat livre numérique - Test">
                </div>
                <button type="submit" class="btn btn-primary">Créer la commande</button>
            </form>
        </div>
        
        <!-- Section 2: Informations commande et paiement -->
        <div class="card" id="section-payment" style="display: none;">
            <h2>💳 Étape 2: Effectuer le paiement</h2>
            
            <div class="order-info" id="orderInfo">
                <h3>Détails de la commande</h3>
                <div class="order-detail">
                    <span>ID Commande:</span>
                    <strong id="displayOrderId">-</strong>
                </div>
                <div class="order-detail">
                    <span>Montant:</span>
                    <strong id="displayAmount">-</strong>
                </div>
                <div class="order-detail">
                    <span>Statut:</span>
                    <span class="status-badge status-pending" id="displayStatus">En attente</span>
                </div>
            </div>
            
            <div class="operator-info">
                <div class="airtel-logo">AIRTEL</div>
                <div>
                    <strong>Airtel Money RDC</strong>
                    <p style="color: #888; font-size: 0.9em;">Paiement sécurisé via MaishaPay</p>
                </div>
            </div>
            
            <form id="paymentForm">
                <input type="hidden" id="orderId" name="order_id">
                
                <div class="form-group">
                    <label for="phone">Numéro Airtel Money</label>
                    <input type="tel" id="phone" name="phone" placeholder="0810000000" pattern="[0-9]{10}" required>
                    <small style="color: #888;">Format: 081XXXXXXX ou 099XXXXXXX</small>
                </div>
                
                <button type="submit" class="btn btn-primary" id="btnPay">
                    Payer maintenant
                </button>
                <button type="button" class="btn btn-secondary" onclick="resetAll()">
                    Nouvelle commande
                </button>
            </form>
        </div>
        
        <!-- Section 3: Vérification statut -->
        <div class="card" id="section-status" style="display: none;">
            <h2>✅ Étape 3: Vérification du paiement</h2>
            
            <div class="order-info">
                <h3>Statut de la transaction</h3>
                <div class="order-detail">
                    <span>Référence:</span>
                    <strong id="displayReference">-</strong>
                </div>
                <div class="order-detail">
                    <span>Statut:</span>
                    <span class="status-badge" id="finalStatus">-</span>
                </div>
                <div class="order-detail">
                    <span>Message:</span>
                    <span id="statusMessage">-</span>
                </div>
            </div>
            
            <button type="button" class="btn btn-primary" id="btnCheckStatus">
                Vérifier le statut
            </button>
            <button type="button" class="btn btn-secondary" onclick="resetAll()">
                Nouvelle commande
            </button>
            
            <p style="color: #888; text-align: center; margin-top: 15px; font-size: 0.9em;">
                💡 Confirmez le paiement sur votre téléphone, puis cliquez sur "Vérifier le statut"
            </p>
        </div>
        
        <!-- Loading -->
        <div class="loading" id="loading">
            <div class="spinner"></div>
            <p>Traitement en cours...</p>
        </div>
        
        <!-- Réponse API -->
        <div class="response-box" id="responseBox">
            <pre id="responseContent"></pre>
        </div>
    </div>
    
    <script>
        // Configuration - URL dynamique générée par PHP
        const API_BASE = '<?php echo $apiBase; ?>';
        
        // État global
        let currentOrder = null;
        let statusCheckInterval = null;
        
        // Éléments DOM
        const alertSuccess = document.getElementById('alert-success');
        const alertError = document.getElementById('alert-error');
        const alertInfo = document.getElementById('alert-info');
        const loading = document.getElementById('loading');
        const responseBox = document.getElementById('responseBox');
        const responseContent = document.getElementById('responseContent');
        
        // Afficher une alerte
        function showAlert(type, message) {
            const alerts = { success: alertSuccess, error: alertError, info: alertInfo };
            Object.values(alerts).forEach(a => a.style.display = 'none');
            
            if (alerts[type]) {
                alerts[type].textContent = message;
                alerts[type].style.display = 'block';
                
                setTimeout(() => {
                    alerts[type].style.display = 'none';
                }, 5000);
            }
        }
        
        // Afficher/cacher le loading
        function setLoading(show) {
            loading.style.display = show ? 'block' : 'none';
        }
        
        // Afficher la réponse API
        function showResponse(data) {
            responseContent.textContent = JSON.stringify(data, null, 2);
            responseBox.style.display = 'block';
        }
        
        // Mettre à jour les étapes
        function updateSteps(currentStep) {
            for (let i = 1; i <= 3; i++) {
                const step = document.getElementById('step' + i);
                step.classList.remove('active', 'completed');
                
                if (i < currentStep) {
                    step.classList.add('completed');
                } else if (i === currentStep) {
                    step.classList.add('active');
                }
            }
        }
        
        // Afficher une section
        function showSection(sectionId) {
            ['section-order', 'section-payment', 'section-status'].forEach(id => {
                document.getElementById(id).style.display = id === sectionId ? 'block' : 'none';
            });
        }
        
        // Créer une commande
        document.getElementById('orderForm').addEventListener('submit', async (e) => {
            e.preventDefault();
            setLoading(true);
            
            try {
                const response = await fetch(API_BASE + '/create-order', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        amount: parseInt(document.getElementById('amount').value),
                        description: document.getElementById('description').value,
                        email: document.getElementById('email').value
                    })
                });
                
                const data = await response.json();
                showResponse(data);
                
                if (data.success) {
                    currentOrder = data.data;
                    
                    document.getElementById('orderId').value = currentOrder.order_id;
                    document.getElementById('displayOrderId').textContent = '#' + currentOrder.order_id;
                    document.getElementById('displayAmount').textContent = currentOrder.amount + ' CDF';
                    
                    showAlert('success', 'Commande créée avec succès !');
                    updateSteps(2);
                    showSection('section-payment');
                } else {
                    showAlert('error', data.message);
                }
            } catch (error) {
                showAlert('error', 'Erreur de connexion: ' + error.message);
            } finally {
                setLoading(false);
            }
        });
        
        // Valider le numéro de téléphone
        document.getElementById('phone').addEventListener('blur', async (e) => {
            const phone = e.target.value;
            if (phone.length < 10) return;
            
            try {
                const response = await fetch(API_BASE + '/validate-phone', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ phone })
                });
                
                const data = await response.json();
                
                if (!data.data.valid) {
                    showAlert('error', data.data.message);
                } else {
                    showAlert('success', 'Numéro Airtel valide ✓');
                }
            } catch (error) {
                console.error('Validation error:', error);
            }
        });
        
        // Effectuer le paiement
        document.getElementById('paymentForm').addEventListener('submit', async (e) => {
            e.preventDefault();
            setLoading(true);
            
            try {
                const response = await fetch(API_BASE + '/initiate', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        order_id: parseInt(document.getElementById('orderId').value),
                        phone: document.getElementById('phone').value
                    })
                });
                
                const data = await response.json();
                showResponse(data);
                
                if (data.success) {
                    currentOrder = { ...currentOrder, ...data.data };
                    
                    document.getElementById('displayReference').textContent = data.data.reference;
                    updateFinalStatus('processing', 'En attente de confirmation sur votre téléphone...');
                    
                    showAlert('success', data.message);
                    updateSteps(3);
                    showSection('section-status');
                    
                    // Démarrer la vérification automatique
                    startStatusCheck();
                } else {
                    showAlert('error', data.message);
                }
            } catch (error) {
                showAlert('error', 'Erreur de connexion: ' + error.message);
            } finally {
                setLoading(false);
            }
        });
        
        // Vérifier le statut
        async function checkStatus() {
            if (!currentOrder || !currentOrder.order_id) return;
            
            try {
                const response = await fetch(API_BASE + '/status', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ order_id: currentOrder.order_id })
                });
                
                const data = await response.json();
                showResponse(data);
                
                if (data.success && data.data) {
                    const status = data.data.status;
                    updateFinalStatus(status, data.data.message);
                    
                    if (status === 'completed') {
                        showAlert('success', '🎉 Paiement reçu avec succès !');
                        stopStatusCheck();
                    } else if (status === 'failed') {
                        showAlert('error', 'Le paiement a échoué');
                        stopStatusCheck();
                    }
                }
            } catch (error) {
                console.error('Status check error:', error);
            }
        }
        
        // Mettre à jour l'affichage du statut final
        function updateFinalStatus(status, message) {
            const badge = document.getElementById('finalStatus');
            badge.textContent = getStatusLabel(status);
            badge.className = 'status-badge status-' + status;
            document.getElementById('statusMessage').textContent = message || '-';
        }
        
        function getStatusLabel(status) {
            const labels = {
                pending: 'En attente',
                processing: 'En cours',
                completed: 'Complété ✓',
                failed: 'Échoué ✗',
                cancelled: 'Annulé'
            };
            return labels[status] || status;
        }
        
        // Vérification automatique du statut
        function startStatusCheck() {
            stopStatusCheck();
            statusCheckInterval = setInterval(checkStatus, 5000);
        }
        
        function stopStatusCheck() {
            if (statusCheckInterval) {
                clearInterval(statusCheckInterval);
                statusCheckInterval = null;
            }
        }
        
        // Bouton de vérification manuelle
        document.getElementById('btnCheckStatus').addEventListener('click', () => {
            setLoading(true);
            checkStatus().finally(() => setLoading(false));
        });
        
        // Réinitialiser
        function resetAll() {
            stopStatusCheck();
            currentOrder = null;
            document.getElementById('orderForm').reset();
            document.getElementById('paymentForm').reset();
            responseBox.style.display = 'none';
            updateSteps(1);
            showSection('section-order');
        }
    </script>
</body>
</html>
