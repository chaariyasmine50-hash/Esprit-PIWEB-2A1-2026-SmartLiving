<?php

require_once __DIR__ . '/../config/database.php';

/**
 * AssistantController - the "Smart assistant" chat of the website.
 *
 * It is a rule-based assistant: it works without internet and without any API key.
 *  1. it detects the language of the question (Arabic letters -> Arabic, French words -> French);
 *  2. it finds the intention of the question with keywords in the 3 languages
 *     (points, rewards, events, reports, complaints, forum, donations, account...);
 *  3. it answers with LIVE data from the database for the logged-in citizen
 *     (his points, his next reward, the next events, the state of his complaints...).
 */
class AssistantController
{
    private PDO $db;

    /** intention => keywords (lowercase, without French accents) */
    private const INTENTS = [
        'greet'      => ['hello', 'hi', 'hey', 'salut', 'bonjour', 'bonsoir', 'salam', 'مرحبا', 'السلام', 'اهلا', 'أهلا', 'هلا', 'صباح', 'مساء'],
        'thanks'     => ['thank', 'thanks', 'merci', 'شكرا', 'يعطيك', 'مشكور'],
        'points'     => ['point', 'points', 'score', 'نقاط', 'نقطة', 'نقاطي', 'رصيد'],
        'rewards'    => ['reward', 'rewards', 'recompense', 'recompenses', 'pack', 'packs', 'gift', 'cadeau', 'مكافأة', 'مكافآت', 'مكافاة', 'جائزة', 'جوائز', 'هدية', 'باك'],
        'events'     => ['event', 'events', 'evenement', 'evenements', 'cleanup', 'clean-up', 'ticket', 'tickets', 'billet', 'activite', 'حدث', 'أحداث', 'احداث', 'فعالية', 'فعاليات', 'نشاط', 'تذكرة', 'تذاكر'],
        'incidents'  => ['incident', 'incidents', 'report', 'signaler', 'signalement', 'probleme', 'pothole', 'nid', 'lumiere', 'lampadaire', 'dechet', 'بلاغ', 'بلغ', 'مشكلة', 'مشكل', 'حفرة', 'إنارة', 'انارة', 'نفايات', 'عطل'],
        'complaints' => ['complaint', 'complaints', 'plainte', 'plaintes', 'reclamation', 'reclamations', 'شكوى', 'شكاوى', 'شكوي', 'تظلم'],
        'forum'      => ['forum', 'post', 'discussion', 'comment', 'commentaire', 'منتدى', 'منشور', 'نقاش', 'تعليق'],
        'donations'  => ['donation', 'donations', 'donate', 'don', 'dons', 'campaign', 'campagne', 'charity', 'تبرع', 'تبرعات', 'حملة', 'حملات', 'صدقة'],
        'account'    => ['password', 'mot de passe', 'profile', 'profil', 'account', 'compte', 'email', 'كلمة السر', 'كلمة المرور', 'حساب', 'الملف', 'بروفايل'],
        'language'   => ['language', 'langue', 'arabic', 'french', 'english', 'arabe', 'anglais', 'francais', 'لغة', 'اللغة', 'عربي', 'فرنسي', 'انجليزي'],
        'help'       => ['help', 'aide', 'what can you do', 'que peux', 'menu', 'مساعدة', 'ساعدني', 'وش تقدر', 'ماذا تستطيع', 'كيف'],
    ];

    private const FRENCH_HINTS = ['bonjour', 'salut', 'merci', 'comment', 'quels', 'quel', 'quelle', 'mes', 'mon', 'ma', 'je', 'est-ce', 'combien', 'evenement', 'plainte', 'aide', 'ou', 'les', 'des', 'une', 'faire', 'signaler', 'recompense', 'prochain'];

    public function __construct()
    {
        $this->db = Database::getConnexion();
    }

    // ==============================================================
    // ENTRY POINT
    // ==============================================================

    /**
     * @return array{answer: string, links: array<int, array{label: string, url: string}>, lang: string}
     */
    public function reply(string $message, ?int $userId, string $siteLang): array
    {
        $message = trim(mb_substr($message, 0, 300));
        $lang    = $this->detectLanguage($message, $siteLang);
        $intent  = $this->detectIntent($message);
        $user    = $userId ? $this->loadUser($userId) : null;

        $method = 'answer' . ucfirst($intent);
        [$answer, $links] = $this->$method($lang, $user);
        return ['answer' => $answer, 'links' => $links, 'lang' => $lang];
    }

