<?php

namespace App\Http\Controllers;

use App\Models\Company;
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

class CompaniesController extends Controller
{
    public function index(Request $request)
    {
        $request->validate(['q' => 'nullable|string|max:120', 'city' => 'nullable|string|max:90', 'specialty' => 'nullable|string|max:80']);
        $mine = $request->user()->state === 'active' && $request->boolean('mine');
        $query = $mine ? Company::where('user_id', $request->user()->id) : Company::listed($request->user());
        foreach (['q' => ['name', 'description', 'specialties', 'city'], 'city' => ['city'], 'specialty' => ['specialties']] as $param => $fields) {
            if (! $request->filled($param)) {
                continue;
            }
            $term = '%' . $request->input($param) . '%';
            $query->where(function ($q) use ($fields, $term, $mine) {
                foreach ($fields as $field) {
                    $q->orWhere('published->' . $field, 'like', $term);
                    if ($mine) {
                        $q->orWhere('pending->' . $field, 'like', $term);
                    }
                }
            });
        }
        $companies = $query->latest($mine ? 'updated_at' : 'published_at')->latest('id')->paginate(12)->withQueryString();

        return view('companies.index', compact('companies', 'mine'));
    }

    public function show(Request $request, Company $company)
    {
        $own = $request->user()->state === 'active' && $company->user_id === $request->user()->id;
        abort_unless($own || Company::listed($request->user())->whereKey($company->id)->exists(), 404);

        return view('companies.show', compact('company', 'own'));
    }

    public function media(Request $request, Company $company, string $version, string $slot)
    {
        $user = $request->user();
        $privileged = ($user->state === 'active' && $company->user_id === $user->id) || $user->allowed('reviewCompanies');
        abort_unless($privileged || ($version === 'published' && Company::listed($user)->whereKey($company->id)->exists()), 404);
        $path = $company->{$version}[$slot] ?? null;
        abort_unless($path && imageVersion($path) === $request->query('v'), 404);

        return privateImage($path);
    }

    public function edit(Request $request, ?int $id = null)
    {
        $company = $id !== null ? Company::where('user_id', $request->user()->id)->findOrFail($id) : null;
        $data = $company?->pending ?? $company?->published ?? [];

        return view('companies.edit', compact('company', 'data'));
    }

