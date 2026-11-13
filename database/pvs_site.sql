-- Prime Vision Solutions : schéma initial MySQL/MariaDB
-- Importer dans la base créée depuis le panneau IONOS.
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS=0;
CREATE TABLE IF NOT EXISTS cms_records (
 record_key VARCHAR(220) NOT NULL PRIMARY KEY,
 record_value LONGTEXT NOT NULL,
 updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS admin_users (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 first_name VARCHAR(100) NOT NULL DEFAULT '',
 last_name VARCHAR(100) NOT NULL DEFAULT '',
 name VARCHAR(190) NOT NULL DEFAULT '',
 email VARCHAR(190) NOT NULL UNIQUE,
 password_hash VARCHAR(255) NOT NULL,
 role ENUM('super_admin','editor') NOT NULL DEFAULT 'super_admin',
 is_active TINYINT(1) NOT NULL DEFAULT 1,
 last_login_at DATETIME NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS media (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, original_name VARCHAR(255) NOT NULL, stored_name VARCHAR(255) NOT NULL UNIQUE,
 storage_path VARCHAR(500) NOT NULL, mime_type VARCHAR(100) NOT NULL, size_bytes BIGINT UNSIGNED NOT NULL DEFAULT 0,
 alt_text VARCHAR(255) NOT NULL DEFAULT '', created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS contact_requests (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, name VARCHAR(190) NOT NULL, email VARCHAR(254) NOT NULL, phone VARCHAR(50) NULL,
 company VARCHAR(190) NULL, subject VARCHAR(255) NULL, message TEXT NOT NULL, service_code VARCHAR(60) NULL,
 status ENUM('new','in_progress','quote_sent','won','lost','spam','closed') NOT NULL DEFAULT 'new',
 consent_at DATETIME NULL, internal_notes TEXT NULL, created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 INDEX idx_requests_status_date(status,created_at), INDEX idx_requests_email(email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS audit_logs (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, admin_email VARCHAR(190) NULL, action VARCHAR(100) NOT NULL,
 entity_type VARCHAR(80) NULL, entity_key VARCHAR(220) NULL, details JSON NULL, created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 INDEX idx_audit_created(created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS site_languages (
 code VARCHAR(10) NOT NULL PRIMARY KEY,
 label VARCHAR(80) NOT NULL,
 native_label VARCHAR(80) NOT NULL,
 flag_code VARCHAR(10) NOT NULL DEFAULT '',
 is_default TINYINT(1) NOT NULL DEFAULT 0,
 is_active TINYINT(1) NOT NULL DEFAULT 0,
 is_indexable TINYINT(1) NOT NULL DEFAULT 0,
 sort_order INT NOT NULL DEFAULT 10,
 updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS site_texts (
 text_key VARCHAR(190) NOT NULL,
 lang_code VARCHAR(10) NOT NULL,
 text_value MEDIUMTEXT NOT NULL,
 updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 PRIMARY KEY (text_key, lang_code),
 INDEX idx_site_texts_lang (lang_code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS site_article_translations (
 entity_type ENUM('article','page','realisation') NOT NULL DEFAULT 'article',
 slug VARCHAR(120) NOT NULL,
 lang_code VARCHAR(10) NOT NULL,
 payload LONGTEXT NOT NULL,
 updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 PRIMARY KEY (entity_type, slug, lang_code),
 INDEX idx_art_trans_lang (lang_code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS career_offers (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
 slug VARCHAR(120) NOT NULL,
 reference VARCHAR(40) NOT NULL DEFAULT '',
 title VARCHAR(180) NOT NULL,
 department VARCHAR(90) NOT NULL DEFAULT 'Ingénierie & Tech',
 contract_type VARCHAR(60) NOT NULL DEFAULT 'CDI',
 location VARCHAR(120) NOT NULL DEFAULT 'Paris (75008)',
 remote_policy VARCHAR(100) NOT NULL DEFAULT 'Télétravail possible',
 work_hours VARCHAR(60) NOT NULL DEFAULT '35h / semaine',
 salary VARCHAR(140) NOT NULL DEFAULT 'Selon l’expérience',
 experience VARCHAR(90) NOT NULL DEFAULT '',
 skills VARCHAR(450) NOT NULL DEFAULT '',
 summary VARCHAR(360) NOT NULL DEFAULT '',
 description MEDIUMTEXT NOT NULL,
 missions_json TEXT NOT NULL,
 profile_json TEXT NOT NULL,
 benefits_json TEXT NOT NULL,
 translations_json LONGTEXT DEFAULT NULL,
 is_featured TINYINT(1) NOT NULL DEFAULT 0,
 status ENUM('published','draft','closed') NOT NULL DEFAULT 'published',
 published_at DATE NOT NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 PRIMARY KEY (id),
 UNIQUE KEY uq_career_offers_slug (slug),
 KEY idx_career_offers_status_pub (status, published_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS career_applications (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
 reference VARCHAR(40) NOT NULL,
 offer_id BIGINT UNSIGNED DEFAULT NULL,
 offer_slug VARCHAR(120) NOT NULL,
 offer_title VARCHAR(180) NOT NULL,
 offer_ref VARCHAR(40) NOT NULL DEFAULT '',
 civility VARCHAR(12) NOT NULL DEFAULT '',
 last_name VARCHAR(100) NOT NULL,
 first_name VARCHAR(100) NOT NULL,
 email VARCHAR(254) NOT NULL,
 phone VARCHAR(50) NOT NULL,
 message TEXT DEFAULT NULL,
 cv_original_name VARCHAR(255) NOT NULL,
 cv_stored_name VARCHAR(255) NOT NULL,
 cv_mime VARCHAR(120) NOT NULL,
 cv_size INT UNSIGNED NOT NULL DEFAULT 0,
 lang_code VARCHAR(10) NOT NULL DEFAULT 'fr',
 status ENUM('new','shortlisted','interview','offer','hired','rejected','spam') NOT NULL DEFAULT 'new',
 internal_notes TEXT DEFAULT NULL,
 admin_mail_sent TINYINT(1) NOT NULL DEFAULT 0,
 candidate_mail_sent TINYINT(1) NOT NULL DEFAULT 0,
 consent_at DATETIME DEFAULT NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 PRIMARY KEY (id),
 UNIQUE KEY uq_career_app_ref (reference),
 KEY idx_career_app_offer (offer_slug, created_at),
 KEY idx_career_app_status (status, created_at),
 KEY idx_career_app_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SET FOREIGN_KEY_CHECKS=1;

INSERT INTO site_languages (code, label, native_label, flag_code, is_default, is_active, sort_order) VALUES
('fr', 'Français', 'Français', 'fr', 1, 1, 1)
ON DUPLICATE KEY UPDATE label=VALUES(label), is_default=1, is_active=1;

-- Le compte administrateur n'est volontairement pas importé : créez-en un nouveau via /admin/setup.php.
INSERT INTO cms_records (record_key,record_value) VALUES
('settings','{"email":"contact@primevisionsolutions.fr","phone":"","street":"25 rue de Ponthieu","city":"75008 Paris, France","facebook":"https://www.facebook.com/primevisionsolutions.fr","instagram":"https://www.instagram.com/prime_vision_solutions","linkedin":"https://www.linkedin.com/company/prime-vision-solutions-france","schema_address":true,"show_clients":false,"show_reassurance":true,"show_prototype_notice":true}'),
('clients','{"enabled":false,"title":"Ils nous font confiance","items":[{"id":"d40bc18f","name":"Atelier Noyau","url":"","logo":"c-d40bc18f.png"},{"id":"c26ec430","name":"Ligne Volume","url":"","logo":"c-c26ec430.png"},{"id":"1bc27104","name":"Permis Horizon","url":"","logo":"c-1bc27104.png"},{"id":"7c018ec7","name":"Les petits nuages","url":"","logo":"c-7c018ec7.png"},{"id":"97bd7fea","name":"Cabinet Verne","url":"","logo":"c-97bd7fea.png"},{"id":"9cd671f2","name":"Nova forma","url":"","logo":"c-9cd671f2.png"},{"id":"a352d38f","name":"Batirive","url":"","logo":"c-a352d38f.png"},{"id":"835c8e01","name":"Serein Santé","url":"","logo":"c-835c8e01.png"},{"id":"d643e36a","name":"Comptoir local","url":"","logo":"c-d643e36a.png"},{"id":"2cfc4b40","name":"Atelier eclat","url":"","logo":"c-2cfc4b40.png"}]}'),
('hidden','["optimiser-vos-videos"]'),
('legacy:catalog.json','{"services":{"web":["Sites web","Un site qui présente votre activité et déclenche des demandes de contact.",["Design sur mesure, pensé pour le mobile","Textes rédigés avec vous","Référencement de base (SEO)","Formulaire de contact et statistiques"]],"app":["Applications sur mesure","Un outil à votre image pour remplacer tableurs et tâches manuelles.",["Applications métiers et espaces clients","Tableaux de bord","Comptes et droits d’accès","Connexion à vos outils existants"]],"shop":["Boutiques en ligne","Un parcours d’achat simple, du catalogue au paiement.",["Catalogue et fiches produits","Paiement en ligne sécurisé","Livraisons et codes promo","Gestion des commandes"]],"mobile":["Applications mobiles iOS & Android","Des applications mobiles fluides (iOS, Android et cross-plateforme) publiées sur les stores.",["Développement iOS, Android & cross-plateforme","Notifications push et mode hors-ligne","API sécurisée et espace d’administration","Publication App Store & Google Play accompagnée"]],"ai":["Assistants IA et automatisation","Des assistants qui répondent à vos clients et des tâches qui se font toutes seules.",["Chatbot pour votre site","Assistant connecté à vos documents","Automatisation de tâches répétitives","Transmission à un humain si besoin"]],"data":["Data Science & Ingénierie des données","Analyse, intégration multi-sources, pipelines de données et modèles prédictifs pour piloter votre activité.",["Tableaux de bord décisionnels (BI) temps réel","Intégration & pipelines de données (ETL / API)","Entrepôt de données centralisé et gouvernance","Data Science, prévisions et Machine Learning"]],"ux":["Design d’interface","Des écrans clairs, validés sur maquette avant d’écrire une ligne de code.",["Audit de votre existant","Maquettes et prototypes cliquables","Charte graphique digitale","Bibliothèque de composants"]],"maint":["Maintenance et évolution","Un suivi régulier pour garder vos outils rapides, sûrs et à jour.",["Mises à jour et sécurité","Sauvegardes","Surveillance de disponibilité","Modifications et évolutions"]]},"slugs":{"web":"creation-site-web","shop":"creation-boutique-en-ligne","app":"application-sur-mesure","mobile":"developpement-application-mobile-ios-android","ai":"chatbot-ia-et-automatisation","data":"analyse-ingenierie-donnees-data-science","ux":"design-ui-ux","maint":"maintenance-site-web"},"tarifs":{"web":["",[["Essentiel",790,"1 à 2 semaines",["Site d’une page, adapté au mobile","Formulaire de contact","Mise en ligne et nom de domaine"]],["Professionnel",1490,"3 à 4 semaines",["Jusqu’à 6 pages sur mesure","Rédaction accompagnée et SEO de base","Statistiques de visites"],1],["Sur mesure",2900,"5 à 8 semaines",["Fonctionnalités spécifiques","Blog ou espace client","Optimisation avancée des performances"]]]],"app":["",[["Prototype",2900,"3 à 5 semaines",["Cadrage et maquettes cliquables","Premier module fonctionnel","Code source livré"]],["Application",7900,"2 à 4 mois",["Application complète","Comptes et droits utilisateurs","Tableau de bord"],1],["Plateforme",14900,"4 à 6 mois",["Architecture évolutive","Intégrations avec vos outils","Formation de vos équipes"]]]],"shop":["",[["Démarrage",1900,"3 à 4 semaines",["Jusqu’à 50 produits","Paiement en ligne sécurisé","Gestion des commandes"]],["Complète",3900,"5 à 7 semaines",["Catalogue illimité","Livraisons et codes promo","E-mails de commande"],1],["Avancée",6900,"8 à 12 semaines",["Connexion à votre logiciel de gestion","Parcours de commande sur mesure","Suivi des performances"]]]],"mobile":["",[["MVP Cross-plateforme",3900,"4 à 6 semaines",["Socle unique iOS & Android (Flutter / React Native)","Jusqu’à 8 écrans clés, comptes et authentification","Accompagnement publication App Store & Google Play"]],["Application Complète",7900,"2 à 3 mois",["Parcours iOS & Android complet, push & mode hors-ligne","API métier sécurisée et back-office d’administration","Caméra, géolocalisation, QR code ou paiement mobile"],1],["Écosystème Natif / Avancé",14900,"3 à 5 mois",["Architecture haute performance (Swift/Kotlin ou hybride)","Synchronisation temps réel, ERP/CRM, IoT ou IA embarquée","Tests automatisés et accompagnement post-lancement"]]]],"ai":["",[["Chatbot",990,"1 à 2 semaines",["Réponses à vos questions fréquentes","Intégré à votre site","Historique des conversations"]],["Assistant connecté",2490,"3 à 5 semaines",["Connecté à vos documents et outils","Prise de rendez-vous et demandes de devis","Passage de relais à un humain"],1],["Automatisation",1500,"2 à 6 semaines",["Tâches répétitives automatisées","Connexion entre vos logiciels","Suivi et alertes"]]]],"data":["",[["Audit Data & BI",1900,"2 à 3 semaines",["Audit, nettoyage et structuration de vos données","Connexion de 1 à 3 sources (CRM, ERP, e-commerce)","Tableau de bord décisionnel interactif (KPIs temps réel)"]],["Ingénierie & ETL",4500,"4 à 6 semaines",["Pipelines ETL automatisés et réconciliation multi-sources","Entrepôt de données centralisé (Data Warehouse SQL/Cloud)","Contrôle qualité, conformité RGPD et alertes d’anomalies"],1],["Data Science & IA",8900,"6 à 10 semaines",["Modèles prédictifs sur mesure (ventes, stocks, scoring)","Mise en production API connectée à vos outils métiers","Documentation complète et transfert de compétences"]]]],"ux":["",[["Audit",690,"1 semaine",["Analyse de votre site ou application","Liste d’améliorations classées","Restitution commentée"]],["Maquettes",1900,"2 à 4 semaines",["Parcours et maquettes mobile et ordinateur","Prototype cliquable","Charte graphique de base"],1],["Design system",3900,"4 à 6 semaines",["Bibliothèque de composants","Documentation pour les développeurs","Accompagnement à l’intégration"]]]],"maint":["/mois",[["Essentiel",49,"",["Mises à jour de sécurité","Sauvegardes","Surveillance de disponibilité"]],["Équilibre",99,"",["Tout l’offre Essentiel","2 h de modifications par mois","Rapport mensuel"],1],["Premium",199,"",["Tout l’offre Équilibre","5 h de modifications par mois","Intervention prioritaire"]]]]},"projects":[],"faq":[["Les tarifs affichés sont-ils définitifs ?","Ce sont des prix de départ, hors taxes. Après un premier échange, vous recevez un devis écrit au prix exact, sans engagement."],["Combien de temps prend un projet ?","Chaque offre indique un délai indicatif. Le planning précis est confirmé dans le devis."],["Qui est propriétaire du site et du code ?","Vous. Le code, les contenus et les accès vous sont remis à la livraison."],["Que se passe-t-il après la mise en ligne ?","Vous pouvez gérer vous-même, ou nous confier la maintenance avec un forfait mensuel."],["Pouvez-vous reprendre un site existant ?","Oui. Nous commençons par un audit pour décider s’il vaut mieux l’améliorer ou le refaire."]]}')
ON DUPLICATE KEY UPDATE record_value=VALUES(record_value);
