<?php
// Inscription, connexion et déconnexion.

class AuthController
{
    private $utilisateurs;

    public function __construct($utilisateurs)
    {
        $this->utilisateurs = $utilisateurs;
    }

    public function connexion()
    {
        Flight::render('auth/connexion.php', [
            'titre' => 'Connexion',
            'erreur' => null,
            'email' => '',
            'succes' => lire_message('flash_auth'),
        ]);
    }

    public function traiterConnexion()
    {
        exiger_csrf();

        $email = trim($_POST['email'] ?? '');
        $motDePasse = $_POST['mot_de_passe'] ?? '';

        // Limite les essais : 5 erreurs maximum pendant 15 minutes.
        if (time() - ($_SESSION['auth_debut'] ?? 0) > 900) {
            $_SESSION['auth_debut'] = time();
            $_SESSION['auth_echecs'] = 0;
        }
        if ($_SESSION['auth_echecs'] >= 5) {
            $this->afficherErreur($email, 'Trop de tentatives. Attends 15 minutes avant de réessayer.');
            return;
        }

        $utilisateur = $this->utilisateurs->parEmail($email);

        // Même message pour un e-mail inconnu et un mauvais mot de passe :
        // on ne dit pas à un inconnu quels e-mails existent.
        if (!$utilisateur || !password_verify($motDePasse, $utilisateur['mot_de_passe_hash'])) {
            $_SESSION['auth_echecs']++;
            $this->afficherErreur($email, 'Adresse e-mail ou mot de passe incorrect.');
            return;
        }

        $this->connecter($utilisateur);
        Flight::redirect($this->destinationApresConnexion());
    }

    // Ouvre la session de la personne (utilisé par la connexion et l'inscription).
    private function connecter($utilisateur)
    {
        // Nouvel identifiant de session après la connexion (évite le vol de session).
        session_regenerate_id(true);
        unset($_SESSION['auth_echecs'], $_SESSION['auth_debut']);
        unset($utilisateur['mot_de_passe_hash']);
        $_SESSION['utilisateur'] = $utilisateur;
    }

    // Les routes protégées enregistrent uniquement un chemin local de retour.
    private function destinationApresConnexion()
    {
        $destination = $_SESSION['retour_apres_connexion'] ?? '/tableau-de-bord';
        unset($_SESSION['retour_apres_connexion']);
        if (!is_string($destination) || !isset($destination[0]) || $destination[0] !== '/' || substr($destination, 0, 2) === '//'
            || strpos($destination, '\\') !== false || strpos($destination, "\r") !== false || strpos($destination, "\n") !== false) {
            return '/tableau-de-bord';
        }
        return $destination;
    }

    private function afficherErreur($email, $erreur)
    {
        Flight::render('auth/connexion.php', [
            'titre' => 'Connexion',
            'erreur' => $erreur,
            'email' => $email,
            'succes' => null,
        ]);
    }

    public function inscription()
    {
        $this->afficherInscription();
    }

    private function afficherInscription($erreur = null, $nom = '', $email = '')
    {
        Flight::render('auth/inscription.php', [
            'titre' => 'Créer un compte',
            'erreur' => $erreur,
            'nom' => $nom,
            'email' => $email,
            'codeEntrepriseConfigure' => (getenv('PAPETERIE_CODE_ENTREPRISE') !== false && getenv('PAPETERIE_CODE_ENTREPRISE') !== ''),
            'codeEntrepriseValide' => !empty($_SESSION['inscription_autorisee']),
        ]);
    }

    public function verifierCodeEntreprise()
    {
        exiger_csrf();

        $codeAttendu = getenv('PAPETERIE_CODE_ENTREPRISE');
        $codeRecu = trim($_POST['code_entreprise'] ?? '');

        if ($codeAttendu === false || $codeAttendu === '') {
            $this->afficherInscription('L’inscription est momentanément indisponible. Le code de l’entreprise n’est pas configuré.');
            return;
        }

        if ($codeRecu === '' || !hash_equals($codeAttendu, $codeRecu)) {
            $this->afficherInscription('Code de l’entreprise incorrect. Demandez le code à votre responsable.');
            return;
        }

        session_regenerate_id(true);
        $_SESSION['inscription_autorisee'] = true;
        Flight::redirect('/inscription');
    }

