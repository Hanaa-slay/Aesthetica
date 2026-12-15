<?php
/** @var string $csrf */
/** @var string|null $developmentLink */
/** @var string $verificationEmail */
require __DIR__ . '/_header.php';
?>
<main class="mx-auto w-full max-w-2xl flex-1 p-gutter-lg">
    <h1 class="font-headline text-headline-md">Vérifier votre adresse e-mail</h1>
    <?php if (!empty($flashMessage['message'])): ?><p role="status" class="my-gutter-md"><?= e($flashMessage['message']) ?></p><?php endif; ?>
    <p class="my-gutter-md">Ouvrez le lien de vérification reçu par e-mail ou demandez-en un nouveau ci-dessous. Vous pouvez parcourir la boutique, utiliser le panier et passer commande sans attendre. La vérification est nécessaire pour accéder aux fonctions de votre compte.</p>
    <?php if ($developmentLink !== null): ?><p class="my-gutter-md">Lien de développement : <a class="underline break-all" href="<?= e($developmentLink) ?>"><?= e($developmentLink) ?></a></p><?php endif; ?>
    <form method="post" action="/verification-email" class="flex flex-col gap-gutter-md">
        <?= csrf_field($csrf) ?>
        <label for="email">Adresse e-mail
            <input id="email" name="email" type="email" required autocomplete="email" value="<?= e($verificationEmail) ?>" class="block w-full rounded-md border px-gutter-md py-2">
        </label>
        <button type="submit" class="self-start rounded-md border px-gutter-md py-2">Renvoyer le lien</button>
    </form>
</main>
<?php require __DIR__ . '/_footer.php'; ?>
