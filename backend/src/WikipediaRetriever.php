<?php
declare(strict_types=1);

/** Fetches reference text so the model has facts to work from. */
class WikipediaRetriever
{
    private const MAX_CHARS = 6000; // keeps the prompt small

    /** @return array{title:string,url:string,text:string}|null null if nothing usable */
    public function retrieve(string $topic): ?array
    {
        $url = 'https://' . $this->language($topic) . '.wikipedia.org/w/api.php?' . http_build_query([
            'action' => 'query',
            'format' => 'json',
            'generator' => 'search',   // search, then return the best page
            'gsrsearch' => $topic,
            'gsrlimit' => 1,
            'prop' => 'extracts|info',
            'explaintext' => 1,
            'inprop' => 'url',
        ]);

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 10,
            // Wikipedia asks API clients to identify themselves
            CURLOPT_USERAGENT => 'QuizBuilder/1.0 (learning project)',
        ]);
        $body = curl_exec($ch);

        if ($body === false || curl_getinfo($ch, CURLINFO_RESPONSE_CODE) !== 200) {
            return null; // the quiz still works without retrieval
        }
        return $this->parse($body);
    }

    public function parse(string $body): ?array
    {
        $pages = json_decode($body, true)['query']['pages'] ?? [];
        $page = reset($pages);

        if (!$page || trim($page['extract'] ?? '') === '') {
            return null;
        }
        return [
            'title' => $page['title'],
            'url' => $page['fullurl'],
            'text' => mb_substr($page['extract'], 0, self::MAX_CHARS),
        ];
    }

    /** Picks a Wikipedia from the topic's script. English is the default. */
    private function language(string $topic): string
    {
        $scripts = [
            'hi' => '\p{Devanagari}', 'bn' => '\p{Bengali}', 'ta' => '\p{Tamil}',
            'te' => '\p{Telugu}', 'gu' => '\p{Gujarati}', 'kn' => '\p{Kannada}',
            'ar' => '\p{Arabic}', 'ru' => '\p{Cyrillic}',
            'ja' => '[\p{Hiragana}\p{Katakana}]', 'zh' => '\p{Han}',
        ];
        foreach ($scripts as $code => $pattern) {
            if (preg_match("/$pattern/u", $topic)) {
                return $code;
            }
        }
        return 'en';
    }
}
