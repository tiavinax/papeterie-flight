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
        Reponse::ok($data);
    }

    // Lit une commande ; une ressource absente renvoie une erreur JSON 404.
    public function lire($id)
    {
        $commande = $this->commandes->trouverPourApi((int) $id);
        if ($commande === null) {
            Reponse::erreur('Commande introuvable', 404);
            return;
        }

        Reponse::ok($commande);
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

        $clientId = filter_var($data['client_id'] ?? null, FILTER_VALIDATE_INT);
        $lignesRecues = $data['lignes'] ?? null;
        $statut = $data['statut'] ?? null;
        $creeLe = $this->normaliserDateCreation($data['cree_le'] ?? null);
        if ($clientId === false || $clientId === null || $clientId < 1 || !is_array($lignesRecues) || $lignesRecues === []) {
            Reponse::erreur('client_id et lignes valides sont obligatoires', 400);
            return;
        }
        if ($statut !== 'en_cours' || $creeLe === null) {
            Reponse::erreur('statut doit être en_cours et cree_le doit être une date valide', 400);
            return;
        }

        $lignes = [];
        foreach ($lignesRecues as $ligne) {
            if (!is_array($ligne)) {
                Reponse::erreur('Chaque ligne doit contenir un produit_id et une quantite', 400);
                return;
            }

            $produitId = filter_var($ligne['produit_id'] ?? null, FILTER_VALIDATE_INT);
            $quantite = filter_var($ligne['quantite'] ?? null, FILTER_VALIDATE_INT);
            if ($produitId === false || $produitId === null || $produitId < 1
                || $quantite === false || $quantite === null || $quantite < 1) {
                Reponse::erreur('Chaque ligne doit contenir un produit_id et une quantite valides', 400);
                return;
            }
            $lignes[] = ['produit_id' => $produitId, 'quantite' => $quantite];
        }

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
        Reponse::ok($this->commandes->trouverPourApi($id), 201);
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

        $statut = $data['statut'] ?? null;
        if (!in_array($statut, ['payee', 'annulee'], true)) {
            Reponse::erreur('Statut invalide ; valeurs possibles : payee, annulee', 400);
            return;
        }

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

        Reponse::ok($this->commandes->trouverPourApi((int) $id));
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

    private function normaliserDateCreation($date): ?string
    {
        if (!is_string($date)) {
            return null;
        }

        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $date, $parties)) {
            if (!checkdate((int) $parties[2], (int) $parties[3], (int) $parties[1])) {
                return null;
            }
            return $date . ' 00:00:00';
        }

        if (preg_match('/^(\d{4})-(\d{2})-(\d{2}) ([01]\d|2[0-3]):[0-5]\d:[0-5]\d$/', $date, $parties)
            && checkdate((int) $parties[2], (int) $parties[3], (int) $parties[1])) {
            return $date;
        }

        return null;
    }
}
