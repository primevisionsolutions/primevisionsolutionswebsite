<?php
/**
 * Photo du site d'exemple : une image par activité, seule celle de l'activité choisie est visible.
 */
$isMain = $field === 'image_principale';
?>
<?php foreach ($codes as $code): ?>
<span class="style-photo<?php if ($isMain): ?> style-photo--main<?php endif; ?>" data-style-activity="<?= $v->attr($code) ?>"<?php if ($code !== $current): ?> hidden<?php endif; ?>><?= $v->site_image('configurateur.activite_' . $code . '.' . $field) ?></span>
<?php endforeach; ?>
