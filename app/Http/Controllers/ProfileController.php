<?php

namespace App\Http\Controllers;

use App\Models\{ProfileDraft, User};
use App\Rules\PlainText;
use App\Support\{AvatarPreview, Membership, PublicProfile};
use Illuminate\Http\Request;
use Illuminate\Support\{
    Facades\DB,
    Facades\Storage,
    Str
};
use Illuminate\Validation\{
    Rule,
    ValidationException
};

class ProfileController extends Controller
{
    public const LINK_TYPES = ['LinkedIn', 'Facebook', 'Instagram', 'GitHub', 'Behance', 'Website', 'Other'];

    private const TABS = [
        'basics' => ['بياناتي', 'user-round'],
        'experience' => ['الخبرة', 'briefcase-business'],
        'collaboration' => ['التعاون', 'handshake'],
        'files' => ['الملفات', 'files'],
        'links' => ['الروابط', 'link'],
        'review' => ['النشر', 'eye'],
    ];

    private const FILES = ['picture', 'cover', 'cv'];

    private const EDITABLE = ['draft', 'revise', 'active'];

    private function version(?ProfileDraft $draft, array $snapshot): string
    {
        return $draft?->revision ?? hash_hmac('sha256', json_encode($snapshot, JSON_THROW_ON_ERROR), config('app.key'));
    }

    private function missing(array $data): array
    {
        $problems = [];
        if (blank($data['name'])) {
            $problems['basics'][] = 'اكتب اسمك';
        }
        if (blank($data['profile']['role'] ?? null)) {
            $problems['basics'][] = 'اكتب المسمى الوظيفي';
        }
        if (blank($data['profile']['bio'] ?? null)) {
            $problems['basics'][] = 'اكتب نبذة قصيرة عنك';
        }
        if (! internationalPhone($data['whatsapp'], mobileOnly: true)) {
            $problems['basics'][] = 'أضف رقم WhatsApp صحيح';
        }
        if (!collect($data['items'])->contains(fn($item) => filled($item['description'] ?? null))) {
            $problems['collaboration'][] = 'اكتب خدمة واحدة أو احتياج واحد على الأقل';
        }
        foreach ($data['items'] as $item) {
            if (filled($item['description']) && $item['side'] === 'offer' && blank($item['payment'])) {
                $problems['collaboration'][] = 'اختار المقابل لكل خدمة بتقدّمها';
                break;
            }
        }

        return $problems;
    }

    public function edit(Request $r)
    {
        $u = $r->user();
        if (!in_array($u->state, self::EDITABLE, true)) {
            return redirect('/status');
        }
        $draft = ProfileDraft::find($u->id);
        $data = $draft?->payload ?? ProfileDraft::snapshot($u);
        $revision = $this->version($draft, $data);
        $tabs = self::TABS;
        $tab = (string) $r->string('tab', $data['tab']);
        abort_unless(isset($tabs[$tab]), 404);
        $terms = listingTerms();
        $missing = $this->missing($data);
        $p = $data['profile'];
        $exit = $u->state === 'active' ? '/home' : '/';

        $canRepublish = ProfileDraft::canRepublish($u);
        $pendingSections = $draft ? ProfileDraft::pendingSections($u, $data) : [];

        return view('people.edit', compact('canRepublish', 'pendingSections', 'u', 'draft', 'data', 'revision', 'tabs', 'tab', 'terms', 'missing', 'p', 'exit'));
    }

    public function file(Request $r, string $slot)
    {
        abort_unless(in_array($slot, self::FILES, true) && in_array($r->user()->state, self::EDITABLE, true), 404);
        $draft = ProfileDraft::find($r->user()->id);
        $p = $draft ? $draft->payload['profile'] : $r->user()->profile;

        $path = $p[$slot] ?? null;

        return $slot === 'cv' ? privateFile($path)
            : privateImage($path, $slot === 'picture' && $r->query('size') === 'avatar');
    }

