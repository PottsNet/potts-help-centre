<?php

declare(strict_types=1);

namespace PottsMemberHelp;

use Fisharebest\Webtrees\DB;
use Fisharebest\Webtrees\Tree;

use stdClass;

use function array_filter;
use function array_map;
use function array_unique;
use function array_values;
use function collect;
use function explode;
use function implode;
use function json_decode;
use function json_encode;
use function in_array;
use function is_array;
use function is_file;
use function max;
use function preg_replace;
use function property_exists;
use function sort;
use function strtolower;
use function str_replace;
use function strtok;
use function strip_tags;
use function trim;

final class HelpRepository
{
    public const AUDIENCE_VISITORS = 'visitors';
    public const AUDIENCE_MEMBERS = 'members';
    public const AUDIENCE_EVERYONE = 'everyone';
    public const DEFAULT_LANGUAGE = 'en';

    public function __construct(
        private readonly string $moduleName,
        private readonly string $defaultsFile
    ) {
    }

    /** @return array<string,array{title:string,description:string,group:string}> */
    public function categories(): array
    {
        return [
            'visitor-start' => [
                'title' => 'Using webtrees',
                'description' => 'Learn how this family-history website is organised and how to begin.',
                'group' => 'visitors',
            ],
            'searching-viewing' => [
                'title' => 'Searching and viewing',
                'description' => 'Find people and understand names, dates, places and records.',
                'group' => 'visitors',
            ],
            'individual-pages' => [
                'title' => 'Understanding a person’s page',
                'description' => 'Use Biography, Facts and events, Families and other individual-page tabs.',
                'group' => 'visitors',
            ],
            'charts-tools' => [
                'title' => 'Charts and family links',
                'description' => 'Explore ancestors, descendants, relationships and the interactive tree.',
                'group' => 'visitors',
            ],
            'optional-features' => [
                'title' => 'Biography and optional features',
                'description' => 'Understand relationship labels, historical context, age labels and display choices.',
                'group' => 'visitors',
            ],
            'privacy-accounts' => [
                'title' => 'Privacy and accounts',
                'description' => 'Understand living people, registration, sign-in access and responsible use.',
                'group' => 'visitors',
            ],
            'corrections-contact' => [
                'title' => 'Corrections and contact',
                'description' => 'Report an error, share information or contact the website administrator.',
                'group' => 'visitors',
            ],
            'getting-started' => [
                'title' => 'Editing in webtrees',
                'description' => 'Choose the correct tab, understand permissions and avoid common mistakes.',
                'group' => 'members',
            ],
            'people-families' => [
                'title' => 'People and families',
                'description' => 'Create people and connect parents, partners and children correctly.',
                'group' => 'members',
            ],
            'names' => [
                'title' => 'Names',
                'description' => 'Correct names and record maiden names, nicknames and known-as names.',
                'group' => 'members',
            ],
            'facts-events' => [
                'title' => 'Facts and events',
                'description' => 'Add and update dates, places, occupations, residences and family events.',
                'group' => 'members',
            ],
            'photos-documents' => [
                'title' => 'Photos and documents',
                'description' => 'Upload, describe and link photographs, certificates and other media.',
                'group' => 'members',
            ],
            'sources-research' => [
                'title' => 'Sources and research',
                'description' => 'Record evidence, citations, uncertainty and research notes.',
                'group' => 'members',
            ],
            'biography-content' => [
                'title' => 'Improving the Biography',
                'description' => 'Improve story wording, research notes and intelligent media placement.',
                'group' => 'members',
            ],
            'historical-context' => [
                'title' => 'Historical context',
                'description' => 'Understand and contribute sourced regional history without confusing it with personal events.',
                'group' => 'members',
            ],
            'display-options' => [
                'title' => 'Relationship and display options',
                'description' => 'Adjust relationship, close-relative, historical and age presentation.',
                'group' => 'members',
            ],
            'privacy-good-practice' => [
                'title' => 'Privacy and good practice',
                'description' => 'Protect living people and contribute reliable, respectful family history.',
                'group' => 'members',
            ],
        ];
    }

