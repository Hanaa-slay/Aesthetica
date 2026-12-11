<?php
/** @var string $csrf */
/** @var string|null $developmentLink */
require __DIR__ . '/_header.php';
?>
<main class="mx-auto w-full max-w-2xl flex-1 p-gutter-lg">
    <h1 class="font-headline text-headline-md">Vérifier votre adresse e-mail</h1>
    <?php if (!empty($flashMessage['message'])): ?><p role="status" class="my-gutter-md"><?= e($flashMessage['message']) ?></p><?php endif; ?>
    <p class="my-gutter-md">Un lien est envoyé lors de l’inscription ou après une demande de renvoi. Vous pouvez parcourir la boutique et utiliser le panier. La validation de commande et l’accès au compte nécessitent une adresse vérifiée.</p>
    <?php if ($developmentLink !== null): ?><p class="my-gutter-md">Lien de développement : <a class="underline" href="<?= e($developmentLink) ?>">Vérifier mon adresse</a></p><?php endif; ?>
    <form method="post" action="/verification-email" class="flex flex-col gap-gutter-md">
        <?= csrf_field($csrf) ?>
        <label for="email">Adresse e-mail
            <input id="email" name="email" type="email" required autocomplete="email" class="block w-full rounded-md border px-gutter-md py-2">
        </label>
        <button type="submit" class="self-start rounded-md border px-gutter-md py-2">Renvoyer le lien</button>
    </form>
</main>
<?php require __DIR__ . '/_footer.php'; ?>