    private function rules(string $tab): array
    {
        $aud = Rule::in(array_keys(config('mtc.audience')));
        $experience = [];
        foreach (array_keys(config('mtc.categories')) as $kind) {
            $experience[$kind] = 'nullable|array|max:25';
            $experience[$kind . '.*'] = ['integer', 'distinct', Rule::exists('terms', 'id')->where(fn($q) => $q->where('kind', $kind)->where('state', 'active'))];
        }
        $rules = [
            'basics' => [
                'name' => ['nullable', 'string', 'max:90', new PlainText],
                'role' => ['nullable', 'string', 'max:90', new PlainText],
                'city' => ['nullable', 'string', 'max:90', new PlainText],
                'bio' => ['nullable', 'string', 'max:900', new PlainText],
                'whatsapp' => 'nullable|string|regex:/^\+?[0-9]{8,15}$/',
                'contact' => 'nullable|email|max:150'
            ],
            'experience' => $experience + ['years' => 'nullable|integer|min:0|max:90', 'time' => ['nullable', 'string', 'max:100', new PlainText]],
            'collaboration' => [
                'items' => 'nullable|array|max:24',
                'items.*.side' => 'required|in:offer,need',
                'items.*.kind' => ['nullable', Rule::in(config('mtc.kinds'))],
                'items.*.description' => ['nullable', 'string', 'max:500', new PlainText],
                'items.*.payment' => ['nullable', Rule::in(array_keys(config('mtc.payments')))],
                'items.*.private' => 'sometimes|in:on,1',
                'items.*.paused' => 'sometimes|in:on,1'
            ],
            'files' => ['picture' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:3072', 'cover' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:4096', 'cv' => 'nullable|file|mimes:pdf|max:5120', 'cv_access' => ['sometimes', 'required', $aud]],
            'links' => ['links' => 'nullable|array|max:12', 'links.*.url' => 'nullable|url:http,https|max:500', 'links.*.type' => ['sometimes', 'required', 'string', Rule::in(self::LINK_TYPES)], 'links.*.label' => ['nullable', 'string', 'max:36', new PlainText], 'links.*.access' => ['required', $aud]],
        ];

        return $tab === 'legacy' ? array_merge(...array_values($rules)) : $rules[$tab];
    }

    public static function pendingRevision(User $user): string
    {
        return hash_hmac('sha256', $user->id . '|' . $user->getRawOriginal('profile'), config('app.key'));
    }

    public function updatePending(Request $r)
    {
        $user = $r->user();
        if ($user->state !== 'pending') {
            return redirect('/status')->with('ok', 'حالة طلبك اتغيّرت. راجع الإشعارات قبل متابعة التعديل.');
        }
        $input = $r->validate([
            'revision' => 'required|string',
            'picture' => $this->rules('files')['picture'] . '|dimensions:max_width=6000,max_height=6000',
            'skill' => $this->rules('experience')['skill'],
            'skill.*' => $this->rules('experience')['skill.*'],
            'edit_skills' => 'sometimes|accepted',
        ], ['picture.*' => 'اختار صورة JPG أو PNG أو WebP لحد 3 MB وبحد أقصى 6000 بكسل لكل بُعد.', 'skill.max' => 'اختار لحد 25 مهارة.', 'skill.*.exists' => 'في مهارة مبقتش متاحة، راجع اختياراتك.']);
        $upload = null;
        try {
            if ($r->hasFile('picture')) {
                $upload = savePrivate($r->file('picture'), 'people/' . $user->id);
                ensureThat(Storage::disk('local')->size($upload) === $r->file('picture')->getSize(), 'رفع الصورة ما اكتملش. جرّب تاني.');
            }
            $old = DB::transaction(function () use ($user, $input, $upload) {
                $current = User::lockForUpdate()->findOrFail($user->id);
                ensureThat($current->state === 'pending' && hash_equals(self::pendingRevision($current), $input['revision']), 'بيانات الطلب اتغيّرت. حدّث الصفحة قبل الحفظ.');
                $profile = $current->profile ?? [];
                $old = null;
                if ($upload) {
                    $old = $profile['picture'] ?? null;
                    $profile['picture'] = $upload;
                    unset($profile['li_picture']);
                }
                if (isset($input['edit_skills']) || isset($input['skill'])) {
                    $profile['skill'] = array_values(array_map('intval', $input['skill'] ?? []));
                }
                $current->profile = $profile;
                $current->save();

                return $old;
            });
        } catch (\Throwable $e) {
            if ($upload) {
                Storage::disk('local')->delete($upload);
            }
            throw $e;
        }
        if ($old) {
            DB::afterCommit(fn() => Storage::disk('local')->delete([$old, AvatarPreview::path($old)]));
        }

        return redirect('/status')->with('ok', 'اتحفظت تعديلاتك وطلبك لسه قيد المراجعة بنفس تاريخ التقديم.');
    }