    /** @return array<string,string> */
    public function audiences(): array
    {
        return [
            self::AUDIENCE_VISITORS => 'Visitors only',
            self::AUDIENCE_MEMBERS => 'Registered members only',
            self::AUDIENCE_EVERYONE => 'Everyone',
        ];
    }

    /** @return array<int,array<string,mixed>> */
    public function defaults(): array
    {
        $articles = is_file($this->defaultsFile) ? include $this->defaultsFile : [];

        return is_array($articles) ? array_values($articles) : [];
    }

    public function ensureSeeded(Tree $tree): void
    {
        if ($this->storedArticles($tree)->isNotEmpty()) {
            return;
        }

        foreach ($this->defaults() as $article) {
            $this->save($tree, $article, 0);
        }
    }

    public function seedFeaturedDefaults(Tree $tree): int
    {
        $existing = $this->storedArticles($tree)->keyBy('slug');
        $updated = 0;

        foreach ($this->defaults() as $article) {
            if (empty($article['featured'])) {
                continue;
            }

            $slug = $this->normaliseSlug((string) ($article['slug'] ?? $article['title'] ?? ''));
            $stored = $existing->get($slug);
            if (!$stored instanceof stdClass || (bool) ($stored->featured ?? false)) {
                continue;
            }

            $this->setSetting((int) $stored->block_id, 'featured', '1');
            ++$updated;
        }

        return $updated;
    }


    /** Add bundled screenshot metadata to matching starter articles without replacing article text. */
    public function seedBundledScreenshots(Tree $tree): int
    {
        $existing = $this->storedArticles($tree)->keyBy('slug');
        $updated = 0;

        foreach ($this->defaults() as $article) {
            $screenshot = $this->normaliseScreenshot((string) ($article['screenshot'] ?? ''));
            if ($screenshot === '') {
                continue;
            }

            $slug = $this->normaliseSlug((string) ($article['slug'] ?? $article['title'] ?? ''));
            $stored = $existing->get($slug);
            if (!$stored instanceof stdClass || trim((string) ($stored->screenshot ?? '')) !== '') {
                continue;
            }

            $blockId = (int) $stored->block_id;
            $this->setSetting($blockId, 'screenshot', $screenshot);
            $this->setSetting($blockId, 'screenshot_alt', trim(strip_tags((string) ($article['screenshot_alt'] ?? ''))));
            $this->setSetting($blockId, 'screenshot_caption', trim(strip_tags((string) ($article['screenshot_caption'] ?? ''))));
            $this->setSetting($blockId, 'screenshot_source', trim(strip_tags((string) ($article['screenshot_source'] ?? ''))));
            $this->setSetting($blockId, 'screenshot_source_url', $this->normaliseSourceUrl((string) ($article['screenshot_source_url'] ?? '')));
            ++$updated;
        }

        return $updated;
    }

