<?php http_response_code(404); $page='404'; $title='Page introuvable | Prime Vision Solutions'; $desc='Cette page n’existe pas ou a été déplacée.';
include __DIR__.'/includes/header.php'; ?>
<div class="wrap"><div class="page-h"><h1>Cette page n’existe pas</h1><p>Le lien est peut-être ancien ou mal saisi. Retournez à l’accueil ou décrivez-nous votre projet.</p></div>
<div class="actions" style="margin-bottom:4rem"><a class="btn" href="/">Retour à l’accueil</a><a class="btn alt" href="/contact">Demander un devis</a></div></div>
<?php include __DIR__.'/includes/footer.php'; ?>