    private function details(Request $request): array
    {
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'description' => 'nullable|string|max:2500',
            'city' => 'nullable|string|max:90',
            'address' => 'nullable|string|max:300',
            'specialties' => 'required|string|max:600',
            'phone' => 'nullable|string|max:40',
            'whatsapp' => 'nullable|string|max:40',
            'email' => 'nullable|email|max:180',
            'website' => 'nullable|url:http,https|max:500',
            'map' => 'nullable|url:http,https|max:500',
            'links' => 'nullable|array|max:12',
            'links.*' => 'array:type,url,label',
            'links.*.type' => ['required', 'string', Rule::in(Company::NETWORKS)],
            'links.*.url' => 'nullable|url:http,https|max:500',
            'links.*.label' => 'nullable|string|max:40',
        ], ['name.required' => 'اكتب اسم الشركة.', 'specialties.required' => 'اكتب تخصص واحد على الأقل.', 'links.*.url.url' => 'راجع رابط السوشيال واكتبه كامل بداية من https://', 'website.url' => 'اكتب لينك الموقع كامل بداية من https://', 'map.url' => 'راجع رابط الخريطة.', 'email.email' => 'راجع إيميل الشركة.']);
        $tags = collect(preg_split('/[,،;\r\n]+/u', $data['specialties']))->map(fn($s) => Str::squish($s))->filter(fn($s) => $s !== '')->unique(fn($s) => Str::lower($s))->values();
        ensureThat($tags->isNotEmpty() && $tags->count() <= 20 && $tags->every(fn($s) => mb_strlen($s) <= 80), 'اكتب من تخصص واحد لـ20 تخصص، وافصل بينهم بفاصلة. كل تخصص لحد 80 حرف.');
        $data['specialties'] = $tags->all();
        foreach (['phone' => 'التليفون', 'whatsapp' => 'WhatsApp'] as $key => $label) {
            if (blank($data[$key] ?? null)) {
                continue;
            }
            $phone = internationalPhone($data[$key]);
            if (! $phone) {
                throw ValidationException::withMessages([$key => "راجع رقم $label. لو خارج مصر ابدأ بكود الدولة وعلامة +."]);
            }
            $data[$key] = $phone;
        }
        $links = [];
        foreach ($data['links'] ?? [] as $link) {
            if (empty($link['url'])) {
                continue;
            }
            $label = $link['type'] === 'Other' ? ($link['label'] ?? parse_url($link['url'], PHP_URL_HOST)) : $link['type'];
            $links[] = ['label' => $label, 'type' => $link['type'], 'url' => $link['url']];
        }
        $data['links'] = $links;

        return $data;
    }

    public function save(Request $request, ?int $id = null)
    {
        $uid = $request->user()->id;
        if ($id !== null) {
            abort_unless(Company::where('user_id', $uid)->whereKey($id)->exists(), 404);
        }
        $data = $this->details($request);
        $request->validate([
            'revision' => $id !== null ? 'required|integer|min:1' : 'nullable|integer',
            'logo' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:3072|dimensions:max_width=6000,max_height=6000',
            'cover' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:4096|dimensions:max_width=6000,max_height=6000',
            'remove_logo' => 'nullable|boolean',
            'remove_cover' => 'nullable|boolean',
        ], ['logo.*' => 'اللوجو لازم يكون صورة JPG أو PNG أو WebP حتى 3 MB وأقصى بُعد 6000 بكسل.', 'cover.*' => 'صورة الغلاف لازم تكون JPG أو PNG أو WebP حتى 4 MB وأقصى بُعد 6000 بكسل.']);
        $uploads = [];
        try {
            foreach (['logo', 'cover'] as $slot) {
                if ($request->hasFile($slot)) {
                    $uploads[$slot] = savePrivate($request->file($slot), "people/$uid/companies");
                    ensureThat(Storage::disk('local')->size($uploads[$slot]) === $request->file($slot)->getSize(), 'رفع الصورة ما اكتملش. جرّب تاني.');
                }
            }
            $company = DB::transaction(function () use ($request, $id, $data, $uploads, $uid) {
                $row = $id !== null ? Company::where('user_id', $uid)->lockForUpdate()->findOrFail($id) : new Company;
                $before = $row->mediaPaths();
                if ($row->exists) {
                    $this->checkRevision($row, $request);
                    $row->revision++;
                }
                $base = $row->pending ?? $row->published ?? [];
                foreach (['logo', 'cover'] as $slot) {
                    $data[$slot] = $uploads[$slot] ?? ($request->boolean('remove_' . $slot) ? null : ($base[$slot] ?? null));
                }
                $row->user_id = $uid;
                $row->pending = $data;
                $row->state = 'pending';
                $row->note = null;
                $row->reviewer_id = null;
                $row->save();
                $this->cleanUp($before, $row);

                return $row;
            });
        } catch (\Throwable $e) {
            if ($uploads) {
                Storage::disk('local')->delete(array_values($uploads));
            }
            throw $e;
        }

        return redirect('/companies?mine=1')->with('ok', $company->published ? 'التعديلات قيد المراجعة. النسخة المعتمدة لسه ظاهرة للأعضاء.' : 'استلمنا بيانات الشركة. هتظهر في الدليل بعد موافقة الإدارة.');
    }

    private function checkRevision(Company $company, Request $request): void
    {
        ensureThat($request->integer('revision') === $company->revision, 'البيانات اتغيّرت. حدّث الصفحة وراجع آخر نسخة.');
    }

    private function cleanUp(array $before, Company $company): void
    {
        $obsolete = array_values(array_diff($before, $company->mediaPaths()));
        if ($obsolete) {
            DB::afterCommit(fn() => Storage::disk('local')->delete($obsolete));
        }
    }

    public function decide(Request $request, int $id)
    {
        $request->validate(['action' => 'required|in:publish,revise,rejected,archive', 'revision' => 'required|integer', 'note' => 'nullable|required_if:action,revise,rejected|string|max:400'], ['note.required_if' => 'وضّح للعضو سبب الرفض أو التعديل المطلوب.']);
        $action = $request->input('action');
        DB::transaction(function () use ($request, $id, $action) {
            $row = Company::lockForUpdate()->findOrFail($id);
            $own = $row->user_id === $request->user()->id;
            $before = $row->mediaPaths();
            if ($action === 'archive') {
                abort_unless($own || $request->user()->allowed('reviewCompanies'), 403);
                abort_if($row->state === 'archived', 409);
                $this->checkRevision($row, $request);
                $row->pending = $row->pending ?? $row->published;
                $row->published = null;
                $row->published_at = null;
                $row->state = 'archived';
                $message = 'تم إخفاء الشركة من الدليل';
            } else {
                checkedAccess('reviewCompanies');
                abort_if($own && ! $request->user()->super, 403);
                $this->checkRevision($row, $request);
                abort_unless($row->state === 'pending' && $row->pending, 409);
                if ($action === 'publish') {
                    ensureThat($row->submitter?->state === 'active', 'الحساب اللي أضاف الشركة مش نشط.');
                    $row->published = $row->pending;
                    $row->published_at ??= now();
                    $row->pending = null;
                    $row->state = 'published';
                    $message = 'تم اعتماد بيانات الشركة';
                } else {
                    $row->state = $action;
                    $message = $action === 'revise' ? 'مطلوب تعديل بيانات الشركة' : 'تم رفض الطلب';
                }
            }
            $row->note = in_array($action, ['revise', 'rejected']) ? $request->input('note') : null;
            $row->reviewer_id = $request->user()->id;
            $row->revision++;
            $row->save();
            $this->cleanUp($before, $row);
            if (! $own || $action !== 'archive') {
                recordAction($message, $id);
                inform($row->user_id, $message . ' · ' . ($row->pending ?? $row->published)['name'], '/companies/' . $row->id, $row->note);
            }
        });

        return back()->with('ok', 'تم تحديث حالة الشركة.');
    }
}