    /**
     * Add new resource links and improve selected unchanged starter articles.
     * Administrator-customised text and existing resource links are never replaced.
     *
     * @return array{content:int,links:int}
     */
    public function seedRc2Enhancements(Tree $tree): array
    {
        $stored = $this->storedArticles($tree)->keyBy('slug');
        $defaults = (new Collection($this->defaults()))->keyBy(static fn (array $article): string => (string) ($article['slug'] ?? ''));
        $content = 0;
        $links = 0;
        $oldBodies = [
            'enter-places-consistently' => '<p>Follow the place order used by this tree, commonly:</p>\n<p><code>locality, municipality or county, state or region, country</code></p>\n<ul>\n<li>Select an existing place suggestion where it represents the same location.</li>\n<li>Do not create slightly different versions through punctuation or abbreviations alone.</li>\n<li>Use the historical locality in the event place when appropriate, then explain modern boundaries in a note.</li>\n<li>Keep street addresses separate from the broader place hierarchy where webtrees provides address fields.</li>\n<li>Add map coordinates only when reasonably verified.</li>\n</ul>\n<p>Consistent places improve maps, place lists and the country-aware historical context used by Biography.</p>',
            'understand-names-dates-and-places' => '<p>Family-history records are often inconsistent or incomplete.</p>\n<ul>\n<li>A person may have formal names, a maiden surname, married names, nicknames and alternative spellings.</li>\n<li>A starred given name may identify the part of a formal name by which the person was known. The asterisk itself is not normally displayed in the Biography.</li>\n<li><strong>About</strong>, <strong>before</strong> and <strong>after</strong> show uncertainty.</li>\n<li><strong>Between</strong> or <strong>from/to</strong> records a range rather than an exact day.</li>\n<li>Places may use the historical name, a standard modern hierarchy or both.</li>\n</ul>\n<p>Conflicting records can be retained with notes and sources when the evidence is genuinely uncertain. A difference is not always a mistake.</p>',
        ];

        foreach ($defaults as $slug => $default) {
            $article = $stored->get($slug);
            if (!$article instanceof stdClass) {
                continue;
            }

            $defaultLinks = $this->normaliseResourceLinks($default['resource_links'] ?? []);
            if ($defaultLinks !== '[]' && $this->normaliseResourceLinks((string) ($article->resource_links ?? '[]')) === '[]') {
                $this->setSetting((int) $article->block_id, 'resource_links', $defaultLinks);
                ++$links;
            }

            $oldBody = isset($oldBodies[$slug]) ? str_replace('\\n', "\n", $oldBodies[$slug]) : '';
            if ($oldBody !== '' && trim((string) $article->body) === trim($oldBody)) {
                $this->setSetting((int) $article->block_id, 'summary', trim((string) ($default['summary'] ?? $article->summary)));
                $this->setSetting((int) $article->block_id, 'body', trim((string) ($default['body'] ?? $article->body)));
                ++$content;
            }
        }

        return ['content' => $content, 'links' => $links];
    }

    public function missingDefaultCount(Tree $tree): int
    {
        $existingSlugs = $this->storedArticles($tree)
            ->pluck('slug')
            ->filter()
            ->all();

        return (new Collection($this->defaults()))
            ->filter(fn (array $article): bool => !in_array($this->normaliseSlug((string) ($article['slug'] ?? $article['title'] ?? '')), $existingSlugs, true))
            ->count();
    }

    public function seedMissingDefaults(Tree $tree): int
    {
        $existingSlugs = $this->storedArticles($tree)
            ->pluck('slug')
            ->filter()
            ->all();
        $added = 0;

        foreach ($this->defaults() as $article) {
            $slug = $this->normaliseSlug((string) ($article['slug'] ?? $article['title'] ?? ''));
            if (in_array($slug, $existingSlugs, true)) {
                continue;
            }

            $article['slug'] = $slug;
            $this->save($tree, $article, 0);
            $existingSlugs[] = $slug;
            ++$added;
        }

        return $added;
    }

    /**
     * Replace articles whose slugs match bundled starter articles and add any that are missing.
     * Custom articles with other slugs are preserved.
     *
     * @return array{added:int,updated:int}
     */
    public function replaceStarterArticles(Tree $tree): array
    {
        $existing = $this->storedArticles($tree)->keyBy('slug');
        $added = 0;
        $updated = 0;

        foreach ($this->defaults() as $article) {
            $slug = $this->normaliseSlug((string) ($article['slug'] ?? $article['title'] ?? ''));
            $article['slug'] = $slug;
            $stored = $existing->get($slug);

            if ($stored instanceof stdClass) {
                $this->save($tree, $article, (int) $stored->block_id);
                ++$updated;
            } else {
                $this->save($tree, $article, 0);
                ++$added;
            }
        }

        return ['added' => $added, 'updated' => $updated];
    }

