<?php require __DIR__ . '/../partials/entete_simple.php'; ?>

<div class="logo logo-grand"><span class="logo-icone"></span>Papeterie</div>

<section class="carte carte-etroite">
    <h1>Mot de passe oublié</h1>

    <?php if (!empty($erreur)): ?>
        <p class="alerte alerte-erreur" role="alert" tabindex="-1" data-focus-erreur>✕ <?= e($erreur) ?></p>
    <?php endif; ?>

    <?php if (empty($demandeEnvoyee)): ?>
        <p class="discret">Saisis l’adresse e-mail associée à ton compte. Si elle existe, un code de réinitialisation sera préparé.</p>
        <form method="post" action="/mot-de-passe-oublie">
            <input type="hidden" name="_csrf" value="<?= e(jeton_csrf()) ?>">
            <div class="champ">
                <label for="email">Adresse e-mail</label>
                <input type="email" id="email" name="email" value="<?= e($email ?? '') ?>" autocomplete="email" required autofocus>
            </div>
            <button type="submit" class="bouton bouton-large" data-attente="Préparation…">Générer un code</button>
        </form>
    <?php else: ?>
        <p class="alerte alerte-info" role="status">
            Si cette adresse correspond à un compte, un code de réinitialisation a été préparé. En mode simulé, le code apparaît ci-dessous.
        </p>

        <?php if (!empty($jetonDemo)): ?>
            <div class="jeton-simule">
                <p><strong>Code de démonstration</strong></p>
                <div class="champ-copie">
                    <code id="code-reinitialisation"><?= e($jetonDemo) ?></code>
                    <button type="button" class="bouton bouton-clair bouton-petit" data-copier="code-reinitialisation" aria-label="Copier le code de réinitialisation" title="Copier le code">
                        <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <rect x="8" y="8" width="13" height="13" rx="2"></rect>
                            <path d="M16 8V5a2 2 0 0 0-2-2H5a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2h3"></path>
                        </svg>
                        <span>Copier</span>
                    </button>
                </div>
                <p class="aide">Mode de démonstration uniquement. Le code expire après 30 minutes et ne peut être utilisé qu’une fois.</p>
            </div>
        <?php endif; ?>

        <a class="bouton bouton-large espace-haut" href="/reset-mdp">Saisir le code et choisir un nouveau mot de passe</a>
        <p class="pied-carte">Tu n’as pas reçu de code ? <a href="/mot-de-passe-oublie">Réessayer</a></p>
    <?php endif; ?>

    <p class="pied-carte"><a href="/connexion"><strong>Retour à la connexion</strong></a></p>
</section>

<?php require __DIR__ . '/../partials/pied_simple.php'; ?>
