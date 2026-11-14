<?php

declare(strict_types=1);

namespace App\Chatbot;

require_once \dirname(__DIR__, 2).'/Cms/chatbot-rag.php'; // constantes et façades historiques

/**
 * Bibliothèque migrée depuis src/Cms/chatbot-rag.php (les fonctions historiques restent disponibles comme façades).
 */
final class RagEngine
{
    public static function norm(string $s): string
    {
        $s = html_entity_decode(strip_tags($s), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $s = mb_strtolower($s, 'UTF-8');
        $s = strtr($s, [
            'à' => 'a','â' => 'a','ä' => 'a','á' => 'a',
            'é' => 'e','è' => 'e','ê' => 'e','ë' => 'e',
            'ì' => 'i','î' => 'i','ï' => 'i','í' => 'i',
            'ò' => 'o','ô' => 'o','ö' => 'o','ó' => 'o',
            'ù' => 'u','û' => 'u','ü' => 'u','ú' => 'u',
            'ç' => 'c','œ' => 'oe','æ' => 'ae',
            '’' => ' ','\'' => ' ','-' => ' ','/' => ' ',
        ]);
        $s = (string) preg_replace('/[^a-z0-9€$]+/u', ' ', $s);
        return trim((string) preg_replace('/\s+/', ' ', $s));
    }

    public static function stem(string $w): string
    {
        $len = strlen($w);
        if ($len <= 3) {
            return $w;
        }
        foreach (['issements','issement','isations','isation','ements','ement','ations','ation','ateurs','ateur','trices','trice','ences','ence','iques','ique','euses','euse','ables','able','aires','aire','ings','ing','ments','ment','nesses','ness'] as $suf) {
            $sl = strlen($suf);
            if ($len > $sl + 2 && str_ends_with($w, $suf)) {
                return substr($w, 0, -$sl);
            }
        }
        if ($len > 4 && str_ends_with($w, 'aux')) {
            return substr($w, 0, -3).'al';
        }
        if ($len > 4 && str_ends_with($w, 'ies')) {
            return substr($w, 0, -3).'y';
        }
        if ($len > 4 && (str_ends_with($w, 'er') || str_ends_with($w, 'ir') || str_ends_with($w, 'es') || str_ends_with($w, 'ed'))) {
            return substr($w, 0, -2);
        }
        if ($len > 3 && (str_ends_with($w, 's') || str_ends_with($w, 'x') || str_ends_with($w, 'e'))) {
            return substr($w, 0, -1);
        }
        return $w;
    }

    /** @return list<string> */
    public static function tokens(string $text): array
    {
        static $stop = [
            // FR
            'le' => 1,'la' => 1,'les' => 1,'un' => 1,'une' => 1,'des' => 1,'du' => 1,'de' => 1,'au' => 1,'aux' => 1,'ce' => 1,'cet' => 1,'cette' => 1,'ces' => 1,
            'mon' => 1,'ton' => 1,'son' => 1,'ma' => 1,'ta' => 1,'sa' => 1,'mes' => 1,'tes' => 1,'ses' => 1,'notre' => 1,'votre' => 1,'nos' => 1,'vos' => 1,'leur' => 1,'leurs' => 1,
            'je' => 1,'tu' => 1,'il' => 1,'elle' => 1,'on' => 1,'nous' => 1,'vous' => 1,'ils' => 1,'elles' => 1,'moi' => 1,'toi' => 1,'soi' => 1,'qui' => 1,'que' => 1,'quoi' => 1,
            'dont' => 1,'ou' => 1,'et' => 1,'mais' => 1,'donc' => 1,'or' => 1,'ni' => 1,'car' => 1,'dans' => 1,'sur' => 1,'sous' => 1,'avec' => 1,'sans' => 1,'pour' => 1,'par' => 1,
            'en' => 1,'vers' => 1,'chez' => 1,'entre' => 1,'est' => 1,'sont' => 1,'etre' => 1,'avoir' => 1,'ai' => 1,'as' => 1,'avez' => 1,'ont' => 1,'fait' => 1,'faire' => 1,
            'peut' => 1,'peux' => 1,'pouvez' => 1,'voudrais' => 1,'veux' => 1,'voulez' => 1,'aimerais' => 1,'souhaite' => 1,'souhaitez' => 1,'bonjour' => 1,'salut' => 1,
            'bonsoir' => 1,'svp' => 1,'stp' => 1,'merci' => 1,'plus' => 1,'tres' => 1,'tout' => 1,'tous' => 1,'toute' => 1,'toutes' => 1,'comme' => 1,'aussi' => 1,'bien' => 1,
            'comment' => 1,'quel' => 1,'quelle' => 1,'quels' => 1,'quelles' => 1,'estce' => 1,'ya' => 1,'ca' => 1,'cela' => 1,'cest' => 1,
            // EN
            'the' => 1,'an' => 1,'and' => 1,'or' => 1,'but' => 1,'for' => 1,'nor' => 1,'so' => 1,'yet' => 1,'in' => 1,'on' => 1,'at' => 1,'to' => 1,'from' => 1,'by' => 1,'with' => 1,
            'about' => 1,'into' => 1,'of' => 1,'is' => 1,'are' => 1,'was' => 1,'were' => 1,'be' => 1,'been' => 1,'do' => 1,'does' => 1,'did' => 1,'have' => 1,'has' => 1,'had' => 1,
            'can' => 1,'could' => 1,'would' => 1,'should' => 1,'will' => 1,'my' => 1,'your' => 1,'our' => 1,'their' => 1,'you' => 1,'we' => 1,'they' => 1,'it' => 1,'this' => 1,
            'that' => 1,'these' => 1,'those' => 1,'what' => 1,'how' => 1,'when' => 1,'where' => 1,'which' => 1,'who' => 1,'hello' => 1,'hi' => 1,'hey' => 1,'please' => 1,'thanks' => 1,
            'need' => 1,'want' => 1,'like' => 1,'looking' => 1,'get' => 1,'make' => 1,'much' => 1,'many' => 1,
            // IT
            'il' => 1,'lo' => 1,'gli' => 1,'uno' => 1,'una' => 1,'dei' => 1,'degli' => 1,'delle' => 1,'del' => 1,'dello' => 1,'della' => 1,'nel' => 1,'nello' => 1,'nella' => 1,
            'nei' => 1,'negli' => 1,'nelle' => 1,'sul' => 1,'sulla' => 1,'sui' => 1,'sulle' => 1,'con' => 1,'per' => 1,'tra' => 1,'fra' => 1,'che' => 1,'chi' => 1,'cosa' => 1,
            'come' => 1,'dove' => 1,'quando' => 1,'quale' => 1,'quali' => 1,'quanto' => 1,'quanta' => 1,'quanti' => 1,'quante' => 1,'sono' => 1,'siamo' => 1,'siete' => 1,
            'avete' => 1,'abbiamo' => 1,'fare' => 1,'fatto' => 1,'posso' => 1,'potete' => 1,'vorrei' => 1,'voglio' => 1,'volevo' => 1,'buongiorno' => 1,'buonasera' => 1,
            'ciao' => 1,'salve' => 1,'grazie' => 1,'perche' => 1,'anche' => 1,'molto' => 1,'piu' => 1,'tutto' => 1,'tutti' => 1,'mio' => 1,'mia' => 1,'nostro' => 1,'nostra' => 1,'vostro' => 1,'vostra' => 1,
        ];
        static $typoDict = [
            'tarif','prix','price','pricing','prezzo','prezzi','devis','quote','preventivo','delai','timeline','tempi','site','website','sito','vitrine','vetrina','boutique','ecommerce','negozio','application','software','applicazione',
            'logiciel','gestionale','mobile','android','iphone','donnees','data','dati','chatbot','automation','automatisation','automazione','design','maquette','mockup','maintenance','manutenzione','securite','security','sicurezza',
            'referencement','contact','contatto','projet','project','progetto','realisation','portfolio',
        ];
        $norm = self::norm($text);
        if ($norm === '') {
            return [];
        }
        $raw = explode(' ', $norm);
        $out = [];
        foreach ($raw as $w) {
            if ($w === '' || isset($stop[$w]) || (strlen($w) < 2 && $w !== '€')) {
                continue;
            }
            if (strlen($w) >= 5 && !ctype_digit($w)) {
                foreach ($typoDict as $cand) {
                    if (abs(strlen($w) - strlen($cand)) <= 2 && levenshtein($w, $cand) === 1) {
                        $w = $cand;
                        break;
                    }
                }
            }
            $out[] = self::stem($w);
        }
        // Expansion sémantique métier multilingue (FR + EN + IT -> concepts communs)
        $joined = ' '.$norm.' ';
        $syn = [
            'tarif'      => ['prix','cout','coute','combien','budget','factur','forfait','cher','euro','€','offre','formule','price','pricing','cost','how much','rate','package','quote','fee','prezzo','prezzi','costo','costa','preventivo','pacchetto','listino'],
            'delai'      => ['temps','duree','semaine','mois','rapid','urgent','livraison','quand','planning','timeline','how long','duration','week','month','delivery','turnaround','deadline','tempi','tempistica','durata','settimana','settimane','mese','mesi','consegna'],
            'boutiqu'    => ['ecommerce','e commerce','marchand','vendre','vente','panier','catalogue','stripe','paiement','shop','produit','online store','checkout','cart','product','sell online','negozio','vendere','carrello','catalogo','pagamento','prodotto','prodotti'],
            'site'       => ['vitrine','internet','web','landing','page','wordpress','refonte','website','showcase','redesign','corporate site','sito','vetrina','restyling','rifacimento'],
            'applic'     => ['appli','logiciel','saas','metier','outil','crm','erp','portail','intranet','tableur','excel','dashboard','web app','software','portal','spreadsheet','custom app','applicazione','applicativo','gestionale','portale','foglio'],
            'mobil'      => ['ios','iphone','ipad','android','flutter','react native','cross plateforme','cross platform','app store','google play','play store','smartphone','mobile app','app mobile'],
            'data'       => ['donnees','data science','ingenierie','etl','pipeline','warehouse','entrepot','bi','power bi','analytique','predictif','machine learning','kpi','analytics','business intelligence','forecast','dati','previsione','cruscotto'],
            'chatbot'    => ['ia','intelligence artificielle','assistant','bot','agent','automatis','rag','gpt','artificial intelligence','ai','workflow','automation','intelligenza artificiale','assistente','automazione'],
            'design'     => ['ux','ui','maquette','figma','prototype','ergonom','charte','interface','wireframe','mockup','usability','prototipo','interfaccia','usabilita'],
            'maintenanc' => ['securit','sauvegard','mise a jour','support','bug','panne','evolu','mensuel','devops','heberg','backup','security','update','monitoring','uptime','hosting','manutenzione','sicurezza','aggiornament','monitoraggio'],
            'referenc'   => ['seo','google','visibilite','trafic','mots cles','ranking','search engine','traffic','core web vitals','posizionamento','visibilita','traffico'],
            'propriet'   => ['code source','appartient','acces','liberte','otage','engagement','source code','own','ownership','lock in','belong','codice sorgente','proprieta','appartiene','vincolo'],
        ];
        foreach ($syn as $canonical => $triggers) {
            foreach ($triggers as $tr) {
                if (str_contains($joined, ' '.$tr) || str_contains($norm, $tr)) {
                    $out[] = $canonical;
                    break;
                }
            }
        }
        return array_values(array_unique($out));
    }

    public static function detectService(string $norm, ?string $fallback = null): ?string
    {
        $scores = ['web' => 0, 'shop' => 0, 'app' => 0, 'mobile' => 0, 'ai' => 0, 'data' => 0, 'ux' => 0, 'maint' => 0];
        $map = [
            'mobile' => ['application mobile' => 6,'appli mobile' => 6,'app mobile' => 6,'mobile app' => 6,'applicazione mobile' => 6,'ios' => 5,'iphone' => 5,'android' => 5,'flutter' => 5,'react native' => 5,'cross plateforme' => 5,'cross platform' => 5,'app store' => 5,'google play' => 5,'play store' => 5,'mobile' => 3,'smartphone' => 3],
            'data'  => ['data science' => 6,'ingenierie des donnees' => 6,'data engineering' => 6,'integration de donnees' => 6,'analyse de donnees' => 6,'data analytics' => 6,'analisi dati' => 6,'ingegneria dei dati' => 6,'etl' => 5,'pipeline' => 5,'data warehouse' => 5,'entrepot de donnees' => 5,'business intelligence' => 5,'power bi' => 5,'machine learning' => 5,'predictif' => 4,'predictive' => 4,'predittivo' => 4,'donnees' => 4,'data' => 4,'dati' => 4,'kpi' => 3],
            'shop'  => ['boutique' => 4,'online store' => 5,'online shop' => 5,'negozio online' => 5,'negozio' => 4,'ecommerce' => 5,'e commerce' => 5,'vendre en ligne' => 5,'sell online' => 5,'vendere online' => 5,'catalogue' => 3,'catalogo' => 3,'panier' => 4,'carrello' => 4,'checkout' => 4,'paiement en ligne' => 4,'pagamento online' => 4,'marchand' => 4,'shop' => 3,'produit' => 2,'prodotti' => 2],
            'ai'    => ['chatbot' => 5,'intelligence artificielle' => 5,'artificial intelligence' => 5,'intelligenza artificiale' => 5,'ia' => 4,'ai' => 4,'assistant' => 4,'assistente' => 4,'automatisation' => 5,'automation' => 5,'automazione' => 5,'automatiser' => 5,'automate' => 5,'automatizzare' => 5,'agent' => 3,'rag' => 4],
            'app'   => ['application' => 4,'applicazione' => 4,'web app' => 5,'custom software' => 5,'software su misura' => 5,'gestionale' => 5,'appli' => 3,'logiciel' => 5,'sur mesure' => 2,'su misura' => 2,'metier' => 3,'saas' => 4,'portail' => 4,'portale clienti' => 5,'client portal' => 5,'espace client' => 3,'tableur' => 4,'spreadsheet' => 4,'excel' => 4,'tableau de bord' => 3,'crm' => 3],
            'ux'    => ['ux' => 5,'ui' => 5,'maquette' => 5,'mockup' => 5,'wireframe' => 5,'prototype' => 4,'prototipo' => 5,'figma' => 4,'design system' => 5,'audit ergonomique' => 5,'audit ux' => 5,'usability' => 4,'usabilita' => 4,'ergonomie' => 4,'design' => 3,'charte' => 3],
            'maint' => ['maintenance' => 5,'manutenzione' => 5,'sauvegarde' => 4,'backup' => 4,'securite' => 3,'security' => 3,'sicurezza' => 3,'mise a jour' => 4,'aggiornamenti' => 4,'forfait mensuel' => 4,'monthly plan' => 4,'piano mensile' => 4,'panne' => 3,'devops' => 4,'disponibilite' => 3,'uptime' => 4],
            'web'   => ['site internet' => 5,'site vitrine' => 5,'site web' => 5,'sito web' => 5,'sito vetrina' => 5,'sito aziendale' => 5,'website' => 5,'showcase site' => 5,'creation de site' => 5,'realizzazione sito' => 5,'refonte' => 3,'redesign' => 3,'restyling' => 3,'seo' => 2,'referencement' => 2,'posizionamento' => 2,'site' => 2,'sito' => 2],
        ];
        $padded = ' '.$norm.' ';
        foreach ($map as $svc => $kws) {
            foreach ($kws as $kw => $pts) {
                if (str_contains($padded, ' '.$kw.' ') || str_contains($norm, $kw)) {
                    $scores[$svc] += $pts;
                }
            }
        }
        arsort($scores);
        $top = array_key_first($scores);
        if ($top !== null && $scores[$top] >= 2) {
            return $top;
        }
        return ($fallback !== null && isset($scores[$fallback])) ? $fallback : null;
    }

    /** @return array<int, array<string, mixed>> */
    public static function corpus(array $services, array $slugs, array $tarifs, array $faq, string $lang = 'fr'): array
    {
        $isEn = ($lang === 'en');
        $isIt = ($lang === 'it');
        $docs = [];
        $htSfx = $isEn ? 'ex-VAT' : ($isIt ? 'IVA escl.' : 'HT');
        $fmtPrice = static fn(int $n): string => (function_exists('euro') ? \App\Support\Format::euro($n) : number_format($n, 0, ',', ' ').' €').' '.$htSfx;

        // 1. Vue d'ensemble des 8 services et tarifs de départ
        $overviewLines = [];
        foreach ($services as $code => $s) {
            $firstOffer = $tarifs[$code][1][0] ?? null;
            $suf = (string) ($tarifs[$code][0] ?? '');
            $priceTxt = $firstOffer
              ? ($isEn ? 'from ' : ($isIt ? 'a partire da ' : 'à partir de ')).$fmtPrice((int) $firstOffer[1]).$suf
              : ($isEn ? 'custom quote' : ($isIt ? 'su preventivo' : 'sur devis'));
            $overviewLines[] = '• **'.$s[0].'** ('.$priceTxt.') : '.$s[1];
        }
        $svcCount = count($services);
        $docs[] = [
            'id'      => 'overview:services',
            'type'    => 'catalogue',
            'source'  => $isEn ? 'Catalog & Pricing' : ($isIt ? 'Catalogo & Prezzi' : 'Catalogue & Tarifs'),
            'service' => null,
            'title'   => $isEn ? "Our {$svcCount} digital specialties & starting prices" : ($isIt ? "Le nostre {$svcCount} competenze digitali e prezzi di partenza" : 'Nos '.$svcCount.' domaines d’expertise et tarifs de départ'),
            'url'     => '/services',
            'url_lbl' => $isEn ? 'Explore all our services' : ($isIt ? 'Esplora tutti i nostri servizi' : 'Explorer tous nos services'),
            'keywords' => 'services offres prestations catalogue que faites vous tarifs prix price pricing cost packages what do you do servizi prezzi listino cosa fate agence prime vision solutions mobile data science ios android',
            'text'    => $isEn
              ? "Prime Vision Solutions supports SMBs across {$svcCount} complementary specialties:\n".implode("\n", $overviewLines)."\nEvery project starts with a free discovery call and a detailed, no-obligation written quote."
              : ($isIt
                ? "Prime Vision Solutions affianca le PMI su {$svcCount} competenze digitali complementari:\n".implode("\n", $overviewLines)."\nOgni progetto inizia con un colloquio conoscitivo gratuito e un preventivo scritto dettagliato senza impegno."
                : "Prime Vision Solutions accompagne les TPE et PME sur {$svcCount} expertises complémentaires :\n".implode("\n", $overviewLines)."\nChaque projet débute par un cadrage gratuit et un devis écrit détaillé sans engagement."),
        ];

        $docs[] = [
            'id'      => 'tool:simulateur',
            'type'    => 'catalogue',
            'source'  => $isEn ? 'Budget Estimator' : ($isIt ? 'Simulatore di budget' : 'Simulateur de budget'),
            'service' => null,
            'title'   => $isEn ? 'Interactive Budget Estimator & PDF Quote Export' : ($isIt ? 'Simulatore interattivo di budget ed esportazione preventivo PDF' : 'Simulateur interactif de budget & export devis PDF'),
            'url'     => '/simulateur',
            'url_lbl' => $isEn ? 'Open budget estimator' : ($isIt ? 'Apri il simulatore di budget' : 'Ouvrir le simulateur de budget'),
            'keywords' => 'simulateur simulation estimer estimation calculer calculateur devis pdf telecharger en ligne temps reel simulator estimator calculator estimate quote simulatore stima calcolare preventivo',
            'text'    => $isEn
              ? "Estimate your project live on our **Interactive Budget Estimator** (`/simulateur`):\n• Pick your project type (website, e-commerce, iOS/Android mobile app, custom web app, Data Science & BI, AI chatbot) and desired add-ons.\n• View your instant **ex-VAT / incl.-VAT budget range** and **estimated timeline**.\n• **Download your branded PDF estimate** or forward it to our team in one click."
              : ($isIt
                ? "Puoi stimare il tuo progetto in tempo reale sul nostro **Simulatore interattivo di budget** (`/simulateur`):\n• Scegli il tipo di progetto (sito vetrina, e-commerce, app mobile iOS/Android, applicativo su misura, Data Science & BI, chatbot IA) e le opzioni.\n• Ottieni subito la **fascia di budget IVA escl. / IVA incl.** e la **tempistica stimata**.\n• **Scarica il preventivo estimativo in PDF** o invialo al nostro team in un clic."
                : "Vous pouvez estimer votre projet en direct sur notre **Simulateur interactif de budget** (`/simulateur`) :\n• Choisissez votre besoin (site vitrine, e-commerce, application mobile iOS/Android, application métier, Data Science & BI, chatbot IA) et vos options.\n• Obtenez immédiatement votre **fourchette budgétaire HT/TTC** et votre **délai estimatif**.\n• **Téléchargez votre devis estimatif en PDF** ou transmettez-le en un clic à notre équipe."),
        ];

        $docs[] = [
            'id'      => 'tool:simulateur-mobile',
            'type'    => 'catalogue',
            'source'  => $isEn ? 'Mobile App Simulator' : ($isIt ? 'Simulatore App Mobile' : 'Simulateur App Mobile'),
            'service' => 'mobile',
            'title'   => $isEn ? 'Interactive iOS, Android & Cross-Platform Mobile App Simulator' : ($isIt ? 'Simulatore visivo App Mobile iOS, Android & Cross-platform' : 'Simulateur visuel d’application mobile iOS, Android & Cross-plateforme'),
            'url'     => '/simulateur-mobile',
            'url_lbl' => $isEn ? 'Open mobile app simulator' : ($isIt ? 'Apri il simulatore mobile' : 'Ouvrir le simulateur d’app mobile'),
            'keywords' => 'simulateur mobile configurateur application ios iphone android flutter react native apercu ecran store budget mobile simulator simulatore app mobile',
            'text'    => $isEn
              ? "Try our **Live Mobile App Simulator** (`/simulateur-mobile`):\n• Choose your target stack (iOS + Android cross-platform Flutter/React Native, iOS only, Android only, or dual native Swift/Kotlin).\n• Toggle screens and native modules (push notifications, offline mode, camera/QR, GPS, Apple/Google Pay, API & back-office, store submission).\n• Preview your app live on a smartphone and see your real-time market budget and delivery schedule."
              : ($isIt
                ? "Prova il nostro **Simulatore live di App Mobile** (`/simulateur-mobile`):\n• Scegli la tecnologia (iOS + Android cross-platform Flutter/React Native, solo iOS, solo Android o doppio nativo Swift/Kotlin).\n• Attiva schermate e moduli nativi (notifiche push, modalità offline, fotocamera/QR, GPS, Apple/Google Pay, API & back-office, pubblicazione sugli store).\n• Visualizza l’anteprima dal vivo su smartphone e il budget di mercato IVA escl. in tempo reale."
                : "Testez notre **Simulateur visuel d’application mobile** (`/simulateur-mobile`) :\n• Choisissez la cible (iOS + Android cross-plateforme Flutter/React Native, iOS seul, Android seul ou double natif Swift/Kotlin).\n• Activez vos écrans et modules (notifications push, mode hors-ligne, caméra/QR, GPS, paiement Apple/Google Pay, API & back-office, publication stores).\n• Visualisez l’aperçu en direct sur smartphone et obtenez instantanément le budget HT marché et le planning de livraison."),
        ];

        // Carrières & offres d'emploi ouvertes
        require_once (\dirname(__DIR__, 2).'/Cms').'/careers.php';
        $openJobs = \App\Careers\CareerStore::offersPublished($lang);
        if ($openJobs) {
            $jobBullets = [];
            $jobCards   = [];
            foreach (array_slice($openJobs, 0, 7) as $jb) {
                $jobBullets[] = '• **'.$jb['title'].'** — '.$jb['contract_type'].' · '.$jb['location'].' · '.$jb['work_hours'].' · '.$jb['remote_policy'];
                $jobCards[]   = [
                    'title' => $jb['title'],
                    'meta'  => $jb['contract_type'].' · '.$jb['location'].' · '.$jb['remote_policy'],
                    'url'   => '/carrieres/'.$jb['slug'],
                ];
            }
            $docs[] = [
                'id'      => 'page:carrieres',
                'type'    => 'catalogue',
                'source'  => $isEn ? 'Careers & Recruitment' : ($isIt ? 'Carriere & Lavoro' : 'Carrières & Recrutement'),
                'service' => null,
                'title'   => $isEn ? 'Open Positions & Careers at Prime Vision Solutions (Paris)' : ($isIt ? 'Offerte di lavoro & Carriere in Prime Vision Solutions (Parigi)' : 'Offres d’emploi & Carrières chez Prime Vision Solutions (Paris)'),
                'url'     => '/carrieres',
                'url_lbl' => $isEn ? 'View open positions' : ($isIt ? 'Vedi le posizioni aperte' : 'Voir nos offres d’emploi'),
                'keywords' => 'carriere carrieres recrutement emploi offre offres poste postuler candidature cv cdi stage teletravail java angular php symfony designer commercial chef projet careers jobs hiring apply resume lavoro posizioni aperte candidarsi',
                'cards'   => $jobCards,
                'text'    => $isEn
                  ? "We are hiring in **Paris 8th** (35h/week, hybrid remote available, compensation based on experience). Current open roles on `/carrieres`:\n".implode("\n", $jobBullets)."\nClick any role on `/carrieres` to apply directly with your resume (PDF/DOC/DOCX)."
                  : ($isIt
                    ? "Assumiamo nella sede di **Parigi 8°** (35h/settimana, smart working possibile, retribuzione in base all’esperienza). Posizioni aperte su `/carrieres`:\n".implode("\n", $jobBullets)."\nVisita `/carrieres` per consultare i dettagli e inviare il tuo CV."
                    : "Nous recrutons à **Paris 8e** (rythme 35h/semaine, télétravail possible, rémunération selon l’expérience). Voici nos postes actuellement ouverts sur `/carrieres` :\n".implode("\n", $jobBullets)."\nRendez-vous sur `/carrieres` pour consulter le détail d’une offre et postuler en ligne avec votre CV."),
            ];
        }

        // 2. Fiches détaillées par service + grilles tarifaires + délais
        foreach ($services as $code => $s) {
            $url = '/'.($slugs[$code] ?? 'services');
            $suf = (string) ($tarifs[$code][0] ?? '');
            $offers = $tarifs[$code][1] ?? [];
            $offerBullets = [];
            $cards = [];
            foreach ($offers as $of) {
                if (!isset($of[0], $of[1])) {
                    continue;
                }
                $oName = (string) $of[0];
                $oPrice = $fmtPrice((int) $of[1]).$suf;
                $oDelay = trim((string) ($of[2] ?? ''));
                $oFeats = implode(', ', array_map('strval', $of[3] ?? []));
                $fromW = $isEn ? 'from' : ($isIt ? 'da' : 'dès');
                $delayW = $isEn ? 'Timeline: ' : ($isIt ? 'Tempistica: ' : 'Délai : ');
                $offerBullets[] = '• **'.$oName.'** — '.$fromW.' **'.$oPrice.'**'.($oDelay !== '' ? ' (*'.$oDelay.'*)' : '').' : '.$oFeats;
                $cards[] = [
                    'title' => $oName.' · '.$oPrice,
                    'meta'  => ($oDelay !== '' ? $delayW.$oDelay.' · ' : '').$oFeats,
                    'url'   => '/tarifs#'.$code,
                ];
            }
            $feats = implode(' · ', array_map('strval', $s[2] ?? []));
            $docs[] = [
                'id'      => 'service:'.$code,
                'type'    => 'service',
                'source'  => $isEn ? 'Service & Pricing' : ($isIt ? 'Servizio & Prezzi' : 'Service & Tarifs'),
                'service' => $code,
                'title'   => (string) $s[0],
                'url'     => $url,
                'url_lbl' => ($isEn ? 'View ' : ($isIt ? 'Vedi la pagina ' : 'Voir la page ')).$s[0],
                'cards'   => $cards,
                'keywords' => $s[0].' '.$s[1].' '.$feats.' tarif prix price cost timeline delai offre devis prezzo tempi preventivo '.$code,
                'text'    => $isEn
                  ? '**'.$s[0].'** — '.$s[1]."\nIncluded highlights: ".$feats.".\n\n**Indicative packages:**\n".implode("\n", $offerBullets)."\nAll starting prices are quoted excluding VAT; you receive an exact written quote before any commitment."
                  : ($isIt
                    ? '**'.$s[0].'** — '.$s[1]."\nCosa include: ".$feats.".\n\n**Pacchetti indicativi:**\n".implode("\n", $offerBullets)."\nTutti i prezzi sono espressi IVA esclusa; ricevi un preventivo scritto preciso prima di qualsiasi impegno."
                    : '**'.$s[0].'** — '.$s[1]."\nCe que cela inclut : ".$feats.".\n\n**Nos formules indicatives :**\n".implode("\n", $offerBullets)."\nLes tarifs sont affichés hors taxes ; un devis écrit précis vous est remis avant tout démarrage."),
            ];
        }

        // 3. Questions fréquentes (FAQ officielle du catalogue)
        foreach ($faq as $idx => $qa) {
            if (!isset($qa[0], $qa[1])) {
                continue;
            }
            $docs[] = [
                'id'      => 'faq:'.$idx,
                'type'    => 'faq',
                'source'  => $isEn ? 'Official FAQ' : ($isIt ? 'FAQ ufficiale' : 'FAQ officielle'),
                'service' => null,
                'title'   => (string) $qa[0],
                'url'     => '/tarifs',
                'url_lbl' => $isEn ? 'Browse pricing & FAQ' : ($isIt ? 'Consulta prezzi e FAQ' : 'Consulter les tarifs & FAQ'),
                'keywords' => $qa[0].' '.$qa[1],
                'text'    => '**'.$qa[0]."**\n".$qa[1],
            ];
        }

        // 4. Méthode de travail, propriété du code, localisation et engagements
        $docs[] = [
            'id'      => 'agency:method',
            'type'    => 'agency',
            'source'  => $isEn ? 'Prime Vision Process' : ($isIt ? 'Metodo Prime Vision' : 'Méthode Prime Vision'),
            'service' => null,
            'title'   => $isEn ? 'How does a project unfold with Prime Vision Solutions?' : ($isIt ? 'Come si svolge un progetto con Prime Vision Solutions?' : 'Comment se déroule un projet avec Prime Vision Solutions ?'),
            'url'     => '/about',
            'url_lbl' => $isEn ? 'Discover our approach' : ($isIt ? 'Scopri il nostro metodo' : 'Découvrir notre méthode'),
            'keywords' => 'methode etapes comment travaillez vous deroulement accompagnement interlocuteur validation paris process workflow steps how do you work metodo fasi come lavorate',
            'text'    => $isEn
              ? "Every project follows **5 structured milestones with a single dedicated contact**:\n• **1. Discovery & scoping** of your business goals and a clear, no-obligation written quote.\n• **2. UX/UI design** validated on clickable mockups before writing code.\n• **3. Iterative engineering** with regular live progress demos.\n• **4. QA, security & SEO** (mobile UX, Core Web Vitals speed, accessibility).\n• **5. Launch & 100% ownership handover** of your source code, content and hosting credentials."
              : ($isIt
                ? "Ogni progetto segue **5 fasi validate con un unico referente dedicato**:\n• **1. Ascolto e analisi** degli obiettivi di business con preventivo scritto chiaro e senza impegno.\n• **2. Design UX/UI** validato su mockup cliccabili prima di scrivere codice.\n• **3. Sviluppo su misura** per tappe con dimostrazioni regolari.\n• **4. Test, sicurezza e SEO** (resa mobile, velocità Core Web Vitals, accessibilità).\n• **5. Messa online e consegna al 100%** di codice sorgente, contenuti e credenziali."
                : "Chaque projet avance en **5 étapes validées avec un interlocuteur unique** :\n• **1. Écoute & cadrage** de vos objectifs métiers et rédaction d’un devis clair sans engagement.\n• **2. Conception UX/UI** sur maquettes cliquables avant d’écrire une ligne de code.\n• **3. Développement** par paliers avec démonstrations régulières.\n• **4. Tests, sécurité & SEO** (mobile, rapidité Core Web Vitals, accessibilité).\n• **5. Mise en ligne & remise intégrale** du code source, des contenus et de tous vos accès."),
        ];

        $contactParts = [($isEn ? 'Email: **' : ($isIt ? 'Email: **' : 'E-mail : **')).MAIL.'**'];
        if (PHONE !== '') {
            $contactParts[] = ($isEn ? 'Phone: **' : ($isIt ? 'Telefono: **' : 'Téléphone : **')).PHONE.'**';
        }
        $contactParts[] = ($isEn ? 'Office: **' : ($isIt ? 'Sede: **' : 'Adresse : **')).ADDR_STREET.', '.ADDR_CITY.'**';
        $docs[] = [
            'id'      => 'agency:contact',
            'type'    => 'contact',
            'source'  => $isEn ? 'Contact Details' : ($isIt ? 'Recapiti' : 'Coordonnées'),
            'service' => null,
            'title'   => $isEn ? 'Contact Prime Vision Solutions' : ($isIt ? 'Contatta Prime Vision Solutions' : 'Contacter Prime Vision Solutions'),
            'url'     => '/contact',
            'url_lbl' => $isEn ? 'Open quote request form' : ($isIt ? 'Apri il modulo preventivo' : 'Ouvrir le formulaire de devis'),
            'keywords' => 'contact joindre email mail telephone phone address adresse paris siege horaires parler humain expert rdv rendez vous call meeting contatto telefono sede appuntamento',
            'text'    => $isEn
              ? "You can reach us directly or request a callback right inside this assistant:\n• ".implode("\n• ", $contactParts)."\nOur team replies promptly with a free initial review of your project."
              : ($isIt
                ? "Puoi contattarci direttamente o richiedere di essere richiamato da questo assistente:\n• ".implode("\n• ", $contactParts)."\nIl nostro team risponde rapidamente con una prima analisi gratuita della tua esigenza."
                : "Vous pouvez nous joindre directement ou demander un rappel depuis cet assistant :\n• ".implode("\n• ", $contactParts)."\nNotre équipe répond rapidement avec une première analyse gratuite de votre besoin."),
        ];

        $docs[] = [
            'id'      => 'tool:audit',
            'type'    => 'tool',
            'source'  => $isEn ? 'Free Website Audit' : ($isIt ? 'Audit Gratuito' : 'Audit Gratuit'),
            'service' => 'web',
            'title'   => $isEn ? 'Instant Free Website Audit (/100 Score & PDF Report)' : ($isIt ? 'Audit Gratuito Istantaneo del Sito Web (Punteggio /100 & PDF)' : 'Outil d’Audit Gratuit Instantané de Site Web (Score /100 & PDF)'),
            'url'     => '/audit-gratuit',
            'url_lbl' => $isEn ? 'Run my free audit' : ($isIt ? 'Avvia il mio audit gratuito' : 'Lancer mon audit gratuit'),
            'keywords' => 'audit gratuit analyser mon site diagnostic seo vitesse performance securite https rgpd score rapport pdf refonte tester site free website audit speed check analizza sito velocita sicurezza',
            'text'    => $isEn
              ? "Scan your current website for free on our **Live Website Audit tool (`/audit-gratuit`)**:\n• **Live /100 score** across 5 pillars: Speed & TTFB, Google SEO, HTTPS/GDPR Security, Mobile & Accessibility, Conversion & AI readiness.\n• **Google & LinkedIn preview** + tech stack detection.\n• **Complimentary executive PDF report**."
              : ($isIt
                ? "Analizza gratuitamente il tuo sito attuale con il nostro **Strumento di Audit Istantaneo (`/audit-gratuit`)**:\n• **Punteggio /100 in tempo reale** su 5 pilastri: Velocità & TTFB, SEO Google, Sicurezza HTTPS/GDPR, Mobile & Accessibilità, Conversione & IA.\n• **Anteprima Google & LinkedIn** + rilevamento tecnologie.\n• **Report PDF esecutivo gratuito**."
                : "Testez gratuitement votre site actuel sur notre **Outil d’Audit Instantané (`/audit-gratuit`)** :\n• **Score sur 100 en direct** sur 5 piliers : Performance & TTFB, SEO Google, Sécurité HTTPS/RGPD, Mobile & Accessibilité, Conversion & IA.\n• **Aperçu Google & LinkedIn** + détection technologique.\n• **Rapport PDF exécutif offert** aux couleurs de Prime Vision Solutions."),
        ];

        $docs[] = [
            'id'      => 'tool:demo-ia',
            'type'    => 'tool',
            'source'  => $isEn ? 'AI Chatbot Demo' : ($isIt ? 'Demo Chatbot IA' : 'Démo Chatbot Métier'),
            'service' => 'ai',
            'title'   => $isEn ? 'Interactive Industry AI Chatbot Showroom (/demo-ia)' : ($isIt ? 'Showroom Interattivo Chatbot IA Settoriale (/demo-ia)' : 'Bac à sable Démo Chatbot IA Métier par secteur (/demo-ia)'),
            'url'     => '/demo-ia',
            'url_lbl' => $isEn ? 'Try the 4 industry chatbots' : ($isIt ? 'Prova i 4 chatbot settoriali' : 'Tester les 4 chatbots métiers'),
            'keywords' => 'demo chatbot ia tester assistant exemple btp artisan renovation architecte avocat conseil ecommerce boutique immobilier b2b qualification live demo edilizia studio consulenza',
            'text'    => $isEn
              ? "Live-test our **4 industry AI assistants on `/demo-ia`**:\n• **Renovation & Construction** (project scoping, surface area & postcode).\n• **Architecture, Legal & Advisory** (pre-qualification & slot booking).\n• **E-commerce Store** (24/7 parcel tracking & product recommendations).\n• **Real Estate & B2B Services** (team sizing & CRM routing)."
              : ($isIt
                ? "Prova dal vivo i nostri **4 assistenti IA settoriali su `/demo-ia`**:\n• **Edilizia & Ristrutturazioni** (qualificazione intervento, metratura e CAP).\n• **Studi di Architettura, Legali & Consulenza** (pre-qualificazione e fissaggio appuntamento).\n• **Negozio E-commerce** (tracking ordini 24/7 e consiglio prodotti).\n• **Immobiliare & Servizi B2B** (dimensionamento team e instradamento CRM)."
                : "Essayez en direct nos **4 assistants IA métiers sur `/demo-ia`** :\n• **Artisan / Rénovation BTP** (qualification chantier, surface & code postal).\n• **Cabinet d’architecte / Conseil / Avocat** (pré-qualification & prise de RDV).\n• **Boutique E-commerce** (suivi de colis 24h/24 & conseil produit).\n• **Immobilier / Services B2B** (qualification d’équipe & routage commercial)."),
        ];

        $docs[] = [
            'id'      => 'tool:style-config',
            'type'    => 'tool',
            'source'  => $isEn ? 'Website Style Studio' : ($isIt ? 'Configuratore di Stile' : 'Configurateur de Style'),
            'service' => 'ux',
            'title'   => $isEn ? 'Interactive Visual Style Configurator (/configurateur-style)' : ($isIt ? 'Configuratore visivo di stile per il tuo futuro sito (/configurateur-style)' : 'Configurateur visuel de style pour votre futur site (/configurateur-style)'),
            'url'     => '/configurateur-style',
            'url_lbl' => $isEn ? 'Design my website style' : ($isIt ? 'Personalizza lo stile del mio sito' : 'Composer le style de mon site'),
            'keywords' => 'configurateur style design maquette couleurs palette typographie ambiance minimaliste corporate tech artisanal apercu futur site style studio configurator configuratore colori font',
            'text'    => $isEn
              ? "Compose the visual direction of your future website for free on **`/configurateur-style`**:\n• Test 4 moods (*Minimalist*, *Corporate*, *Tech*, *Craft*), 8 color palettes and 4 font pairings.\n• Watch the **live desktop & mobile preview update instantly** with your company name and attach your style to your quote."
              : ($isIt
                ? "Componi gratuitamente l’identità visiva del tuo futuro sito su **`/configurateur-style`**:\n• Prova 4 atmosfere (*Minimalista*, *Corporate*, *Tech*, *Artigianale*), 8 palette colori e 4 abbinamenti tipografici.\n• Guarda **l’anteprima desktop e mobile aggiornarsi in tempo reale** con il nome della tua azienda e allegala al preventivo."
                : "Composez gratuitement l’identité visuelle de votre futur site sur **`/configurateur-style`** :\n• Testez 4 ambiances (*Minimaliste*, *Corporate*, *Tech*, *Artisanal*), 6 palettes de couleurs et 4 typographies.\n• Visualisez la **maquette miniature changer en temps réel** (ordinateur & mobile) à votre nom et joignez ce style à votre devis."),
        ];

        // 5. Articles de blog découpés par sections H2 (déjà localisés via blog_articles())
        if (function_exists('blog_articles')) {
            foreach (\App\Content\Blog::published() as $slug => $art) {
                $html = function_exists('blog_html') ? \App\Content\Blog::html($art, $tarifs, $slugs) : (string) ($art['body'] ?? '');
                $artTitle = (string) ($art['h1'] ?? $art['title'] ?? $slug);
                $artDesc  = (string) ($art['desc'] ?? '');
                $artSvc   = isset($art['service']) && isset($services[$art['service']]) ? (string) $art['service'] : null;
                $artKws   = implode(' ', (array) ($art['keywords'] ?? []));

                $leadMatch = [];
                $leadText = $artDesc;
                if (preg_match('~<p[^>]*>(.*?)</p>~is', $html, $leadMatch)) {
                    $pClean = trim((string) preg_replace('/\s+/', ' ', html_entity_decode(strip_tags($leadMatch[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8')));
                    if (mb_strlen($pClean) > 40) {
                        $leadText = $pClean;
                    }
                }
                $docs[] = [
                    'id'      => 'blog:'.$slug,
                    'type'    => 'blog',
                    'source'  => $isEn ? 'Blog Guide' : ($isIt ? 'Guida del blog' : 'Guide du blog'),
                    'service' => $artSvc,
                    'title'   => $artTitle,
                    'url'     => '/blog/'.$slug,
                    'url_lbl' => $isEn ? 'Read full article' : ($isIt ? 'Leggi l’articolo completo' : 'Lire l’article complet'),
                    'keywords' => $artTitle.' '.$artDesc.' '.$artKws,
                    'text'    => '**'.$artTitle."**\n".mb_strimwidth($leadText, 0, 380, '…'),
                ];

                $parts = preg_split('~<h2[^>]*>(.*?)</h2>~is', $html, -1, PREG_SPLIT_DELIM_CAPTURE);
                if (is_array($parts) && count($parts) >= 3) {
                    for ($i = 1, $n = count($parts); $i + 1 < $n; $i += 2) {
                        $h2 = trim(html_entity_decode(strip_tags($parts[$i]), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
                        $secRaw = trim((string) preg_replace('/\s+/', ' ', html_entity_decode(strip_tags($parts[$i + 1]), ENT_QUOTES | ENT_HTML5, 'UTF-8')));
                        if ($h2 === '' || mb_strlen($secRaw) < 45) {
                            continue;
                        }
                        $snippet = mb_strimwidth($secRaw, 0, 360, '…');
                        $docs[] = [
                            'id'      => 'blogsec:'.$slug.':'.$i,
                            'type'    => 'blog',
                            'source'  => ($isEn ? 'Guide · ' : ($isIt ? 'Guida · ' : 'Guide · ')).($art['cat'] ?? 'Blog'),
                            'service' => $artSvc,
                            'title'   => $h2,
                            'url'     => '/blog/'.$slug,
                            'url_lbl' => ($isEn ? 'Read in guide: ' : ($isIt ? 'Leggi nella guida: ' : 'Lire dans notre guide : ')).mb_strimwidth($artTitle, 0, 44, '…'),
                            'keywords' => $h2.' '.$artKws,
                            'text'    => '**'.$h2."**\n".$snippet,
                        ];
                    }
                }
            }
        }

        // 6. Réalisations / Portfolio public (déjà localisé via real_public())
        if (function_exists('real_public')) {
            $reals = \App\Content\Portfolio::published();
            if ($reals) {
                $rLines = [];
                foreach (array_slice($reals, 0, 5) as $r) {
                    $svcName = $services[$r['service']][0] ?? ($isEn ? 'Project' : ($isIt ? 'Progetto' : 'Projet'));
                    $rLines[] = '• **'.$r['title'].'** (*'.$svcName.($r['sector'] ? ' · '.$r['sector'] : '').'*) : '.mb_strimwidth((string) $r['summary'], 0, 120, '…');
                }
                $docs[] = [
                    'id'      => 'portfolio:all',
                    'type'    => 'portfolio',
                    'source'  => $isEn ? 'Portfolio Case Studies' : ($isIt ? 'Portfolio Progetti' : 'Portfolio Réalisations'),
                    'service' => null,
                    'title'   => $isEn ? 'Recent client projects' : ($isIt ? 'Esempi di progetti realizzati' : 'Exemples de projets réalisés'),
                    'url'     => '/realisations',
                    'url_lbl' => $isEn ? 'View all case studies' : ($isIt ? 'Vedi tutti i progetti' : 'Voir toutes nos réalisations'),
                    'keywords' => 'realisations portfolio exemples projets references clients cas concrets case studies work examples progetti casi studio referenze',
                    'text'    => ($isEn ? "Here are several recent client projects:\n" : ($isIt ? "Ecco alcuni dei nostri progetti recenti:\n" : "Voici quelques-unes de nos réalisations récentes :\n")).implode("\n", $rLines),
                ];
            }
        }

        return $docs;
    }

    /**
     * Répond à une question libre en combinant détection d'intention, mémoire de contexte et score BM25 sur le corpus du site.
     * @return array{ok:bool,answer:string,sources:list<string>,cards:list<array<string,string>>,suggestions:list<array{label:string,action:string,value?:string}>,detected_service:?string}
     */
    public static function answer(string $question, ?string $contextService, array $services, array $slugs, array $tarifs, array $faq): array
    {
        $lang = function_exists('pvs_current_lang') ? \App\I18n\Languages::current() : 'fr';
        $isEn = ($lang === 'en');
        $isIt = ($lang === 'it');
        $norm = self::norm($question);
        $htSfx = $isEn ? 'ex-VAT' : ($isIt ? 'IVA escl.' : 'HT');
        $fmtPrice = static fn(int $n): string => (function_exists('euro') ? \App\Support\Format::euro($n) : number_format($n, 0, ',', ' ').' €').' '.$htSfx;

        // 1. Salutations / remerciements / demande directe de rendez-vous
        if ($norm === '' || preg_match('/^(bonjour|salut|bonsoir|hello|hi|hey|coucou|yo|good morning|good afternoon|buongiorno|buonasera|ciao|salve)(\s+.*)?$/u', $norm) && str_word_count($norm) <= 4) {
            return [
                'ok' => true,
                'answer' => $isEn
                  ? 'Hello! Glad to chat with you. You can **pick a topic** below or **type your question directly** (pricing, timelines, online store, mobile app, custom software, AI chatbot…).'
                  : ($isIt
                    ? 'Buongiorno! Piacere di parlare con te. Puoi **scegliere un argomento** qui sotto oppure **scrivere direttamente la tua domanda** (prezzi, tempistiche, negozio online, app mobile, gestionale su misura, chatbot IA…).'
                    : 'Bonjour ! Ravi d’échanger avec vous. Vous pouvez **cliquer sur un sujet** ci-dessous ou **poser directement votre question** (tarifs, délais, boutique en ligne, application métier, chatbot IA…).'),
                'sources' => [],
                'cards' => [],
                'detected_service' => $contextService,
                'suggestions' => $isEn ? [
                    ['label' => 'What are your prices?', 'action' => 'ask', 'value' => 'What are your starting prices?'],
                    ['label' => 'Build a website', 'action' => 'service', 'value' => 'web'],
                    ['label' => 'AI Chatbots & Automation', 'action' => 'service', 'value' => 'ai'],
                    ['label' => 'Speak with an expert', 'action' => 'lead'],
                ] : ($isIt ? [
                    ['label' => 'Quali sono i vostri prezzi?', 'action' => 'ask', 'value' => 'Quali sono i vostri prezzi di partenza?'],
                    ['label' => 'Creare un sito web', 'action' => 'service', 'value' => 'web'],
                    ['label' => 'Chatbot IA & Automazione', 'action' => 'service', 'value' => 'ai'],
                    ['label' => 'Parlare con un esperto', 'action' => 'lead'],
                ] : [
                    ['label' => 'Quels sont vos tarifs ?', 'action' => 'ask', 'value' => 'Quels sont vos tarifs ?'],
                    ['label' => 'Créer un site internet', 'action' => 'service', 'value' => 'web'],
                    ['label' => 'Chatbot IA & Automatisation', 'action' => 'service', 'value' => 'ai'],
                    ['label' => 'Parler à un expert', 'action' => 'lead'],
                ]),
            ];
        }

        if (preg_match('/\b(merci|super|parfait|top|genial|nickel|au revoir|bonne journee|thank|thanks|awesome|great|perfect|bye|grazie|perfetto|ottimo|arrivederci|buona giornata)\b/u', $norm) && str_word_count($norm) <= 5) {
            return [
                'ok' => true,
                'answer' => $isEn
                  ? 'Happy to help! Whenever you would like an **exact fixed-price quote** or a quick 15-minute discovery call, our team is right here.'
                  : ($isIt
                    ? 'È un piacere aiutarti! Se desideri un **preventivo preciso a prezzo fisso** o un rapido confronto di 15 minuti sul tuo progetto, il nostro team è a tua disposizione.'
                    : 'Avec grand plaisir ! Si vous souhaitez obtenir un **chiffrage précis** ou échanger 15 minutes sur votre projet, notre équipe est à votre écoute.'),
                'sources' => [],
                'cards' => [],
                'detected_service' => $contextService,
                'suggestions' => $isEn ? [
                    ['label' => 'Request a free callback', 'action' => 'lead'],
                    ['label' => 'Explore all services', 'action' => 'reset'],
                ] : ($isIt ? [
                    ['label' => 'Richiedi contatto gratuito', 'action' => 'lead'],
                    ['label' => 'Esplora tutti i servizi', 'action' => 'reset'],
                ] : [
                    ['label' => 'Demander un rappel gratuit', 'action' => 'lead'],
                    ['label' => 'Explorer tous les services', 'action' => 'reset'],
                ]),
            ];
        }

        if (preg_match('/\b(rendez vous|rdv|rappeler|rappel|appeler|parler a un expert|parler a quelqu|devis gratuit|etre recontacte|callback|call me|book a call|speak to an expert|talk to a human|free quote|appuntamento|colloquio|richiamare|richiamato|richiamata|fatti richiamare|parlare con un esperto|parlare con un consulente|prenotare una call|preventivo gratuito|ricontattare|ricontattato|ricontattata)\b/u', $norm)) {
            $svc = self::detectService($norm, $contextService);
            $svcLabel = ($svc && isset($services[$svc]))
              ? ($isEn ? ' regarding **'.$services[$svc][0].'**' : ($isIt ? ' per il tuo progetto **'.$services[$svc][0].'**' : ' pour votre projet **'.$services[$svc][0].'**'))
              : '';
            return [
                'ok' => true,
                'answer' => $isEn
                  ? "Of course! Leave your details right here{$svcLabel}: a dedicated Prime Vision Solutions specialist will reach out promptly (or email us at **".MAIL.'**).'
                  : ($isIt
                    ? "Certamente! Puoi lasciare i tuoi recapiti direttamente qui{$svcLabel}: un referente dedicato di Prime Vision Solutions ti ricontatterà rapidamente (oppure scrivici a **".MAIL.'**).'
                    : 'Bien sûr ! Vous pouvez laisser vos coordonnées directement ici'.$svcLabel.' : un interlocuteur dédié de Prime Vision Solutions vous recontactera rapidement (ou écrivez-nous à **'.MAIL.'**).'),
                'sources' => [$isEn ? 'Direct Contact' : ($isIt ? 'Contatto diretto' : 'Contact direct')],
                'cards' => [],
                'detected_service' => $svc ?? $contextService ?? 'autre',
                'open_lead' => true,
                'suggestions' => $isEn ? [
                    ['label' => 'Enter my contact details', 'action' => 'lead'],
                    ['label' => 'Open Contact page', 'action' => 'link', 'value' => '/contact'],
                ] : ($isIt ? [
                    ['label' => 'Inserisci i miei recapiti', 'action' => 'lead'],
                    ['label' => 'Vedi la pagina Contatti', 'action' => 'link', 'value' => '/contact'],
                ] : [
                    ['label' => 'Remplir mes coordonnées', 'action' => 'lead'],
                    ['label' => 'Voir la page Contact', 'action' => 'link', 'value' => '/contact'],
                ]),
            ];
        }

        // 2. Détection d'un budget chiffré (ex. : "j'ai 2000€ de budget", "2500 euros", "€3,000")
        $detectedSvc = self::detectService($norm, $contextService);
        $lowQ = mb_strtolower($question, 'UTF-8');
        if (preg_match('/(?:€\s*(\d[\d\s,.\x{00A0}\x{202F}]{0,6}\d)|(?<!\d)(\d[\d\s,.\x{00A0}\x{202F}]{0,6}\d)\s*(?:€|euros?\b|eur\b|ht\b))/u', $lowQ, $bm)) {
            $rawNum = $bm[1] !== '' ? $bm[1] : $bm[2];
            $budget = (int) preg_replace('/\D+/', '', $rawNum);
            if ($budget >= 30 && $budget <= 200000) {
                $matches = [];
                $pool = ($detectedSvc && isset($tarifs[$detectedSvc])) ? [$detectedSvc => $tarifs[$detectedSvc]] : $tarifs;
                foreach ($pool as $code => $tData) {
                    $suf = (string) ($tData[0] ?? '');
                    if (($suf === '/mois' || $suf === '/mo' || $suf === '/mese') && $budget > 500) {
                        continue;
                    }
                    foreach (($tData[1] ?? []) as $of) {
                        if (!isset($of[0], $of[1])) {
                            continue;
                        }
                        $p = (int) $of[1];
                        if ($p <= (int) round($budget * 1.18)) {
                            $matches[] = [
                                'code' => $code,
                                'svc'  => (string) ($services[$code][0] ?? $code),
                                'name' => (string) $of[0],
                                'price' => $p,
                                'suf'  => $suf,
                                'delay' => (string) ($of[2] ?? ''),
                                'feats' => implode(', ', array_slice(array_map('strval', $of[3] ?? []), 0, 2)),
                            ];
                        }
                    }
                }
                if ($matches) {
                    usort($matches, fn($a, $b) => $b['price'] <=> $a['price']);
                    $topMatches = array_slice($matches, 0, 3);
                    $lines = [];
                    $cards = [];
                    foreach ($topMatches as $m) {
                        $pStr = $fmtPrice($m['price']).$m['suf'];
                        $lines[] = $isEn
                          ? '• **'.$m['svc'].' — '.$m['name'].'** (from **'.$pStr.'**'.($m['delay'] ? ', *'.$m['delay'].'*' : '').'): '.$m['feats']
                          : ($isIt
                            ? '• **'.$m['svc'].' — '.$m['name'].'** (da **'.$pStr.'**'.($m['delay'] ? ', *'.$m['delay'].'*' : '').'): '.$m['feats']
                            : '• **'.$m['svc'].' — Offre '.$m['name'].'** (dès **'.$pStr.'**'.($m['delay'] ? ', *'.$m['delay'].'*' : '').') : '.$m['feats']);
                        $cards[] = ['title' => $m['svc'].' · '.$m['name'].' ('.$pStr.')', 'meta' => $m['feats'], 'url' => '/tarifs#'.$m['code']];
                    }
                    $bestCode = $topMatches[0]['code'];
                    return [
                        'ok' => true,
                        'answer' => $isEn
                          ? 'With a budget around **'.$fmtPrice($budget)."**, here are the best-fitting Prime Vision Solutions packages:\n".implode("\n", $lines)."\nWould you like to fine-tune the scope together on a quick call?"
                          : ($isIt
                            ? 'Con un budget intorno a **'.$fmtPrice($budget)."**, ecco i pacchetti Prime Vision Solutions più adatti:\n".implode("\n", $lines)."\nVuoi definire insieme il perimetro esatto durante un breve colloquio?"
                            : 'Avec un budget autour de **'.$fmtPrice($budget)."**, voici les formules Prime Vision Solutions les plus adaptées :\n".implode("\n", $lines)."\nSouhaitez-vous qu’on ajuste le périmètre ensemble lors d’un court échange ?"),
                        'sources' => [$isEn ? 'Official Pricing Schedule' : ($isIt ? 'Listino prezzi ufficiale' : 'Grille tarifaire officielle')],
                        'cards' => $cards,
                        'detected_service' => $bestCode,
                        'suggestions' => $isEn ? [
                            ['label' => 'Request an exact quote', 'action' => 'lead'],
                            ['label' => 'View full pricing', 'action' => 'link', 'value' => '/tarifs'],
                        ] : ($isIt ? [
                            ['label' => 'Richiedi preventivo preciso', 'action' => 'lead'],
                            ['label' => 'Vedi tutti i prezzi', 'action' => 'link', 'value' => '/tarifs'],
                        ] : [
                            ['label' => 'Demander un devis précis', 'action' => 'lead'],
                            ['label' => 'Voir tous les tarifs', 'action' => 'link', 'value' => '/tarifs'],
                        ]),
                    ];
                }
            }
        }

        // 3. Recherche hybride BM25 + pondération d'intention sur tout le corpus du site
        $qTokens = self::tokens($question);
        $corpus  = self::corpus($services, $slugs, $tarifs, $faq, $lang);

        $N = count($corpus);
        $df = [];
        $docTokens = [];
        $totalLen = 0;

        foreach ($corpus as $idx => $doc) {
            $titleToks = self::tokens($doc['title']);
            $kwToks    = self::tokens((string) ($doc['keywords'] ?? ''));
            $bodyToks  = self::tokens($doc['text']);
            $allToks = array_merge($titleToks, $titleToks, $titleToks, $kwToks, $kwToks, $bodyToks);
            $docTokens[$idx] = array_count_values($allToks);
            $docLen = max(1, count($allToks));
            $corpus[$idx]['_len'] = $docLen;
            $totalLen += $docLen;
            foreach (array_keys($docTokens[$idx]) as $tk) {
                $df[$tk] = ($df[$tk] ?? 0) + 1;
            }
        }
        $avgLen = max(1.0, $totalLen / max(1, $N));

        $wantsPrice = (bool) preg_match('/\b(tarif|prix|cout|coute|combien|budget|forfait|euro|cher|formule|offre|price|pricing|cost|how much|rate|package|prezzo|prezzi|costo|costa|quanto|preventivo|pacchetto|listino)\b/u', $norm) || in_array('tarif', $qTokens, true);
        $wantsDelay = (bool) preg_match('/\b(delai|temps|duree|semaine|mois|livraison|combien de temps|quand|timeline|how long|duration|week|month|delivery|tempi|tempistica|durata|settimana|settimane|mese|mesi|consegna)\b/u', $norm) || in_array('delai', $qTokens, true);

        $scored = [];
        foreach ($corpus as $idx => $doc) {
            $tfMap = $docTokens[$idx];
            $score = 0.0;
            foreach ($qTokens as $qt) {
                $tf = $tfMap[$qt] ?? 0;
                if ($tf === 0) {
                    continue;
                }
                $nDf = $df[$qt] ?? 0;
                $idf = log(1.0 + ($N - $nDf + 0.5) / ($nDf + 0.5));
                $k1 = 1.5;
                $b = 0.75;
                $denom = $tf + $k1 * (1.0 - $b + $b * ($doc['_len'] / $avgLen));
                $score += $idf * (($tf * ($k1 + 1.0)) / $denom);
            }

            if ($detectedSvc !== null && $doc['service'] === $detectedSvc) {
                $score += ($doc['type'] === 'service') ? 5.5 : 1.6;
            } elseif ($detectedSvc === null && ($wantsPrice || $wantsDelay) && $doc['id'] === 'overview:services') {
                $score += 6.0;
            }
            if (($wantsPrice || $wantsDelay) && $doc['type'] === 'service' && $detectedSvc === $doc['service']) {
                $score += 7.5;
            }
            if ($doc['type'] === 'faq' && $score > 1.2) {
                $score += 1.4;
            }

            if ($score > 0.35) {
                $scored[] = ['score' => $score, 'doc' => $doc];
            }
        }

        usort($scored, fn($a, $b) => $b['score'] <=> $a['score']);

        if (!$scored || $scored[0]['score'] < 1.1) {
            $activeSvc = $detectedSvc ?? $contextService;
            if ($activeSvc && isset($services[$activeSvc]) && ($wantsPrice || $wantsDelay)) {
                foreach ($corpus as $d) {
                    if ($d['id'] === 'service:'.$activeSvc) {
                        $scored = [['score' => 5.0, 'doc' => $d]];
                        break;
                    }
                }
            }
        }

        if (!$scored || $scored[0]['score'] < 1.1) {
            $svcCount = count($services);
            return [
                'ok' => true,
                'answer' => $isEn
                  ? "That sounds specific to your business context! At **Prime Vision Solutions**, we design and build **websites**, **e-commerce stores**, **custom web & mobile apps**, **Data & BI platforms**, **AI chatbots** and **DevOps maintenance**.\n\nShare a few words about your goal (or request a callback) so we can give you a tailored answer."
                  : ($isIt
                    ? "È una domanda specifica per il tuo contesto aziendale! In **Prime Vision Solutions** progettiamo e sviluppiamo **siti web**, **negozi e-commerce**, **applicazioni web e mobile su misura**, **piattaforme Dati & BI**, **chatbot IA** e **manutenzione DevOps**.\n\nDescrivimi in poche parole la tua esigenza (o chiedi di essere richiamato) per ricevere una risposta su misura."
                    : "C’est une question spécifique à votre contexte ! Chez **Prime Vision Solutions**, nous concevons des **sites internet**, **boutiques e-commerce**, **applications web & mobiles**, **plateformes Data & BI**, **chatbots IA** et assurons la **maintenance**.\n\nDécrivez-moi votre besoin en quelques mots (ou demandez à être rappelé) pour que nous vous apportions une réponse sur mesure."),
                'sources' => [],
                'cards' => $isEn ? [
                    ['title' => "Explore our {$svcCount} services", 'meta' => 'Websites, E-commerce, Web & Mobile Apps, Data, AI, UX/UI, Maintenance', 'url' => '/services'],
                    ['title' => 'View full pricing schedule', 'meta' => 'Transparent starting prices quoted ex-VAT', 'url' => '/tarifs'],
                ] : ($isIt ? [
                    ['title' => "Esplora i nostri {$svcCount} servizi", 'meta' => 'Siti web, E-commerce, App web & mobile, Dati, IA, UX/UI, Manutenzione', 'url' => '/services'],
                    ['title' => 'Consulta il listino prezzi', 'meta' => 'Prezzi di partenza trasparenti in € IVA escl.', 'url' => '/tarifs'],
                ] : [
                    ['title' => "Voir nos {$svcCount} services", 'meta' => 'Sites web, E-commerce, Apps web & mobiles, Data, IA, UX/UI, Maintenance', 'url' => '/services'],
                    ['title' => 'Consulter la grille des tarifs', 'meta' => 'Prix de départ affichés clairement en € HT', 'url' => '/tarifs'],
                ]),
                'detected_service' => $detectedSvc ?? $contextService ?? 'autre',
                'suggestions' => $isEn ? [
                    ['label' => 'What are your prices?', 'action' => 'ask', 'value' => 'What are your starting prices?'],
                    ['label' => 'How do you work?', 'action' => 'ask', 'value' => 'How does a project unfold?'],
                    ['label' => 'Request an expert callback', 'action' => 'lead'],
                ] : ($isIt ? [
                    ['label' => 'Quali sono i vostri prezzi?', 'action' => 'ask', 'value' => 'Quali sono i vostri prezzi di partenza?'],
                    ['label' => 'Come lavorate?', 'action' => 'ask', 'value' => 'Come si svolge un progetto?'],
                    ['label' => 'Richiedi contatto di un esperto', 'action' => 'lead'],
                ] : [
                    ['label' => 'Quels sont vos tarifs ?', 'action' => 'ask', 'value' => 'Quels sont vos tarifs ?'],
                    ['label' => 'Comment travaillez-vous ?', 'action' => 'ask', 'value' => 'Comment se déroule un projet ?'],
                    ['label' => 'Être rappelé par un expert', 'action' => 'lead'],
                ]),
            ];
        }

        $primary = $scored[0]['doc'];
        $finalSvc = $primary['service'] ?? $detectedSvc ?? $contextService;
        $answer = (string) $primary['text'];
        $sources = [(string) $primary['source']];
        $cards = is_array($primary['cards'] ?? null) ? array_slice($primary['cards'], 0, 3) : [];

        if (isset($scored[1]) && $scored[1]['score'] >= $scored[0]['score'] * 0.68 && $scored[1]['doc']['id'] !== $primary['id']) {
            $sec = $scored[1]['doc'];
            if ($sec['type'] === 'faq' && $primary['type'] !== 'faq') {
                $answer .= "\n\n💡 ".$sec['text'];
                $sources[] = (string) $sec['source'];
            } elseif ($sec['type'] === 'blog' && count($cards) < 3) {
                $cards[] = [
                    'title' => (string) $sec['title'],
                    'meta'  => $isEn ? 'Practical guide on our blog' : ($isIt ? 'Guida completa sul nostro blog' : 'Guide complet sur notre blog'),
                    'url'   => (string) $sec['url'],
                ];
                $sources[] = (string) $sec['source'];
            }
        }

        if (empty($cards) && !empty($primary['url'])) {
            $cards[] = [
                'title' => (string) ($primary['url_lbl'] ?? $primary['title']),
                'meta'  => $isEn ? 'Open dedicated page on our website' : ($isIt ? 'Apri la pagina dedicata sul sito' : 'Consulter la page dédiée sur le site'),
                'url'   => (string) $primary['url'],
            ];
        }

        $suggestions = [
            ['label' => $isEn ? 'Book a discovery call' : ($isIt ? 'Richiedi un colloquio' : 'Demander un rendez-vous'), 'action' => 'lead'],
        ];
        if ($finalSvc && isset($services[$finalSvc])) {
            if (!$wantsPrice) {
                $suggestions[] = $isEn
                  ? ['label' => $services[$finalSvc][0].' pricing', 'action' => 'ask', 'value' => 'What is the pricing for '.$services[$finalSvc][0].'?']
                  : ($isIt
                    ? ['label' => 'Prezzi '.$services[$finalSvc][0], 'action' => 'ask', 'value' => 'Qual è il prezzo per '.$services[$finalSvc][0].'?']
                    : ['label' => 'Tarifs '.$services[$finalSvc][0], 'action' => 'ask', 'value' => 'Quel est le tarif pour '.$services[$finalSvc][0].' ?']);
            }
            if (!$wantsDelay) {
                $suggestions[] = $isEn
                  ? ['label' => 'What is the timeline?', 'action' => 'ask', 'value' => 'How long does a '.$services[$finalSvc][0].' project take?']
                  : ($isIt
                    ? ['label' => 'Quali sono le tempistiche?', 'action' => 'ask', 'value' => 'Quanto dura un progetto '.$services[$finalSvc][0].'?']
                    : ['label' => 'Quels sont les délais ?', 'action' => 'ask', 'value' => 'Combien de temps prend un projet '.$services[$finalSvc][0].' ?']);
            }
        } else {
            $suggestions[] = $isEn
              ? ['label' => 'Who owns the source code?', 'action' => 'ask', 'value' => 'Who owns the website and source code?']
              : ($isIt
                ? ['label' => 'A chi appartiene il codice?', 'action' => 'ask', 'value' => 'A chi appartengono il sito e il codice sorgente?']
                : ['label' => 'Qui est propriétaire du code ?', 'action' => 'ask', 'value' => 'Qui est propriétaire du site et du code ?']);
        }
        $suggestions[] = ['label' => $isEn ? 'All services' : ($isIt ? 'Tutti i servizi' : 'Voir tous les services'), 'action' => 'reset'];

        return [
            'ok' => true,
            'answer' => $answer,
            'sources' => array_values(array_unique($sources)),
            'cards' => $cards,
            'detected_service' => $finalSvc,
            'suggestions' => array_slice($suggestions, 0, 4),
        ];
    }
}
