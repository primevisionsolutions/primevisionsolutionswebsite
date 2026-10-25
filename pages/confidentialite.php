<?php
$page  = 'privacy';
$title = 'Politique de confidentialité (RGPD) | Prime Vision Solutions';
$desc  = 'Découvrez comment Prime Vision Solutions traite et protège vos données personnelles (devis, newsletter, cookies nécessaires) et comment exercer vos droits RGPD.';
include TEMPLATES_PATH.'/header.php';
?>
<section class="band dark center" style="padding-bottom:3.5rem"><span class="orb o1" data-par="-.08"></span><span class="orb o2" data-par=".06"></span>
  <div class="wrap" style="position:relative">
    <p class="rz-kicker" data-r style="justify-content:center">Protection des données</p>
    <h1 class="post-h1" data-r style="--i:1">Politique de confidentialité</h1>
    <p class="lead" data-r style="--i:2">Découvrez comment nous utilisons et protégeons vos données personnelles conformément au RGPD.</p>
    <p class="post-meta center-meta" data-r style="--i:3"><span>Dernière mise à jour : <time datetime="2026-10-20">20 octobre 2026</time></span></p>
  </div>
</section>

<section class="band" style="padding-top:clamp(2.5rem,5vw,4rem)">
  <div class="wrap prose" style="max-width:820px">
    <nav class="crumbs" aria-label="Fil d’Ariane" style="max-width:none"><a href="/">Accueil</a> <span aria-hidden="true">/</span> <span aria-current="page">Politique de confidentialité</span></nav>
    <article>
      <section>
        <h2>1. Responsable du traitement</h2>
        <p>Le responsable des traitements décrits dans cette politique est <strong>PRIME VISION SOLUTIONS</strong>, dont le siège social est indiqué dans les <a href="/mentions-legales">mentions légales</a>. Contact : <a href="mailto:<?= e(MAIL) ?>"><?= e(MAIL) ?></a>.</p>
      </section>
      <section>
        <h2>2. Données susceptibles d’être collectées</h2>
        <p>Lorsque vous nous contactez, demandez un devis ou utilisez l’assistant guidé du site, nous pouvons traiter les informations que vous fournissez : nom, prénom, adresse e-mail, numéro de téléphone, entreprise, service choisi, objet de votre demande et contenu du message. L’assistant est un parcours automatisé à choix prédéfinis, et non une IA générative. Si vous demandez un rendez-vous via cet assistant, vos coordonnées et le service choisi sont enregistrés dans notre base de données de demandes de contact afin que notre équipe puisse vous recontacter ; un e-mail récapitulatif est envoyé à <?= e(MAIL) ?> lorsque le service d’envoi de courriels fonctionne. Des données techniques (par exemple adresse IP, horodatage et journaux de sécurité) peuvent également être traitées par l’hébergement et les dispositifs de sécurité du site.</p>
        <p>Les champs obligatoires d’un formulaire sont signalés au moment de la collecte. Sans ces informations, il peut être impossible de traiter votre demande.</p>
      </section>
      <section id="newsletter">
        <h2>3. Finalités, newsletter et bases légales</h2>
        <ul>
          <li><strong>Répondre à vos demandes :</strong> intérêt légitime pour les demandes générales ; mesures précontractuelles pour les demandes de prestation ou de devis.</li>
          <li><strong>Préparer et exécuter une prestation :</strong> mesures précontractuelles ou exécution d’un contrat, selon le cas.</li>
          <li><strong>Envoi de la newsletter :</strong> votre consentement explicite (double validation par e-mail). Votre adresse e-mail est utilisée uniquement pour vous adresser nos conseils périodiques et vous pouvez vous désinscrire en un clic depuis chaque message.</li>
          <li><strong>Assurer la sécurité et le fonctionnement du site :</strong> intérêt légitime à sécuriser nos services.</li>
          <li><strong>Respecter les obligations légales :</strong> obligation légale, notamment pour certains documents administratifs et comptables.</li>
          <li><strong>Mesure d’audience ou prospection :</strong> consentement lorsque celui-ci est requis par la réglementation ; d’autres bases légales peuvent s’appliquer selon le dispositif réellement mis en place.</li>
        </ul>
      </section>
      <section>
        <h2>4. Destinataires</h2>
        <p>Les données sont accessibles aux personnes habilitées de PRIME VISION SOLUTIONS et, dans la limite de leurs missions, aux prestataires techniques concernés (notamment hébergement et messagerie). Les demandes de rendez-vous transmises via l’assistant sont enregistrées dans la base de données du site hébergé chez IONOS et une notification est adressée à <?= e(MAIL) ?>. Nous ne vendons pas vos données personnelles.</p>
      </section>
      <section>
        <h2>5. Durées de conservation</h2>
        <p>Les demandes de prospects peuvent être conservées jusqu’à trois ans après le dernier contact émanant du prospect, lorsque cette durée est adaptée à la finalité. Les adresses inscrites à la newsletter sont conservées jusqu’à la désinscription de l’abonné. Les données des clients sont conservées pendant la relation contractuelle, puis, si nécessaire, pendant les durées imposées par la loi ou justifiées par la défense de droits. Les journaux techniques sont conservés pendant une durée proportionnée aux besoins de sécurité.</p>
        <?php /* À préciser avant publication : les durées réellement appliquées à chaque outil et formulaire. */ ?>
      </section>
      <section id="cookies">
        <h2>6. Cookies et services tiers</h2>
        <p>Le site utilise uniquement des cookies strictement nécessaires à son fonctionnement, qui ne requièrent pas de consentement :</p>
        <ul>
          <li><strong>Cookie de session (PHPSESSID) :</strong> permet de sécuriser les formulaires et l’assistant guidé. Il est supprimé à la fermeture du navigateur.</li>
          <li><strong>Cookie de choix (pv_consent) :</strong> mémorise vos préférences concernant les cookies pendant 6 mois.</li>
        </ul>
        <p>Aucun cookie de mesure d’audience ou de publicité n’est déposé sans votre accord. Si de tels outils sont ajoutés, ils ne s’activent qu’après votre consentement. Vous pouvez accepter, refuser ou modifier votre choix à tout moment via le lien « Gérer les cookies » en bas de page. Refuser est aussi simple qu’accepter.</p>
        <?php if (TURNSTILE_SITE !== ''): ?>
        <p><strong>Protection anti-spam :</strong> le formulaire de contact utilise le service Cloudflare Turnstile pour distinguer les visiteurs humains des robots. Ce service, fourni par Cloudflare, Inc., reçoit certaines données techniques de votre navigateur (dont votre adresse IP) uniquement pour cette vérification. Il est utilisé sur la base de notre intérêt légitime à protéger le site contre les abus.</p>
        <?php endif; ?>
      </section>
      <section>
        <h2>7. Transferts hors Espace économique européen</h2>
        <p>Si certains prestataires transfèrent des données hors de l’Espace économique européen, ces transferts doivent être encadrés par les mécanismes prévus par le RGPD, tels qu’une décision d’adéquation ou des clauses contractuelles types, avec les mesures complémentaires requises le cas échéant.</p>
        <?php /* À vérifier : les pays de traitement et les garanties des prestataires effectivement utilisés. */ ?>
      </section>
      <section>
        <h2>8. Sécurité</h2>
        <p>Nous mettons en œuvre des mesures techniques et organisationnelles adaptées pour limiter les risques d’accès non autorisé, de perte, de divulgation ou de modification des données.</p>
      </section>
      <section>
        <h2>9. Vos droits</h2>
        <p>Selon les conditions prévues par le RGPD, vous disposez des droits d’accès, de rectification, d’effacement, de limitation, d’opposition et de portabilité. Lorsque le traitement repose sur le consentement, vous pouvez le retirer à tout moment. Vous pouvez vous opposer à tout moment à la prospection commerciale.</p>
        <p>Pour exercer vos droits, écrivez à <a href="mailto:<?= e(MAIL) ?>"><?= e(MAIL) ?></a>. Nous répondons en principe sous un mois, avec possibilité de prolongation dans les cas prévus par la réglementation. Une vérification d’identité peut être demandée si nécessaire.</p>
      </section>
      <section>
        <h2>10. Réclamation</h2>
        <p>Vous pouvez déposer une réclamation auprès de la <strong>CNIL</strong> : <a href="https://www.cnil.fr/" target="_blank" rel="noopener noreferrer">www.cnil.fr</a>.</p>
      </section>
      <section>
        <h2>11. Mise à jour</h2>
        <p>Cette politique peut évoluer pour refléter les changements de nos services, des outils utilisés ou des obligations légales. La date de dernière mise à jour figure en haut de la page.</p>
      </section>
      <section>
        <h2>12. Contact</h2>
        <p>Pour toute question concernant vos données personnelles : <a href="mailto:<?= e(MAIL) ?>"><?= e(MAIL) ?></a>.</p>
      </section>
    </article><?php /* Cette page est un modèle à adapter aux formulaires, cookies, outils d'analyse et prestataires réellement utilisés sur le site avant sa mise en ligne. */ ?>
  </div>
</section>
<?php include TEMPLATES_PATH.'/footer.php'; ?>
