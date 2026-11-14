<?php
// Administration — Offres d’emploi et candidatures. Vue : variables fournies par App\Admin\Screen\CareersScreen.
head(
  'Carrières & Recrutement RH',
  'careers',
  'Publiez vos offres d’emploi sur /carrieres et gérez les candidatures & CV reçus (notifications vers '.CAREERS_RECRUITMENT_EMAIL.').'
);
?>

<!-- Onglets principaux Offres / Candidatures -->
<div class="seg" role="tablist" aria-label="Sections Carrières & RH">
  <a class="<?= $tab === 'offers' ? 'on' : '' ?>" href="/admin/careers.php?tab=offers">
    <?= aico('briefcase') ?> Offres d’emploi <b>(<?= count($allOffers) ?>)</b>
  </a>
  <a class="<?= $tab === 'applications' ? 'on' : '' ?>" href="/admin/careers.php?tab=applications">
    <?= aico('inbox') ?> Candidatures reçues <b>(<?= (int)($appCounts['all'] ?? 0) ?>)</b>
    <?php if (($appCounts['new'] ?? 0) > 0): ?>
    <span class="tag t-bad" style="margin-left:.25rem"><?= (int)$appCounts['new'] ?> nouvelle<?= $appCounts['new'] > 1 ? 's' : '' ?></span>
    <?php endif; ?>
  </a>
  <a href="/carrieres" target="_blank" rel="noopener" style="margin-left:auto">
    <?= aico('ext') ?> Voir la page /carrieres
  </a>
</div>