    // ==============================================================
    // UNDERSTANDING THE QUESTION
    // ==============================================================

    private function normalize(string $text): string
    {
        $text = mb_strtolower($text, 'UTF-8');
        $text = strtr($text, ['é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e', 'à' => 'a', 'â' => 'a', 'î' => 'i', 'ï' => 'i', 'ô' => 'o', 'û' => 'u', 'ù' => 'u', 'ç' => 'c']);
        return ' ' . preg_replace('/[^\p{L}\p{N}\-\s]+/u', ' ', $text) . ' ';
    }

    public function detectLanguage(string $message, string $siteLang): string
    {
        if (preg_match('/\p{Arabic}/u', $message)) {
            return 'ar';
        }
        $text = $this->normalize($message);
        $hits = 0;
        foreach (self::FRENCH_HINTS as $w) {
            if (str_contains($text, ' ' . $w . ' ')) {
                $hits++;
            }
        }
        if ($hits > 0) {
            return 'fr';
        }
        return $siteLang === 'ar' && $message !== '' ? 'en' : ($siteLang === 'fr' ? 'fr' : 'en');
    }

    public function detectIntent(string $message): string
    {
        $text = $this->normalize($message);
        $best = 'fallback';
        $bestScore = 0;
        foreach (self::INTENTS as $intent => $words) {
            $score = 0;
            foreach ($words as $w) {
                // whole word for Latin words; Arabic words can have a prefix (ال، و، ب...)
                $found = preg_match('/\p{Arabic}/u', $w) ? str_contains($text, $w) : str_contains($text, ' ' . $w . ' ') || str_contains($text, ' ' . $w . 's ');
                if ($found) {
                    $score += mb_strlen($w) > 3 ? 2 : 1;
                }
            }
            // "help / how" is a weak intention: another topic wins over it
            if ($intent === 'help' && $score > 0) {
                $score = 1;
            }
            if ($score > $bestScore) {
                $best = $intent;
                $bestScore = $score;
            }
        }
        if ($best === 'fallback' && trim($message) === '') {
            return 'help';
        }
        return $best;
    }

    // ==============================================================
    // DATA FROM THE DATABASE
    // ==============================================================

    private function loadUser(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT id, first_name, points, role FROM users WHERE id = :id');
        $stmt->execute(['id' => $id]);
        return $stmt->fetch() ?: null;
    }

    private function nextReward(int $points): ?array
    {
        $stmt = $this->db->prepare('SELECT r.name, r.required_points, p.name AS pack FROM reward r JOIN pack p ON p.id = r.pack_id WHERE r.required_points > :p ORDER BY r.required_points LIMIT 1');
        $stmt->execute(['p' => $points]);
        return $stmt->fetch() ?: null;
    }

