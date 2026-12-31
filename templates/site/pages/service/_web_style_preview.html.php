<?php
/**
 * Aperçu typographique et chromatique de la carte « Trouvez votre style ».
 */
$contentPage = is_string($contentPage ?? null) ? $contentPage : 'service-web';
?>
<div class="web-style-preview" aria-hidden="true">
  <span><?= $v->txt($contentPage . '.suite.carte_style_sigle') ?></span>
  <u></u><u></u><u></u>
</div>
