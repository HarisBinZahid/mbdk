<?php

/**
 * Configuration
 */

$username = 'feed2@mediax.dk';
$password = 'u9zk!jBRN7HBKrk';

// Example IMAP mailbox (replace with actual server)
$mailbox = '{imap.example.com:993/imap/ssl}INBOX';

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

function extractArticles(string $html): array
{
    $xpath = loadDom($html);
    $articles = [];

    // In newsletters, articles are usually links with nearby text/images
    foreach ($xpath->query('//a[@href]') as $link) {

        $headline = trim($link->textContent);
        if ($headline === '' || strlen($headline) < 10) {
            continue;
        }

        $image = null;
        $imgNode = $xpath->query('.//img', $link)->item(0);
        if ($imgNode) {
            $image = $imgNode->getAttribute('src');
        }

        $articles[] = [
            'headline' => $headline,
            'category' => null,
            'image'    => $image,
            'date'     => null
        ];
    }

    return $articles;
}

$inbox = imap_open($mailbox, $username, $password, OP_READONLY);
$emails = imap_search($inbox, 'ALL');


$emails = [
    // Placeholder structure – real emails would come from IMAP
];

$allArticles = [];

foreach ($emails as $email) {

    $source = detectNewsletter($email, $newsletterRules);
    if (!$source) {
        continue;
    }

    $articles = extractArticles($email['html']);

    foreach ($articles as $article) {
        $article['source'] = $source;
        $allArticles[] = $article;
    }
}

print_r($allArticles);