    public function traiterInscription()
    {
        exiger_csrf();

        if (empty($_SESSION['inscription_autorisee'])) {
            $this->afficherInscription('Saisissez d’abord le code de l’entreprise.');
            return;
        }

        $nom = trim($_POST['nom'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $motDePasse = $_POST['mot_de_passe'] ?? '';
        $erreur = null;

        if ($nom === '' || strlen($nom) > 200) {
            $erreur = 'Le nom est obligatoire (200 caractères maximum).';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $erreur = 'Saisis une adresse e-mail valide.';
        } elseif (!mot_de_passe_valide($motDePasse)) {
            $erreur = 'Le mot de passe doit avoir au moins 8 caractères, avec une lettre et un chiffre.';
        } elseif (!$this->utilisateurs->creer($nom, $email, $motDePasse)) {
            $erreur = 'Cette adresse e-mail est déjà utilisée.';
        }

        if ($erreur !== null) {
            $this->afficherInscription($erreur, $nom, $email);
            return;
        }

        // Le compte est créé : on connecte directement la personne, sans repasser par la connexion.
        $this->connecter($this->utilisateurs->parEmail($email));
        unset($_SESSION['inscription_autorisee']);
        $_SESSION['flash'] = 'Compte créé. Bienvenue dans la papeterie !';
        Flight::redirect($this->destinationApresConnexion());
    }

    public function deconnexion()
    {
        exiger_csrf();
        $_SESSION = [];
        session_regenerate_id(true);
        Flight::redirect('/');
    }

    public function motDePasseOublie()
    {
        Flight::render('auth/mot-de-passe-oublie.php', [
            'titre' => 'Mot de passe oublié',
            'erreur' => null,
            'email' => '',
            'demandeEnvoyee' => false,
            'jetonDemo' => null,
        ]);
    }

    public function demanderReinitialisation()
    {
        exiger_csrf();
        $email = trim($_POST['email'] ?? '');
        $jeton = null;
        $emailValide = filter_var($email, FILTER_VALIDATE_EMAIL) !== false;

        if ($emailValide) {
            $jeton = $this->utilisateurs->creerJetonReinitialisation($email);
        }

        // Le code n'est montré que pour le transport simulé local, jamais dans un envoi réel.
        $modeSimule = getenv('PAPETERIE_RESET_MODE') === 'simule';
        Flight::render('auth/mot-de-passe-oublie.php', [
            'titre' => 'Mot de passe oublié',
            'erreur' => !$emailValide
                ? 'Saisis une adresse e-mail valide.' : null,
            'email' => $email,
            'demandeEnvoyee' => $emailValide,
            'jetonDemo' => ($modeSimule && $jeton !== null) ? $jeton : null,
        ]);
    }

    public function resetMdp()
    {
        Flight::render('auth/reset-mdp.php', [
            'titre' => 'Réinitialiser le mot de passe',
            'jeton' => trim($_GET['jeton'] ?? ''),
            'erreur' => null,
            'succes' => null,
        ]);
    }

    public function traiterReinitialisation()
    {
        exiger_csrf();
        $jeton = trim($_POST['jeton'] ?? '');
        $motDePasse = $_POST['nouveau_mot_de_passe'] ?? '';

        if (!mot_de_passe_valide($motDePasse)) {
            Flight::render('auth/reset-mdp.php', [
                'titre' => 'Réinitialiser le mot de passe',
                'jeton' => $jeton,
                'erreur' => 'Le mot de passe doit contenir au moins 8 caractères, avec une lettre et un chiffre.',
                'succes' => null,
            ]);
            return;
        }

        $resultat = $this->utilisateurs->reinitialiserMotDePasse($jeton, $motDePasse);
        if ($resultat !== 'valide') {
            Flight::render('auth/reset-mdp.php', [
                'titre' => 'Réinitialiser le mot de passe',
                'jeton' => $jeton,
                'erreur' => 'Ce code est invalide, expiré ou déjà utilisé. Demande un nouveau code.',
                'succes' => null,
            ]);
            return;
        }

        Flight::render('auth/reset-mdp.php', [
            'titre' => 'Mot de passe modifié',
            'jeton' => '',
            'erreur' => null,
            'succes' => 'Ton mot de passe a été modifié. Tu peux maintenant te connecter.',
        ]);
    }
}