    public function save(Request $r)
    {
        return $this->saveStep($r, false);
    }

    private function saveStep(Request $r, bool $publish)
    {
        abort_unless(in_array($r->user()->state, self::EDITABLE, true), 403);
        // A member may still have the old single-page editor open. Import it privately.
        $legacy = !$publish && !$r->has('tab') && $r->has(['name', 'cv_access']);
        $editTabs = array_diff(array_keys(self::TABS), ['review']);
        if (!$legacy) {
            $r->validate(['tab' => ['required', Rule::in($editTabs)], 'revision' => 'required|string', 'goto' => ['nullable', Rule::in([...array_keys(self::TABS), 'exit'])]]);
        }
        $tab = $legacy ? 'legacy' : $r->tab;
        if (($legacy || $tab === 'basics') && is_string($r->input('whatsapp'))) {
            // Previously opened forms can still submit a selected country.
            $r->validate(['phone_region' => ['nullable', 'string', Rule::in(array_keys(config('phone_regions')))]]);

            $number = internationalPhone($r->input('whatsapp'), $r->input('phone_region'), mobileOnly: true);

            if (!$number) {
                throw ValidationException::withMessages(['whatsapp' => 'راجع الرقم. اكتب رقم الموبايل المصري كامل، ولو رقم دولي ابدأ بعلامة + أو 00.']);
            }
            $r->merge(['whatsapp' => $number]);
        }
        $input = $r->validate($this->rules($tab), [
            'whatsapp.regex' => 'راجع رقم WhatsApp واكتبه كامل.',
            'contact.email' => 'راجع صيغة إيميل التواصل.',
            'links.*.type.in' => 'اختار نوع الرابط من القائمة.',
            'links.*.url.url' => 'اكتب الرابط كامل بداية من https://',
        ]);
        $dest = $legacy ? 'review' : ($r->input('goto') ?: $tab);
        $saved = $legacy ? $editTabs : [$tab];
        $created = [];
        try {
            // Store private files before reserving the single SQLite writer.
            // State and draft revision are checked again inside the transaction.
            if (in_array('files', $saved, true)) {
                foreach (self::FILES as $slot) {
                    if ($r->hasFile($slot)) {
                        $created[$slot] = savePrivate($r->file($slot), 'people/' . $r->user()->id);
                    }
                }
            }
            $result = DB::transaction(function () use ($r, $legacy, $saved, $dest, $input, $tab, $created, $publish) {
                $u = User::lockForUpdate()->findOrFail($r->user()->id);
                abort_unless(in_array($u->state, self::EDITABLE, true), 403);
                abort_if($publish && ! ProfileDraft::canRepublish($u), 403);
                $draft = ProfileDraft::whereKey($u->id)->lockForUpdate()->first();
                $data = $draft?->payload ?? ProfileDraft::snapshot($u);
                ensureThat($legacy ? !$draft : hash_equals($this->version($draft, $data), $r->revision), 'في مسودة أحدث. افتح البروفايل من جديد عشان تراجعها.');
                $p = $data['profile'];
                $obsolete = [];
                foreach ($saved as $part) {
                    switch ($part) {
                        case 'basics':
                            foreach (['name', 'whatsapp'] as $key) {
                                if (array_key_exists($key, $input)) {
                                    $data[$key] = $input[$key];
                                }
                            }
                            foreach (['role', 'city', 'bio', 'contact'] as $key) {
                                if (array_key_exists($key, $input)) {
                                    $p[$key] = $input[$key];
                                }
                            }
                            break;
                        case 'experience':
                            foreach (array_keys(config('mtc.categories')) as $key) {
                                $p[$key] = array_map('intval', array_values($input[$key] ?? []));
                            }
                            if (array_key_exists('years', $input)) {
                                $p['years'] = isset($input['years']) ? (int) $input['years'] : null;
                            }
                            if (array_key_exists('time', $input)) {
                                $p['time'] = $input['time'];
                            }
                            break;
                        case 'collaboration':
                            $data['items'] = [];
                            foreach ($input['items'] ?? [] as $i) {
                                $offer = $i['side'] === 'offer';
                                $data['items'][] = [
                                    'side' => $i['side'],
                                    'kind' => $i['kind'] ?? null,
                                    'description' => $i['description'] ?? null,
                                    'payment' => $offer ? ($i['payment'] ?? null) : null,
                                    'private' => !$offer && !empty($i['private']),
                                    'paused' => !empty($i['paused'])
                                ];
                            }
                            break;
                        case 'files':
                            $p['cv_access'] = $input['cv_access'] ?? ($p['cv_access'] ?? 'hidden');
                            foreach (self::FILES as $slot) {
                                if (!$r->boolean('remove_' . $slot) && !$r->hasFile($slot)) {
                                    continue;
                                }
                                $previous = $p[$slot] ?? null;
                                if ($previous && $previous !== $u->p($slot)) {
                                    $obsolete[] = $previous;
                                    if ($slot === 'picture') {
                                        $obsolete[] = AvatarPreview::path($previous);
                                    }
                                }
                                if ($slot === 'picture') {
                                    unset($p['li_picture']);
                                }
                                $p[$slot] = $created[$slot] ?? null;
                            }
                            break;
                        case 'links':
                            $p['links'] = [];
                            foreach ($input['links'] ?? [] as $link) {
                                // Older editors submit just the label. Keep the existing draft and profile format.
                                $label = match ($link['type'] ?? null) {
                                    null => $link['label'] ?? null,
                                    'Other' => $link['label'] ?? 'Other',
                                    default => $link['type'],
                                };
                                $p['links'][] = ['label' => $label, 'url' => $link['url'] ?? null, 'access' => $link['access']];
                            }
                            break;
                    }
                }
                $data['profile'] = $p;
                $data['tab'] = $dest === 'exit' ? $tab : $dest;
                $data['saved'] = array_values(array_unique(array_merge($data['saved'], $saved)));
                if ($publish && ! $this->missing($data)) {
                    $result = $this->applyProfile($u, $draft, $data, null);
                    $result['obsolete'] = array_merge($obsolete, $result['obsolete']);

                    return $result;
                }
                $draft ??= new ProfileDraft(['user_id' => $u->id]);
                $draft->payload = $data;
                $draft->revision = (string) Str::uuid();
                $draft->save();

                return ['obsolete' => $obsolete, 'active' => false];
            });
        } catch (\Throwable $e) {
            if ($created) {
                Storage::disk('local')->delete($created);
            }
            throw $e;
        }
        if ($result['obsolete']) {
            Storage::disk('local')->delete($result['obsolete']);
        }
        if ($publish) {
            if (! $result['active']) {
                return redirect('/profile?tab=review')->withErrors(['form' => 'حفظنا التعديلات في المسودة. كمّل البيانات المطلوبة عشان تنشر.']);
            }

            return redirect('/people/' . $r->user()->id)->with('ok', $result['hidden']
                ? 'حفظنا التعديلات والبروفايل لسه مخفي.' : 'تم نشر تعديلات البروفايل.');
        }
        $url = $dest === 'exit' ? ($r->user()->state === 'active' ? '/home' : '/') : '/profile?tab=' . $dest;

        if ($r->hasFile('cv') || $r->boolean('remove_cv')) {
            return redirect($url)->with('ok', 'اتحفظ تعديل الـCV في المسودة. افتح خطوة «النشر» لتطبيق التعديل على البروفايل.');
        }

        return redirect($url)->with('ok', $legacy ? 'نقلنا بيانات الصفحة القديمة لمسودة. راجعها قبل النشر.' : 'اتحفظت المسودة. تقدر تكمّل في أي وقت.');
    }

