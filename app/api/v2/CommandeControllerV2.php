<?php

class CommandeControllerV2
{
    private $commandes;

    public function __construct($commandes)
    {
        $this->commandes = $commandes;
    }

    public function lister(): void
    {
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $limite = min(100, max(1, (int) ($_GET['limite'] ?? 10)));
        $statut = $_GET['statut'] ?? null;
        if ($statut === '') {
            $statut = null;
        }
        if ($statut !== null && !in_array($statut, ['en_cours', 'payee', 'annulee'], true)) {
            Reponse::erreurV2('VALIDATION', 'Filtre de statut invalide', [
                'statut' => 'Valeurs possibles : en_cours, payee, annulee',
            ]);
            return;
        }

        $total = $this->commandes->compter($statut);
        $commandes = $this->commandes->lister($statut, $limite, ($page - 1) * $limite);
        $data = array_map([CommandePresenterV2::class, 'presenter'], $commandes);

        Reponse::ok([
            'data' => $data,
            'meta' => [
                'page' => $page,
                'limite' => $limite,
                'total' => $total,
            ],
        ]);
    }

    public function lire($id): void
    {
        $commande = $this->commandes->trouverPourApi((int) $id);
        if ($commande === null) {
            Reponse::erreurV2('NOT_FOUND', 'Commande introuvable', ['id' => 'introuvable'], 404);
            return;
        }

        Reponse::ok(['data' => CommandePresenterV2::presenter($commande)]);
    }

    public function creer(): void
    {
        if (!$this->autoriser(['utilisateur', 'gestionnaire'])) {
            return;
        }

        $data = json_decode(Flight::request()->getBody(), true);
        if (!is_array($data)) {
            Reponse::erreurV2('VALIDATION', 'Corps JSON invalide', ['corps' => 'Objet JSON attendu']);
            return;
        }

        $erreurs = Commande::valider($data, 'creation');
        if ($erreurs !== []) {
            Reponse::erreurV2('VALIDATION', 'Données de commande invalides', $erreurs);
            return;
        }

        $lignes = [];
        foreach ($data['lignes'] as $ligne) {
            $lignes[] = [
                'produit_id' => (int) $ligne['produit_id'],
                'quantite' => (int) $ligne['quantite'],
            ];
        }
        $creeLe = Commande::normaliserDateCreation($data['cree_le']);

        try {
            $id = $this->commandes->creer(
                (int) $data['client_id'],
                (int) $_SESSION['utilisateur']['id'],
                $lignes,
                $creeLe
            );
        } catch (PDOException) {
            Reponse::erreurV2('INTERNAL', 'Erreur interne lors de la création', [], 500);
            return;
        } catch (Exception $erreur) {
            $champ = stripos($erreur->getMessage(), 'client') !== false ? 'client_id' : 'lignes';
            Reponse::erreurV2('VALIDATION', 'Données de commande invalides', [
                $champ => $erreur->getMessage(),
            ]);
            return;
        }

        Flight::response()->header('Location', '/api/v2/commandes/' . $id);
        Reponse::ok(['data' => CommandePresenterV2::presenter($this->commandes->trouverPourApi($id))], 201);
    }

    public function modifier($id): void
    {
        if (!$this->autoriser(['gestionnaire'])) {
            return;
        }

        $commande = $this->commandes->trouverPourApi((int) $id);
        if ($commande === null) {
            Reponse::erreurV2('NOT_FOUND', 'Commande introuvable', ['id' => 'introuvable'], 404);
            return;
        }

        $data = json_decode(Flight::request()->getBody(), true);
        if (!is_array($data)) {
            Reponse::erreurV2('VALIDATION', 'Corps JSON invalide', ['corps' => 'Objet JSON attendu']);
            return;
        }

        $erreurs = Commande::valider($data, 'statut');
        if ($erreurs !== []) {
            Reponse::erreurV2('VALIDATION', 'Statut invalide', $erreurs);
            return;
        }

        try {
            $modifiee = $this->commandes->changerStatut(
                (int) $id,
                $data['statut'],
                (int) $_SESSION['utilisateur']['id']
            );
        } catch (PDOException) {
            Reponse::erreurV2('INTERNAL', 'Erreur interne lors de la modification', [], 500);
            return;
        }
        if (!$modifiee) {
            Reponse::erreurV2('TRANSITION', 'Transition de statut impossible', [
                'statut' => 'La commande est déjà dans un état final',
            ], 409);
            return;
        }

        $commandeModifiee = $this->commandes->trouverPourApi((int) $id);
        Reponse::ok(['data' => CommandePresenterV2::presenter($commandeModifiee)]);
    }

    public function supprimer($id): void
    {
        if (!$this->autoriser(['gestionnaire'])) {
            return;
        }

        $commande = $this->commandes->trouverPourApi((int) $id);
        if ($commande === null) {
            Reponse::erreurV2('NOT_FOUND', 'Commande introuvable', ['id' => 'introuvable'], 404);
            return;
        }
        if ($commande['statut'] === 'annulee') {
            Flight::response()->status(204);
            return;
        }
        if ($commande['statut'] !== 'en_cours') {
            Reponse::erreurV2('TRANSITION', 'Une commande payée ne peut pas être annulée', [
                'statut' => 'La commande est déjà payée',
            ], 409);
            return;
        }

        try {
            $annulee = $this->commandes->changerStatut(
                (int) $id,
                'annulee',
                (int) $_SESSION['utilisateur']['id']
            );
        } catch (PDOException) {
            Reponse::erreurV2('INTERNAL', 'Erreur interne lors de l’annulation', [], 500);
            return;
        }
        if (!$annulee) {
            Reponse::erreurV2('TRANSITION', 'Annulation impossible', [
                'statut' => 'La commande ne peut plus être annulée',
            ], 409);
            return;
        }

        Flight::response()->status(204);
    }

    private function autoriser(array $roles): bool
    {
        if (empty($_SESSION['utilisateur'])) {
            Reponse::erreurV2('AUTHENTICATION', 'Authentification requise', [], 401);
            return false;
        }

        exiger_connexion();
        if (!in_array(role_connecte(), $roles, true)) {
            Reponse::erreurV2('FORBIDDEN', 'Accès interdit', [], 403);
            return false;
        }
        if (empty($_SESSION['utilisateur']['email_verifie_le'])) {
            Reponse::erreurV2('FORBIDDEN', 'Adresse e-mail non vérifiée', [], 403);
            return false;
        }

        return true;
    }
}
