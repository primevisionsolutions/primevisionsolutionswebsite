<?php

declare(strict_types=1);

namespace App\Seo\StructuredData;

/**
 * Décrit une offre d'emploi. Le salaire, saisi en texte libre (« Selon l'expérience »), n'est jamais annoncé.
 */
final readonly class JobPostingSchema implements SchemaInterface
{
    public function __construct(
        private string $pageUrl,
        private string $homeUrl,
        private string $title,
        private string $descriptionHtml,
        private string $publishedAt,
        private string $reference,
        private string $contractType,
        private PostalAddressSchema $address,
    ) {
    }

    public function toArray(): array
    {
        $posting = [
            '@type' => 'JobPosting',
            '@id' => $this->pageUrl . '#job',
            'title' => $this->title,
            'description' => $this->descriptionHtml,
            'hiringOrganization' => ['@type' => 'Organization', 'name' => OrganizationSchema::NAME, 'sameAs' => $this->homeUrl],
            'jobLocation' => ['@type' => 'Place', 'address' => $this->address->toArray()],
        ];
        if ($this->publishedAt !== '') {
            $posting['datePosted'] = $this->publishedAt;
        }
        if ($this->reference !== '') {
            $posting['identifier'] = ['@type' => 'PropertyValue', 'name' => OrganizationSchema::NAME, 'value' => $this->reference];
        }
        if (($employmentType = $this->employmentType()) !== null) {
            $posting['employmentType'] = $employmentType;
        }

        return $posting;
    }

    private function employmentType(): ?string
    {
        return match (mb_strtolower(trim($this->contractType), 'UTF-8')) {
            'cdi' => 'FULL_TIME',
            'cdd' => 'TEMPORARY',
            'stage' => 'INTERN',
            default => null,
        };
    }
}
