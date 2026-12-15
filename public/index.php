<?php
// Point d'entrée de l'application : toutes les pages passent par ce fichier.

// Avec le serveur intégré de PHP, les fichiers existants (CSS, JS) sont servis directement.
$chemin = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
if ($chemin !== '/' && strpos($chemin, '..') === false && is_file(__DIR__ . $chemin)) {
    return false;
}

session_start();

require __DIR__ . '/../vendor/autoload.php';
require __DIR__ . '/../app/api/Reponse.php';
require __DIR__ . '/../app/api/DeprecationMiddleware.php';
require __DIR__ . '/../app/config/environnement.php';
require __DIR__ . '/../app/config/database.php';
require __DIR__ . '/../app/helpers.php';
require __DIR__ . '/../app/middlewares/securite.php';
require __DIR__ . '/../app/mail.php';
require __DIR__ . '/../app/journal.php';
require __DIR__ . '/../app/models/Utilisateur.php';
require __DIR__ . '/../app/models/Client.php';
require __DIR__ . '/../app/models/Produit.php';
require __DIR__ . '/../app/models/Commande.php';
require __DIR__ . '/../app/api/v1/CommandePresenterV1.php';
require __DIR__ . '/../app/api/v1/CommandeControllerV1.php';
require __DIR__ . '/../app/api/v2/CommandePresenterV2.php';
require __DIR__ . '/../app/api/v2/CommandeControllerV2.php';
require __DIR__ . '/../app/controllers/AccueilController.php';
require __DIR__ . '/../app/controllers/AuthController.php';
require __DIR__ . '/../app/controllers/ClientController.php';
require __DIR__ . '/../app/controllers/ProduitController.php';
require __DIR__ . '/../app/controllers/CategorieController.php';
require __DIR__ . '/../app/controllers/CommandeController.php';
require __DIR__ . '/../app/controllers/ProfilController.php';
require __DIR__ . '/../app/controllers/AdministrationController.php';
require __DIR__ . '/../app/controllers/VerificationEmailController.php';
require __DIR__ . '/../app/controllers/JournalController.php';
require __DIR__ . '/../app/controllers/CorbeilleController.php';
// ============ New ======================


// Base de données
$pdo = connexion_base();
initialiser_base($pdo);
Flight::set('pdo', $pdo);
Flight::set('flight.views.path', __DIR__ . '/../app/views');

// Modèles
$modeleUtilisateur = new Utilisateur($pdo);
$modeleClient = new Client($pdo);
$modeleProduit = new Produit($pdo);
$modeleCommande = new Commande($pdo);
$commandesApiV1 = new CommandeControllerV1($modeleCommande);
$commandesApiV2 = new CommandeControllerV2($modeleCommande);

// Contrôleurs
$accueil = new AccueilController($modeleClient, $modeleProduit, $modeleCommande);
$auth = new AuthController($modeleUtilisateur);
$clients = new ClientController($modeleClient);
$produits = new ProduitController($modeleProduit);
$categories = new CategorieController($modeleProduit);
$commandes = new CommandeController($modeleCommande);
$profil = new ProfilController($modeleUtilisateur);
$administration = new AdministrationController($modeleUtilisateur);
$verificationEmail = new VerificationEmailController($modeleUtilisateur);
$journalAdmin = new JournalController($modeleUtilisateur);
$corbeille = new CorbeilleController($modeleClient, $modeleProduit);

// Routes (adresses du site)
require __DIR__ . '/../app/config/routes.php';
require __DIR__ . '/../app/api/routes.php';

Flight::start();