    /** @return Collection<int,object> */
    public function articles(Tree $tree, bool $includeUnpublished = false): Collection
    {
        $stored = $this->storedArticles($tree);

        if ($stored->isEmpty()) {
            $stored = (new Collection($this->defaults()))->map(function (array $article, int $index): object {
                $row = (object) $article;
                $row->block_id = 0;
                $row->block_order = (int) ($article['block_order'] ?? $index + 1);
                $row->published = (bool) ($article['published'] ?? true);
                $row->featured = (bool) ($article['featured'] ?? false);
                $row->audience = $this->normaliseAudience((string) ($article['audience'] ?? self::AUDIENCE_MEMBERS));
                $row->requires_modules = $this->normaliseModuleList($article['requires_modules'] ?? '');
                $row->screenshot = trim((string) ($article['screenshot'] ?? ''));
                $row->screenshot_alt = trim((string) ($article['screenshot_alt'] ?? ''));
                $row->screenshot_caption = trim((string) ($article['screenshot_caption'] ?? ''));
                $row->screenshot_source = trim((string) ($article['screenshot_source'] ?? ''));
                $row->screenshot_source_url = trim((string) ($article['screenshot_source_url'] ?? ''));
                $row->language = $this->normaliseLanguage((string) ($article['language'] ?? self::DEFAULT_LANGUAGE));
                $row->translation_key = $this->normaliseTranslationKey((string) ($article['translation_key'] ?? $article['slug'] ?? $article['title'] ?? ''));
                $row->resource_links = $this->normaliseResourceLinks($article['resource_links'] ?? []);
                $row->is_language_fallback = false;
                $row->feedback_yes = 0;
                $row->feedback_no = 0;
                $row->is_default = true;

                return $row;
            });
        }

        if (!$includeUnpublished) {
            $stored = $stored->filter(static fn (object $article): bool => $article->published === true);
        }

        return $stored
            ->sortBy([['block_order', 'asc'], ['title', 'asc']])
            ->values();
    }

    /** @return Collection<int,object> */
    public function articlesForAudience(
        Tree $tree,
        string $audience,
        bool $includeUnpublished = false,
        string|null $language = null
    ): Collection {
        $audience = $this->normaliseAudience($audience);
        $articles = $this->articles($tree, $includeUnpublished)
            ->filter(static fn (object $article): bool => $article->audience === self::AUDIENCE_EVERYONE || $article->audience === $audience)
            ->values();

        return $language === null ? $articles : $this->selectLanguage($articles, $language);
    }

    /**
     * Select the best translation of each article for the requested webtrees language.
     * Exact language tags are preferred, followed by the base language and English.
     *
     * @param Collection<int,object> $articles
     * @return Collection<int,object>
     */
    public function selectLanguage(Collection $articles, string $language): Collection
    {
        $requested = $this->normaliseLanguage($language);
        $base = $this->baseLanguage($requested);

        return $articles
            ->groupBy(static fn (object $article): string => (string) ($article->translation_key ?? $article->slug))
            ->map(function (Collection $variants) use ($requested, $base): object {
                $selected = $variants->first(static fn (object $article): bool => $article->language === $requested)
                    ?? $variants->first(static fn (object $article): bool => $article->language === $base)
                    ?? $variants->first(static fn (object $article): bool => $article->language === self::DEFAULT_LANGUAGE)
                    ?? $variants->first();

                $selected->is_language_fallback = $selected->language !== $requested && $selected->language !== $base;

                return $selected;
            })
            ->sortBy([['block_order', 'asc'], ['title', 'asc']])
            ->values();
    }

    public function findBySlug(Tree $tree, string $slug, bool $includeUnpublished = false): object|null
    {
        return $this->articles($tree, $includeUnpublished)
            ->first(static fn (object $article): bool => $article->slug === $slug);
    }

    public function findById(Tree $tree, int $blockId): object|null
    {
        return $this->articles($tree, true)
            ->first(static fn (object $article): bool => $article->block_id === $blockId);
    }

