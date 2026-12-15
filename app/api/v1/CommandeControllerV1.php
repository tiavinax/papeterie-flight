<?php
// API v1 des commandes : liste, lecture, création, modification et annulation.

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
        Reponse::ok(array_map([CommandePresenterV1::class, 'presenter'], $data));
    }

    // Lit une commande ; une ressource absente renvoie une erreur JSON 404.
    public function lire($id)
    {
        $commande = $this->commandes->trouverPourApi((int) $id);
        if ($commande === null) {
            Reponse::erreur('Commande introuvable', 404);
            return;
        }

        Reponse::ok(CommandePresenterV1::presenter($commande));
    }

    // Crée une commande à partir d'un client et de lignes produit.
    public function creer()
    {
        if (!$this->autoriser(['utilisateur', 'gestionnaire'])) {
            return;
        }

        $data = json_decode(Flight::request()->getBody(), true);
        if (!is_array($data)) {
            Reponse::erreur('Corps JSON invalide', 400);
            return;
        }

        $erreurs = Commande::valider($data, 'creation');
        if ($erreurs !== []) {
            $champ = array_key_first($erreurs);
            Reponse::erreur($champ . ' : ' . $erreurs[$champ], 400);
            return;
        }

        $lignes = [];
        foreach ($data['lignes'] as $ligne) {
            $lignes[] = [
                'produit_id' => (int) $ligne['produit_id'],
                'quantite' => (int) $ligne['quantite'],
            ];
        }
        $clientId = (int) $data['client_id'];
        $creeLe = Commande::normaliserDateCreation($data['cree_le']);

        try {
            $id = $this->commandes->creer(
                $clientId,
                (int) $_SESSION['utilisateur']['id'],
                $lignes,
                $creeLe
            );
        } catch (PDOException) {
            Reponse::erreur('Erreur interne lors de la création de la commande', 500);
            return;
        } catch (Exception $erreur) {
            Reponse::erreur($erreur->getMessage(), 400);
            return;
        }

        Flight::response()->header('Location', '/api/v1/commandes/' . $id);
        Reponse::ok(CommandePresenterV1::presenter($this->commandes->trouverPourApi($id)), 201);
    }

    // Modifie le statut en respectant les transitions métier et l'historique.
    public function modifier($id)
    {
        if (!$this->autoriser(['gestionnaire'])) {
            return;
        }

        $commande = $this->commandes->trouverPourApi((int) $id);
        if ($commande === null) {
            Reponse::erreur('Commande introuvable', 404);
            return;
        }

        $data = json_decode(Flight::request()->getBody(), true);
        if (!is_array($data)) {
            Reponse::erreur('Corps JSON invalide', 400);
            return;
        }

        $erreurs = Commande::valider($data, 'statut');
        if ($erreurs !== []) {
            $champ = array_key_first($erreurs);
            Reponse::erreur($champ . ' : ' . $erreurs[$champ], 400);
            return;
        }
        $statut = $data['statut'];

        try {
            $modifiee = $this->commandes->changerStatut(
                (int) $id,
                $statut,
                (int) $_SESSION['utilisateur']['id']
            );
        } catch (PDOException) {
            Reponse::erreur('Erreur interne lors de la modification de la commande', 500);
            return;
        }
        if (!$modifiee) {
            Reponse::erreur('La transition de statut n’est pas autorisée', 400);
            return;
        }

        Reponse::ok(CommandePresenterV1::presenter($this->commandes->trouverPourApi((int) $id)));
    }

    // DELETE annule la commande et conserve les données et l'historique.
    public function supprimer($id)
    {
        if (!$this->autoriser(['gestionnaire'])) {
            return;
        }

        $commande = $this->commandes->trouverPourApi((int) $id);
        if ($commande === null) {
            Reponse::erreur('Commande introuvable', 404);
            return;
        }

        if ($commande['statut'] === 'annulee') {
            Flight::response()->status(204);
            return;
        }
        if ($commande['statut'] !== 'en_cours') {
            Reponse::erreur('Une commande payée ne peut pas être supprimée', 400);
            return;
        }

        try {
            $annulee = $this->commandes->changerStatut(
                (int) $id,
                'annulee',
                (int) $_SESSION['utilisateur']['id']
            );
        } catch (PDOException) {
            Reponse::erreur('Erreur interne lors de l’annulation de la commande', 500);
            return;
        }
        if (!$annulee) {
            Reponse::erreur('La commande ne peut pas être annulée', 400);
            return;
        }

        Flight::response()->status(204);
    }

    private function autoriser(array $roles): bool
    {
        if (empty($_SESSION['utilisateur'])) {
            Reponse::erreur('Authentification requise', 401);
            return false;
        }

        exiger_connexion();
        if (!in_array(role_connecte(), $roles, true)) {
            Reponse::erreur('Accès interdit', 403);
            return false;
        }
        if (empty($_SESSION['utilisateur']['email_verifie_le'])) {
            Reponse::erreur('Adresse e-mail non vérifiée', 403);
            return false;
        }

        return true;
    }

}
