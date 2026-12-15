<?php
// Accès à la table "utilisateurs".

class Utilisateur
{
    private $pdo;

    public function __construct($pdo)
    {
        $this->pdo = $pdo;
    }

    // Cherche un utilisateur avec son e-mail (null s'il n'existe pas).
    public function parEmail($email)
    {
        $requete = $this->pdo->prepare('SELECT * FROM utilisateurs WHERE email = :email');
        $requete->execute(['email' => strtolower(trim($email))]);
        return $requete->fetch() ?: null;
    }

    // Crée un compte. Le rôle est toujours "utilisateur".
    // Retourne false si l'e-mail existe déjà.
    public function creer($nom, $email, $motDePasse)
    {
        if ($this->parEmail($email) !== null) {
            return false;
        }

        $requete = $this->pdo->prepare(
            "INSERT INTO utilisateurs (nom, email, mot_de_passe_hash, role)
             VALUES (:nom, :email, :hash, 'utilisateur')"
        );
        return $requete->execute([
            'nom' => trim($nom),
            'email' => strtolower(trim($email)),
            'hash' => password_hash($motDePasse, PASSWORD_DEFAULT),
        ]);
    }

    public function comptes()
    {
        return $this->pdo->query('SELECT id, nom, email, role, cree_le FROM utilisateurs ORDER BY nom')->fetchAll();
    }

    // Change le rôle d'un compte. Il faut toujours garder un administrateur.
    public function changerRole($id, $role)
    {
        if (!in_array($role, ['utilisateur', 'gestionnaire', 'administrateur'])) {
            return false;
        }

        $requete = $this->pdo->prepare('SELECT role FROM utilisateurs WHERE id = :id');
        $requete->execute(['id' => $id]);
        $ancienRole = $requete->fetchColumn();
        if ($ancienRole === false) {
            return false;
        }

        if ($ancienRole === 'administrateur' && $role !== 'administrateur') {
            $admins = $this->pdo->query("SELECT COUNT(*) FROM utilisateurs WHERE role = 'administrateur'")->fetchColumn();
            if ($admins <= 1) {
                return false;
            }
        }

        $requete = $this->pdo->prepare('UPDATE utilisateurs SET role = :role WHERE id = :id');
        $requete->execute(['role' => $role, 'id' => $id]);
        return true;
    }

    // Change le nom et l'e-mail. Retourne un message d'erreur, ou null si tout va bien.
    public function changerInfos($id, $nom, $email)
    {
        $existant = $this->parEmail($email);
        if ($existant !== null && $existant['id'] != $id) {
            return 'Cette adresse e-mail est déjà utilisée.';
        }

        $requete = $this->pdo->prepare('UPDATE utilisateurs SET nom = :nom, email = :email WHERE id = :id');
        $requete->execute(['nom' => trim($nom), 'email' => strtolower(trim($email)), 'id' => $id]);
        return null;
    }

    // Change le mot de passe après avoir vérifié l'ancien.
    // Retourne un message d'erreur, ou null si tout va bien.
    public function changerMotDePasse($id, $ancien, $nouveau)
    {
        $requete = $this->pdo->prepare('SELECT mot_de_passe_hash FROM utilisateurs WHERE id = :id');
        $requete->execute(['id' => $id]);
        $hash = $requete->fetchColumn();

        if (!$hash || !password_verify($ancien, $hash)) {
            return 'Le mot de passe actuel est incorrect.';
        }
        if (!mot_de_passe_valide($nouveau)) {
            return 'Le nouveau mot de passe doit avoir au moins 8 caractères, avec une lettre et un chiffre.';
        }

        $requete = $this->pdo->prepare('UPDATE utilisateurs SET mot_de_passe_hash = :hash WHERE id = :id');
        $requete->execute(['hash' => password_hash($nouveau, PASSWORD_DEFAULT), 'id' => $id]);
        return null;
    }

