<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\{
    Facades\DB,
    Facades\Storage,
    Str
};
use Illuminate\Validation\Rule;

final class PortfolioController extends Controller
{
    public static function visible(User $person, bool $own, bool $connected)
    {
        return DB::table('portfolio_items')->where('user_id', $person->id)
            ->when(!$own, fn($q) => $q->whereIn('access', $connected ? ['members', 'contacts'] : ['members']))
            ->latest('id');
    }

    public function index(Request $request, ?int $id = null)
    {
        $works = self::visible($request->user(), true, false)->get();
        $edit = $id ? $works->firstWhere('id', $id) : null;
        abort_if($id !== null && !$edit, 404);

        return view('people.work', compact('works', 'edit'));
    }

    public function image(Request $request, User $person, int $id)
    {
        $viewer = $request->user();
        abort_unless($viewer->sees($person), 404);
        $item = self::visible($person, $viewer->is($person), $viewer->connection($person)?->state === 'accepted')->where('id', $id)->firstOrFail();
        abort_unless(imageVersion($item->image) === $request->query('v'), 404);

        return privateImage($item->image);
    }

    public function save(Request $request, ?int $id = null)
    {
        $delete = $request->input('action') === 'delete';
        abort_if($delete && $id === null, 404);
        $data = $request->validate(['revision' => $id !== null ? 'required|string' : 'nullable|string'] + ($delete ? [] : [
            'title' => 'required|string|max:120',
            'url' => 'nullable|url:http,https|max:500',
            'access' => ['required', Rule::in(array_keys(config('mtc.audience')))],
            'image' => ($id ? 'nullable' : 'required') . '|image|mimes:jpg,jpeg,webp,png|max:4096|dimensions:max_width=6000,max_height=6000',
        ]), ['title.required' => 'اكتب عنوان العمل.', 'url.url' => 'راجع الرابط واكتبه كامل بداية من https://', 'image.*' => 'اختار صورة JPG أو PNG أو WebP حتى 4 MB وأقصى بُعد 6000 بكسل.']);
        $uid = $request->user()->id;
        $upload = null;
        try {
            $obsolete = DB::transaction(function () use ($request, $uid, $id, $data, $delete, &$upload) {
                User::where('state', 'active')->lockForUpdate()->findOrFail($uid);
                $query = DB::table('portfolio_items')->where('user_id', $uid);
                $row = $id !== null ? $query->where('id', $id)->lockForUpdate()->firstOrFail() : null;
                if ($row) {
                    ensureThat($row->revision === $data['revision'], 'العمل اتغيّر، راجع آخر نسخة قبل الحفظ.');
                }
                if ($delete) {
                    $query->delete();

                    return $row->image;
                }
                if (!$row) {
                    ensureThat($query->count() < 12, 'وصلت للحد الأقصى وهو 12 عمل. تقدر تعدّل عمل موجود.');
                }
                if ($request->hasFile('image')) {
                    $upload = savePrivate($request->file('image'), "people/$uid/work");
                    ensureThat(Storage::disk('local')->size($upload) === $request->file('image')->getSize(), 'رفع الصورة ما اكتملش.');
                }
                $values = [
                    'title' => $data['title'],
                    'url' => $data['url'] ?? null,
                    'image' => $upload ?? $row->image,
                    'access' => $data['access'],
                    'revision' => (string) Str::uuid(),
                    'updated_at' => now()
                ];
                if ($row) {
                    $query->update($values);
                } else {
                    $query->insert($values + ['user_id' => $uid, 'created_at' => now()]);
                }

                return $upload ? $row?->image : null;
            });
        } catch (\Throwable $e) {
            if ($upload) {
                Storage::disk('local')->delete($upload);
            }
            throw $e;
        }
        if ($obsolete) {
            DB::afterCommit(fn() => Storage::disk('local')->delete($obsolete));
        }

        return redirect('/profile/work')->with('ok', $delete ? 'تم حذف العمل.' : 'اتحفظ العمل في بروفايلك.');
    }
}
