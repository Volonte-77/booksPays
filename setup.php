<?php

/**
 * Script de démarrage rapide - Setup initial
 * Exécuter une fois pour initialiser le projet
 */

echo "🚀 BooksPays - Initialisation\n";
echo "================================\n\n";

// 1. Vérifier PHP
echo "1️⃣  Vérification PHP...\n";
if (version_compare(PHP_VERSION, '7.0.0', '>=')) {
    echo "   ✓ PHP " . PHP_VERSION . "\n";
} else {
    die("   ✗ PHP 7.0+ requis\n");
}

// 2. Vérifier les extensions
echo "\n2️⃣  Vérification extensions...\n";
$extensions = ['curl', 'mysqli', 'json'];
foreach ($extensions as $ext) {
    if (extension_loaded($ext)) {
        echo "   ✓ $ext\n";
    } else {
        echo "   ✗ $ext MANQUANT\n";
    }
}

// 3. Vérifier les dossiers
echo "\n3️⃣  Vérification dossiers...\n";
$folders = [
    'config' => '../config',
    'src' => '../src',
    'resources' => '../resources',
    'storage/logs' => '../storage/logs',
    'database' => '../database'
];

foreach ($folders as $name => $path) {
    if (is_dir($path)) {
        echo "   ✓ $name\n";
    } else {
        echo "   ✗ $name MANQUANT\n";
    }
}

// 4. Vérifier les fichiers de config
echo "\n4️⃣  Vérification fichiers config...\n";
$configs = [
    'config/app.php' => '../config/app.php',
    'config/database.php' => '../config/database.php',
    'config/maishapay.php' => '../config/maishapay.php'
];

foreach ($configs as $name => $path) {
    if (file_exists($path)) {
        echo "   ✓ $name\n";
    } else {
        echo "   ✗ $name MANQUANT\n";
    }
}

// 5. Tester la connexion BD
echo "\n5️⃣  Tentative connexion BD...\n";
$dbConfig = require '../config/database.php';

$conn = @mysqli_connect(
    $dbConfig['host'],
    $dbConfig['user'],
    $dbConfig['password'],
    $dbConfig['database']
);

if ($conn) {
    echo "   ✓ Connecté à " . $dbConfig['database'] . "\n";
    mysqli_close($conn);
} else {
    echo "   ✗ Impossible de se connecter\n";
    echo "   Vérifier: config/database.php\n";
}

// 6. Vérifier les fichiers critiqu
echo "\n6️⃣  Vérification fichiers critiques...\n";
$files = [
    'src/bootstrap.php' => '../src/bootstrap.php',
    'public/index.php' => '../public/index.php',
    'database/migrations.php' => '../database/migrations.php'
];

foreach ($files as $name => $path) {
    if (file_exists($path)) {
        echo "   ✓ $name\n";
    } else {
        echo "   ✗ $name MANQUANT\n";
    }
}

echo "\n================================\n";
echo "✅ Configuration complétée!\n\n";
echo "📋 Prochaines étapes:\n";
echo "1. Modifier config/database.php\n";
echo "2. Modifier config/maishapay.php\n";
echo "3. Exécuter database/migrations.php\n";
echo "4. Accéder à http://localhost/booksPays\n\n";