    private function countUnlocked(int $points): int
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM reward WHERE required_points <= :p');
        $stmt->execute(['p' => $points]);
        return (int) $stmt->fetchColumn();
    }

    private function upcomingEvents(int $limit = 3): array
    {
        $stmt = $this->db->prepare("SELECT id, title, location, event_date FROM green_event WHERE status = 'active' AND event_date > NOW() ORDER BY event_date LIMIT " . (int) $limit);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    private function count(string $sql, array $params): int
    {
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }

    // ==============================================================
    // ANSWERS (one method per intention, 3 languages each)
    // ==============================================================

    private function pick(string $lang, string $en, string $fr, string $ar): string
    {
        return ['en' => $en, 'fr' => $fr, 'ar' => $ar][$lang] ?? $en;
    }

    private function link(string $lang, string $en, string $fr, string $ar, string $action): array
    {
        return ['label' => $this->pick($lang, $en, $fr, $ar), 'url' => 'index.php?action=' . $action];
    }

    private function loginNeeded(string $lang): array
    {
        return [$this->pick($lang,
            'Please log in first: then I can answer with your own data.',
            "Connectez-vous d'abord : je pourrai alors répondre avec vos propres données.",
            'سجّل دخولك أولاً، وبعدها أقدر أجاوبك على بياناتك.'),
            [$this->link($lang, 'Log in', 'Se connecter', 'تسجيل الدخول', 'login')]];
    }

    private function answerGreet(string $lang, ?array $user): array
    {
        $name = $user ? ' ' . $user['first_name'] : '';
        return [$this->pick($lang,
            "Hello$name! 👋 How can I help you today? You can ask me about your points, the next events, a problem to report, your complaints or the donation campaigns.",
            "Bonjour$name ! 👋 Comment puis-je vous aider ? Posez-moi une question sur vos points, les prochains événements, un problème à signaler, vos réclamations ou les campagnes de dons.",
            "أهلاً$name! 👋 كيف أقدر أساعدك؟ اسألني عن نقاطك، أو الفعاليات القادمة، أو مشكلة تبغى تبلّغ عنها، أو شكاويك، أو حملات التبرع."), []];
    }

    private function answerThanks(string $lang, ?array $user): array
    {
        return [$this->pick($lang, 'You are welcome! 🌱 Anything else?', 'Avec plaisir ! 🌱 Autre chose ?', 'العفو! 🌱 تحتاج شي ثاني؟'), []];
    }

    private function answerPoints(string $lang, ?array $user): array
    {
        if (!$user) {
            return $this->loginNeeded($lang);
        }
        $p = (int) $user['points'];
        $next = $this->nextReward($p);
        $unlocked = $this->countUnlocked($p);
        if ($next) {
            $left = $next['required_points'] - $p;
            $text = $this->pick($lang,
                "You have $p green points and you unlocked $unlocked reward(s). Your next reward is \"{$next['name']}\" ({$next['pack']}): only $left points left!",
                "Vous avez $p points verts et $unlocked récompense(s) débloquée(s). Votre prochaine récompense : « {$next['name']} » ({$next['pack']}) — plus que $left points !",
                "عندك $p نقطة خضراء، وفتحت $unlocked مكافأة. مكافأتك الجاية: «{$next['name']}» ({$next['pack']})، باقي لك $left نقطة بس!");
        } else {
            $text = $this->pick($lang,
                "You have $p green points: you unlocked every reward. Champion! 🏆",
                "Vous avez $p points verts : toutes les récompenses sont débloquées. Champion ! 🏆",
                "عندك $p نقطة خضراء، وفتحت كل المكافآت. بطل! 🏆");
        }
        $text .= ' ' . $this->pick($lang,
            'Win more points: resolved report +10, event attendance, forum post +2, donations.',
            'Gagnez plus de points : signalement résolu +10, participation aux événements, publication +2, dons.',
            'تقدر تجمع نقاط أكثر: بلاغ محلول +10، حضور الفعاليات، منشور في المنتدى +2، والتبرعات.');
        return [$text, [$this->link($lang, 'My rewards', 'Mes récompenses', 'مكافآتي', 'rewards')]];
    }

    private function answerRewards(string $lang, ?array $user): array
    {
        $packs = (int) $this->db->query('SELECT COUNT(*) FROM pack')->fetchColumn();
        $rewards = (int) $this->db->query('SELECT COUNT(*) FROM reward')->fetchColumn();
        $text = $this->pick($lang,
            "Green Rewards has $packs packs with $rewards rewards. The first pack is open; each next pack unlocks when you complete the previous one.",
            "Green Rewards contient $packs packs et $rewards récompenses. Le premier pack est ouvert ; chaque pack suivant se débloque quand vous terminez le précédent.",
            "Green Rewards فيه $packs باكات و $rewards مكافأة. أول باك مفتوح، وكل باك بعده ينفتح لما تكمّل اللي قبله.");
        if ($user) {
            $next = $this->nextReward((int) $user['points']);
            if ($next) {
                $text .= ' ' . $this->pick($lang,
                    "Next for you: \"{$next['name']}\" at {$next['required_points']} points.",
                    "Prochaine pour vous : « {$next['name']} » à {$next['required_points']} points.",
                    "الجاية لك: «{$next['name']}» عند {$next['required_points']} نقطة.");
            }
        }
        return [$text, [$this->link($lang, 'See the packs', 'Voir les packs', 'شوف الباكات', 'rewards')]];
    }

    private function answerEvents(string $lang, ?array $user): array
    {
        $events = $this->upcomingEvents();
        if (!$events) {
            return [$this->pick($lang, 'There is no upcoming event right now. Come back soon!', "Aucun événement à venir pour le moment. Revenez bientôt !", 'ما فيه فعاليات قادمة حالياً. ارجع بعدين!'),
                [$this->link($lang, 'Green events', 'Événements verts', 'الفعاليات الخضراء', 'events')]];
        }
        $lines = [];
        foreach ($events as $ev) {
            $lines[] = '• ' . $ev['title'] . ' — ' . date('d/m H:i', strtotime($ev['event_date'])) . ' (' . $ev['location'] . ')';
        }
        $text = $this->pick($lang, 'Next green events:', 'Prochains événements verts :', 'الفعاليات الخضراء القادمة:') . "\n" . implode("\n", $lines) . "\n"
            . $this->pick($lang,
                'Open an event to book 1 to 5 tickets. If you attend, you win the green points of the event.',
                "Ouvrez un événement pour réserver 1 à 5 billets. Si vous y participez, vous gagnez ses points verts.",
                'افتح الفعالية واحجز من 1 إلى 5 تذاكر. ولو حضرت تاخذ النقاط الخضراء حقتها.');
        return [$text, [$this->link($lang, 'All events', 'Tous les événements', 'كل الفعاليات', 'events'), $this->link($lang, 'My tickets', 'Mes billets', 'تذاكري', 'my_tickets')]];
    }

    private function answerIncidents(string $lang, ?array $user): array
    {
        $text = $this->pick($lang,
            'To report a problem (pothole, broken light, waste…): open "Reporting", click "Report a problem", choose the category and give the location. When the municipality solves it, you win 10 green points.',
            "Pour signaler un problème (nid-de-poule, lampadaire, déchets…) : ouvrez « Signalements », cliquez sur « Signaler un problème », choisissez la catégorie et indiquez le lieu. Une fois résolu, vous gagnez 10 points verts.",
            'عشان تبلّغ عن مشكلة (حفرة، إنارة خربانة، نفايات…): افتح «البلاغات»، اضغط «بلّغ عن مشكلة»، اختر الفئة واكتب المكان. لما البلدية تحلها تاخذ 10 نقاط خضراء.');
        if ($user) {
            $open = $this->count("SELECT COUNT(*) FROM incident WHERE userId = :u AND status IN ('SUBMITTED', 'IN_PROGRESS')", ['u' => $user['id']]);
            $text .= ' ' . $this->pick($lang, "You have $open report(s) in progress.", "Vous avez $open signalement(s) en cours.", "عندك $open بلاغ قيد المعالجة.");
        }
        return [$text, [$this->link($lang, 'Report a problem', 'Signaler un problème', 'بلّغ عن مشكلة', 'incident_create'), $this->link($lang, 'My reports', 'Mes signalements', 'بلاغاتي', 'incidents')]];
    }

    private function answerComplaints(string $lang, ?array $user): array
    {
        $text = $this->pick($lang,
            'Not satisfied with a municipal service? Go to "Complaints" and click "New complaint". You get a reference number and the municipality answers you in a conversation. When it is resolved, you can rate the answer.',
            "Pas satisfait d'un service municipal ? Allez dans « Réclamations » puis « Nouvelle réclamation ». Vous recevez une référence et la municipalité vous répond dans une conversation. Une fois résolue, vous pouvez noter la réponse.",
            'مو راضي عن خدمة من البلدية؟ ادخل «الشكاوى» واضغط «شكوى جديدة». بيطلع لك رقم مرجعي، والبلدية ترد عليك في محادثة، ولما تنحل تقدر تقيّم الرد.');
        if ($user) {
            $stmt = $this->db->prepare("SELECT reference, status FROM complaint WHERE user_id = :u ORDER BY created_at DESC LIMIT 1");
            $stmt->execute(['u' => $user['id']]);
            $last = $stmt->fetch();
            if ($last) {
                $st = ['open' => ['open', 'ouverte', 'مفتوحة'], 'in_progress' => ['in progress', 'en cours', 'قيد المعالجة'], 'resolved' => ['resolved', 'résolue', 'محلولة'], 'closed' => ['closed', 'fermée', 'مغلقة']][$last['status']] ?? [$last['status'], $last['status'], $last['status']];
                $text .= ' ' . $this->pick($lang, "Your last complaint {$last['reference']} is {$st[0]}.", "Votre dernière réclamation {$last['reference']} est {$st[1]}.", "آخر شكوى لك {$last['reference']} حالتها: {$st[2]}.");
            }
        }
        return [$text, [$this->link($lang, 'My complaints', 'Mes réclamations', 'شكاويّ', 'complaints')]];
    }

    private function answerForum(string $lang, ?array $user): array
    {
        $posts = (int) $this->db->query("SELECT COUNT(*) FROM post WHERE status = 'published'")->fetchColumn();
        return [$this->pick($lang,
            "The community forum has $posts discussion(s). Share an idea or ask a question: each new post gives you 2 green points. Please stay respectful.",
            "Le forum compte $posts discussion(s). Partagez une idée ou posez une question : chaque nouvelle publication vous rapporte 2 points verts. Restez respectueux.",
            "المنتدى فيه $posts نقاش. شارك فكرة أو اسأل سؤال، وكل منشور جديد يعطيك نقطتين خضر. وخلّك محترم في النقاش."),
            [$this->link($lang, 'Open the forum', 'Ouvrir le forum', 'افتح المنتدى', 'forum')]];
    }

    private function answerDonations(string $lang, ?array $user): array
    {
        $stmt = $this->db->query("SELECT c.title, c.type, c.goal_amount, COALESCE(SUM(d.amount), 0) AS collected FROM campaign c LEFT JOIN donation d ON d.campaign_id = c.id
            WHERE c.status = 'active' AND c.end_date >= CURDATE() GROUP BY c.id ORDER BY c.end_date LIMIT 3");
        $lines = [];
        foreach ($stmt->fetchAll() as $c) {
            $pct = $c['goal_amount'] > 0 ? min(100, round($c['collected'] * 100 / $c['goal_amount'])) : 0;
            $lines[] = '• ' . $c['title'] . " ($pct%)";
        }
        $text = $lines
            ? $this->pick($lang, 'Open campaigns:', 'Campagnes ouvertes :', 'الحملات المفتوحة:') . "\n" . implode("\n", $lines) . "\n"
            : $this->pick($lang, 'There is no open campaign right now. ', "Aucune campagne ouverte pour l'instant. ", 'ما فيه حملات مفتوحة حالياً. ');
        $text .= $this->pick($lang,
            'You can give money (1 point per 10 DT) or items like clothes and books (2 points per item).',
            'Vous pouvez donner de l\'argent (1 point par 10 DT) ou des objets comme des vêtements ou des livres (2 points par objet).',
            'تقدر تتبرع بفلوس (نقطة لكل 10 دنانير) أو بأغراض مثل الملابس والكتب (نقطتين لكل غرض).');
        return [$text, [$this->link($lang, 'See the campaigns', 'Voir les campagnes', 'شوف الحملات', 'campaigns')]];
    }

    private function answerAccount(string $lang, ?array $user): array
    {
        return [$this->pick($lang,
            'Open "My profile" (click on your name at the top) to change your name, email or password, or to delete your account.',
            "Ouvrez « Mon profil » (cliquez sur votre nom en haut) pour modifier votre nom, votre e-mail, votre mot de passe ou supprimer votre compte.",
            'افتح «ملفي الشخصي» (اضغط على اسمك فوق) عشان تغيّر اسمك أو إيميلك أو كلمة السر، أو تحذف حسابك.'),
            [$this->link($lang, 'My profile', 'Mon profil', 'ملفي الشخصي', 'profile')]];
    }

    private function answerLanguage(string $lang, ?array $user): array
    {
        return [$this->pick($lang,
            'Use the EN / FR / عربي buttons at the top of the page to change the language. I understand and answer in the 3 languages.',
            'Utilisez les boutons EN / FR / عربي en haut de la page pour changer de langue. Je comprends et je réponds dans les 3 langues.',
            'استخدم أزرار EN / FR / عربي فوق في الصفحة عشان تغيّر اللغة. وأنا أفهم وأرد بالثلاث لغات.'), []];
    }

    private function answerHelp(string $lang, ?array $user): array
    {
        return [$this->pick($lang,
            "I can help you with:\n• your green points and rewards\n• the next green events and your tickets\n• reporting a problem in your street\n• your complaints\n• the forum\n• the donation campaigns\nJust ask your question!",
            "Je peux vous aider pour :\n• vos points verts et récompenses\n• les prochains événements et vos billets\n• signaler un problème dans votre rue\n• vos réclamations\n• le forum\n• les campagnes de dons\nPosez simplement votre question !",
            "أقدر أساعدك في:\n• نقاطك الخضراء والمكافآت\n• الفعاليات القادمة وتذاكرك\n• التبليغ عن مشكلة في شارعك\n• شكاويك\n• المنتدى\n• حملات التبرع\nبس اكتب سؤالك!"), []];
    }

    private function answerFallback(string $lang, ?array $user): array
    {
        [$help, $links] = $this->answerHelp($lang, $user);
        return [$this->pick($lang, "Sorry, I did not understand. ", "Désolé, je n'ai pas compris. ", 'آسف، ما فهمت سؤالك. ') . $help, $links];
    }
}
