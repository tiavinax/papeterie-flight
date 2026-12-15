<?php
// Accès aux tables "commandes" et "lignes_commande".

class Commande
{
    // Une commande « en cours » depuis plus de ce nombre de jours est en retard.
    const JOURS_RETARD = 3;

    // Transitions de statut autorisées : statut de départ => [statut suivant => rôles autorisés].
    // "payee" et "annulee" sont des statuts finaux : aucune sortie possible.
    const TRANSITIONS = [
        'en_cours' => ['payee' => ['gestionnaire'], 'annulee' => ['gestionnaire']],
        'payee' => [],
        'annulee' => [],
    ];

    private $pdo;

    // La transition existe-t-elle (quel que soit le rôle) ?
    public static function transitionPossible($de, $vers)
    {
        return isset(self::TRANSITIONS[$de][$vers]);
    }

    // Ce rôle a-t-il le droit de faire cette transition ?
    public static function transitionAutorisee($de, $vers, $role)
    {
        return self::transitionPossible($de, $vers) && in_array($role, self::TRANSITIONS[$de][$vers], true);
    }

    public function __construct($pdo)
    {
        $this->pdo = $pdo;
    }

    // Valide les données de création ou le statut d'une commande, partagé par le web et l'API.
    public static function valider(array $data, string $operation = 'creation'): array
    {
        $erreurs = [];

        if ($operation === 'creation') {
            $clientId = filter_var($data['client_id'] ?? null, FILTER_VALIDATE_INT);
            if ($clientId === false || $clientId === null || $clientId < 1) {
                $erreurs['client_id'] = 'identifiant entier positif attendu';
            }

            $lignes = $data['lignes'] ?? null;
            if (!is_array($lignes) || $lignes === []) {
                $erreurs['lignes'] = 'au moins une ligne est obligatoire';
            } else {
                $quantitesParProduit = [];
                foreach ($lignes as $ligne) {
                    if (!is_array($ligne)) {
                        $erreurs['lignes'] = 'produit_id et quantite valides attendus';
                        break;
                    }

                    $produitId = filter_var($ligne['produit_id'] ?? null, FILTER_VALIDATE_INT);
                    $quantite = filter_var($ligne['quantite'] ?? null, FILTER_VALIDATE_INT);
                    if ($produitId === false || $produitId === null || $produitId < 1
                        || $quantite === false || $quantite === null || $quantite < 1) {
                        $erreurs['lignes'] = 'produit_id et quantite entiers positifs attendus';
                        break;
                    }

                    $quantiteExistante = $quantitesParProduit[$produitId] ?? 0;
                    if ($quantite > PHP_INT_MAX - $quantiteExistante) {
                        $erreurs['lignes'] = 'quantite totale hors limites';
                        break;
                    }
                    $quantitesParProduit[$produitId] = $quantiteExistante + $quantite;
                }
            }

            if (($data['statut'] ?? null) !== 'en_cours') {
                $erreurs['statut'] = 'en_cours attendu à la création';
            }
            if (self::normaliserDateCreation($data['cree_le'] ?? null) === null) {
                $erreurs['cree_le'] = 'date au format AAAA-MM-JJ ou AAAA-MM-JJ HH:MM:SS attendue';
            }

            return $erreurs;
        }

        if ($operation !== 'statut' || !in_array($data['statut'] ?? null, ['payee', 'annulee'], true)) {
            $erreurs['statut'] = 'payee ou annulee attendu';
        }

        return $erreurs;
    }

    // Accepte une date ou un horodatage SQLite et retourne le format stocké en base.
    public static function normaliserDateCreation($date): ?string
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

    // Les clients proposés dans les filtres et le formulaire.
    public function clients()
    {
        return $this->pdo->query('SELECT id, nom FROM clients WHERE supprime_le IS NULL ORDER BY nom')->fetchAll();
    }

