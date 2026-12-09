<?php require dirname(__DIR__) . '/layout/header.php'; ?>
<h1>Paiement de démonstration</h1>
<h2>Récapitulatif</h2>
<?php foreach ($lines as $line): ?><article><h3><?= e($line['produit']['nom']) ?></h3><p><?= e($line['quantite']) ?> × <?= e(number_format($line['prix'], 0, ',', ' ')) ?> Ar = <?= e(number_format($line['sous_total'], 0, ',', ' ')) ?> Ar</p></article><?php endforeach; ?>
<p><strong>Total : <?= e(number_format($total, 0, ',', ' ')) ?> Ar</strong></p>
<form method="post" action="/panier/valider"><?= csrf_field($csrf) ?><fieldset><legend>Mode de paiement simulé</legend><label><input type="radio" name="mode_paiement" value="mobile_money" required> Mobile money</label><label><input type="radio" name="mode_paiement" value="carte"> Carte bancaire (simulation)</label><label><input type="radio" name="mode_paiement" value="livraison"> Paiement à la livraison</label></fieldset><button type="submit">Payer (simulation)</button></form>
<p><a href="/panier">Retour au panier</a></p>
<?php require dirname(__DIR__) . '/layout/footer.php'; ?>
