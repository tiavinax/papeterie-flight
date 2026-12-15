<?php require __DIR__ . '/../partials/entete_simple.php'; ?>

<div class="logo logo-grand"><span class="logo-icone"></span>Papeterie</div>
<p class="discret">Gérez vos clients, produits et commandes.</p>

<section class="carte carte-etroite">
    <h1>Connexion</h1>
    <form method="post" action="/connexion">
        <input type="hidden" name="_csrf" value="<?= e(jeton_csrf()) ?>">

        <div class="champ">
            <label for="email">Adresse e-mail</label>
            <input type="email" id="email" name="email" value="<?= e($email) ?>" placeholder="nom@exemple.mg" autocomplete="email" required autofocus>
        </div>
        <?php
        $id = 'mot_de_passe';
        $nom = 'mot_de_passe';
        $libelle = 'Mot de passe';
        $autocomplete = 'current-password';
        $aide = null;
        require __DIR__ . '/../partials/champ_mot_de_passe.php';
        ?>
        <button type="submit" class="bouton bouton-large" data-attente="Connexion…">Se connecter</button>
    </form>
     <?php if ($succes): ?>
        <p class="alerte alerte-succes" role="status">✓ <?= e($succes) ?></p>
    <?php endif; ?>
    <?php if ($erreur): ?>
        <p class="alerte alerte-erreur" role="alert" tabindex="-1" data-focus-erreur>✕ <?= e($erreur) ?></p>
        <p class="aide aide-lien"><a href="/mot-de-passe-oublie"><strong>Mot de passe oublié ?</strong></a></p>
    <?php endif; ?>

    <p class="pied-carte">Pas encore de compte ? <a href="/inscription"><strong>Créer un compte</strong></a></p>
</section>

<?php require __DIR__ . '/../partials/pied_simple.php'; ?>