    // Crée un jeton aléatoire. Seul son hachage est conservé en base.
    // Retourne le jeton brut une seule fois, ou null si adresse inconnue / limite atteinte.
    public function creerJetonReinitialisation($email)
    {
        $email = strtolower(trim($email));
        $emailHash = hash('sha256', $email);
        $utilisateur = $this->parEmail($email);

        // Garder une trace de toutes les demandes évite de révéler si l'adresse existe.
        $this->pdo->prepare(
            "DELETE FROM demandes_reinitialisation WHERE demandee_le < datetime('now', '-1 day')"
        )->execute();
        $requete = $this->pdo->prepare(
            'INSERT INTO demandes_reinitialisation (email_hash) VALUES (:email_hash)'
        );
        $requete->execute(['email_hash' => $emailHash]);

        $requete = $this->pdo->prepare(
            "SELECT COUNT(*) FROM demandes_reinitialisation
             WHERE email_hash = :email_hash AND demandee_le >= datetime('now', '-1 hour')"
        );
        $requete->execute(['email_hash' => $emailHash]);
        if ((int) $requete->fetchColumn() > 3 || !$utilisateur) {
            return null;
        }

        $this->pdo->prepare(
            "UPDATE jetons_reinitialisation SET utilise_le = CURRENT_TIMESTAMP
             WHERE utilisateur_id = :id AND utilise_le IS NULL"
        )->execute(['id' => $utilisateur['id']]);

        $jeton = bin2hex(random_bytes(32));
        $requete = $this->pdo->prepare(
            "INSERT INTO jetons_reinitialisation (utilisateur_id, jeton_hash, expire_le)
             VALUES (:utilisateur_id, :jeton_hash, datetime('now', '+30 minutes'))"
        );
        $requete->execute([
            'utilisateur_id' => $utilisateur['id'],
            'jeton_hash' => hash('sha256', $jeton),
        ]);

        return $jeton;
    }

    // Change le mot de passe et consomme le jeton dans la même transaction.
    // Renvoie valide, invalide, expire ou utilise.
    public function reinitialiserMotDePasse($jeton, $nouveauMotDePasse)
    {
        $jetonHash = hash('sha256', (string) $jeton);
        $requete = $this->pdo->prepare(
            'SELECT id, utilisateur_id, expire_le, utilise_le
             FROM jetons_reinitialisation WHERE jeton_hash = :jeton_hash'
        );
        $requete->execute(['jeton_hash' => $jetonHash]);
        $enregistrement = $requete->fetch();

        if (!$enregistrement) {
            return 'invalide';
        }
        if ($enregistrement['utilise_le'] !== null) {
            return 'utilise';
        }
        if (strtotime($enregistrement['expire_le']) <= time()) {
            return 'expire';
        }
        if (!mot_de_passe_valide($nouveauMotDePasse)) {
            return 'mot_de_passe_invalide';
        }

        $this->pdo->beginTransaction();
        try {
            $requete = $this->pdo->prepare(
                "UPDATE jetons_reinitialisation SET utilise_le = CURRENT_TIMESTAMP
                 WHERE id = :id AND utilise_le IS NULL AND expire_le > CURRENT_TIMESTAMP"
            );
            $requete->execute(['id' => $enregistrement['id']]);
            if ($requete->rowCount() !== 1) {
                $this->pdo->rollBack();
                return 'utilise';
            }

            $requete = $this->pdo->prepare(
                'UPDATE utilisateurs SET mot_de_passe_hash = :hash WHERE id = :id'
            );
            $requete->execute([
                'hash' => password_hash($nouveauMotDePasse, PASSWORD_DEFAULT),
                'id' => $enregistrement['utilisateur_id'],
            ]);
            if ($requete->rowCount() !== 1) {
                throw new RuntimeException('Le compte associé au jeton est introuvable.');
            }

            $this->pdo->commit();
            return 'valide';
        } catch (Throwable $erreur) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $erreur;
        }
    }
}