    // Les produits qu'on peut encore vendre (stock supérieur à 0).
    public function produitsDisponibles()
    {
        return $this->pdo->query(
            'SELECT id, nom, prix, stock FROM produits WHERE supprime_le IS NULL AND stock > 0 ORDER BY nom'
        )->fetchAll();
    }

    // Condition SQL qui limite les commandes à une personne (vide pour le gestionnaire, qui voit tout).
    private function seulementLesMiennes($utilisateurId)
    {
        if ($utilisateurId === null) {
            return '';
        }
        return ' AND commandes.utilisateur_id = ' . (int) $utilisateurId;
    }

    // Condition SQL d'une commande en retard (la même pour le compteur et pour la liste filtrée).
    // $alias : nom ou alias de la table commandes dans la requête.
    private function conditionRetard($alias)
    {
        return "$alias.statut = 'en_cours' AND date($alias.cree_le) <= date('now', '-" . (int) self::JOURS_RETARD . " days')";
    }

    // Nombre de commandes en retard, calculé par la base de données.
    public function nombreEnRetard($utilisateurId = null)
    {
        $sql = 'SELECT COUNT(*) FROM commandes WHERE ' . $this->conditionRetard('commandes') . $this->seulementLesMiennes($utilisateurId);
        return (int) $this->pdo->query($sql)->fetchColumn();
    }

    public function nombreEnCours($utilisateurId = null)
    {
        $sql = "SELECT COUNT(*) FROM commandes WHERE statut = 'en_cours'" . $this->seulementLesMiennes($utilisateurId);
        return (int) $this->pdo->query($sql)->fetchColumn();
    }

    // Commandes en cours reçues aujourd'hui (« à préparer aujourd'hui »).
    public function nombreEnCoursAujourdhui($utilisateurId = null)
    {
        $requete = $this->pdo->query(
            "SELECT COUNT(*) FROM commandes WHERE statut = 'en_cours' AND date(cree_le) = date('now')"
            . $this->seulementLesMiennes($utilisateurId)
        );
        return (int) $requete->fetchColumn();
    }

    // Chiffre d'affaires des commandes créées depuis la date donnée et actuellement payées.
    public function chiffreAffaires($dateDebut, $utilisateurId = null)
    {
        $sql = "SELECT COALESCE(SUM(l.quantite * l.prix_unitaire), 0)
                FROM commandes c
                JOIN lignes_commande l ON l.commande_id = c.id
                WHERE c.statut = 'payee' AND date(c.cree_le) >= :debut";
        if ($utilisateurId !== null) {
            $sql .= ' AND c.utilisateur_id = :utilisateur';
        }

        $requete = $this->pdo->prepare($sql);
        $parametres = ['debut' => $dateDebut];
        if ($utilisateurId !== null) {
            $parametres['utilisateur'] = (int) $utilisateurId;
        }
        $requete->execute($parametres);
        return (int) $requete->fetchColumn();
    }

