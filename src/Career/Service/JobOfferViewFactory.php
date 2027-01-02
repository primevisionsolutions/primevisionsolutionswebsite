<?php

declare(strict_types=1);

namespace App\Career\Service;

use App\Account\Contract\CurrentAccountInterface;
use App\Career\Dto\JobOfferCard;
use App\Career\Dto\JobOfferView;
use App\Career\Entity\JobOffer;
use App\Career\Enum\JobOfferStatus;
use App\Career\Repository\JobOfferRepository;
use App\Career\Repository\PublishedJobOfferRepository;
use App\Content\Contract\ContentReaderInterface;
use App\Content\Contract\TokenReplacerInterface;
use App\Core\Http\HttpException;
use App\Shared\Text\ParisDate;

/**
 * Construit la vue complète d'une offre d'emploi (en ligne ou aperçu privé pour un compte connecté).
 */
final class JobOfferViewFactory
{
    public function __construct(
        private readonly JobOfferRepository $allOffers,
        private readonly PublishedJobOfferRepository $published,
        private readonly JobOfferDirectory $directory,
        private readonly CurrentAccountInterface $currentAccount,
        private readonly TokenReplacerInterface $tokens,
        private readonly ContentReaderInterface $content,
        private readonly ParisDate $dates,
    ) {
    }

    public function resolveForGet(string $slug, string $locale): JobOfferView|string
    {
        $offer = $this->allOffers->findBySlug($slug);
        if ($offer === null) {
            throw new HttpException(404, 'Offre introuvable.');
        }
        if ($offer->status === JobOfferStatus::Closed) {
            return 'closed';
        }

        $isPreview = false;
        if (!$this->isOnline($offer)) {
            if ($this->currentAccount->account() === null) {
                throw new HttpException(404, 'Offre introuvable.');
            }
            $isPreview = true;
        }

        return $this->buildView($offer, $locale, $isPreview);
    }

    /** Vue d'une offre en ligne, déjà vérifiée par l'appelant. */
    public function viewFor(JobOffer $offer, string $locale): JobOfferView
    {
        return $this->buildView($offer, $locale, false);
    }

    public function isOnline(JobOffer $offer): bool
    {
        if ($offer->status !== JobOfferStatus::Published || $offer->publishedAt === null) {
            return false;
        }
        $timestamp = strtotime($offer->publishedAt . ' UTC');

        return $timestamp !== false && $timestamp <= time();
    }

    private function buildView(JobOffer $offer, string $locale, bool $isPreview): JobOfferView
    {
        $row = $this->published->findTranslationWithFallback($offer->id, $locale);
        if ($row === null) {
            throw new HttpException(404, 'Offre introuvable.');
        }

        [$titleMain, $titleSuffix] = $this->directory->splitTitle(trim((string) ($row['title'] ?? '')));
        $department = trim((string) ($row['department'] ?? ''));
        $contractType = trim((string) ($row['contract_type'] ?? ''));
        $location = $this->directory->formatLocationParts((string) ($row['location'] ?? ''));
        $skills = $this->directory->parseSkills((string) ($row['skills'] ?? $offer->skills));
        [$otherOffers, $allOffersLabel] = $this->buildOthers($offer->id, $department);

        return new JobOfferView(
            id: $offer->id,
            slug: $offer->slug,
            url: '/carrieres/' . $offer->slug,
            department: $department,
            titleMain: $titleMain,
            titleSuffix: $titleSuffix,
            titlePlain: $titleMain,
            summary: $this->tokens->replace(trim((string) ($row['summary'] ?? ''))),
            seoTitle: $this->nullableString($row['seo_title'] ?? null),
            isIndexable: $offer->isIndexable,
            isPreview: $isPreview,
            publishedAtIso: $this->dates->toIsoDate($offer->publishedAt),
            contractType: $contractType,
            contractHoursLine: $this->buildContractHours($contractType, trim((string) ($row['work_hours'] ?? '')), $locale),
            locationMain: $location['main'],
            locationSup: $location['sup'],
            remotePolicy: trim((string) ($row['remote_policy'] ?? '')),
            experience: trim((string) ($row['experience'] ?? '')),
            salary: trim((string) ($row['salary'] ?? '')),
            reference: trim($offer->reference),
            formSubtitleLine: $this->buildFormSubtitle($contractType, trim((string) ($row['location'] ?? '')), trim($offer->reference), $locale),
            descriptionHtml: $this->tokens->replace(trim((string) ($row['description_html'] ?? ''))),
            missions: $this->decodeList($row['missions_json'] ?? null),
            profile: $this->decodeList($row['profile_json'] ?? null),
            benefits: $this->decodeList($row['benefits_json'] ?? null),
            toolsLine: $skills !== [] ? implode(', ', $skills) . '.' : '',
            otherOffers: $otherOffers,
            allOffersLabel: $allOffersLabel,
        );
    }

    private function buildContractHours(string $contractType, string $workHours, string $locale): string
    {
        $suffix = $this->content->text('offre.encadre.par_semaine', $locale);
        $alreadyHasUnit = mb_stripos($workHours, 'semaine') !== false
            || mb_stripos($workHours, 'week') !== false
            || mb_stripos($workHours, 'settimana') !== false
            || ($suffix !== '' && mb_stripos($workHours, $suffix) !== false);
        if ($workHours !== '' && !$alreadyHasUnit) {
            $workHours .= ' ' . $suffix;
        }

        return implode(', ', array_filter([$contractType, $workHours], static fn (string $v): bool => $v !== ''));
    }

    private function buildFormSubtitle(string $contractType, string $location, string $reference, string $locale): string
    {
        $parts = [];
        if ($contractType !== '') {
            $isParis = str_starts_with(mb_strtolower($location, 'UTF-8'), 'paris');
            $parts[] = $isParis ? $contractType . ' ' . $this->content->text('offre.formulaire.sous_titre_paris', $locale) : $contractType;
        }
        if ($reference !== '') {
            $parts[] = $this->content->text('offre.formulaire.sous_titre_ref', $locale) . ' ' . $reference;
        }

        return implode(', ', $parts);
    }

    /**
     * @return list<string>
     */
    private function decodeList(mixed $json): array
    {
        if (!is_string($json) || trim($json) === '') {
            return [];
        }
        $decoded = json_decode($json, true);
        if (!is_array($decoded)) {
            return [];
        }

        $items = [];
        foreach ($decoded as $item) {
            $text = $this->tokens->replace(trim((string) $item));
            if ($text !== '') {
                $items[] = $text;
            }
        }

        return $items;
    }

    /**
     * @return array{0: list<JobOfferCard>, 1: string}
     */
    private function buildOthers(int $currentId, string $department): array
    {
        $all = $this->directory->cards();
        $sameDept = [];
        $others = [];
        foreach ($all as $card) {
            if ($card->id === $currentId) {
                continue;
            }
            if ($department !== '' && $card->department === $department) {
                $sameDept[] = $card;
            } else {
                $others[] = $card;
            }
        }

        return [array_slice(array_merge($sameDept, $others), 0, 3), $this->directory->countLabel(count($all))];
    }

    private function nullableString(mixed $value): ?string
    {
        $text = trim((string) ($value ?? ''));

        return $text !== '' ? $text : null;
    }
}
