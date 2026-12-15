<?php
// Commandes : liste, détail, saisie, paiement et annulation.

class CommandeController
{
    const PAR_PAGE = 6;

    private $commandes;

    public function __construct($commandes)
    {
        $this->commandes = $commandes;
    }

    // Un utilisateur simple ne voit que ses commandes. Le gestionnaire voit tout (null).
    private function filtreUtilisateur()
    {
        if (role_connecte() === 'utilisateur') {
            return (int) $_SESSION['utilisateur']['id'];
        }
        return null;
    }

    public function index()
    {
        $recherche = trim($_GET['q'] ?? '');
        $statut = $_GET['statut'] ?? '';
        $clientId = (int) ($_GET['client'] ?? 0);
        $periode = (int) ($_GET['periode'] ?? 0);
        if (!in_array($periode, [7, 30, 90])) {
            $periode = 0;
        }
        $dateDebut = $periode > 0 ? date('Y-m-d', strtotime('-' . $periode . ' days')) : '';
        $enRetard = ($_GET['retard'] ?? '') === '1';
        $utilisateurId = $this->filtreUtilisateur();

        $resultat = $this->commandes->page(1, self::PAR_PAGE, $recherche, $statut, $clientId, $dateDebut, $utilisateurId, $enRetard);
        $pages = nombre_de_pages($resultat['total'], self::PAR_PAGE);
        $page = page_demandee($pages);
        if ($page > 1) {
            $resultat = $this->commandes->page($page, self::PAR_PAGE, $recherche, $statut, $clientId, $dateDebut, $utilisateurId, $enRetard);
        }

        Flight::render('commandes/index.php', [
            'titre' => 'Commandes',
            'commandes' => $resultat['elements'],
            'total' => $resultat['total'],
            'page' => $page,
            'pages' => $pages,
            'parPage' => self::PAR_PAGE,
            'q' => $recherche,
            'statut' => $statut,
            'client' => $clientId,
            'periode' => $periode,
            'enRetard' => $enRetard,
            'clients' => $this->commandes->clients(),
            'enCours' => $this->commandes->nombreEnCours(),
            'message' => lire_message(),
        ]);
    }

    public function create()
    {
        // Venant d'une fiche produit (?produit=12) : ce produit est choisi sur la première ligne.
        $ancien = [];
        $produitId = (int) ($_GET['produit'] ?? 0);
        if ($produitId > 0) {
            $ancien = ['produit_id' => [$produitId], 'quantite' => [1]];
        }
        $this->afficherFormulaire(null, $ancien);
    }

    public function store()
    {
        exiger_csrf();
        $jetonEnvoye = $_POST['_jeton_unique'] ?? null;
        if (!exiger_premier_envoi('creation_commande')) {
            return;
        }

        $produits = $_POST['produit_id'] ?? null;
        $quantites = $_POST['quantite'] ?? null;
        $lignesRecues = null;
        if (is_array($produits) && is_array($quantites)) {
            $lignesRecues = [];
            $indices = array_unique(array_merge(array_keys($produits), array_keys($quantites)));
            foreach ($indices as $i) {
                $produitId = $produits[$i] ?? '';
                $quantite = $quantites[$i] ?? '';
                if (($produitId === '' || $produitId === null) && ($quantite === '' || $quantite === null)) {
                    continue;
                }
                $lignesRecues[] = ['produit_id' => $produitId, 'quantite' => $quantite];
            }
        }

        $donnees = [
            'client_id' => $_POST['client_id'] ?? null,
            'lignes' => $lignesRecues,
            'statut' => 'en_cours',
            'cree_le' => date('Y-m-d H:i:s'),
        ];
        $erreurs = Commande::valider($donnees, 'creation');
        if ($erreurs !== []) {
            $champ = array_key_first($erreurs);
            $this->afficherFormulaire($champ . ' : ' . $erreurs[$champ], $_POST);
            return;
        }

        $clientId = (int) $donnees['client_id'];

        // On regroupe les lignes : si un produit est choisi deux fois, les quantités s'additionnent.
        $lignes = [];
        foreach ($lignesRecues as $ligne) {
            $produitId = (int) $ligne['produit_id'];
            $quantite = (int) $ligne['quantite'];
            $lignes[$produitId] = ($lignes[$produitId] ?? 0) + $quantite;
        }

        $liste = [];
        foreach ($lignes as $produitId => $quantite) {
            $liste[] = ['produit_id' => $produitId, 'quantite' => $quantite];
        }

        try {
            $id = $this->commandes->creer(
                $clientId,
                $_SESSION['utilisateur']['id'],
                $liste,
                $donnees['cree_le']
            );
        } catch (Exception $erreur) {
            $this->afficherFormulaire($erreur->getMessage(), $_POST);
            return;
        }

        memoriser_resultat_jeton('creation_commande', $jetonEnvoye, '/commandes/' . $id);
        $_SESSION['flash'] = 'Commande enregistrée et stock mis à jour.';
        Flight::redirect('/commandes/' . $id);
    }

