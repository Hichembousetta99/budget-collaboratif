<?php
/**
 * Utilitaire : génère les vrais hashes bcrypt pour les données de test.
 * Exécutez ce fichier UNE FOIS en ligne de commande :
 *   php generate_hashes.php
 * Puis collez les hashes générés dans votre SQL ou la table users.
 */

$comptes = [
    'admin@budget.com' => 'Admin123!',
    'user1@budget.com' => 'User123!',
    'user2@budget.com' => 'User123!',
];

echo "=== Hashes bcrypt pour les comptes de test ===\n\n";

foreach ($comptes as $email => $password) {
    $hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
    echo "Email    : $email\n";
    echo "Password : $password\n";
    echo "Hash     : $hash\n";
    echo str_repeat('-', 70) . "\n";
}

echo "\nSQL de mise à jour :\n";
echo "--------------------\n";
foreach ($comptes as $email => $password) {
    $hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
    echo "UPDATE users SET password_hash = '$hash' WHERE email = '$email';\n";
}