    // Retourne une page de commandes : ['elements' => [...], 'total' => nombre].
    // $utilisateurId : si on le donne, on ne voit que les commandes de cette personne.
    public function page($page, $taillePage, $recherche, $statut, $clientId, $dateDebut, $utilisateurId = null, $enRetard = false)
    {
        $conditions = '1 = 1';
        $parametres = [];

        if ($recherche !== '') {
            $conditions .= ' AND (CAST(c.id AS TEXT) LIKE :recherche OR cl.nom LIKE :recherche)';
            $parametres['recherche'] = '%' . $recherche . '%';
        }
        if (in_array($statut, ['en_cours', 'payee', 'annulee'])) {
            $conditions .= ' AND c.statut = :statut';
            $parametres['statut'] = $statut;
        }
        if ($clientId > 0) {
            $conditions .= ' AND c.client_id = :client';
            $parametres['client'] = $clientId;
        }
        if ($dateDebut !== '') {
            $conditions .= ' AND date(c.cree_le) >= :debut';
            $parametres['debut'] = $dateDebut;
        }
        if ($enRetard) {
            $conditions .= ' AND ' . $this->conditionRetard('c');
        }
        if ($utilisateurId !== null) {
            $conditions .= ' AND c.utilisateur_id = :utilisateur';
            $parametres['utilisateur'] = $utilisateurId;
        }

        $requete = $this->pdo->prepare(
            'SELECT COUNT(*) FROM commandes c JOIN clients cl ON cl.id = c.client_id WHERE ' . $conditions
        );
        $requete->execute($parametres);
        $total = (int) $requete->fetchColumn();

        $sql = 'SELECT c.id, c.statut, c.cree_le, cl.nom AS client,
                       COUNT(l.id) AS lignes,
                       COALESCE(SUM(l.quantite * l.prix_unitaire), 0) AS total
                FROM commandes c
                JOIN clients cl ON cl.id = c.client_id
                LEFT JOIN lignes_commande l ON l.commande_id = c.id
                WHERE ' . $conditions . '
                GROUP BY c.id
                ORDER BY c.cree_le DESC, c.id DESC
                LIMIT ' . (int) $taillePage . ' OFFSET ' . (int) (($page - 1) * $taillePage);
        $requete = $this->pdo->prepare($sql);
        $requete->execute($parametres);

        return ['elements' => $requete->fetchAll(), 'total' => $total];
    }

    // Les dernières commandes (pour le tableau de bord).
    public function recentes($nombre, $utilisateurId = null)
    {
        $sql = 'SELECT c.id, c.statut, c.cree_le, cl.nom AS client,
                       COALESCE(SUM(l.quantite * l.prix_unitaire), 0) AS total
                FROM commandes c
                JOIN clients cl ON cl.id = c.client_id
                LEFT JOIN lignes_commande l ON l.commande_id = c.id
                WHERE 1 = 1' . str_replace('commandes.', 'c.', $this->seulementLesMiennes($utilisateurId)) . '
                GROUP BY c.id
                ORDER BY c.cree_le DESC, c.id DESC
                LIMIT ' . (int) $nombre;
        return $this->pdo->query($sql)->fetchAll();
    }

    // Nombre de commandes sur les X derniers jours, regroupé par semaine (pour le graphique).
    // Exemple : parJour(42) donne 6 barres S1 à S6. Retourne une liste de ['label' => ..., 'valeur' => ...].
    public function parJour($jours, $utilisateurId = null)
    {
        $debut = date('Y-m-d', strtotime('-' . ($jours - 1) . ' days'));

        $requete = $this->pdo->prepare(
            'SELECT date(cree_le) AS jour, COUNT(*) AS nombre FROM commandes
             WHERE date(cree_le) >= :debut' . str_replace('commandes.', '', $this->seulementLesMiennes($utilisateurId)) . '
             GROUP BY date(cree_le)'
        );
        $requete->execute(['debut' => $debut]);
        $nombreParJour = [];
        foreach ($requete->fetchAll() as $ligne) {
            $nombreParJour[$ligne['jour']] = (int) $ligne['nombre'];
        }

        // Une barre par groupe de 7 jours.
        $barres = [];
        for ($i = 0; $i < $jours; $i++) {
            $temps = strtotime($debut . ' +' . $i . ' days');
            $numero = intdiv($i, 7);
            if (!isset($barres[$numero])) {
                $barres[$numero] = ['label' => 'S' . ($numero + 1), 'valeur' => 0];
            }
            $barres[$numero]['valeur'] += $nombreParJour[date('Y-m-d', $temps)] ?? 0;
        }
        return array_values($barres);
    }

