<?php

declare(strict_types=1);

namespace App\Estimate\Controller\Site;

use App\Content\Contract\ContentReaderInterface;
use App\Content\Contract\TokenReplacerInterface;
use App\Core\Http\JsonResponse;
use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Core\Log\Logger;
use App\Core\Security\RateLimiter;
use App\Core\Session\Session;
use App\Estimate\Form\EstimateLeadForm;
use App\Estimate\Service\EstimateCalculator;
use App\Estimate\Service\EstimatePdf;
use App\Localization\Contract\LocaleProviderInterface;
use App\Shared\Security\ClientKey;
use Throwable;

/**
 * Génère et renvoie le PDF récapitulatif d'une estimation recalculée par le serveur (POST /simulateur-pdf).
 */
final class EstimatePdfController
{
    private const int MAX_BODY_BYTES = 131072;

    public function __construct(
        private readonly EstimateCalculator $calculator,
        private readonly EstimatePdf $pdf,
        private readonly RateLimiter $rateLimiter,
        private readonly ClientKey $clientKey,
        private readonly ContentReaderInterface $content,
        private readonly TokenReplacerInterface $tokens,
        private readonly LocaleProviderInterface $locales,
        private readonly Session $session,
        private readonly Logger $logger,
    ) {
    }

    public function download(Request $request): Response
    {
        $locale = $this->locales->current();
        if ($this->isBodyTooLarge($request)) {
            return $this->error($this->tokens->replace($this->content->text('formulaires.erreurs.echec_envoi', $locale)), 413);
        }

        $sessionKey = $this->clientKey->fromSession($this->session->id(), 'estimate_pdf');
        $ipKey = $this->clientKey->fromIp($request->ip(), 'estimate_pdf');
        if (
            !$this->rateLimiter->consume('estimate_pdf_session', $sessionKey)
            || !$this->rateLimiter->consume('estimate_pdf_ip', $ipKey)
        ) {
            return $this->error($this->content->text('formulaires.erreurs.trop_envois', $locale), 429);
        }

        $input = EstimateLeadForm::readEstimateInput($request);
        if ($input === null) {
            return $this->error($this->tokens->replace($this->content->text('formulaires.erreurs.echec_envoi', $locale)), 422);
        }

        try {
            $result = $this->calculator->calculate($input, $locale);
            $file = $this->pdf->generate($result, $locale);
        } catch (Throwable $exception) {
            $this->logger->error('Échec de génération du PDF d’estimation.', ['class' => $exception::class]);

            return $this->error($this->tokens->replace($this->content->text('formulaires.erreurs.echec_envoi', $locale)), 500);
        }

        return new Response(
            content: $file['bytes'],
            statusCode: 200,
            headers: [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'attachment; filename="' . $file['filename'] . '"',
                'Cache-Control' => 'private, no-store',
                'X-Content-Type-Options' => 'nosniff',
            ],
        );
    }

    private function isBodyTooLarge(Request $request): bool
    {
        $length = (int) ($request->header('content-length') ?? '0');

        return $length > self::MAX_BODY_BYTES || strlen($request->body()) > self::MAX_BODY_BYTES;
    }

    private function error(string $message, int $statusCode): Response
    {
        return (new JsonResponse(['ok' => false, 'message' => $message], $statusCode))
            ->withHeader('Cache-Control', 'private, no-store');
    }
}
