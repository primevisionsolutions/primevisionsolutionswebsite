<?php

declare(strict_types=1);

namespace App\Chatbot\Contract;

use App\Chatbot\Dto\KnowledgeDocument;

/**
 * Contenu publié qu'un module confie à la mémoire du chatbot.
 */
interface KnowledgeSourceInterface
{
    /**
     * @return iterable<KnowledgeDocument>
     */
    public function documents(string $locale): iterable;
}
