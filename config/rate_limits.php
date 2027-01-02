<?php

declare(strict_types=1);

return [
    'login_ip' => ['max' => 5, 'window' => 900],
    'login_account' => ['max' => 10, 'window' => 900],
    'contact_session' => ['max' => 6, 'window' => 600],
    'contact_ip' => ['max' => 6, 'window' => 600],
    'estimate_lead_session' => ['max' => 6, 'window' => 3600],
    'estimate_lead_ip' => ['max' => 8, 'window' => 3600],
    'audit_lead_session' => ['max' => 6, 'window' => 3600],
    'audit_lead_ip' => ['max' => 8, 'window' => 3600],
    'atelier_lead_session' => ['max' => 8, 'window' => 3600],
    'atelier_lead_ip' => ['max' => 10, 'window' => 3600],
    'estimate_pdf_session' => ['max' => 25, 'window' => 600],
    'estimate_pdf_ip' => ['max' => 35, 'window' => 600],
    'audit_pdf_session' => ['max' => 25, 'window' => 600],
    'audit_pdf_ip' => ['max' => 35, 'window' => 600],
    'audit_run_ip' => ['max' => 15, 'window' => 300],
    'career_apply_session' => ['max' => 6, 'window' => 900],
    'career_apply_ip' => ['max' => 6, 'window' => 900],
    'newsletter_session' => ['max' => 5, 'window' => 3600],
    'newsletter_ip' => ['max' => 8, 'window' => 3600],
];
