<?php

/**
 * Configuration
 */

$username = 'feed2@mediax.dk';
$password = 'u9zk!jBRN7HBKrk';
$mailbox = '{imap.simply.com:993/imap/ssl}INBOX';


// Identify current and future newsletters
$newsletterRules = [
    'erhverv_morgan' => [
        'subject_contains' => 'Erhverv+Morgan',
        'from_contains'    => 'Morgan'
    ],
    'building_supply_dk' => [
        'subject_contains' => 'Building Supply',
        'from_contains'    => 'Building'
    ]
];

/**
 * Helper functions
 */

function loadDom(string $html): DOMXPath
{
    libxml_use_internal_errors(true);
    $dom = new DOMDocument();
    $dom->loadHTML('<?xml encoding="utf-8" ?>' . $html);
    return new DOMXPath($dom);
}

function detectNewsletter(array $email, array $rules): ?string
{
    foreach ($rules as $key => $rule) {
        if (
            stripos($email['subject'], $rule['subject_contains']) !== false ||
            stripos($email['from'], $rule['from_contains']) !== false
        ) {
            return $key;
        }
    }
    return null;
}

function extractArticles(string $html, ?string $emailDate): array
{
    $xpath = loadDom($html);
    $articles = [];

    // In newsletters, articles are usually links with nearby text/images
    foreach ($xpath->query('//table//a[@href]') as $link) {

        $headline = trim($link->textContent);
        // Ignore short or utility links
        if ($headline === '' || mb_strlen($headline) < 15) {
            continue;
        }

        // Ignore known non-article sections
        $ignorePhrases = [
            'job',
            'ledige stillinger',
            'stillinger',
            'karriere',
            'se nyhedsbrev',
            'view in browser',
            'unsubscribe',
            'afmeld'
        ];

        foreach ($ignorePhrases as $phrase) {
            if (stripos($headline, $phrase) !== false) {
                continue 2;
            }
        }

        $category = null;

        // Try to find a nearby label (span/strong) close to the link
        $labelNode = $xpath->query(
            './/preceding::strong[1] | .//preceding::span[1]',
            $link
        )->item(0);

        if ($labelNode) {
            $text = trim($labelNode->textContent);

            // Keep it short and reasonable
            if ($text !== '' && strlen($text) <= 30) {
                $category = $text;
            }
        }

        $image = null;
        $imgNode = $xpath->query('.//img', $link)->item(0);

        if ($imgNode) {
            $src = trim($imgNode->getAttribute('src'));

            if ($src !== '') {
                // Embedded email image
                if (stripos($src, 'cid:') === 0) {
                    $image = 'embedded:' . substr($src, 4);
                } else {
                    // Public image URL
                    $image = $src;
                }
            }
        }


        $publishedAt = null;

        if ($emailDate) {
            $ts = strtotime($emailDate);
            if ($ts !== false) {
                $publishedAt = date('Y-m-d H:i:s', $ts);
            }
        }

        $articles[] = [
            'headline'      => $headline,
            'category'      => $category,
            'image_url'     => $image,
            'published_at'  => $publishedAt
        ];
    }

    return $articles;
}

$inbox = imap_open($mailbox, $username, $password, OP_READONLY);
$emails = imap_search($inbox, 'ALL');

if (!$inbox) {
    throw new RuntimeException('IMAP connection failed: ' . imap_last_error());
}

if (!$emails) {
    $emails = [];
}

$realEmails = [];

foreach ($emails as $msgNo) {
    $overview = imap_fetch_overview($inbox, (string)$msgNo, 0);
    $ov = $overview && isset($overview[0]) ? $overview[0] : null;

    $subject = $ov && isset($ov->subject) ? imap_utf8((string)$ov->subject) : '';
    $from    = $ov && isset($ov->from) ? imap_utf8((string)$ov->from) : '';
    $date    = $ov && isset($ov->date) ? (string)$ov->date : '';

    // Prefer HTML part (1.2 is common), fallback to 1
    $html = imap_fetchbody($inbox, $msgNo, '1.2', FT_PEEK);
    if (!is_string($html) || trim($html) === '') {
        $html = imap_fetchbody($inbox, $msgNo, '1', FT_PEEK);
    }
    if (!is_string($html)) {
        $html = '';
    }

    // Basic decoding (covers most newsletters)
    $html = quoted_printable_decode($html);

    $realEmails[] = [
        'subject' => $subject,
        'from'    => $from,
        'date'    => $date,
        'html'    => $html,
    ];
}

$emails = $realEmails;


$allArticles = [];

foreach ($emails as $email) {

    $source = detectNewsletter($email, $newsletterRules);
    if (!$source) {
        continue;
    }

    $articles = extractArticles($email['html'], $email['date']);

    foreach ($articles as $article) {
        $article['source'] = $source;
        $allArticles[] = $article;
    }
}

echo json_encode($allArticles, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);

imap_close($inbox);