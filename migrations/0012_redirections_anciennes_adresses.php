<?php

declare(strict_types=1);

return [
    "INSERT IGNORE INTO redirect (from_path, to_path, status_code, created_at, updated_at) VALUES
        ('/agence-web-paris', '/creation-site-web', 301, UTC_TIMESTAMP(), UTC_TIMESTAMP()),
        ('/creation-site-internet-architecte', '/creation-site-web', 301, UTC_TIMESTAMP(), UTC_TIMESTAMP()),
        ('/creation-site-internet-restaurant', '/creation-site-web', 301, UTC_TIMESTAMP(), UTC_TIMESTAMP()),
        ('/chatbot-ia-garage-automobile', '/chatbot-ia-et-automatisation', 301, UTC_TIMESTAMP(), UTC_TIMESTAMP()),
        ('/logiciel-sur-mesure-cabinet-medical', '/application-sur-mesure', 301, UTC_TIMESTAMP(), UTC_TIMESTAMP()),
        ('/blog/combien-coute-chatbot-ia-pme', '/chatbot-ia-et-automatisation', 301, UTC_TIMESTAMP(), UTC_TIMESTAMP()),
        ('/blog/flutter-ou-react-native-application-mobile', '/developpement-application-mobile-ios-android', 301, UTC_TIMESTAMP(), UTC_TIMESTAMP()),
        ('/blog/site-vitrine-ou-site-ecommerce', '/creation-boutique-en-ligne', 301, UTC_TIMESTAMP(), UTC_TIMESTAMP()),
        ('/blog/wordpress-ou-site-sur-mesure-pme', '/creation-site-web', 301, UTC_TIMESTAMP(), UTC_TIMESTAMP())",
];
