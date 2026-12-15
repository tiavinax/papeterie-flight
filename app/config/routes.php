<?php
// Toutes les routes de l'application : adresse -> contrôleur.
// Ce fichier est chargé par public/index.php, qui a déjà créé les contrôleurs
// ($accueil, $auth, $clients, $produits, $categories, $commandes, $profil, $administration).

// Rôles autorisés (voir le tableau des droits dans Flightphp-Avancement-20260712.md)
$employes = ['utilisateur', 'gestionnaire'];
$gestionnaire = ['gestionnaire'];
$admin = ['administrateur'];

// ----- Pages publiques -----
Flight::route('GET /connexion', function () use ($auth) {
    $auth->connexion();
});
Flight::route('POST /connexion', function () use ($auth) {
    $auth->traiterConnexion();
});
Flight::route('GET /inscription', function () use ($auth) {
    $auth->inscription();
});
Flight::route('POST /inscription/code', function () use ($auth) {
    $auth->verifierCodeEntreprise();
});
Flight::route('POST /inscription', function () use ($auth) {
    $auth->traiterInscription();
});
Flight::route('GET /mot-de-passe-oublie', function () use ($auth) {
    $auth->motDePasseOublie();
});
Flight::route('POST /mot-de-passe-oublie', function () use ($auth) {
    $auth->demanderReinitialisation();
});
Flight::route('POST /deconnexion', function () use ($auth) {
    $auth->deconnexion();
});
Flight::route('GET /reset-mdp', function () use ($auth) {
    $auth->resetMdp();
});
Flight::route('POST /reset-mdp', function () use ($auth) {
    $auth->traiterReinitialisation();
});

// ----- Catalogue public, tableau de bord et profil -----
Flight::route('GET /', function () use ($produits) {
    if (!empty($_SESSION['utilisateur'])) {
        exiger_connexion();
    }
    $produits->index();
});
Flight::route('GET /tableau-de-bord', function () use ($accueil) {
    exiger_connexion();
    $accueil->index();
});
Flight::route('GET /profil', function () use ($profil) {
    exiger_connexion();
    $profil->index();
});
Flight::route('POST /profil', function () use ($profil) {
    exiger_connexion();
    $profil->enregistrer();
});
Flight::route('POST /profil/mot-de-passe', function () use ($profil) {
    exiger_connexion();
    $profil->changerMotDePasse();
});

// ----- Clients -----
// Attention : "/clients/nouveau" doit être déclaré avant "/clients/@id".
Flight::route('GET /clients', function () use ($clients, $employes) {
    exiger_roles($employes);
    $clients->index();
});
Flight::route('GET /clients/nouveau', function () use ($clients, $employes) {
    exiger_roles($employes);
    $clients->create();
});
Flight::route('POST /clients', function () use ($clients, $employes) {
    exiger_roles($employes);
    $clients->store();
});
Flight::route('GET /clients/@id', function ($id) use ($clients, $employes) {
    exiger_roles($employes);
    $clients->show((int) $id);
});
Flight::route('GET /clients/@id/modifier', function ($id) use ($clients, $employes) {
    exiger_roles($employes);
    $clients->edit((int) $id);
});
Flight::route('POST /clients/@id/modifier', function ($id) use ($clients, $employes) {
    exiger_roles($employes);
    $clients->update((int) $id);
});
Flight::route('POST /clients/@id/supprimer', function ($id) use ($clients, $gestionnaire) {
    exiger_roles($gestionnaire);
    $clients->delete((int) $id);
});

// ----- Catalogue produits public ; écriture réservée au gestionnaire -----
Flight::route('GET /produits', function () use ($produits) {
    if (!empty($_SESSION['utilisateur'])) {
        exiger_connexion();
    }
    $produits->index();
});
Flight::route('GET /produits/nouveau', function () use ($produits, $gestionnaire) {
    exiger_roles($gestionnaire);
    $produits->create();
});
Flight::route('GET /produits/@id', function ($id) use ($produits) {
    if (!empty($_SESSION['utilisateur'])) {
        exiger_connexion();
    }
    $produits->show((int) $id);
});
Flight::route('POST /produits', function () use ($produits, $gestionnaire) {
    exiger_roles($gestionnaire);
    $produits->store();
});
Flight::route('GET /produits/@id/modifier', function ($id) use ($produits, $gestionnaire) {
    exiger_roles($gestionnaire);
    $produits->edit((int) $id);
});
Flight::route('POST /produits/@id/modifier', function ($id) use ($produits, $gestionnaire) {
    exiger_roles($gestionnaire);
    $produits->update((int) $id);
});
Flight::route('POST /produits/@id/supprimer', function ($id) use ($produits, $gestionnaire) {
    exiger_roles($gestionnaire);
    $produits->delete((int) $id);
});

// ----- Catégories (gestionnaire) -----
Flight::route('GET /categories', function () use ($categories, $gestionnaire) {
    exiger_roles($gestionnaire);
    $categories->index();
});
Flight::route('POST /categories', function () use ($categories, $gestionnaire) {
    exiger_roles($gestionnaire);
    $categories->creer();
});
Flight::route('POST /categories/@id/nom', function ($id) use ($categories, $gestionnaire) {
    exiger_roles($gestionnaire);
    $categories->renommer((int) $id);
});
Flight::route('POST /categories/@id/supprimer', function ($id) use ($categories, $gestionnaire) {
    exiger_roles($gestionnaire);
    $categories->supprimer((int) $id);
});

// ----- Commandes -----
Flight::route('GET /commandes', function () use ($commandes, $employes) {
    exiger_roles($employes);
    $commandes->index();
});
Flight::route('GET /commandes/nouvelle', function () use ($commandes, $employes) {
    exiger_roles($employes, $_SERVER['REQUEST_URI'] ?? '/commandes/nouvelle');
    $commandes->create();
});
Flight::route('POST /commandes', function () use ($commandes, $employes) {
    exiger_roles($employes);
    $commandes->store();
});
Flight::route('GET /commandes/@id', function ($id) use ($commandes, $employes) {
    exiger_roles($employes);
    $commandes->show((int) $id);
});
Flight::route('POST /commandes/@id/statut', function ($id) use ($commandes, $gestionnaire) {
    exiger_roles($gestionnaire);
    $commandes->updateStatus((int) $id);
});

// ----- Administration (administrateur) -----
Flight::route('GET /administration/comptes', function () use ($administration, $admin) {
    exiger_roles($admin);
    $administration->comptes();
});
Flight::route('POST /administration/comptes/@id/role', function ($id) use ($administration, $admin) {
    exiger_roles($admin);
    $administration->role((int) $id);
});

// ----- Page introuvable -----
Flight::map('notFound', function () {
    repondre_404();
});
