<?php
declare(strict_types=1);

// Moteur hybride Guidé + RAG local (100 % gratuit, auto-hébergé en PHP, 0 facturation ni clé API externe).
// Indexe en temps réel les données du site dans la langue active (FR / EN) : catalogue & tarifs, FAQ,
// articles de blog, réalisations, pages éditoriales et informations officielles Prime Vision Solutions.

/** @deprecated Utiliser \App\Chatbot\RagEngine::norm(). */
function pvs_rag_norm(string $s): string  { return \App\Chatbot\RagEngine::norm($s); }

/** @deprecated Utiliser \App\Chatbot\RagEngine::stem(). */
function pvs_rag_stem(string $w): string  { return \App\Chatbot\RagEngine::stem($w); }

/** @deprecated Utiliser \App\Chatbot\RagEngine::tokens(). */
function pvs_rag_tokens(string $text): array  { return \App\Chatbot\RagEngine::tokens($text); }

/** @deprecated Utiliser \App\Chatbot\RagEngine::detectService(). */
function pvs_rag_detect_service(string $norm, ?string $fallback = null): ?string  { return \App\Chatbot\RagEngine::detectService($norm, $fallback); }

/** @deprecated Utiliser \App\Chatbot\RagEngine::corpus(). */
function pvs_rag_corpus(array $services, array $slugs, array $tarifs, array $faq, string $lang = 'fr'): array  { return \App\Chatbot\RagEngine::corpus($services, $slugs, $tarifs, $faq, $lang); }

/** @deprecated Utiliser \App\Chatbot\RagEngine::answer(). */
function pvs_rag_answer(string $question, ?string $contextService, array $services, array $slugs, array $tarifs, array $faq): array  { return \App\Chatbot\RagEngine::answer($question, $contextService, $services, $slugs, $tarifs, $faq); }