    public function publish(Request $r)
    {
        if ($r->has('publish_changes')) {
            abort_unless(ProfileDraft::canRepublish($r->user()), 403);
            $r->validate(['publish_changes' => 'required|in:1', 'goto' => 'prohibited', 'visibility' => 'prohibited', 'audience' => 'prohibited']);

            return $this->saveStep($r, true);
        }
        $r->validate([
            'revision' => 'required|string',
            'visibility' => 'sometimes|in:visible,hidden',
            'audience' => 'required_with:previous_audience|in:members,public',
            'previous_audience' => 'sometimes|in:members,public',
        ], ['audience.*' => 'اختار النشر العام أو النشر لأعضاء الموقع فقط.']);
        $out = DB::transaction(function () use ($r) {
            $u = User::lockForUpdate()->findOrFail($r->user()->id);
            abort_unless(in_array($u->state, self::EDITABLE, true), 403);
            $draft = ProfileDraft::whereKey($u->id)->lockForUpdate()->first();
            $data = $draft?->payload ?? ProfileDraft::snapshot($u);

            ensureThat(hash_equals($this->version($draft, $data), $r->revision), 'اتغيرت المسودة، راجع آخر نسخة قبل النشر.');

            if ($r->has('previous_audience')) {
                ensureThat(
                    $r->input('previous_audience') === ($u->shareUrl() ? 'public' : 'members'),
                    'جمهور البروفايل اتغيّر. حدّث الصفحة وراجع اختيارك قبل النشر.'
                );
            }

            return $this->applyProfile($u, $draft, $data, $r);
        });
        if ($out['obsolete']) {
            Storage::disk('local')->delete($out['obsolete']);
        }
        if (! $out['active']) {
            return redirect('/status')->with('ok', $out['public']
                ? 'وصل البروفايل للإدارة. الرابط العام هيتفعّل بعد الموافقة.'
                : 'وصل البروفايل للإدارة. هيظهر للأعضاء بعد الموافقة.');
        }

        $message = $out['public'] ? 'تم نشر البروفايل. تقدر تنسخ الرابط العام من أيقونة المشاركة.' : 'تم نشر البروفايل لأعضاء الموقع فقط.';

        return redirect('/people/' . $r->user()->id)->with('ok', $out['hidden'] ? 'حفظنا التعديلات والبروفايل لسه مخفي.' : $message);
    }