    public function show($id)
    {
        $commande = $this->commandes->trouver($id, $this->filtreUtilisateur());
        if (!$commande) {
            repondre_404('Cette commande est introuvable.');
            return;
        }

        Flight::render('commandes/show.php', [
            'titre' => reference_commande($id),
            'commande' => $commande,
            'message' => lire_message(),
        ]);
    }

    public function updateStatus($id)
    {
        exiger_csrf();
        $statut = $_POST['statut'] ?? '';

        $commande = $this->commandes->trouver($id);
        if (!$commande) {
            repondre_404('Cette commande est introuvable.');
            return;
        }
        $erreurs = Commande::valider(['statut' => $statut], 'statut');
        if ($erreurs !== []) {
            $champ = array_key_first($erreurs);
            Flight::halt(400, $champ . ' : ' . $erreurs[$champ]);
        }
        // Transition contrôlée côté serveur : le formulaire HTML ne fait pas foi.
        if (!Commande::transitionPossible($commande['statut'], $statut)) {
            Flight::halt(409, 'Ce changement de statut n’est pas autorisé (« ' . libelle_statut($commande['statut']) . ' » vers « ' . e($statut) . ' »).');
        }
        if (!Commande::transitionAutorisee($commande['statut'], $statut, role_connecte())) {
            Flight::halt(403, 'Ton rôle ne permet pas ce changement de statut.');
        }
        if (!$this->commandes->changerStatut($id, $statut, $_SESSION['utilisateur']['id'])) {
            Flight::halt(409, 'Cette commande est introuvable ou son statut a déjà changé.');
        }
        $this->notifierAuteur($commande, $statut);
        journaliser('statut_commande_modifie', libelle_statut($commande['statut']) . ' → ' . libelle_statut($statut), 'commande', $id);

        $_SESSION['flash'] = ($statut === 'annulee')
            ? 'Commande annulée : les articles sont remis en stock.'
            : 'Commande marquée comme payée.';
        Flight::redirect('/commandes/' . $id);
    }

    // Notification (simulée, voir app/mail.php) : si la personne qui a saisi la commande a activé les
    // notifications dans ses préférences, qu'elle n'est pas celle qui change le statut et que son
    // adresse est vérifiée, elle reçoit un e-mail dans SA langue.
    private function notifierAuteur($commande, $nouveauStatut)
    {
        $auteurId = (int) $commande['utilisateur_id'];
        if ($auteurId === (int) $_SESSION['utilisateur']['id']) {
            return;
        }
        $pdo = Flight::get('pdo');
        $modeleUtilisateur = new Utilisateur($pdo);
        $auteur = $modeleUtilisateur->parId($auteurId);
        if (!$auteur || empty($auteur['email_verifie_le'])) {
            return;
        }
        $preferences = $modeleUtilisateur->preferences($auteurId);
        if (!$preferences['notifications']) {
            return;
        }

        $langue = $preferences['langue'];
        $valeurs = [
            'nom' => $auteur['nom'],
            'ref' => reference_commande($commande['id']),
            'ancien' => libelle_statut($commande['statut'], $langue),
            'nouveau' => libelle_statut($nouveauStatut, $langue),
            'statut' => libelle_statut($nouveauStatut, $langue),
        ];
        envoyer_email($auteur['email'], t('notif.sujet', $valeurs, $langue), t('notif.corps', $valeurs, $langue));
    }

    private function afficherFormulaire($erreur, $ancien)
    {
        Flight::render('commandes/form.php', [
            'titre' => 'Nouvelle commande',
            'clients' => $this->commandes->clients(),
            'produits' => $this->commandes->produitsDisponibles(),
            'erreur' => $erreur,
            'ancien' => $ancien,
            'jetonUnique' => nouveau_jeton_unique('creation_commande'),
        ]);
    }
}