    // Ajoute une ligne à l'historique des statuts (ancien = null à la création).
    private function noterStatut($commandeId, $ancien, $nouveau, $utilisateurId, $date = null)
    {
        $this->pdo->prepare(
            'INSERT INTO historique_statuts_commande (commande_id, ancien_statut, nouveau_statut, utilisateur_id, cree_le)
             VALUES (:commande, :ancien, :nouveau, :utilisateur, :date)'
        )->execute([
            'commande' => $commandeId,
            'ancien' => $ancien,
            'nouveau' => $nouveau,
            'utilisateur' => $utilisateurId,
            'date' => $date ?? date('Y-m-d H:i:s'),
        ]);
    }

    // Historique d'une commande, du plus ancien au plus récent.
    public function historique($commandeId)
    {
        $requete = $this->pdo->prepare(
            'SELECT h.ancien_statut, h.nouveau_statut, h.cree_le, u.nom AS utilisateur
             FROM historique_statuts_commande h JOIN utilisateurs u ON u.id = h.utilisateur_id
             WHERE h.commande_id = :id ORDER BY h.cree_le, h.id'
        );
        $requete->execute(['id' => $commandeId]);
        return $requete->fetchAll();
    }

    // Retourne une commande avec ses lignes et son total (null si introuvable).
    public function trouver($id, $utilisateurId = null)
    {
        $sql = 'SELECT c.id, c.statut, c.cree_le, c.utilisateur_id, cl.id AS client_id, cl.nom AS client, u.nom AS utilisateur
                FROM commandes c
                JOIN clients cl ON cl.id = c.client_id
                JOIN utilisateurs u ON u.id = c.utilisateur_id
                WHERE c.id = :id';
        $parametres = ['id' => $id];
        if ($utilisateurId !== null) {
            $sql .= ' AND c.utilisateur_id = :utilisateur';
            $parametres['utilisateur'] = $utilisateurId;
        }

        $requete = $this->pdo->prepare($sql);
        $requete->execute($parametres);
        $commande = $requete->fetch();
        if (!$commande) {
            return null;
        }

        $requete = $this->pdo->prepare(
            'SELECT p.nom, l.quantite, l.prix_unitaire, (l.quantite * l.prix_unitaire) AS total
             FROM lignes_commande l
             JOIN produits p ON p.id = l.produit_id
             WHERE l.commande_id = :id
             ORDER BY p.nom'
        );
        $requete->execute(['id' => $id]);
        $commande['lignes'] = $requete->fetchAll();
        $commande['total'] = array_sum(array_column($commande['lignes'], 'total'));
        $commande['historique'] = $this->historique($id);

        return $commande;
    }

    // Liste les commandes et leurs lignes pour l'API, dans une seule requête jointe.
    public function listerPourApi(?string $statut = null, ?int $limite = null, int $decalage = 0): array
    {
        return $this->lister($statut, $limite, $decalage);
    }

    // Liste les commandes avec des filtres et une pagination facultatifs (API v2).
    public function lister(?string $statut = null, ?int $limite = null, int $decalage = 0): array
    {
        return $this->chargerPourApi(null, $statut, $limite, $decalage);
    }

    // Compte les commandes, éventuellement limitées à un statut.
    public function compterPourApi(?string $statut = null): int
    {
        return $this->compter($statut);
    }

    public function compter(?string $statut = null): int
    {
        $sql = 'SELECT COUNT(*) FROM commandes';
        $parametres = [];
        if ($statut !== null) {
            $sql .= ' WHERE statut = :statut';
            $parametres['statut'] = $statut;
        }

        $requete = $this->pdo->prepare($sql);
        $requete->execute($parametres);
        return (int) $requete->fetchColumn();
    }

    // Retourne une commande avec ses lignes pour l'API, ou null si elle n'existe pas.
    public function trouverPourApi($id)
    {
        $commandes = $this->chargerPourApi((int) $id);
        return $commandes[0] ?? null;
    }

