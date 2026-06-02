# BudgetCollab — Application de gestion collaborative de budget

Application web complète de gestion budgétaire personnelle et collaborative, développée en PHP/MySQL avec une interface moderne et responsive.

## Stack technique

| Couche | Technologie |
|--------|-------------|
| Frontend | HTML5, CSS3, JavaScript (vanilla) |
| Backend  | PHP 8.1+ |
| Base de données | MySQL 5.7+ / MariaDB 10.4+ |
| Graphiques | Chart.js 4.4 |
| Déploiement | XAMPP / WAMP / Laragon |

## Fonctionnalités

- **Authentification sécurisée** — sessions PHP, mots de passe hashés (bcrypt), protection CSRF
- **Contrôle d'accès** — rôles `user` et `admin`
- **Transactions** — CRUD complet, filtres par date/type/catégorie
- **Budgets** — individuels ou partagés, plafonds par catégorie
- **Collaboration** — invitation de membres, vue commune des dépenses
- **Alertes** — seuils à 80% et 100% du plafond, indicateurs visuels
- **Tableau de bord** — graphiques Chart.js (camembert, courbes, histogramme)
- **Administration** — validation des comptes, gestion des rôles
- **Mode sombre** — basculement persistant via localStorage

## Installation

### Prérequis

- XAMPP, WAMP ou Laragon installé
- PHP 8.1 ou supérieur
- MySQL 5.7 ou MariaDB 10.4+

### Étapes

1. **Copier le projet**
   ```
   Copiez le dossier `budget-collaboratif/` dans :
   - XAMPP : C:\xampp\htdocs\
   - WAMP  : C:\wamp64\www\
   - Laragon : C:\laragon\www\
   ```

2. **Créer la base de données**

   Ouvrez phpMyAdmin (`http://localhost/phpmyadmin`) et :
   - Cliquez sur **Importer**
   - Sélectionnez le fichier `sql/database.sql`
   - Cliquez sur **Exécuter**

3. **Générer les vrais mots de passe** (IMPORTANT)

   Dans phpMyAdmin ou via la ligne de commande PHP :
   ```bash
   php generate_hashes.php
   ```
   Exécutez les requêtes `UPDATE` générées pour corriger les hashes.

   **Ou** utilisez directement phpMyAdmin avec ces requêtes SQL :
   ```sql
   UPDATE users SET password_hash = '$2y$12$...' WHERE email = 'admin@budget.com';
   ```

4. **Configurer la connexion DB** (si nécessaire)

   Modifiez `config/database.php` :
   ```php
   define('DB_HOST', 'localhost');  // Hôte MySQL
   define('DB_USER', 'root');       // Utilisateur MySQL
   define('DB_PASS', '');           // Mot de passe MySQL (vide par défaut XAMPP)
   define('DB_NAME', 'budget_collaboratif');
   define('BASE_URL', 'http://localhost/budget-collaboratif/');
   ```

5. **Accéder à l'application**

   Ouvrez `http://localhost/budget-collaboratif/`

### Comptes de test (après génération des hashes)

| Email | Mot de passe | Rôle |
|-------|-------------|------|
| admin@budget.com | Admin123! | Administrateur |
| user1@budget.com | User123!  | Utilisateur |
| user2@budget.com | User123!  | Utilisateur |

## Structure des fichiers

```
budget-collaboratif/
├── config/
│   └── database.php         # Connexion PDO & constantes
├── classes/
│   ├── User.php             # Gestion des utilisateurs
│   ├── Transaction.php      # CRUD transactions & agrégats
│   ├── Budget.php           # Gestion budgets & membres
│   ├── Category.php         # Catégories personnalisées
│   └── Alert.php            # Système d'alertes
├── includes/
│   ├── functions.php        # Auth, CSRF, helpers, pagination
│   ├── header.php           # HTML head + meta
│   ├── footer.php           # Scripts JS
│   └── navbar.php           # Sidebar + topbar
├── assets/
│   ├── css/style.css        # Styles complets (light/dark)
│   ├── js/main.js           # JS principal (modals, validation, theme)
│   └── js/charts.js         # Graphiques Chart.js
├── auth/
│   ├── login.php            # Page de connexion
│   ├── register.php         # Inscription
│   └── logout.php           # Déconnexion
├── pages/
│   ├── dashboard.php        # Tableau de bord principal
│   ├── transactions.php     # Gestion CRUD des transactions
│   ├── budgets.php          # Gestion des budgets
│   ├── categories.php       # Catégories personnalisées
│   ├── budget_shared.php    # Vue budgets collaboratifs
│   ├── admin.php            # Panneau administrateur
│   └── profile.php          # Profil & sécurité
├── sql/
│   └── database.sql         # Script complet DB + données test
├── index.php                # Page d'accueil / redirection
├── generate_hashes.php      # Utilitaire génération de hashes
├── .htaccess                # Sécurité Apache
└── README.md                # Ce fichier
```

## Architecture

L'application suit une architecture **MVC simplifiée** :

- **Modèles** : classes PHP dans `classes/` — logique métier + accès données via PDO
- **Vues** : fichiers PHP dans `pages/` et `auth/` — présentation HTML
- **Contrôleurs** : logique de traitement en tête des pages (POST/GET handlers)

## Sécurité

- **CSRF** : token unique par session, vérifié sur tous les formulaires POST
- **XSS** : échappement systématique via `htmlspecialchars()` (fonction `e()`)
- **Injection SQL** : PDO avec requêtes préparées exclusivement
- **Sessions** : cookie HttpOnly, SameSite=Strict, régénération après login
- **Mots de passe** : `password_hash()` avec bcrypt cost=12
- **RBAC** : `requireAuth()` et `requireAdmin()` sur chaque page protégée
- **Apache** : `.htaccess` bloque l'accès aux dossiers `config/` et `classes/`

## Résolution de problèmes

**La page affiche "Erreur de connexion"**
→ Vérifiez que MySQL est démarré et que les constantes dans `config/database.php` sont correctes.

**Impossible de se connecter avec les comptes de test**
→ Exécutez `generate_hashes.php` et mettez à jour les mots de passe via phpMyAdmin.

**Les styles ne s'affichent pas correctement**
→ Vérifiez que `BASE_URL` dans `config/database.php` correspond à votre URL locale.

**Les graphiques ne s'affichent pas**
→ Vérifiez la connexion Internet (Chart.js est chargé via CDN).