    /** @param array<string,mixed> $data */
    public function save(Tree $tree, array $data, int $blockId = 0): int
    {
        $title = trim((string) ($data['title'] ?? ''));
        $slug = $this->normaliseSlug((string) ($data['slug'] ?? $title));
        $category = trim((string) ($data['category'] ?? 'getting-started'));
        $summary = trim((string) ($data['summary'] ?? ''));
        $body = trim((string) ($data['body'] ?? ''));
        $audience = $this->normaliseAudience((string) ($data['audience'] ?? self::AUDIENCE_MEMBERS));
        $requiresModules = $this->normaliseModuleList($data['requires_modules'] ?? '');
        $screenshot = $this->normaliseScreenshot((string) ($data['screenshot'] ?? ''));
        $screenshotAlt = trim(strip_tags((string) ($data['screenshot_alt'] ?? '')));
        $screenshotCaption = trim(strip_tags((string) ($data['screenshot_caption'] ?? '')));
        $screenshotSource = trim(strip_tags((string) ($data['screenshot_source'] ?? '')));
        $screenshotSourceUrl = $this->normaliseSourceUrl((string) ($data['screenshot_source_url'] ?? ''));
        $language = $this->normaliseLanguage((string) ($data['language'] ?? self::DEFAULT_LANGUAGE));
        $translationKey = $this->normaliseTranslationKey((string) ($data['translation_key'] ?? $slug));
        $resourceLinks = $this->normaliseResourceLinks($data['resource_links'] ?? []);
        $published = !empty($data['published']) ? '1' : '0';
        $featured = !empty($data['featured']) ? '1' : '0';
        $blockOrder = max(1, (int) ($data['block_order'] ?? 1));

        if ($blockId > 0) {
            $owned = Compatibility::query('block')
                ->whereEqual('block_id', $blockId)
                ->whereEqual('module_name', $this->moduleName)
                ->whereEqual('gedcom_id', $tree->id())
                ->select('block_id')->exists();

            if (!$owned) {
                $blockId = 0;
            }
        }

        if ($blockId === 0) {
            $blockId = Compatibility::query('block')->insertGetId([
                'gedcom_id' => $tree->id(),
                'module_name' => $this->moduleName,
                'block_order' => $blockOrder,
            ], 'block_id');
        } else {
            Compatibility::query('block')
                ->whereEqual('block_id', $blockId)
                ->update(['block_order' => $blockOrder]);
        }

        $this->setSetting($blockId, 'title', $title);
        $this->setSetting($blockId, 'slug', $slug);
        $this->setSetting($blockId, 'category', $category);
        $this->setSetting($blockId, 'summary', $summary);
        $this->setSetting($blockId, 'body', $body);
        $this->setSetting($blockId, 'audience', $audience);
        $this->setSetting($blockId, 'requires_modules', $requiresModules);
        $this->setSetting($blockId, 'published', $published);
        $this->setSetting($blockId, 'featured', $featured);
        $this->setSetting($blockId, 'screenshot', $screenshot);
        $this->setSetting($blockId, 'screenshot_alt', $screenshotAlt);
        $this->setSetting($blockId, 'screenshot_caption', $screenshotCaption);
        $this->setSetting($blockId, 'screenshot_source', $screenshotSource);
        $this->setSetting($blockId, 'screenshot_source_url', $screenshotSourceUrl);
        $this->setSetting($blockId, 'language', $language);
        $this->setSetting($blockId, 'translation_key', $translationKey);
        $this->setSetting($blockId, 'resource_links', $resourceLinks);

        return $blockId;
    }

    /**
     * Mark the stored version of a bundled translation after sanitisation and
     * normalisation. Ordinary edits leave this baseline intact, so they are
     * detected and protected during subsequent installations.
     */
    public function saveBundledArticle(Tree $tree, array $data, int $blockId): void
    {
        $savedId = $this->save($tree, $data, $blockId);
        $saved = $this->findById($tree, $savedId);
        if ($saved !== null) {
            $this->setSetting($savedId, 'bundled_pack_hash', BundledLanguagePacks::fingerprint($saved));
        }
    }

