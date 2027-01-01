<?php

declare(strict_types=1);

namespace App\Career\Service;

use App\Career\Contract\CvStorageInterface;
use App\Career\Dto\ApplicationInput;
use App\Career\Entity\JobOffer;
use App\Career\Enum\ApplicationStatus;
use App\Career\Repository\JobApplicationRepository;
use App\Shared\Reference\ReferenceGenerator;
use DateTimeImmutable;
use DateTimeZone;
use Throwable;

/**
 * Stocke le CV, enregistre la candidature avec une référence unique puis envoie les deux e-mails.
 */
final class ApplicationRecorder
{
    public function __construct(
        private readonly CvStorageInterface $cvStorage,
        private readonly JobApplicationRepository $applications,
        private readonly ApplicationMailer $mailer,
        private readonly ReferenceGenerator $references,
    ) {
    }

    public function record(JobOffer $offer, string $offerTitle, ApplicationInput $input): string
    {
        $nowUtc = new DateTimeImmutable('now', new DateTimeZone('UTC'));
        $storedName = $this->cvStorage->store($input->cvTmpPath, $input->cvExtension);

        try {
            $reference = $this->uniqueReference($nowUtc);
            $id = $this->applications->insert([
                'reference' => $reference,
                'offer_id' => $offer->id,
                'offer_title' => $offerTitle,
                'offer_ref' => $offer->reference !== '' ? $offer->reference : null,
                'civility' => $input->civility,
                'first_name' => $input->firstName,
                'last_name' => $input->lastName,
                'email' => $input->email,
                'phone' => $input->phone,
                'message' => $input->message,
                'cv_stored_name' => $storedName,
                'cv_original_name' => $input->cvOriginalName,
                'cv_mime' => $input->cvMime,
                'cv_size' => $input->cvSize,
                'status' => ApplicationStatus::New->value,
                'consent_at' => $nowUtc->format('Y-m-d H:i:s'),
            ]);
        } catch (Throwable $exception) {
            $this->cvStorage->delete($storedName);
            throw $exception;
        }

        $application = $this->applications->findById($id);
        if ($application !== null) {
            $this->applications->markAdminMailSent($id, $this->mailer->sendTeamNotification($application));
            $this->applications->markCandidateMailSent($id, $this->mailer->sendCandidateConfirmation($application));
        }

        return $reference;
    }

    private function uniqueReference(DateTimeImmutable $now): string
    {
        for ($attempt = 0; $attempt < 10; $attempt++) {
            $candidate = $this->references->generate('CAND', $now);
            if (!$this->applications->referenceExists($candidate)) {
                return $candidate;
            }
        }

        return $this->references->generate('CAND', $now);
    }
}
