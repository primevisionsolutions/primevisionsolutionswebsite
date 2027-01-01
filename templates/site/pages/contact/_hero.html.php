<?php
/**
 * Section 1 : titre, introduction, photo de l'agence et coordonnées issues des réglages.
 */
$quoteLink = is_array($quoteLink ?? null) ? $quoteLink : [];
$phone = $v->setting('contact.phone');
$email = html_entity_decode($v->setting('contact.email'), ENT_QUOTES, 'UTF-8');
[$emailName, $emailDomain] = array_pad(explode('@', $email, 2), 2, '');
$address = implode(', ', array_filter([
    html_entity_decode($v->setting('contact.street'), ENT_QUOTES, 'UTF-8'),
    html_entity_decode($v->setting('contact.city'), ENT_QUOTES, 'UTF-8'),
], static fn (string $part): bool => $part !== ''));
$country = html_entity_decode($v->txt('contact.ouverture.venir_pays'), ENT_QUOTES, 'UTF-8');
$mapUrl = 'https://www.google.com/maps/search/?' . http_build_query([
    'api' => '1',
    'query' => $address . ($country !== '' ? ', ' . $country : ''),
]);
?>
<section class="contact-hero">
  <div class="site-wrap">
    <div class="contact-hero-grid">
      <div class="contact-hero-text">
        <?= $v->partial('site/components/breadcrumb', [
            'items' => [
                ['label' => html_entity_decode($v->txt('contact.ouverture.fil_accueil'), ENT_QUOTES, 'UTF-8'), 'url' => '/'],
                ['label' => html_entity_decode($v->txt('contact.ouverture.fil_courant'), ENT_QUOTES, 'UTF-8')],
            ],
        ]) ?>
        <?= $v->partial('site/components/animated_title', [
            'tag' => 'h1',
            'class' => 'site-title',
            'text' => html_entity_decode($v->txt('contact.ouverture.titre'), ENT_QUOTES, 'UTF-8'),
        ]) ?>
        <p><?= $v->txt('contact.ouverture.introduction') ?></p>
        <?= $v->partial('site/components/button', [
            'href' => (string) ($quoteLink['url'] ?? '#demande'),
            'label' => (string) ($quoteLink['label'] ?? ''),
        ]) ?>
      </div>
      <div class="contact-photo"><?= $v->site_image('contact.ouverture.photo', ['eager' => true]) ?></div>
    </div>
    <address class="contact-address">
      <?php if ($phone !== ''): ?>
      <div><span><?= $v->txt('contact.ouverture.appeler') ?></span><a href="<?= $v->site_tel_href() ?>"><?= $v->setting('contact.phone') ?></a></div>
      <?php endif; ?>
      <?php if ($emailDomain !== ''): ?>
      <div><span><?= $v->txt('contact.ouverture.ecrire') ?></span><a href="<?= $v->attr('mailto:' . $email) ?>"><?= $v->e($emailName) ?>@<wbr><?= $v->e($emailDomain) ?></a></div>
      <?php endif; ?>
      <?php if ($address !== ''): ?>
      <div><span><?= $v->txt('contact.ouverture.venir') ?></span><a href="<?= $v->attr($mapUrl) ?>"><?= $v->e($address) ?></a></div>
      <?php endif; ?>
    </address>
  </div>
</section>