    public function recordFeedback(Tree $tree, string $slug, bool $helpful): bool
    {
        $this->ensureSeeded($tree);
        $article = $this->storedArticles($tree)
            ->first(static fn (object $item): bool => $item->slug === $slug);

        if (!$article instanceof stdClass) {
            return false;
        }

        $setting = $helpful ? 'feedback_yes' : 'feedback_no';
        $count = max(0, (int) ($article->{$setting} ?? 0)) + 1;
        $this->setSetting((int) $article->block_id, $setting, (string) $count);

        return true;
    }

    public function delete(Tree $tree, int $blockId): void
    {
        $owned = Compatibility::query('block')
            ->whereEqual('block_id', $blockId)
            ->whereEqual('module_name', $this->moduleName)
            ->whereEqual('gedcom_id', $tree->id())
            ->select('block_id')->exists();

        if (!$owned) {
            return;
        }

        Compatibility::query('block_setting')->whereEqual('block_id', $blockId)->delete();
        Compatibility::query('block')->whereEqual('block_id', $blockId)->delete();
    }

    public function nextOrder(Tree $tree): int
    {
        return 1 + (int) Compatibility::query('block')
            ->whereEqual('module_name', $this->moduleName)
            ->whereEqual('gedcom_id', $tree->id())
            ->orderBy('block_order', 'desc')->value('block_order');
    }

    /** @return Collection<int,object> */
    private function storedArticles(Tree $tree): Collection
    {
        $blocks = Compatibility::query('block')
            ->whereEqual('module_name', $this->moduleName)
            ->whereEqual('gedcom_id', $tree->id())
            ->orderBy('block_order')
            ->select('*')->get();

        if ($blocks->isEmpty()) {
            return new Collection();
        }

        $ids = $blocks->pluck('block_id')->map(static fn ($id): int => (int) $id)->all();
        $settings = Compatibility::query('block_setting')
            ->whereIn('block_id', $ids)
            ->select('*')->get()
            ->groupBy(static fn (object $row): int => (int) $row->block_id);

        return $blocks->map(function (object $block) use ($settings): object {
            $article = new stdClass();
            $article->block_id = (int) $block->block_id;
            $article->block_order = (int) $block->block_order;
            $article->title = '';
            $article->slug = '';
            $article->category = 'getting-started';
            $article->summary = '';
            $article->body = '';
            $article->audience = self::AUDIENCE_MEMBERS;
            $article->requires_modules = '';
            $article->screenshot = '';
            $article->screenshot_alt = '';
            $article->screenshot_caption = '';
            $article->screenshot_source = '';
            $article->screenshot_source_url = '';
            $article->language = self::DEFAULT_LANGUAGE;
            $article->translation_key = '';
            $article->resource_links = '[]';
            $article->is_language_fallback = false;
            $article->published = true;
            $article->featured = false;
            $article->feedback_yes = 0;
            $article->feedback_no = 0;
            $article->bundled_pack_hash = '';
            $article->is_default = false;

            foreach ($settings->get($article->block_id, new Collection()) as $setting) {
                $name = (string) $setting->setting_name;
                $value = (string) $setting->setting_value;

                if ($name === 'published' || $name === 'featured') {
                    $article->{$name} = $value === '1';
                } elseif ($name === 'feedback_yes' || $name === 'feedback_no') {
                    $article->{$name} = max(0, (int) $value);
                } elseif (property_exists($article, $name)) {
                    $article->{$name} = $value;
                }
            }

            $article->audience = $this->normaliseAudience((string) $article->audience);
            $article->requires_modules = $this->normaliseModuleList((string) $article->requires_modules);
            $article->language = $this->normaliseLanguage((string) $article->language);
            $article->translation_key = $this->normaliseTranslationKey((string) ($article->translation_key !== '' ? $article->translation_key : $article->slug));
            $article->resource_links = $this->normaliseResourceLinks((string) $article->resource_links);

            return $article;
        });
    }

    private function setSetting(int $blockId, string $name, string $value): void
    {
        Compatibility::query('block_setting')
            ->whereEqual('block_id', $blockId)
            ->whereEqual('setting_name', $name)
            ->delete();

        Compatibility::query('block_setting')->insert([
            'block_id' => $blockId,
            'setting_name' => $name,
            'setting_value' => $value,
        ]);
    }


