<?php
$page  = 'privacy';
$title = t('prv.seo.title', 'Politique de confidentialité (RGPD) | Prime Vision Solutions');
$desc  = t('prv.seo.desc', 'Découvrez comment Prime Vision Solutions traite et protège vos données personnelles (devis, newsletter, cookies nécessaires) et comment exercer vos droits RGPD.');
$prvLang = pvs_current_lang();
include TEMPLATES_PATH.'/header.php';
?>
<section class="band dark center" style="padding-bottom:3.5rem"><span class="orb o1" data-par="-.08"></span><span class="orb o2" data-par=".06"></span>
  <div class="wrap" style="position:relative">
    <p class="rz-kicker" data-r style="justify-content:center"><?= e(t('prv.kicker')) ?></p>
    <h1 class="post-h1" data-r style="--i:1"><?= e(t('prv.h1')) ?></h1>
    <p class="lead" data-r style="--i:2"><?= e(t('prv.lead')) ?></p>
    <p class="post-meta center-meta" data-r style="--i:3"><span><time datetime="2026-10-25"><?= e(blog_date('2026-10-25')) ?></time></span></p>
  </div>
</section>

<section class="band" style="padding-top:clamp(2.5rem,5vw,4rem)">
  <div class="wrap prose" style="max-width:820px">
    <nav class="crumbs" aria-label="<?= match ($prvLang) { 'en' => 'Breadcrumb', 'it' => 'Percorso di navigazione', default => 'Fil d’Ariane' } ?>" style="max-width:none"><a href="/"><?= e(t('nav.home', 'Accueil')) ?></a> <span aria-hidden="true">/</span> <span aria-current="page"><?= e(t('prv.h1', 'Politique de confidentialité')) ?></span></nav>
    <?php if ($prvLang === 'en'): ?>
    <article>
      <section>
        <h2>1. Data Controller</h2>
        <p>The controller of the personal data processing described in this policy is <strong>PRIME VISION SOLUTIONS</strong>, whose registered office is listed in our <a href="/mentions-legales">Legal Notice</a>. Contact: <a href="mailto:<?= e(MAIL) ?>"><?= e(MAIL) ?></a>.</p>
      </section>
      <section>
        <h2>2. Personal Data Collected</h2>
        <p>When you contact us, request a quote, use our interactive simulators/audit tools or request a callback via the website assistant, we process only the information you voluntarily submit: full name, email address, phone number, company name, selected service, project configuration and message content. Our site assistant runs locally on our server using verified Prime Vision Solutions content without sending your conversation to any paid external generative AI service. If you request a callback, your contact details and project context are stored in our contact database so our team can follow up, and an email notification is sent to <?= e(MAIL) ?>. Technical metadata (such as IP address, timestamps and security logs) may also be processed strictly for hosting security and rate limiting.</p>
        <p>Required fields are marked at the time of collection; without them we may be unable to process your inquiry.</p>
      </section>
      <section id="newsletter">
        <h2>3. Purposes, Newsletter &amp; Legal Bases</h2>
        <ul>
          <li><strong>Answering your inquiries:</strong> legitimate interest for general questions; pre-contractual steps when you request a proposal or quote.</li>
          <li><strong>Scoping and delivering client projects:</strong> pre-contractual steps or performance of a contract.</li>
          <li><strong>Sending our newsletter:</strong> your explicit double opt-in consent (confirmed via email). Your email address is used solely to send our periodic practical guides, and every email contains a one-click unsubscribe link.</li>
          <li><strong>Website security &amp; abuse prevention:</strong> legitimate interest in protecting our infrastructure and forms.</li>
          <li><strong>Statutory compliance:</strong> legal obligation for accounting and administrative records.</li>
        </ul>
      </section>
      <section>
        <h2>4. Data Recipients</h2>
        <p>Your personal data is accessible only to authorized team members of PRIME VISION SOLUTIONS and, strictly within the scope of their technical duties, our hosting and email infrastructure provider (IONOS SARL in France). Callback and quote requests are stored in our IONOS-hosted database and forwarded to <?= e(MAIL) ?>. We never sell or rent your personal data.</p>
      </section>
      <section>
        <h2>5. Retention Periods</h2>
        <p>Prospect inquiries are retained for up to three (3) years following your last interaction with us. Newsletter subscriptions are retained until you unsubscribe. Client records are retained for the duration of the contractual relationship and thereafter for applicable statutory archiving periods. Technical security logs are retained only for a proportionate duration.</p>
      </section>
      <section id="cookies">
        <h2>6. Cookies &amp; Third-Party Services</h2>
        <p>This website uses exclusively strictly necessary technical cookies exempt from prior consent under CNIL and ePrivacy guidelines:</p>
        <ul>
          <li><strong>Session cookie (<code>PHPSESSID</code>):</strong> secures forms and interactive tools against CSRF abuse; deleted when you close your browser.</li>
          <li><strong>Language cookie (<code>pv_lang</code>):</strong> remembers your selected interface language for 12 months when you switch languages.</li>
          <li><strong>Notice cookie (<code>pv_consent</code>):</strong> remembers dismissal of the cookie information banner for 6 months.</li>
        </ul>
        <p>No audience tracking, profiling or advertising cookies are set during your visit. All web fonts are self-hosted on our own servers so your IP address is never shared with third-party font CDNs. You can review this notice anytime via the “Cookie notice” button in the footer.</p>
        <?php if (TURNSTILE_SITE !== ''): ?>
        <p><strong>Anti-spam protection:</strong> our contact form uses Cloudflare Turnstile to distinguish human visitors from automated bots based on our legitimate interest in preventing abuse.</p>
        <?php endif; ?>
      </section>
      <section>
        <h2>7. International Data Transfers</h2>
        <p>Should any technical sub-processor process data outside the European Economic Area, such transfers are governed by GDPR-compliant safeguards such as an European Commission adequacy decision or Standard Contractual Clauses.</p>
      </section>
      <section>
        <h2>8. Data Security</h2>
        <p>We apply appropriate technical and organizational security controls (TLS encryption, prepared SQL statements, CSRF protection, rate limiting and access controls) to prevent unauthorized access, loss, disclosure or alteration of personal data.</p>
      </section>
      <section>
        <h2>9. Your GDPR Rights</h2>
        <p>Under the General Data Protection Regulation (GDPR), you have the right to access, rectify, erase, restrict or object to the processing of your personal data, as well as the right to data portability. Where processing relies on your consent, you may withdraw that consent at any time.</p>
        <p>To exercise any of your rights, email <a href="mailto:<?= e(MAIL) ?>"><?= e(MAIL) ?></a>. We respond within one month in accordance with applicable regulations.</p>
      </section>
      <section>
        <h2>10. Supervisory Authority</h2>
        <p>If you consider that your data protection rights have not been respected, you may lodge a complaint with the French supervisory authority (<strong>CNIL</strong>): <a href="https://www.cnil.fr/en" target="_blank" rel="noopener noreferrer">www.cnil.fr/en</a>.</p>
      </section>
      <section>
        <h2>11. Policy Updates</h2>
        <p>We may update this Privacy Policy to reflect changes in our services or legal obligations. The latest revision date is displayed at the top of this page.</p>
      </section>
      <section>
        <h2>12. Contact</h2>
        <p>For any question regarding your personal data: <a href="mailto:<?= e(MAIL) ?>"><?= e(MAIL) ?></a>.</p>
      </section>
    </article>
    <?php elseif ($prvLang === 'it'): ?>
    <article>
      <section>
        <h2>1. Titolare del trattamento</h2>
        <p>Il titolare del trattamento dei dati personali descritto nella presente informativa è <strong>PRIME VISION SOLUTIONS</strong>, la cui sede legale è indicata nelle <a href="/mentions-legales">Note legali</a>. Contatto: <a href="mailto:<?= e(MAIL) ?>"><?= e(MAIL) ?></a>.</p>
      </section>
      <section>
        <h2>2. Dati personali raccolti</h2>
        <p>Quando ci contatti, richiedi un preventivo, utilizzi i nostri simulatori o strumenti di audit interattivi oppure chiedi di essere ricontattato tramite l’assistente del sito, trattiamo esclusivamente le informazioni trasmesse volontariamente: nome e cognome, indirizzo e-mail, numero di telefono, azienda, servizio selezionato, configurazione del progetto e contenuto del messaggio. L’assistente del sito funziona localmente sul nostro server sulla base dei contenuti verificati di Prime Vision Solutions, senza inviare la conversazione a servizi esterni di intelligenza artificiale generativa a pagamento. Se richiedi di essere ricontattato, i tuoi recapiti e il contesto del progetto vengono registrati nel nostro database contatti affinché il team possa ricontattarti, con notifica e-mail a <?= e(MAIL) ?>. Metadati tecnici (come indirizzo IP, data/ora e log di sicurezza) possono inoltre essere trattati esclusivamente per la sicurezza dell’hosting e la prevenzione degli abusi.</p>
        <p>I campi obbligatori sono indicati al momento della raccolta; in loro assenza potremmo non essere in grado di evadere la richiesta.</p>
      </section>
      <section id="newsletter">
        <h2>3. Finalità, newsletter e basi giuridiche</h2>
        <ul>
          <li><strong>Risposta alle tue richieste:</strong> legittimo interesse per domande generali; misure precontrattuali quando richiedi una proposta o un preventivo.</li>
          <li><strong>Analisi ed esecuzione dei progetti clienti:</strong> misure precontrattuali o esecuzione di un contratto.</li>
          <li><strong>Invio della newsletter:</strong> consenso esplicito double opt-in (confermato via e-mail). Il tuo indirizzo e-mail viene utilizzato unicamente per inviare le nostre guide pratiche periodiche e ogni messaggio include un link di disiscrizione con un clic.</li>
          <li><strong>Sicurezza del sito e prevenzione degli abusi:</strong> legittimo interesse alla protezione della nostra infrastruttura e dei moduli.</li>
          <li><strong>Adempimenti normativi:</strong> obbligo legale per la conservazione contabile e amministrativa.</li>
        </ul>
      </section>
      <section>
        <h2>4. Destinatari dei dati</h2>
        <p>I tuoi dati personali sono accessibili esclusivamente ai collaboratori autorizzati di PRIME VISION SOLUTIONS e, nei limiti strettamente necessari alle loro mansioni tecniche, al nostro fornitore di infrastruttura hosting ed e-mail (IONOS SARL in Francia). Le richieste di ricontatto e preventivo sono archiviate nel nostro database ospitato presso IONOS e inoltrate a <?= e(MAIL) ?>. Non vendiamo né cediamo mai i tuoi dati personali.</p>
      </section>
      <section>
        <h2>5. Periodi di conservazione</h2>
        <p>Le richieste commerciali dei potenziali clienti sono conservate fino a tre (3) anni dall’ultimo contatto. Le iscrizioni alla newsletter sono conservate fino alla disiscrizione. I dati relativi ai clienti sono conservati per la durata del rapporto contrattuale e successivamente secondo i termini legali di archiviazione applicabili. I log tecnici di sicurezza sono conservati per una durata proporzionata.</p>
      </section>
      <section id="cookies">
        <h2>6. Cookie e servizi di terze parti</h2>
        <p>Questo sito utilizza esclusivamente cookie tecnici strettamente necessari, esenti da consenso preventivo secondo le linee guida CNIL ed ePrivacy:</p>
        <ul>
          <li><strong>Cookie di sessione (<code>PHPSESSID</code>):</strong> protegge i moduli e gli strumenti interattivi dagli abusi CSRF; viene eliminato alla chiusura del browser.</li>
          <li><strong>Cookie di lingua (<code>pv_lang</code>):</strong> memorizza per 12 mesi la lingua dell’interfaccia scelta quando cambi lingua.</li>
          <li><strong>Cookie informativo (<code>pv_consent</code>):</strong> memorizza per 6 mesi la chiusura del banner informativo sui cookie.</li>
        </ul>
        <p>Nessun cookie di misurazione dell’audience, profilazione o pubblicità viene installato durante la visita. Tutti i font web sono ospitati direttamente sui nostri server, evitando qualsiasi condivisione del tuo indirizzo IP con CDN esterni. Puoi riaprire l’informativa in qualsiasi momento tramite il pulsante «Info cookie» nel piè di pagina.</p>
        <?php if (TURNSTILE_SITE !== ''): ?>
        <p><strong>Protezione anti-spam:</strong> il modulo di contatto utilizza Cloudflare Turnstile per distinguere i visitatori umani dai bot automatici sulla base del nostro legittimo interesse alla prevenzione degli abusi.</p>
        <?php endif; ?>
      </section>
      <section>
        <h2>7. Trasferimenti internazionali di dati</h2>
        <p>Qualora un sub-responsabile tecnico dovesse trattare dati al di fuori dello Spazio Economico Europeo, tali trasferimenti sono disciplinati dalle garanzie previste dal GDPR, quali una decisione di adeguatezza della Commissione Europea o Clausole Contrattuali Tipo.</p>
      </section>
      <section>
        <h2>8. Sicurezza dei dati</h2>
        <p>Adottiamo misure tecniche e organizzative adeguate (cifratura TLS, query SQL preparate, protezione CSRF, limitazione delle richieste e controllo degli accessi) per prevenire accessi non autorizzati, perdite, divulgazioni o alterazioni dei dati personali.</p>
      </section>
      <section>
        <h2>9. I tuoi diritti GDPR</h2>
        <p>Ai sensi del Regolamento Generale sulla Protezione dei Dati (GDPR), disponi dei diritti di accesso, rettifica, cancellazione, limitazione e opposizione al trattamento dei tuoi dati personali, nonché del diritto alla portabilità. Quando il trattamento si basa sul tuo consenso, puoi revocarlo in qualsiasi momento.</p>
        <p>Per esercitare i tuoi diritti, scrivi a <a href="mailto:<?= e(MAIL) ?>"><?= e(MAIL) ?></a>. Rispondiamo entro un mese in conformità alla normativa vigente.</p>
      </section>
      <section>
        <h2>10. Autorità di controllo</h2>
        <p>Se ritieni che i tuoi diritti in materia di protezione dei dati non siano stati rispettati, puoi proporre reclamo all’autorità francese di controllo (<strong>CNIL</strong>: <a href="https://www.cnil.fr/en" target="_blank" rel="noopener noreferrer">www.cnil.fr/en</a>) o all’autorità garante del tuo Paese di residenza.</p>
      </section>
      <section>
        <h2>11. Aggiornamento dell’informativa</h2>
        <p>La presente Informativa sulla privacy può essere aggiornata in funzione dell’evoluzione dei nostri servizi o degli obblighi normativi. La data dell’ultimo aggiornamento è indicata in alto nella pagina.</p>
      </section>
      <section>
        <h2>12. Contatto</h2>
        <p>Per qualsiasi domanda riguardante i tuoi dati personali: <a href="mailto:<?= e(MAIL) ?>"><?= e(MAIL) ?></a>.</p>
      </section>
    </article>
    <?php else: ?>
    <article>
      <section>
        <h2>1. Responsable du traitement</h2>
        <p>Le responsable des traitements décrits dans cette politique est <strong>PRIME VISION SOLUTIONS</strong>, dont le siège social est indiqué dans les <a href="/mentions-legales">mentions légales</a>. Contact : <a href="mailto:<?= e(MAIL) ?>"><?= e(MAIL) ?></a>.</p>
      </section>
      <section>
        <h2>2. Données susceptibles d’être collectées</h2>
        <p>Lorsque vous nous contactez, demandez un devis ou utilisez l’assistant guidé du site, nous pouvons traiter les informations que vous fournissez : nom, prénom, adresse e-mail, numéro de téléphone, entreprise, service choisi, objet de votre demande et contenu du message. L’assistant est un parcours local basé sur nos contenus vérifiés, sans envoi de vos échanges vers une IA générative externe payante. Si vous demandez un rendez-vous via cet assistant, vos coordonnées et le service choisi sont enregistrés dans notre base de données de demandes de contact afin que notre équipe puisse vous recontacter ; un e-mail récapitulatif est envoyé à <?= e(MAIL) ?> lorsque le service d’envoi de courriels fonctionne. Des données techniques (par exemple adresse IP, horodatage et journaux de sécurité) peuvent également être traitées par l’hébergement et les dispositifs de sécurité du site.</p>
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
        </ul>
      </section>
      <section>
        <h2>4. Destinataires</h2>
        <p>Les données sont accessibles aux personnes habilitées de PRIME VISION SOLUTIONS et, dans la limite de leurs missions, aux prestataires techniques concernés (notamment hébergement et messagerie). Les demandes de rendez-vous transmises via l’assistant sont enregistrées dans la base de données du site hébergé chez IONOS et une notification est adressée à <?= e(MAIL) ?>. Nous ne vendons pas vos données personnelles.</p>
      </section>
      <section>
        <h2>5. Durées de conservation</h2>
        <p>Les demandes de prospects peuvent être conservées jusqu’à trois ans après le dernier contact émanant du prospect, lorsque cette durée est adaptée à la finalité. Les adresses inscrites à la newsletter sont conservées jusqu’à la désinscription de l’abonné. Les données des clients sont conservées pendant la relation contractuelle, puis, si nécessaire, pendant les durées imposées par la loi ou justifiées par la défense de droits. Les journaux techniques sont conservés pendant une durée proportionnée aux besoins de sécurité.</p>
      </section>
      <section id="cookies">
        <h2>6. Cookies et services tiers</h2>
        <p>Le site utilise exclusivement des cookies techniques strictement nécessaires à son fonctionnement, exemptés de consentement préalable conformément aux recommandations de la CNIL :</p>
        <ul>
          <li><strong>Cookie de session (PHPSESSID) :</strong> permet de sécuriser les formulaires et les outils interactifs du site. Il est supprimé à la fermeture du navigateur.</li>
          <li><strong>Cookie de langue (pv_lang) :</strong> mémorise votre choix de langue d’affichage pendant 12 mois lorsque vous changez de langue.</li>
          <li><strong>Cookie d’information (pv_consent) :</strong> mémorise la fermeture du bandeau d’information sur les cookies pendant 6 mois.</li>
        </ul>
        <p>Aucun cookie de mesure d’audience, de profilage ou de publicité n’est déposé lors de votre navigation. Les polices de caractères du site sont hébergées localement sur nos serveurs afin de ne transmettre aucune adresse IP à un service tiers d’hébergement de polices. Vous pouvez consulter ces informations à tout moment via le bouton « Informations cookies » en bas de page.</p>
        <?php if (TURNSTILE_SITE !== ''): ?>
        <p><strong>Protection anti-spam :</strong> le formulaire de contact utilise le service Cloudflare Turnstile pour distinguer les visiteurs humains des robots. Ce service, fourni par Cloudflare, Inc., reçoit certaines données techniques de votre navigateur (dont votre adresse IP) uniquement pour cette vérification. Il est utilisé sur la base de notre intérêt légitime à protéger le site contre les abus.</p>
        <?php endif; ?>
      </section>
      <section>
        <h2>7. Transferts hors Espace économique européen</h2>
        <p>Si certains prestataires transfèrent des données hors de l’Espace économique européen, ces transferts doivent être encadrés par les mécanismes prévus par le RGPD, tels qu’une décision d’adéquation ou des clauses contractuelles types, avec les mesures complémentaires requises le cas échéant.</p>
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
    </article>
    <?php endif; ?>
  </div>
</section>
<?php include TEMPLATES_PATH.'/footer.php'; ?>
