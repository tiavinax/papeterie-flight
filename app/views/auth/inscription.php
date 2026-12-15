<?php require __DIR__ . '/../partials/entete_simple.php'; ?>
<?php  
$codeEntrepriseConfigure = "PT2026!";
?>

<div class="logo logo-grand"><span class="logo-icone"></span>Papeterie</div>

<section class="carte carte-etroite">
    <h1>Créer un compte</h1>
    <p class="discret">L’inscription est réservée aux membres de l’entreprise.</p>

    <?php if ($erreur): ?>
        <p class="alerte alerte-erreur" role="alert" tabindex="-1" data-focus-erreur>✕ <?= e($erreur) ?></p>
    <?php endif; ?>

    <?php if (!$codeEntrepriseConfigure): ?>
        <p class="alerte alerte-erreur" role="alert">L’inscription est indisponible : le code de l’entreprise n’est pas configuré par le responsable.</p>
    <?php elseif (!$codeEntrepriseValide): ?>
        <form method="post" action="/inscription/code">
            <input type="hidden" name="_csrf" value="<?= e(jeton_csrf()) ?>">
            <div class="champ">
                <label for="code_entreprise">Code de l’entreprise</label>
                <input type="password" id="code_entreprise" name="code_entreprise" autocomplete="on" value="<?= e($codeEntrepriseConfigure) ?>"  required autofocus>
            </div>
            <button type="submit" class="bouton bouton-large">Continuer</button>
        </form>
    <?php else: ?>
        <form method="post" action="/inscription">
            <input type="hidden" name="_csrf" value="<?= e(jeton_csrf()) ?>">

        <div class="champ">
            <label for="nom">Nom complet</label>
            <input type="text" id="nom" name="nom" value="<?= e($nom) ?>" maxlength="200" autocomplete="name" placeholder="Prénom et nom" required autofocus>
        </div>
        <div class="champ">
            <label for="email">Adresse e-mail</label>
            <input type="email" id="email" name="email" value="<?= e($email) ?>" placeholder="nom@exemple.mg" autocomplete="email" required>
        </div>
        <?php
        $id = 'mot_de_passe';
        $nom = 'mot_de_passe';
        $libelle = 'Mot de passe';
        $autocomplete = 'new-password';
        $aide = 'Au moins 8 caractères, avec une lettre et un chiffre. Utilisez l’œil pour vérifier ce que vous tapez.';
        $minimum = 8;
        require __DIR__ . '/../partials/champ_mot_de_passe.php';
        ?>

            <button type="submit" class="bouton bouton-large" data-attente="Création du compte…">Créer mon compte</button>
        </form>
    <?php endif; ?>

    <p class="pied-carte">Déjà inscrit ? <a href="/connexion"><strong>Se connecter</strong></a></p>
</section>

<?php require __DIR__ . '/../partials/pied_simple.php'; ?>