    private function chargerPourApi($id = null, ?string $statut = null, ?int $limite = null, int $decalage = 0)
    {
        $conditions = [];
        $parametres = [];
        if ($id !== null) {
            $conditions[] = 'c_page.id = :id';
            $parametres['id'] = $id;
        }
        if ($statut !== null) {
            $conditions[] = 'c_page.statut = :statut';
            $parametres['statut'] = $statut;
        }

        $selectionCommandes = 'SELECT c_page.id FROM commandes c_page';
        if ($conditions !== []) {
            $selectionCommandes .= ' WHERE ' . implode(' AND ', $conditions);
        }
        $selectionCommandes .= ' ORDER BY c_page.cree_le DESC, c_page.id DESC';
        if ($limite !== null) {
            $selectionCommandes .= ' LIMIT :limite OFFSET :decalage';
        }

        $sql = 'SELECT c.id, c.statut, c.cree_le, c.utilisateur_id,
                       cl.id AS client_id, cl.nom AS client,
                       u.nom AS utilisateur,
                       l.produit_id, p.nom AS produit, l.quantite, l.prix_unitaire
                FROM commandes c
                JOIN clients cl ON cl.id = c.client_id
                JOIN utilisateurs u ON u.id = c.utilisateur_id
                LEFT JOIN lignes_commande l ON l.commande_id = c.id
                LEFT JOIN produits p ON p.id = l.produit_id
                WHERE c.id IN (' . $selectionCommandes . ')
                ORDER BY c.cree_le DESC, c.id DESC, p.nom';

        $requete = $this->pdo->prepare($sql);
        foreach ($parametres as $nom => $valeur) {
            $requete->bindValue(':' . $nom, $valeur, is_int($valeur) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        if ($limite !== null) {
            $requete->bindValue(':limite', max(1, $limite), PDO::PARAM_INT);
            $requete->bindValue(':decalage', max(0, $decalage), PDO::PARAM_INT);
        }
        $requete->execute();

        $commandes = [];
        foreach ($requete->fetchAll() as $ligne) {
            $commandeId = (int) $ligne['id'];
            if (!isset($commandes[$commandeId])) {
                $commandes[$commandeId] = [
                    'id' => $commandeId,
                    'statut' => $ligne['statut'],
                    'cree_le' => $ligne['cree_le'],
                    'utilisateur_id' => (int) $ligne['utilisateur_id'],
                    'client_id' => (int) $ligne['client_id'],
                    'client' => $ligne['client'],
                    'utilisateur' => $ligne['utilisateur'],
                    'lignes' => [],
                    'total' => 0,
                ];
            }

            if ($ligne['produit_id'] !== null) {
                $quantite = (int) $ligne['quantite'];
                $prixUnitaire = (int) $ligne['prix_unitaire'];
                $totalLigne = $quantite * $prixUnitaire;
                $commandes[$commandeId]['lignes'][] = [
                    'produit_id' => (int) $ligne['produit_id'],
                    'nom' => $ligne['produit'],
                    'quantite' => $quantite,
                    'prix_unitaire' => $prixUnitaire,
                    'total' => $totalLigne,
                ];
                $commandes[$commandeId]['total'] += $totalLigne;
            }
        }

        return array_values($commandes);
    }

    // Enregistre une commande et retire les quantités du stock.
    // $lignes : liste de ['produit_id' => ..., 'quantite' => ...].
    // Lance une Exception (avec un message lisible) si quelque chose ne va pas.
    public function creer($clientId, $utilisateurId, $lignes, $creeLe = null)
    {
        if ($lignes === []) {
            throw new Exception('Ajoute au moins un article à la commande.');
        }
        if ($creeLe === null) {
            $creeLe = date('Y-m-d H:i:s');
        }

        // La transaction annule tout si une des étapes échoue.
        $this->pdo->beginTransaction();

        try {
            $requete = $this->pdo->prepare('SELECT COUNT(*) FROM clients WHERE id = :id AND supprime_le IS NULL');
            $requete->execute(['id' => $clientId]);
            if ($requete->fetchColumn() == 0) {
                throw new Exception('Choisis un client valide.');
            }

            $requete = $this->pdo->prepare(
                "INSERT INTO commandes (client_id, utilisateur_id, statut, cree_le)
                 VALUES (:client, :utilisateur, 'en_cours', :cree_le)"
            );
            $requete->execute([
                'client' => $clientId,
                'utilisateur' => $utilisateurId,
                'cree_le' => $creeLe,
            ]);
            $commandeId = (int) $this->pdo->lastInsertId();
            $this->noterStatut($commandeId, null, 'en_cours', $utilisateurId, $creeLe);

            foreach ($lignes as $ligne) {
                $requete = $this->pdo->prepare('SELECT nom, prix, stock FROM produits WHERE id = :id AND supprime_le IS NULL');
                $requete->execute(['id' => $ligne['produit_id']]);
                $produit = $requete->fetch();

                if (!$produit) {
                    throw new Exception('Un produit choisi n’est plus disponible.');
                }
                if ($ligne['quantite'] > $produit['stock']) {
                    throw new Exception('Le stock est insuffisant pour « ' . $produit['nom'] . ' ».');
                }

                $requete = $this->pdo->prepare('UPDATE produits SET stock = stock - :quantite WHERE id = :id');
                $requete->execute(['quantite' => $ligne['quantite'], 'id' => $ligne['produit_id']]);

                // On copie le prix du moment dans la ligne : il ne changera plus.
                $requete = $this->pdo->prepare(
                    'INSERT INTO lignes_commande (commande_id, produit_id, quantite, prix_unitaire)
                     VALUES (:commande, :produit, :quantite, :prix)'
                );
                $requete->execute([
                    'commande' => $commandeId,
                    'produit' => $ligne['produit_id'],
                    'quantite' => $ligne['quantite'],
                    'prix' => $produit['prix'],
                ]);
            }

            $this->pdo->commit();
            return $commandeId;
        } catch (Exception $erreur) {
            $this->pdo->rollBack();
            throw $erreur;
        }
    }

    // Marque une commande "en cours" comme payée ou annulée.
    // Une commande annulée remet ses articles en stock.
    // La transition est contrôlée ici, puis le changement et la ligne d'historique sont écrits ensemble.
    public function changerStatut($id, $nouveauStatut, $utilisateurId)
    {
        if (!in_array($nouveauStatut, ['payee', 'annulee'])) {
            return false;
        }

        $this->pdo->beginTransaction();

        try {
            // Premier ordre de la transaction : il prend le verrou d'écriture.
            // Il ne change que les commandes encore "en_cours" : une seule
            // requête peut donc gagner, les autres voient 0 ligne modifiée.
            $requete = $this->pdo->prepare("UPDATE commandes SET statut = :statut WHERE id = :id AND statut = 'en_cours'");
            $requete->execute(['statut' => $nouveauStatut, 'id' => $id]);
            if ($requete->rowCount() !== 1) {
                $this->pdo->rollBack();
                return false;
            }
            // Le statut de départ est forcément "en_cours" (condition du UPDATE ci-dessus).
            $this->noterStatut($id, 'en_cours', $nouveauStatut, $utilisateurId);

            if ($nouveauStatut === 'annulee') {
                $requete = $this->pdo->prepare('SELECT produit_id, quantite FROM lignes_commande WHERE commande_id = :id');
                $requete->execute(['id' => $id]);
                foreach ($requete->fetchAll() as $ligne) {
                    $remise = $this->pdo->prepare('UPDATE produits SET stock = stock + :quantite WHERE id = :produit');
                    $remise->execute(['quantite' => $ligne['quantite'], 'produit' => $ligne['produit_id']]);
                }
            }

            $this->pdo->commit();
            return true;
        } catch (Exception $erreur) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $erreur;
        }
    }
}
