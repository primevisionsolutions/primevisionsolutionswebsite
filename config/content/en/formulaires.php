<?php

declare(strict_types=1);

return [
    'confirmations' => [
        'demande_simple' => 'Your enquiry has been sent. We will reply by email.',
        'demande_reference' => 'Your enquiry has been sent. Reference: {ref}. We will reply by email.',
        'candidature_reference' => 'Your application has been sent. Reference: {ref}. A confirmation email is on its way.',
        'newsletter' => 'Check your inbox: a link will confirm your subscription.',
        'audit_termine' => 'Analysis complete.',
        'pdf_telecharge' => 'Your PDF has been downloaded.',
    ],
    'erreurs' => [
        'echec_envoi' => 'Sending failed. Please try again, or call us on [contact:telephone].',
        'trop_envois' => 'You have sent several requests. Please try again in a few minutes.',
        'session_expiree' => 'The page was left open too long. Please reload it and send again.',
        'nom' => 'Please enter your name.',
        'email' => 'Please enter a valid email address.',
        'projet_court' => 'Please describe your project in a few words (at least 10 characters).',
        'projet_long' => 'Your message is too long (3,000 characters maximum).',
        'consentement' => 'Please tick the box to accept the processing of your enquiry.',
        'verification' => 'Anti-spam verification failed. Please reload the page and try again.',
    ],
    'demande_page' => [
        'titre' => 'Tell us about your project',
        'sous_titre' => 'A few lines are enough. We will get back to you with specific questions.',
        'nom' => 'Your name',
        'email' => 'Your email',
        'projet' => 'Your project',
        'consentement' => 'I agree that my details may be used to respond to my enquiry.',
        'bouton' => 'Send my enquiry',
    ],
    'demande_contact' => [
        'service' => 'Choose a service to continue. If unsure, pick the last option.',
        'message' => 'Please describe your project in a sentence or two.',
        'site' => 'Please enter a valid address, for example https://www.mysite.com.',
        'nom' => 'Please enter your name.',
        'email' => 'Please check your email. Example: name@company.com',
        'tel' => 'Please enter a valid phone number (digits, spaces, + . - ( ) only).',
        'consentement' => 'Please tick this box so we can reply to you.',
    ],
    'candidature' => [
        'prenom' => 'Please enter your first name.',
        'nom' => 'Please enter your last name.',
        'email' => 'Please check your email. Example: name@company.com',
        'telephone' => 'Please enter a valid phone number (digits, spaces, + . - ( ) only).',
        'message' => 'Your message is too long (2,500 characters maximum).',
        'cv_absent' => 'Please attach your CV.',
        'cv_format' => 'This format is not accepted. Please choose a PDF, DOC or DOCX file.',
        'cv_taille' => 'This file exceeds 5 MB. Please choose a smaller version.',
        'cv_recu' => 'Your CV could not be received. Please select it again.',
        'consentement' => 'Please tick this box so we can review your application.',
    ],
];
