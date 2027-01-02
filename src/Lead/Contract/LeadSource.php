<?php

declare(strict_types=1);

namespace App\Lead\Contract;

/**
 * Sources possibles d'une demande enregistrée dans le module Lead.
 */
enum LeadSource: string
{
    case Contact = 'contact';
    case Page = 'page';
    case Estimate = 'estimate';
    case Audit = 'audit';
    case StyleConfig = 'style_config';
    case MobileSim = 'mobile_sim';
    case DemoIa = 'demo_ia';
    case Chatbot = 'chatbot';
}
