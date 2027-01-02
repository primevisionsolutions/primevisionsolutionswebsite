<?php

declare(strict_types=1);

namespace App\Media\Controller\Admin;

use App\Activity\Contract\ActivityLoggerInterface;
use App\Core\Http\JsonResponse;
use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Media\Contract\MediaStorageInterface;
use App\Shared\Http\RequestInput;
use App\Shared\Text\AdminTranslations;
use Throwable;

/**
 * Reçoit le téléversement d'une image depuis l'éditeur et renvoie ses métadonnées en JSON.
 */
final class MediaController
{
    /** @var list<string> */
    private const array ALLOWED_LOCALES = ['fr', 'en', 'it'];

    public function __construct(
        private readonly MediaStorageInterface $storage,
        private readonly ActivityLoggerInterface $activity,
        private readonly RequestInput $input,
        private readonly AdminTranslations $translations,
    ) {
    }

    public function upload(Request $request): Response
    {
        $file = $request->file('file');
        if ($file === null || !$file->isValid()) {
            return $this->error('admin.media.error.file');
        }

        $alt = trim($this->input->postString($request, 'alt'));
        if ($alt === '') {
            return $this->error('admin.media.error.alt_required');
        }

        $locale = strtolower(trim($this->input->postString($request, 'locale')));
        if (!in_array($locale, self::ALLOWED_LOCALES, true)) {
            $locale = 'fr';
        }

        try {
            $media = $this->storage->store($file, $locale, $alt);
        } catch (Throwable) {
            return $this->error('admin.media.error.upload_failed');
        }

        $this->activity->log('media.upload', (string) $media->id, ['locale' => $locale]);

        return new JsonResponse([
            'ok' => true,
            'id' => $media->id,
            'path' => $media->path,
            'url' => '/media/' . ltrim($media->path, '/'),
            'alt' => $alt,
            'width' => $media->width,
            'height' => $media->height,
        ], 201);
    }

    private function error(string $messageKey): Response
    {
        return new JsonResponse([
            'ok' => false,
            'error' => $this->translations->get($messageKey),
        ], 422);
    }
}
