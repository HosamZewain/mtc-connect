<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as Query;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class MemberSearch
{
    // Each group is bidirectional. Additional broad matches only apply to a general job query.
    private const ALIASES = [
        ['مبرمج', 'مبرمجة', 'مبرمجين', 'مطور', 'مطورة', 'مطورين', 'مطور برامج', 'مطور برمجيات', 'مهندس برمجيات', 'مهندسة برمجيات', 'برمجة', 'software engineer', 'software developer', 'programmer', 'developer', 'software development', 'software engineering', 'سوفت وير', 'سوفتوير'],
        ['frontend', 'front end', 'فرونت اند', 'فرونت إند', 'فرونتاند', 'تطوير الواجهات'],
        ['backend', 'back end', 'باك اند', 'باك اند ديفلوبر', 'باك اند ديفيلوبر', 'باكاند', 'تطوير الخلفية'],
        ['full stack', 'fullstack', 'فول ستاك', 'تطوير متكامل'],
        ['mobile development', 'mobile developer', 'تطوير تطبيقات', 'تطبيقات الموبايل', 'مطور تطبيقات'],
        ['qa', 'quality assurance', 'software tester', 'software testing', 'تستنج', 'اختبار البرمجيات', 'مختبر برمجيات'],
        ['designer', 'مصمم', 'مصممة', 'ديزاينر', 'تصميم', 'design'],
        ['graphic designer', 'graphic design', 'مصمم جرافيك', 'جرافيك ديزاين', 'جرافيك ديزاينر'],
        ['ui ux', 'ux ui', 'ui/ux', 'ux/ui', 'تجربة المستخدم', 'تصميم واجهات', 'يو آي يو إكس'],
        ['marketer', 'marketing', 'مسوق', 'مسوّقة', 'تسويق', 'ماركتنج', 'ماركتينج'],
        ['sales', 'مبيعات', 'سيلز', 'مندوب مبيعات'],
        ['business development', 'تطوير الأعمال', 'تطوير اعمال', 'بيزنس ديفيلوبمنت'],
        ['product manager', 'product management', 'مدير منتج', 'إدارة المنتجات'],
        ['project manager', 'project management', 'مدير مشروع', 'مدير مشاريع', 'إدارة المشاريع'],
        ['data analyst', 'data analytics', 'تحليل البيانات', 'محلل بيانات'],
        ['hr', 'human resources', 'موارد بشرية', 'اتش ار'],
        ['accountant', 'محاسب', 'محاسبة', 'accounting'],
        ['content writer', 'copywriter', 'كاتب محتوى', 'كتابة محتوى', 'copywriting'],
        ['cto', 'chief technology officer', 'مدير تقني', 'مدير تكنولوجيا'],
        ['ceo', 'chief executive officer', 'مدير تنفيذي', 'رئيس تنفيذي'],
        ['ai', 'artificial intelligence', 'ذكاء اصطناعي', 'الذكاء الاصطناعي'],
        ['devops', 'dev ops', 'ديف اوبس', 'ديفوبس'],
        ['laravel', 'لارافيل', 'لارافل', 'لارفل', 'لرافيل'],
        ['react', 'reactjs', 'react.js', 'react js', 'رياكت', 'ريأكت', 'ري اكت'],
        ['javascript', 'جافاسكريبت', 'جافا سكريبت', 'جافاسكربت'],
        ['php', 'بي اتش بي', 'بي إتش بي'],
        ['node.js', 'nodejs', 'node js', 'نود جي اس'],
        ['flutter', 'فلاتر', 'فلاتر ديفلوبر'],
        ['python', 'بايثون'], ['figma', 'فيجما', 'فيغما'],
    ];

    private const LOCATIONS = [
        ['المنصورة', 'منصورة', 'mansoura', 'mansourah', 'mansura', 'el mansoura'],
        ['القاهرة', 'قاهرة', 'cairo'], ['الجيزة', 'جيزة', 'giza'],
        ['الإسكندرية', 'اسكندرية', 'alexandria'], ['طنطا', 'tanta'],
        ['دمياط', 'damietta'], ['الزقازيق', 'زقازيق', 'zagazig'],
    ];

    // Related tools are suggestions only, never evidence that a member has a skill.
    private const RELATED = [
        ['laravel', 'php', 'backend', 'back end', 'django', 'node.js', 'python', 'full stack', 'software development'],
        ['react', 'vue', 'angular', 'frontend', 'front end', 'javascript', 'typescript', 'full stack', 'software development'],
        ['android', 'ios', 'flutter', 'react native', 'mobile development'],
        ['figma', 'ui/ux', 'design', 'photoshop', 'illustrator'],
        ['marketing', 'seo', 'social media', 'content', 'copywriting', 'growth'],
        ['data analytics', 'data science', 'python', 'machine learning', 'artificial intelligence'],
    ];

    private array $patterns = [];

    private array $groups = [];

    private string $word;

    public function __construct(?string $input)
    {
        $this->word = self::fold($input);
        foreach ([...self::ALIASES, ...self::LOCATIONS, ['أحمد', 'ahmed', 'ahmad']] as $group) {
            $words = array_unique(array_map(self::fold(...), $group));
            foreach ($words as $word) {
                $this->groups[$word] = $words;
            }
        }
        foreach (config('mtc.kind_labels') as $kind => $label) {
            $words = array_map(self::fold(...), [$kind, $label, ...(config('mtc.kind_aliases')[$kind] ?? [])]);
            foreach ($words as $word) {
                $this->groups[$word] = $words;
            }
        }

        // Treat known phrases as one concept; other words may match different profile fields.
        $parts = isset($this->groups[$this->word]) ? [$this->word] : explode(' ', $this->word, 6);
        foreach (array_unique($parts) as $part) {
            if ($part === '') {
                continue;
            }
            $variants = $this->groups[$part] ?? [$part];
            if (in_array($part, ['مبرمج', 'مطور', 'مطورين', 'مبرمجين', 'مبرمجه', 'مطوره', 'برمجه', 'programmer', 'developer'], true)) {
                $variants = array_merge($variants, ['تطوير البرمجيات', 'frontend', 'backend', 'full stack', 'fullstack', 'laravel', 'react', 'flutter', 'php', 'python', 'javascript']);
            }
            $choices = [];
            foreach ($variants as $variant) {
                $literal = preg_quote($variant, '~');
                // Short acronyms like AI and HR must not match unrelated words.
                if (preg_match('/^[a-z]{1,2}$/D', $variant)) {
                    $literal = '\b'.$literal.'\b';
                }
                if ($variant === 'developer') {
                    $literal = '(?<!business )'.$literal;
                }
                $choices[] = $literal;
            }
            $this->patterns[] = '~(?:'.implode('|', $choices).')~u';
        }
    }

    public static function fold(?string $text): string
    {
        $text = strtr(mb_strtolower($text ?? ''), ['أ' => 'ا', 'إ' => 'ا', 'آ' => 'ا', 'ٱ' => 'ا', 'ؤ' => 'و', 'ئ' => 'ي', 'ى' => 'ي', 'ة' => 'ه', 'ـ' => '', '-' => ' ']);

        return Str::squish(preg_replace('/[\x{064B}-\x{065F}\x{0670}\x{200B}-\x{200F}]/u', '', $text));
    }

    // Find folded text anywhere in a column or JSON path such as published->title.
    public static function whereFolded(Builder|Query $query, string $column, string $text, string $boolean = 'and'): void
    {
        $query->getConnection()->getPdo()->sqliteCreateFunction('mtc_fold', self::fold(...), 1);
        $column = $query->getGrammar()->wrap($column);
        // JSON arrays are searched as encoded text, which escapes slashes.
        $query->whereRaw("instr(mtc_fold(replace($column, '\\/', '/')), ?) > 0", [self::fold($text)], $boolean);
    }

    public function score(?string $text): int
    {
        if (! $this->patterns) {
            return 0;
        }
        $value = self::fold($text);

        return count(array_filter($this->patterns, fn ($pattern) => preg_match($pattern, $value)));
    }

    public function filter(Builder $members, Query $listings, Collection $terms, ?string $city): Builder
    {
        // SQLite compares the same normalized text as the PHP term and listing matchers.
        // Bind the pattern, never the member input as SQL or unquoted regex.
        $pdo = DB::connection()->getReadPdo();
        $pdo->sqliteCreateFunction('mtc_matches', static fn ($text, $pattern) => preg_match($pattern, self::fold($text)), 2);
        $city = self::fold($city);
        if ($city !== '') {
            $places = [$city];
            foreach (self::LOCATIONS as $aliases) {
                $forms = array_map(self::fold(...), $aliases);
                if (in_array($city, $forms, true)) {
                    $places = $forms;
                    break;
                }
            }
            $pattern = '~(?:'.implode('|', array_map(fn ($s) => preg_quote($s, '~'), $places)).')~u';
            $members->whereRaw("mtc_matches(json_extract(profile, '$.city'), ?)", [$pattern]);
        }
        $candidates = clone $members;
        foreach ($this->patterns as $pattern) {
            $matches = static fn ($text) => preg_match($pattern, self::fold($text));
            $members->where(function ($w) use ($terms, $pattern, $listings, $matches) {
                $w->whereRaw('mtc_matches(name, ?)', [$pattern]);
                foreach (['role', 'bio', 'city'] as $key) {
                    $w->orWhereRaw("mtc_matches(json_extract(profile, '$.$key'), ?)", [$pattern]);
                }
                $w->orWhereIn('id', (clone $listings)->where(fn ($q) => $q->whereRaw('mtc_matches(kind, ?)', [$pattern])->orWhereRaw('mtc_matches(description, ?)', [$pattern])));
                foreach (config('mtc.categories') as $key => $_) {
                    $ids = $terms->get($key, collect())->filter(fn ($t) => $matches($t->label) || $matches($t->alias))->pluck('id')->all();
                    if ($ids) {
                        $w->orWhereExists(fn ($sub) => $sub->selectRaw('1')->fromRaw("json_each(users.profile, '$.$key')")->whereIntegerInRaw('value', $ids));
                    }
                }
            });
        }

        return $candidates;
    }

    private function matchStrength(?string $text): int
    {
        $value = self::fold($text);
        if ($value === '' || $this->word === '') {
            return 0;
        }
        if ($value === $this->word) {
            return 100;
        }
        $matches = $this->score($value);
        if (! $matches) {
            return 0;
        }
        if (str_contains($value, $this->word)) {
            return str_starts_with($value, $this->word) ? 80 : 65;
        }
        if (in_array($value, $this->groups[$this->word] ?? [], true)) {
            return 75;
        }

        return (int) (50 * $matches / count($this->patterns));
    }

    public function rank(Builder $members, Query $listings, Collection $terms): void
    {
        $tagScores = [];
        foreach (array_keys(config('mtc.categories')) as $key) {
            foreach ($terms->get($key, []) as $term) {
                $strength = max($this->matchStrength($term->label), $this->matchStrength($term->alias));
                if ($strength > 0) {
                    $tagScores[$key][$term->id] = $strength;
                }
            }
        }

        // Use the same visible, filtered listings as the search. Repeating an offer adds no weight.
        $pdo = DB::connection()->getReadPdo();
        $pdo->sqliteCreateFunction('mtc_offer_rank', fn ($kind, $description) =>
            max(7 * $this->matchStrength($kind), 6 * $this->matchStrength($description)), 2);
        $offers = (clone $listings)->whereColumn('user_id', 'users.id')
            ->select(DB::raw('max(mtc_offer_rank(kind, description))'));

        $pdo->sqliteCreateFunction('mtc_member_rank', function ($name, $json) use ($tagScores) {
            $profile = json_decode($json ?? '{}', true);
            $skill = 0;
            foreach ($tagScores as $key => $scores) {
                foreach ($profile[$key] ?? [] as $id) {
                    $skill = max($skill, $scores[$id] ?? 0);
                }
            }

            // Give a full name or title match precedence over incidental mentions.
            $nameScore = $this->matchStrength($name);
            $roleScore = $this->matchStrength($profile['role'] ?? null);

            return ($nameScore === 100 ? 1500 : 10 * $nameScore)
                + ($roleScore === 100 ? 1200 : 9 * $roleScore)
                + 8 * $skill
                + 5 * $this->matchStrength($profile['city'] ?? null)
                + 3 * $this->matchStrength($profile['bio'] ?? null);
        }, 2);
        $members->orderByRaw('mtc_member_rank(users.name, users.profile) + coalesce(('.$offers->toSql().'), 0) desc', $offers->getBindings());
    }

    private function relevance(string $label, ?string $alias): float
    {
        $best = 0;
        $key = self::fold($label);
        $names = [$key, self::fold($alias), ...($this->groups[$key] ?? [])];
        foreach (array_filter($names) as $name) {
            $best = max($best, 1 - levenshtein($this->word, $name) / max(strlen($name), strlen($this->word)));
        }
        foreach (self::RELATED as $related) {
            if ($this->score(implode(' ', $related)) && collect($related)->contains(fn ($tag) => str_contains($key, $tag))) {
                $best += 0.5;
                break;
            }
        }

        return $best + $this->score($label.' '.$alias);
    }

    public function suggestions(Builder $candidates, Collection $terms): array
    {
        // Count only active tags on profiles visible under the current non-text filters.
        $available = [];
        $keys = ['specialty', 'skill', 'field'];
        $columns = array_map(fn ($key) => "profile->$key as $key", $keys);
        $columns[] = 'profile->role as role';
        $roles = [];
        foreach ($candidates->toBase()->select($columns)->cursor() as $profile) {
            if (filled($profile->role)) {
                $roles[$profile->role] = ($roles[$profile->role] ?? 0) + 1;
            }
            foreach ($keys as $key) {
                foreach ((array) json_decode($profile->$key ?? '[]', true) as $id) {
                    $available[$key][$id] = ($available[$key][$id] ?? 0) + 1;
                }
            }
        }
        $options = [];
        foreach ($keys as $key) {
            foreach ($terms->get($key, []) as $term) {
                $count = $available[$key][$term->id] ?? 0;
                if (! $count || in_array($term->label, ['Other', 'Learning'], true)) {
                    continue;
                }
                $options[] = ['label' => $term->label, 'score' => $this->relevance($term->label, $term->alias), 'count' => $count];
            }
        }
        if (! $options) {
            foreach ($roles as $label => $count) {
                $options[] = ['label' => (string) $label, 'score' => $this->relevance((string) $label, null), 'count' => $count];
            }
        }

        return collect($options)->sortBy([['score', 'desc'], ['count', 'desc']])->pluck('label')->unique()->take(5)->values()->all();
    }
}