    private function publicFields(User $owner, Request $review, array $profile): array
    {
        $options = array_keys(PublicProfile::LABELS + PublicProfile::eligibleLinks($profile['links']));
        $review->validate([
            'public_fields' => 'required|array|min:1|max:' . count($options),
            'public_fields.*' => ['required', 'string', 'distinct', Rule::in($options)],
        ], [
            'public_fields.required' => 'اختار البيانات اللي هتظهر على رابطك العام.',
            'public_fields.*.in' => 'راجع اختيارات المشاركة العامة.',
        ]);
        $fields = $review->input('public_fields');
        ensureThat((bool) array_intersect(['name', 'role', 'bio'], $fields), 'اختار الاسم أو المسمى الوظيفي أو النبذة عشان رابطك العام يعرض بيانات عنك.');
        if (! $owner->share_slug && $review->filled('slug')) {
            $review->validate(
                ['slug' => ['string', 'min:3', 'max:48', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/D', Rule::unique('users', 'share_slug')]],
                ['slug.*' => 'اختار عنوان متاح من ٣ إلى ٤٨ حرف إنجليزي صغير أو رقم، وممكن تفصل بينهم بشرطة.']
            );
            $owner->share_slug = $review->input('slug');
        }

        return array_values($fields);
    }

    // Both entry points hold the account and draft locks. Only the review
    // form may grant first-publication consent or change profile visibility.
    private function applyProfile(User $u, ?ProfileDraft $draft, array $data, ?Request $review): array
    {
        validator($data, array_fill_keys(['name', 'profile.role', 'profile.city', 'profile.bio', 'profile.time', 'items.*.description', 'profile.links.*.label'], ['nullable', new PlainText]))->validate();
        $missing = $this->missing($data);
        ensureThat(! $missing, implode(' · ', collect($missing)->flatten()->all()));
        $active = $u->state === 'active';
        $automatic = Membership::autoAccepts($u);
        if (! $active) {
            abort_unless($review, 403);
            ensureThat(! $automatic || $review->input('membership_mode') === 'automatic', 'القبول بقى تلقائي. راجع موافقتك على النشر الفوري وحاول تاني.');
            $review->validate(['consent' => 'accepted'], ['consent.accepted' => 'راجع اختيارك ووافق على نشر البروفايل.']);
        }
        $p = $data['profile'];
        $p['links'] = collect($p['links'] ?? [])->filter(fn($link) => filled($link['url']))->map(fn($link) => ['label' => $link['label'] ?: 'Website', 'url' => $link['url'], 'access' => $link['access']])->values()->all();
        $obsolete = [];
        foreach (self::FILES as $slot) {
            if ($u->p($slot) && $u->p($slot) !== ($p[$slot] ?? null)) {
                $obsolete[] = $u->p($slot);
                if ($slot === 'picture') {
                    $obsolete[] = AvatarPreview::path($u->p($slot));
                }
            }
        }
        $u->name = $data['name'];
        $neededMobile = ! internationalPhone($u->whatsapp, mobileOnly: true);
        $u->whatsapp = internationalPhone($data['whatsapp']);
        if (! $active) {
            $p['submitted_at'] = now()->toDateTimeString();
            $u->state = $automatic ? 'active' : 'pending';
            if ($automatic) {
                $u->joined_at = now();
                $u->review_note = null;
            }
        } elseif ($u->hidden && $review?->visibility === 'visible') {
            ensureThat(! str_ends_with($u->email, '@mtc.invalid'), 'حدّث إيميل الإدارة الأول من الإعدادات.');
            $u->hidden = false;
            $u->available = $review->boolean('available');
        }
        // An application in manual review has no public URL until acceptance.
        unset($p['public_on_approval']);
        if ($review?->has('audience')) {
            $fields = [];
            if ($review->input('audience') === 'public' && ! $u->hidden) {
                $fields = PublicProfile::withSections($u->shareUrl() ? $u->share_fields : $this->publicFields($u, $review, $p));
            }
            if ($u->state === 'pending') {
                if ($fields) {
                    $p['public_on_approval'] = $fields;
                }
            } else {
                PublicProfile::setAudience($u, $fields);
            }
        }
        $u->profile = $p;
        $u->save();
        if ($neededMobile) {
            EventsController::recheckWaiting($u->id);
        }
        DB::table('listings')->where('user_id', $u->id)->delete();
        foreach ($data['items'] as $i) {
            if (blank($i['description'])) {
                continue;
            }
            DB::table('listings')->insert([
                'user_id' => $u->id,
                'side' => $i['side'],
                'kind' => $i['kind'] ?: 'أخرى',
                'description' => $i['description'],
                'payment' => $i['payment'],
                'private' => $i['private'],
                'active' => ! $i['paused'],
                'created_at' => now(),
            ]);
        }
        $draft?->delete();

        if ($automatic) {
            inform($u->id, 'حالة عضويتك · ' . stateLabel('active'), '/status');
            recordAction('قبول عضوية تلقائي', $u->id);
        }

        return [
            'active' => $active || $automatic,
            'hidden' => $u->hidden,
            'obsolete' => $obsolete,
            'public' => (bool) $u->shareUrl() || ! empty($p['public_on_approval']),
        ];
    }
}
