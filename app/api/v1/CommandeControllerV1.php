<?php
// Commandes : liste, lire.

class CommandeControllerV1
{
    private $commandes;

    public function __construct($commandes)
    {
        $this->commandes = $commandes;
    }

    // Liste toutes les commandes avec leurs lignes au format brut de l'application.
    public function lister()
    {
        $data = $this->commandes->listerPourApi();
        Flight::json($data, 200);
    }

    // Lit une commande ; une ressource absente renvoie une erreur JSON 404.
    public function lire($id)
    {
        $commande = $this->commandes->trouverPourApi((int) $id);
        if ($commande === null) {
            Flight::json(['erreur' => 'Commande introuvable'], 404);
            return;
        }

        Flight::json($commande, 200);
    }
}
