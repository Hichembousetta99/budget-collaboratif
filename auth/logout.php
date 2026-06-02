<?php
require_once __DIR__ . '/../includes/functions.php';

// Détruit la session proprement
session_unset();
session_destroy();

// Supprime le cookie de session
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params['path'], $params['domain'],
        $params['secure'], $params['httponly']
    );
}

header('Location: ' . BASE_URL . 'auth/login.php');
exit;