<?php if ($tab === 'offers'): ?>

  <?php if ($editOffer !== null): ?>
    <!-- ÉDITEUR D'OFFRE D'EMPLOI -->
    <form class="card" method="post" action="/admin/careers.php?tab=offers">
      <input type="hidden" name="csrf" value="<?= csrf() ?>">
      <input type="hidden" name="action" value="save_offer">
      <input type="hidden" name="orig_slug" value="<?= h($editSlug) ?>">

      <div class="ch">
        <h2><?= $editSlug !== '' ? 'Modifier l’offre : '.h($editOffer['title']) : 'Nouvelle offre d’emploi' ?></h2>
        <a class="btn alt sm" href="/admin/careers.php?tab=offers">← Retour à la liste</a>
      </div>

      <div class="row">
        <div>
          <label>Intitulé du poste *
            <input type="text" name="title" required maxlength="180"
                   placeholder="Ex. : Développeur Full Stack Java / Angular (H/F)"
                   value="<?= h($editOffer['title']) ?>">
          </label>
        </div>
        <div>
          <label>Identifiant URL (slug) <small class="mut">(généré automatiquement si vide)</small>
            <input type="text" name="slug" maxlength="115" pattern="[a-z0-9-]*"
                   placeholder="developpeur-full-stack-java-angular"
                   value="<?= h($editOffer['slug']) ?>">
          </label>
        </div>
      </div>

      <label>Titre Google SEO (&lt;title&gt;) <small class="mut">(60 caractères max conseillés — généré automatiquement au format « {Poste} (H/F) à Paris 8e | Prime Vision » si vide)</small>
        <input type="text" name="meta_title" maxlength="120"
               placeholder="<?= h(careers_seo_title(array_merge($editOffer, ['meta_title' => '']), 'fr')) ?>"
               value="<?= h((string)($editOffer['meta_title'] ?? '')) ?>">
      </label>

      <div class="row">
        <div>
          <label>Pôle / Département
            <input type="text" name="department" maxlength="90" list="deptSuggestions"
                   value="<?= h($editOffer['department']) ?>">
            <datalist id="deptSuggestions">
              <option value="Ingénierie & Tech">
              <option value="Design & Produit">
              <option value="Gestion de projet">
              <option value="Commercial & Croissance">
              <option value="Relation Client">
              <option value="Data & IA">
            </datalist>
          </label>
        </div>
        <div>
          <label>Référence de l’offre
            <input type="text" name="reference" maxlength="40" placeholder="PVS-TECH-01"
                   value="<?= h($editOffer['reference']) ?>">
          </label>
        </div>
      </div>

      <div class="row">
        <div>
          <label>Type de contrat
            <select name="contract_type">
              <?php foreach (['CDI', 'CDD', 'Alternance', 'Stage', 'Freelance'] as $ct): ?>
              <option value="<?= h($ct) ?>" <?= $editOffer['contract_type'] === $ct ? 'selected' : '' ?>><?= h($ct) ?></option>
              <?php endforeach; ?>
            </select>
          </label>
        </div>
        <div>
          <label>Lieu du poste
            <input type="text" name="location" maxlength="120" value="<?= h($editOffer['location']) ?>">
          </label>
        </div>
      </div>

      <div class="row">
        <div>
          <label>Organisation / Télétravail
            <input type="text" name="remote_policy" maxlength="100" value="<?= h($editOffer['remote_policy']) ?>">
          </label>
        </div>
        <div>
          <label>Durée hebdomadaire
            <input type="text" name="work_hours" maxlength="60" value="<?= h($editOffer['work_hours']) ?>">
          </label>
        </div>
      </div>

      <div class="row">
        <div>
          <label>Rémunération affichée
            <input type="text" name="salary" maxlength="140" value="<?= h($editOffer['salary']) ?>">
          </label>
        </div>
        <div>
          <label>Expérience souhaitée
            <input type="text" name="experience" maxlength="90" placeholder="2 à 5 ans d’expérience"
                   value="<?= h($editOffer['experience']) ?>">
          </label>
        </div>
      </div>

      <div class="row">
        <div>
          <label>Statut de publication
            <select name="status">
              <?php foreach ($offerStatusLabels as $stKey => $stLbl): ?>
              <option value="<?= h($stKey) ?>" <?= $editOffer['status'] === $stKey ? 'selected' : '' ?>><?= h($stLbl) ?></option>
              <?php endforeach; ?>
            </select>
          </label>
        </div>
        <div>
          <label>Date de publication
            <input type="date" name="published_at" value="<?= h($editOffer['published_at']) ?>">
          </label>
        </div>
      </div>

      <label style="margin-top:1rem">
        <input type="checkbox" name="is_featured" value="1" <?= !empty($editOffer['is_featured']) ? 'checked' : '' ?>>
        <span>Mettre cette offre « À la une » en haut de la page Carrières</span>
      </label>

      <label>Compétences &amp; mots-clés <small class="mut">(séparés par des virgules)</small>
        <input type="text" name="skills" maxlength="440"
               placeholder="Java 21, Spring Boot, Angular, PostgreSQL, Docker"
               value="<?= h($editOffer['skills']) ?>">
      </label>

      <label>Accroche courte (affichée sur la liste des offres &amp; Google)
        <textarea name="summary" rows="2" maxlength="350"><?= h($editOffer['summary']) ?></textarea>
      </label>

      <label>Présentation détaillée du poste <small class="mut">(paragraphes HTML simples &lt;p&gt;, &lt;strong&gt; acceptés)</small>
        <textarea name="description" rows="5"><?= h($editOffer['description']) ?></textarea>
      </label>

      <label>Missions principales <small class="mut">(1 mission par ligne)</small>
        <textarea name="missions" rows="5"><?= h(implode("\n", $editOffer['missions'])) ?></textarea>
      </label>

      <label>Profil &amp; compétences recherchés <small class="mut">(1 critère par ligne)</small>
        <textarea name="profile_reqs" rows="5"><?= h(implode("\n", $editOffer['profile_reqs'])) ?></textarea>
      </label>

      <label>Cadre de travail &amp; avantages <small class="mut">(1 avantage par ligne)</small>
        <textarea name="benefits" rows="4"><?= h(implode("\n", $editOffer['benefits'])) ?></textarea>
      </label>

      <!-- Traductions optionnelles EN / IT -->
      <details style="margin-top:1.3rem;padding:1rem 1.15rem;border:1px solid var(--line);border-radius:12px;background:var(--surface2)">
        <summary style="cursor:pointer;font-weight:700">Traductions multilingues optionnelles (Anglais EN / Italien IT)</summary>
        <?php foreach (['en' => 'Anglais (EN)', 'it' => 'Italien (IT)'] as $trCode => $trName):
          $trCur = $editOffer['translations'][$trCode] ?? [];
        ?>
        <div style="margin-top:1.1rem;padding-top:1rem;border-top:1px solid var(--line)">
          <h3 style="font-size:1rem;margin-bottom:.6rem"><?= h($trName) ?></h3>
          <div class="row">
            <div>
              <label>Titre traduit (<?= strtoupper($trCode) ?>)
                <input type="text" name="tr_title_<?= $trCode ?>" value="<?= h((string)($trCur['title'] ?? '')) ?>">
              </label>
            </div>
            <div>
              <label>Pôle traduit (<?= strtoupper($trCode) ?>)
                <input type="text" name="tr_dept_<?= $trCode ?>" value="<?= h((string)($trCur['department'] ?? '')) ?>">
              </label>
            </div>
          </div>
          <label>Titre SEO traduit (&lt;title&gt; <?= strtoupper($trCode) ?>, optionnel)
            <input type="text" name="tr_meta_title_<?= $trCode ?>" maxlength="120" value="<?= h((string)($trCur['meta_title'] ?? '')) ?>">
          </label>
          <div class="row">
            <div>
              <label>Lieu traduit
                <input type="text" name="tr_loc_<?= $trCode ?>" value="<?= h((string)($trCur['location'] ?? '')) ?>">
              </label>
            </div>
            <div>
              <label>Télétravail / Rémunération traduits
                <input type="text" name="tr_rem_<?= $trCode ?>" placeholder="Remote policy" value="<?= h((string)($trCur['remote_policy'] ?? '')) ?>">
              </label>
            </div>
          </div>
          <label>Rémunération traduite
            <input type="text" name="tr_sal_<?= $trCode ?>" value="<?= h((string)($trCur['salary'] ?? '')) ?>">
          </label>
          <label>Accroche courte traduite
            <textarea name="tr_sum_<?= $trCode ?>" rows="2"><?= h((string)($trCur['summary'] ?? '')) ?></textarea>
          </label>
          <label>Présentation traduite
            <textarea name="tr_desc_<?= $trCode ?>" rows="3"><?= h((string)($trCur['description'] ?? '')) ?></textarea>
          </label>
          <label>Missions traduites (1 par ligne)
            <textarea name="tr_miss_<?= $trCode ?>" rows="3"><?= h(implode("\n", careers_parse_lines($trCur['missions'] ?? []))) ?></textarea>
          </label>
          <label>Profil traduit (1 par ligne)
            <textarea name="tr_prof_<?= $trCode ?>" rows="3"><?= h(implode("\n", careers_parse_lines($trCur['profile_reqs'] ?? []))) ?></textarea>
          </label>
          <label>Avantages traduits (1 par ligne)
            <textarea name="tr_ben_<?= $trCode ?>" rows="3"><?= h(implode("\n", careers_parse_lines($trCur['benefits'] ?? []))) ?></textarea>
          </label>
        </div>
        <?php endforeach; ?>
      </details>

      <div class="bar">
        <button type="submit" class="btn"><?= aico('check') ?> Enregistrer l’offre</button>
        <a class="btn alt" href="/admin/careers.php?tab=offers">Annuler</a>
        <?php if ($editSlug !== ''): ?>
        <a class="btn alt" href="/carrieres/<?= h($editOffer['slug']) ?>" target="_blank" rel="noopener" style="margin-left:auto"><?= aico('ext') ?> Prévisualiser sur le site</a>
        <?php endif; ?>
      </div>
    </form>

  <?php else: ?>
    <!-- LISTE DES OFFRES D'EMPLOI -->
    <div class="card">
      <div class="ch">
        <h2>Postes configurés (<?= count($allOffers) ?>)</h2>
        <div class="bar" style="margin:0">
          <form method="post" action="/admin/careers.php?tab=offers" style="display:inline">
            <input type="hidden" name="csrf" value="<?= csrf() ?>">
            <input type="hidden" name="action" value="seed_offers">
            <button type="submit" class="btn alt sm" title="Réimporter les offres types éventuellement supprimées">Importer offres types</button>
          </form>
          <a class="btn sm" href="/admin/careers.php?tab=offers&new=1"><?= aico('plus') ?> Nouvelle offre d’emploi</a>
        </div>
      </div>

      <table>
        <thead>
          <tr>
            <th>Poste &amp; Référence</th>
            <th>Pôle</th>
            <th>Conditions (Lieu · Contrat · Rythme)</th>
            <th>Candidatures</th>
            <th>Statut</th>
            <th style="text-align:right">Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($allOffers as $of):
            $candCount = (int)($byOffer[$of['slug']] ?? 0);
          ?>
          <tr>
            <td>
              <b><a href="/admin/careers.php?tab=offers&edit=<?= rawurlencode($of['slug']) ?>"><?= h($of['title']) ?></a></b>
              <?php if (!empty($of['is_featured'])): ?><span class="tag t-info" style="margin-left:.35rem">À la une</span><?php endif; ?>
              <br>
              <small class="mut"><?= $of['reference'] !== '' ? h($of['reference']).' · ' : '' ?><code>/carrieres/<?= h($of['slug']) ?></code></small>
            </td>
            <td><?= h($of['department']) ?></td>
            <td>
              <?= h($of['contract_type']) ?> · <?= h($of['location']) ?><br>
              <small class="mut"><?= h($of['work_hours']) ?> · <?= h($of['remote_policy']) ?> · <?= h($of['salary']) ?></small>
            </td>
            <td>
              <a href="/admin/careers.php?tab=applications&offer=<?= rawurlencode($of['slug']) ?>" style="font-weight:700;text-decoration:none">
                <?= $candCount ?> candidature<?= $candCount > 1 ? 's' : '' ?>
              </a>
            </td>
            <td>
              <span class="tag <?= h($offerStatusTags[$of['status']] ?? '') ?>">
                <?= h($offerStatusLabels[$of['status']] ?? $of['status']) ?>
              </span>
            </td>
            <td style="text-align:right;white-space:nowrap">
              <a class="btn alt sm" href="/carrieres/<?= h($of['slug']) ?>" target="_blank" rel="noopener" title="Voir l’offre en ligne"><?= aico('ext') ?></a>
              <a class="btn alt sm" href="/admin/careers.php?tab=offers&edit=<?= rawurlencode($of['slug']) ?>" title="Modifier"><?= aico('edit') ?></a>
              <form method="post" action="/admin/careers.php?tab=offers" style="display:inline" onsubmit="return confirm('Supprimer définitivement cette offre d’emploi ?');">
                <input type="hidden" name="csrf" value="<?= csrf() ?>">
                <input type="hidden" name="action" value="delete_offer">
                <input type="hidden" name="slug" value="<?= h($of['slug']) ?>">
                <button type="submit" class="btn red sm" title="Supprimer"><?= aico('trash') ?></button>
              </form>
            </td>
          </tr>
          <?php endforeach; ?>
          <?php if (!$allOffers): ?>
          <tr><td colspan="6" class="mut">Aucune offre d’emploi configurée. Cliquez sur « Nouvelle offre d’emploi » ou « Importer offres types ».</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>

