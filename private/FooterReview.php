<?php
/** Short plain-text preview; the full review remains available through its link. */
function footerReviewExcerpt(array $review): string
{
    $source = trim((string)($review['shorttext'] ?? '')) !== '' ? $review['shorttext'] : ($review['text'] ?? '');
    $text = trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($source), ENT_QUOTES | ENT_HTML5, 'UTF-8')) ?? '');
    $words = preg_split('/\s+/u', $text, -1, PREG_SPLIT_NO_EMPTY);
    $excerpt = implode(' ', array_slice($words, 0, 24));
    if (mb_strlen($excerpt, 'UTF-8') > 150) {
        $excerpt = mb_substr($excerpt, 0, 151, 'UTF-8');
        $space = mb_strrpos($excerpt, ' ', 0, 'UTF-8');
        $excerpt = mb_substr($excerpt, 0, $space !== false ? $space : 150, 'UTF-8');
    }
    return $excerpt !== $text ? rtrim($excerpt, " \t\n\r\0\x0B.,;:!?").'...' : $text;
}