    private function normaliseScreenshot(string $value): string
    {
        $value = trim(strip_tags($value));
        if ($value === '') {
            return '';
        }

        if (str_starts_with($value, 'module://')) {
            $file = substr($value, 9);
            $file = preg_replace('/[^a-zA-Z0-9._-]/', '', $file) ?? '';
            $extension = strtolower((string) pathinfo($file, PATHINFO_EXTENSION));

            return $file !== '' && in_array($extension, ['png', 'jpg', 'jpeg', 'webp'], true) ? 'module://' . $file : '';
        }

        return filter_var($value, FILTER_VALIDATE_URL) && str_starts_with(strtolower($value), 'https://') ? $value : '';
    }

    private function normaliseSourceUrl(string $value): string
    {
        $value = trim(strip_tags($value));

        return filter_var($value, FILTER_VALIDATE_URL) && str_starts_with(strtolower($value), 'https://') ? $value : '';
    }

    public function normaliseLanguage(string $language): string
    {
        $language = trim(str_replace('_', '-', strip_tags($language)));
        $language = preg_replace('/[^A-Za-z0-9-]/', '', $language) ?? '';
        if ($language === '') {
            return self::DEFAULT_LANGUAGE;
        }

        $parts = explode('-', $language);
        $parts[0] = strtolower($parts[0]);
        foreach ($parts as $index => $part) {
            if ($index > 0 && strlen($part) === 2) {
                $parts[$index] = strtoupper($part);
            }
        }

        return implode('-', $parts);
    }

    private function baseLanguage(string $language): string
    {
        return strtolower((string) (strtok($language, '-') ?: self::DEFAULT_LANGUAGE));
    }

    public function normaliseTranslationKey(string $value): string
    {
        return $this->normaliseSlug($value);
    }

    /** @return list<array{label:string,url:string}> */
    public function resourceLinks(object $article): array
    {
        $decoded = json_decode((string) ($article->resource_links ?? '[]'), true);
        if (!is_array($decoded)) {
            return [];
        }

        return array_values(array_filter($decoded, static fn (mixed $item): bool =>
            is_array($item) && isset($item['label'], $item['url']) && is_string($item['label']) && is_string($item['url'])
        ));
    }

    private function normaliseResourceLinks(mixed $value): string
    {
        if (is_string($value)) {
            $decoded = json_decode($value, true);
            $items = is_array($decoded) ? $decoded : [];
        } elseif (is_array($value)) {
            $items = $value;
        } else {
            $items = [];
        }

        $normalised = [];
        foreach ($items as $item) {
            if (!is_array($item)) {
                continue;
            }
            $label = trim(strip_tags((string) ($item['label'] ?? '')));
            $url = $this->normaliseSourceUrl((string) ($item['url'] ?? ''));
            if ($label !== '' && $url !== '') {
                $normalised[] = ['label' => $label, 'url' => $url];
            }
        }

        return (string) json_encode(array_values($normalised), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }

    private function normaliseSlug(string $slug): string
    {
        $slug = strtolower(trim(strip_tags($slug)));
        $slug = preg_replace('/[^a-z0-9]+/', '-', $slug) ?? '';
        $slug = trim($slug, '-');

        return $slug !== '' ? $slug : 'help-article';
    }

    private function normaliseAudience(string $audience): string
    {
        return match ($audience) {
            self::AUDIENCE_VISITORS,
            self::AUDIENCE_EVERYONE => $audience,
            default => self::AUDIENCE_MEMBERS,
        };
    }

    private function normaliseModuleList(mixed $modules): string
    {
        if (is_array($modules)) {
            $items = $modules;
        } else {
            $items = explode(',', (string) $modules);
        }

        $items = array_map(static fn (mixed $module): string => trim((string) $module), $items);
        $items = array_filter($items, static fn (string $module): bool => $module !== '');
        $items = array_values(array_unique($items));
        sort($items);

        return implode(',', $items);
    }
}
