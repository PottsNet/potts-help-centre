<?php

declare(strict_types=1);

namespace PottsMemberHelp;

/**
 * Read only reviewed language packs shipped in the module. The administrator
 * submits a language code, never a path or a JSON payload.
 */
final class BundledLanguagePacks
{
    public function __construct(private readonly string $directory)
    {
    }

    /** @return array<string,array> */
    public function all(): array
    {
        $packs = [];
        foreach (glob($this->directory . '/potts-help-centre-*.json') ?: [] as $path) {
            if (!is_file($path) || is_link($path) || filesize($path) > 5 * 1024 * 1024) {
                continue;
            }
            $file = basename($path);
            if (!preg_match('/^potts-help-centre-([a-z]{2,3}(?:-[a-z0-9]{2,8})*)\.json$/D', $file, $match)) {
                continue;
            }
            $json = file_get_contents($path);
            $pack = is_string($json) ? json_decode($json, true) : null;
            if (!self::valid($pack, $match[1])) {
                continue;
            }
            $packs[$pack['language']] = $pack;
        }
        ksort($packs);

        return $packs;
    }

    private static function valid(mixed $pack, string $fileLanguage): bool
    {
        if (!is_array($pack) || ($pack['schema'] ?? '') !== 'potts-help-centre-language-pack-v1'
            || !is_string($pack['language'] ?? null) || strtolower($pack['language']) !== $fileLanguage
            || $fileLanguage === 'en' || !is_array($pack['articles'] ?? null)
            || !array_is_list($pack['articles']) || $pack['articles'] === [] || isset($pack['tree'])) {
            return false;
        }
        $keys = [];
        $slugs = [];
        foreach ($pack['articles'] as $item) {
            if (!is_array($item) || ($item['language'] ?? '') !== $pack['language']) {
                return false;
            }
            foreach (['translation_key', 'slug', 'title', 'body', 'summary', 'category', 'audience', 'requires_modules'] as $field) {
                if (!is_string($item[$field] ?? null)) {
                    return false;
                }
            }
            $key = $item['translation_key'];
            $slug = $item['slug'];
            if (!preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/D', $key)
                || !preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/D', $slug)
                || trim(strip_tags($item['title'])) === '' || trim($item['body']) === ''
                || !in_array($item['audience'], ['everyone', 'visitors', 'members'], true)
                || !is_bool($item['published'] ?? null) || isset($keys[$key]) || isset($slugs[$slug])) {
                return false;
            }
            $keys[$key] = true;
            $slugs[$slug] = true;
        }

        return true;
    }

    /**
     * Compare stored, normalised fields, not the original raw pack. Feedback
     * and derived presentation fields are deliberately excluded.
     */
    public static function fingerprint(object $article): string
    {
        $values = [];
        foreach (['title', 'slug', 'translation_key', 'language', 'category', 'summary', 'body',
            'audience', 'requires_modules', 'screenshot', 'screenshot_alt', 'screenshot_caption',
            'screenshot_source', 'screenshot_source_url', 'resource_links'] as $field) {
            $values[$field] = (string) ($article->{$field} ?? '');
        }
        $values['published'] = (bool) ($article->published ?? false);
        $values['featured'] = (bool) ($article->featured ?? false);
        $values['block_order'] = (int) ($article->block_order ?? 0);

        return hash('sha256', json_encode($values, JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR));
    }

    /**
     * Only install a variant of an existing English group. Do not broaden
     * source or pack visibility, overwrite manual translations, or reuse an
     * unrelated article's slug.
     *
     * @return array{data:?array,block_id:int,reason:string}
     */
    public static function plan(array $item, iterable $articles): array
    {
        $skip = static fn (string $reason): array => ['data' => null, 'block_id' => 0, 'reason' => $reason];
        $english = [];
        $matches = [];
        $slugOwners = [];
        $key = $item['translation_key'];
        $language = $item['language'];
        foreach ($articles as $article) {
            $articleLanguage = (string) ($article->language ?? 'en');
            if ((string) ($article->translation_key ?? $article->slug) === $key) {
                if ($articleLanguage === 'en') {
                    $english[] = $article;
                }
                if ($articleLanguage === $language) {
                    $matches[] = $article;
                }
            }
            if ($article->slug === $item['slug']) {
                $slugOwners[] = $article;
            }
        }
        if (count($english) !== 1 || count($matches) > 1) {
            return $skip('unavailable');
        }
        $source = $english[0];
        $existing = $matches[0] ?? null;
        if ($existing !== null && ((string) ($existing->bundled_pack_hash ?? '') !== self::fingerprint($existing))) {
            return $skip('protected');
        }
        if ($existing === null && $slugOwners !== []) {
            return $skip('protected');
        }
        // An audience changed locally may be narrower than the shipped one.
        // A visitors-only and members-only pairing has no common audience.
        $audience = $item['audience'];
        if ($audience === 'everyone') {
            $audience = $source->audience;
        } elseif ($source->audience !== 'everyone' && $source->audience !== $audience) {
            return $skip('unavailable');
        }
        $data = $item;
        $data['audience'] = $audience;
        $data['published'] = $item['published'] && $source->published;
        $data['requires_modules'] = $item['requires_modules'] . ',' . (string) ($source->requires_modules ?? '');
        $data['slug'] = $existing->slug ?? $item['slug'];

        return ['data' => $data, 'block_id' => (int) ($existing->block_id ?? 0), 'reason' => ''];
    }

    /** @return array<string,array{translated:int,total:int,percent:int}> */
    public static function coverage(iterable $articles, array $languages): array
    {
        $groups = [];
        foreach ($articles as $article) {
            if ($article->published) {
                $groups[$article->language][(string) ($article->translation_key ?? $article->slug)] = true;
            }
            $languages[] = $article->language;
        }
        $english = $groups['en'] ?? [];
        $total = count($english);
        $coverage = [];
        foreach (array_unique($languages) as $language) {
            if ($language === 'en') {
                continue;
            }
            $translated = count(array_intersect_key($english, $groups[$language] ?? []));
            $coverage[$language] = [
                'translated' => $translated,
                'total' => $total,
                'percent' => $total === 0 ? 0 : (int) round(100 * $translated / $total),
            ];
        }
        ksort($coverage);
        return $coverage;
    }
}
