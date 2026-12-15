<?php require __DIR__ . '/../partials/entete_simple.php'; ?>
<div class="logo logo-grand"><span class="logo-icone"></span>Papeterie</div>
<p class="discret">Choisissez un nouveau mot de passe pour votre compte.</p>

<?php
$jeton = $jeton ?? ($_GET['jeton'] ?? '');
$erreur = $erreur ?? null;
$succes = $succes ?? null;
?>

<section class="carte carte-etroite">
    <h1><?= e($titre) ?></h1>

    <?php if ($succes): ?>
        <p class="alerte alerte-succes" role="status">✓ <?= e($succes) ?></p>
        <p class="pied-carte"><a class="bouton bouton-large" href="/connexion">Retour à la connexion</a></p>
    <?php else: ?>
        <?php if ($erreur): ?>
            <p class="alerte alerte-erreur" role="alert" tabindex="-1" data-focus-erreur>✕ <?= e($erreur) ?></p>
        <?php endif; ?>

        <p class="aide espace-haut">Le mot de passe doit contenir au moins 8 caractères, avec une lettre et un chiffre.</p>

        <form method="post" action="/reset-mdp">
            <input type="hidden" name="_csrf" value="<?= e(jeton_csrf()) ?>">
            <div class="champ">
                <label for="jeton">Code de réinitialisation</label>
                <input type="text" id="jeton" name="jeton" value="<?= e($jeton) ?>" autocomplete="one-time-code" inputmode="text" required autofocus>
            </div>

            <?php
            $id = 'nouveau_mot_de_passe';
            $nom = 'nouveau_mot_de_passe';
            $libelle = 'Nouveau mot de passe';
            $autocomplete = 'new-password';
            $aide = 'Utilisez l’œil pour vérifier votre saisie.';
            $minimum = 8;
            require __DIR__ . '/../partials/champ_mot_de_passe.php';
            ?>

            <button type="submit" class="bouton bouton-large" data-attente="Modification…">Réinitialiser le mot de passe</button>
        </form>

        <p class="pied-carte"><a href="/mot-de-passe-oublie"><strong>Demander un nouveau code</strong></a></p>
        <p class="pied-carte"><a href="/connexion">Retour à la connexion</a></p>
    <?php endif; ?>
</section>

<?php require __DIR__ . '/../partials/pied_simple.php'; ?>