<?php else: ?>

  <?php
  // =========================================================================
  // ONGLET CANDIDATURES REÇUES
  // =========================================================================
  $curStatus = isset($_GET['s']) && is_scalar($_GET['s']) ? (string)$_GET['s'] : 'all';
  $curOffer  = isset($_GET['offer']) && is_scalar($_GET['offer']) ? (string)$_GET['offer'] : 'all';
  $curQ      = isset($_GET['q']) && is_scalar($_GET['q']) ? trim((string)$_GET['q']) : '';
  $viewId    = isset($_GET['view']) ? (int)$_GET['view'] : 0;

  $apps = careers_applications_list([
    'status'     => $curStatus,
    'offer_slug' => $curOffer,
    'q'          => $curQ,
  ]);
  ?>

  <!-- Filtres par statut -->
  <div class="seg">
    <a class="<?= $curStatus === 'all' ? 'on' : '' ?>"
       href="/admin/careers.php?tab=applications&s=all&offer=<?= rawurlencode($curOffer) ?>">
      Toutes <b><?= (int)$appCounts['all'] ?></b>
    </a>
    <?php foreach ($statusLabels as $stK => $stL): ?>
    <a class="<?= $curStatus === $stK ? 'on' : '' ?>"
       href="/admin/careers.php?tab=applications&s=<?= rawurlencode($stK) ?>&offer=<?= rawurlencode($curOffer) ?>">
      <?= h($stL) ?> <b><?= (int)($appCounts[$stK] ?? 0) ?></b>
    </a>
    <?php endforeach; ?>
  </div>

  <!-- Barre de filtre par offre + recherche + export CSV -->
  <div class="card" style="margin-bottom:1.2rem">
    <form method="get" action="/admin/careers.php" class="row" style="align-items:end;margin:0">
      <input type="hidden" name="tab" value="applications">
      <input type="hidden" name="s" value="<?= h($curStatus) ?>">
      <div>
        <label style="margin-top:0">Filtrer par offre d’emploi
          <select name="offer">
            <option value="all">Toutes les offres d’emploi</option>
            <?php foreach ($allOffers as $of): ?>
            <option value="<?= h($of['slug']) ?>" <?= $curOffer === $of['slug'] ? 'selected' : '' ?>>
              <?= h($of['title']) ?> (<?= (int)($byOffer[$of['slug']] ?? 0) ?>)
            </option>
            <?php endforeach; ?>
          </select>
        </label>
      </div>
      <div>
        <label style="margin-top:0">Rechercher un candidat (nom, e-mail, téléphone, réf.)
          <input type="search" name="q" value="<?= h($curQ) ?>" placeholder="Ex. : Dupont, @gmail.com, CAND-...">
        </label>
      </div>
      <div class="bar" style="margin:0;grid-column:1/-1;border-top:0;padding-top:.2rem">
        <button type="submit" class="btn sm"><?= aico('search') ?> Filtrer</button>
        <?php if ($curOffer !== 'all' || $curQ !== '' || $curStatus !== 'all'): ?>
        <a class="btn alt sm" href="/admin/careers.php?tab=applications">Réinitialiser</a>
        <?php endif; ?>
        <a class="btn alt sm" style="margin-left:auto"
           href="/admin/careers.php?export_csv=1&s=<?= rawurlencode($curStatus) ?>&offer=<?= rawurlencode($curOffer) ?>">
          <?= aico('down') ?> Exporter en CSV (<?= count($apps) ?>)
        </a>
      </div>
    </form>
  </div>

  <!-- Liste détaillée des candidatures -->
  <div class="card">
    <div class="ch">
      <h2>Dossiers de candidature (<?= count($apps) ?>)</h2>
      <small class="mut">Notifications envoyées à <b><?= h(CAREERS_RECRUITMENT_EMAIL) ?></b> · Accusés envoyés depuis <b><?= h(CAREERS_NOREPLY_EMAIL) ?></b></small>
    </div>

    <?php if (!$apps): ?>
      <p class="mut" style="margin:0">Aucune candidature ne correspond aux filtres sélectionnés.</p>
    <?php else: ?>
      <table data-nofilter>
        <thead>
          <tr>
            <th>Candidat</th>
            <th>Poste détecté</th>
            <th>CV</th>
            <th>Date</th>
            <th>Statut &amp; Suivi RH</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($apps as $a):
            $aid     = (int)$a['id'];
            $st      = (string)($a['status'] ?? 'new');
            $isOpen  = ($viewId === $aid);
            $fullNom = trim(($a['civility'] ? $a['civility'].' ' : '').$a['first_name'].' '.$a['last_name']);
          ?>
          <tr>
            <td>
              <b><?= h($fullNom) ?></b>
              <small class="mut" style="display:block"><?= h((string)$a['reference']) ?></small>
              <a href="mailto:<?= h((string)$a['email']) ?>"><?= h((string)$a['email']) ?></a><br>
              <a href="tel:<?= h((string)$a['phone']) ?>" class="mut" style="text-decoration:none"><?= h((string)$a['phone']) ?></a>
            </td>
            <td>
              <b><?= h((string)$a['offer_title']) ?></b>
              <?php if (!empty($a['offer_ref'])): ?><br><small class="mut">Réf. <?= h((string)$a['offer_ref']) ?></small><?php endif; ?>
              <br><a href="/carrieres/<?= h((string)$a['offer_slug']) ?>" target="_blank" rel="noopener" style="font-size:.82rem">Voir l’offre ↗</a>
            </td>
            <td style="white-space:nowrap">
              <a class="btn alt sm" href="/admin/careers.php?download_cv=<?= $aid ?>">
                <?= aico('down') ?> Télécharger le CV
              </a>
              <small class="mut" style="display:block;margin-top:.25rem">
                <?= h((string)$a['cv_original_name']) ?> (<?= h(careers_format_bytes((int)($a['cv_size'] ?? 0))) ?>)
              </small>
            </td>
            <td class="mut" style="white-space:nowrap">
              <?= h(date('d/m/Y H:i', strtotime((string)$a['created_at']) ?: time())) ?>
              <small style="display:block;margin-top:.25rem">
                RH: <?= !empty($a['admin_mail_sent']) ? '✓' : '—' ?> · Candidat: <?= !empty($a['candidate_mail_sent']) ? '✓' : '—' ?>
              </small>
            </td>
            <td>
              <details class="dd" <?= $isOpen ? 'open' : '' ?>>
                <summary style="cursor:pointer;list-style:none;display:inline-flex;align-items:center;gap:.5rem">
                  <span class="tag <?= h($statusTags[$st] ?? '') ?>"><?= h($statusLabels[$st] ?? $st) ?></span>
                  <span class="btn alt sm">Gérer / Notes</span>
                </summary>

                <div style="margin-top:.85rem;padding:1rem;border-radius:12px;background:var(--surface2);border:1px solid var(--line)">
                  <?php if (trim((string)($a['message'] ?? '')) !== ''): ?>
                  <div class="msg">
                    <b style="display:block;font-size:.8rem;color:var(--ac);margin-bottom:.25rem">Message / Lien profil du candidat :</b>
                    <?= nl2br(h((string)$a['message'])) ?>
                  </div>
                  <?php endif; ?>

                  <form method="post" action="/admin/careers.php?tab=applications">
                    <input type="hidden" name="csrf" value="<?= csrf() ?>">
                    <input type="hidden" name="action" value="update_application">
                    <input type="hidden" name="app_id" value="<?= $aid ?>">
                    <input type="hidden" name="return_s" value="<?= h($curStatus) ?>">
                    <input type="hidden" name="return_offer" value="<?= h($curOffer) ?>">

                    <label style="margin-top:0">Statut du dossier
                      <select name="status">
                        <?php foreach ($statusLabels as $sKey => $sLbl): ?>
                        <option value="<?= h($sKey) ?>" <?= $st === $sKey ? 'selected' : '' ?>><?= h($sLbl) ?></option>
                        <?php endforeach; ?>
                      </select>
                    </label>

                    <label>Notes d’entretien / RH internes
                      <textarea name="internal_notes" rows="3" placeholder="Compte-rendu d’appel, prétentions salariales, disponibilité…"><?= h((string)($a['internal_notes'] ?? '')) ?></textarea>
                    </label>

                    <div class="bar" style="margin-top:.8rem">
                      <button type="submit" class="btn sm"><?= aico('check') ?> Enregistrer</button>
                      <a class="btn alt sm" href="mailto:<?= h((string)$a['email']) ?>?subject=<?= rawurlencode('Votre candidature chez Prime Vision Solutions — '.$a['offer_title']) ?>">
                        <?= aico('mail') ?> Répondre au candidat
                      </a>
                    </div>
                  </form>

                  <form method="post" action="/admin/careers.php?tab=applications" style="margin-top:.6rem"
                        onsubmit="return confirm('Supprimer définitivement cette candidature et son fichier CV ?');">
                    <input type="hidden" name="csrf" value="<?= csrf() ?>">
                    <input type="hidden" name="action" value="delete_application">
                    <input type="hidden" name="app_id" value="<?= $aid ?>">
                    <button type="submit" class="btn red sm"><?= aico('trash') ?> Supprimer le dossier &amp; CV (RGPD)</button>
                  </form>
                </div>
              </details>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    <?php endif; ?>
  </div>

<?php endif; ?>

<?php foot(); ?>
