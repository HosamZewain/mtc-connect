<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Rules\PlainText;
use App\Support\{CommunityStats, MemberBasics, PublicProfile};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{Auth, DB, Password};
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;

class AccountController extends Controller
{
    public function landing(Request $request)
    {
        if ($request->user()?->canBrowse()) {
            return (new DirectoryController)->home($request);
        }
        $site = setting('site', siteDefaults());
        $stats = CommunityStats::totals();

        return response()->view('welcome', compact('site', 'stats') + self::featured())->header('Cache-Control', 'private, no-store');
    }

    public static function featured(): array
    {
        $featuredMembers = DirectoryController::homeMembers(User::where(['state' => 'active', 'hidden' => false, 'share_featured' => true])
            ->whereNotNull('share_fields')->whereNotNull('share_slug'))
            ->map(function (User $owner) {
                $card = ['url' => $owner->shareUrl()];
                if (in_array('name', $owner->share_fields, true)) {
                    $card['name'] = $owner->name;
                }
                if (in_array('role', $owner->share_fields, true)) {
                    $card['role'] = $owner->p('role');
                }
                if ($photo = PublicProfile::photo($owner, 'picture')) {
                    $card['picture'] = PublicProfile::imageUrl($owner, 'picture', $photo);
                }

                return $card;
            });

        $featuredEvents = EventsController::withAttendance(['title', 'starts', 'cover', 'id', 'capacity', 'view_count'])->where(['state' => 'published', 'public_preview' => true])->where('ends', '>', now())->orderBy('starts')->limit(3)->get();

        return compact('featuredMembers', 'featuredEvents');
    }

    public function photo(string $name)
    {
        $site = setting('site', siteDefaults());
        abort_unless($site['gallery']['visible'] && in_array("gallery/$name", $site['photos'], true), 404);

        return privateImage("gallery/$name", gallery: true);
    }

    public function form(Request $r)
    {
        if (auth()->check()) {
            return redirect('/status');
        }

        if ($r->is('login', 'register') && $r->filled('event')) {
            $id = $r->query('event');
            if (
                is_string($id) && preg_match('/^[1-9][0-9]{0,17}$/D', $id)
                && DB::table('events')->where(['id' => $id, 'state' => 'published'])->exists()
            ) {
                $r->session()->put('url.intended', '/events/' . $id);
            }
        }

        return view('auth.form', ['mode' => $r->path(), 'li' => session('linked')]);
    }

    public function linkedin(Request $r)
    {
        abort_unless(config('services.linkedin-openid.client_id') && config('services.linkedin-openid.client_secret'), 404);
        if ($r->path() === 'linkedin') {
            return Socialite::driver('linkedin-openid')->redirect();
        }
        try {
            $p = Socialite::driver('linkedin-openid')->user();
        } catch (\Throwable) {
            return redirect('/login')->withErrors('تعذر الدخول من لينكدإن. جرب تاني أو استخدم الإيميل.');
        }
        abort_unless($p->getId(), 422);
        if ($u = User::where('linkedin_id', $p->getId())->first()) {
            if ($u->state === 'suspended') {
                return redirect('/login')->withErrors('بيانات الدخول غير صحيحة.');
            }
            Auth::login($u);
            $r->session()->regenerate();

            return redirect()->intended('/status');
        }
        $pic = (string) $p->getAvatar();
        session(['linked' => ['id' => $p->getId(), 'name' => $p->getName(), 'email' => $p->getEmail(), 'verified' => ($p->user['email_verified'] ?? false) === true, 'picture' => preg_match('~^https://[a-z0-9.-]+\.licdn\.com/~i', $pic) ? $pic : null]]);

        return redirect('/register');
    }

    public function register(Request $r)
    {
        ensureThat(config('mtc.registration'), 'التقديم متوقف مؤقتًا. جرّب تاني قريب.');
        $li = session('linked');
        if (is_string($r->input('email'))) {
            $r->merge(['email' => Str::lower(trim($r->input('email')))]);
        }

        $r->validate(MemberBasics::rules() + [
            'name' => ['bail', 'required', 'string', 'max:90', new PlainText],
            'email' => 'bail|required|string|email|max:180|unique:users',
            'birthday' => 'bail|required|string|date_format:Y-m-d|after:1900-01-01|before_or_equal:' . today()->subYearsNoOverflow(18)->toDateString(),
            'agree' => 'accepted',
            'password' => $li ? 'nullable' : User::NEW_PASSWORD_RULE,
        ], MemberBasics::MESSAGES + [
                'name.string' => 'اكتب اسمك في خانة واحدة.',
                'email.string' => 'اكتب إيميل واحد.',
                'birthday.string' => 'راجع تاريخ الميلاد.',
                'birthday.before_or_equal' => 'الانضمام متاح من يوم عيد ميلادك الـ١٨.',
                'email.unique' => 'الإيميل مسجل بالفعل. ادخل بحسابك الحالي أو استعد كلمة المرور.',
                'password.confirmed' => 'تأكيد كلمة المرور غير متطابق.',
                'password.min' => 'كلمة المرور لازم تكون ٦ أحرف على الأقل.',
            ]);
        $u = new User(['name' => $r->name, 'email' => $r->email, 'password' => $li ? Str::random(60) : $r->password]);
        $u->birthday = $r->birthday;
        $u->whatsapp = internationalPhone($r->whatsapp, mobileOnly: true);
        $u->profile = ['role' => $r->role];
        if ($li) {
            $u->linkedin_id = $li['id'];
            $u->profile = $u->profile + ['li_picture' => $r->boolean('use_picture') ? $li['picture'] : null];
            if ($li['verified'] && strtolower($li['email'] ?? '') === $r->email) {
                $u->email_verified_at = now();
            }
        }
        $u->save();
        $u->refresh();
        session()->forget('linked');
        Auth::login($u, $r->boolean('remember'));
        $r->session()->regenerate();

        $intended = $r->session()->get('url.intended');
        if (is_string($intended) && preg_match('~^/events/[1-9][0-9]{0,17}$~D', $intended)) {
            return redirect()->intended('/');
        }

        return redirect('/');
    }

    public function login(Request $r)
    {
        $data = $r->validate(['email' => 'required|string|email', 'password' => 'required|string']);
        $data['email'] = strtolower($data['email']);
        ensureThat(Auth::attemptWhen($data, fn(User $user) => $user->state !== 'suspended', $r->boolean('remember')), 'بيانات الدخول غير صحيحة.');
        $r->session()->regenerate();
        $r->session()->forget('linked');

        return redirect()->intended($r->user()->state === 'draft' ? '/' : '/status');
    }

    public function resume(Request $r)
    {
        abort_unless($r->ajax(), 404);
        // Resolve the remember cookie first, since restoring the session rotates its CSRF token.
        $viewer = $r->user();

        return response()->json([
            'viewer' => (string) $viewer?->getAuthIdentifier(),
            'csrf' => $r->session()->token(),
        ])->header('Cache-Control', 'private, no-store');
    }

    public function logout(Request $r)
    {
        if ($f = session('push_key')) {
            DB::table('subscriptions')->where('user_id', auth()->id())->where('fingerprint', $f)->delete();
        }
        Auth::logout();
        $r->session()->invalidate();
        $r->session()->regenerateToken();

        return redirect('/')->header('Clear-Site-Data', '"cache"');
    }

    public function reset(Request $r)
    {
        $r->validate(['email' => 'bail|required|string|email']);
        if ($r->path() === 'forgot') {
            try {
                if (!str_ends_with(strtolower($r->email), '@mtc.invalid')) {
                    Password::sendResetLink(['email' => strtolower($r->email)]);
                }
            } catch (\Throwable $error) {
                logger()->error('Password reset transport error', ['exception_type' => get_class($error)]);
            }

            return back()->with('ok', 'لو الحساب مسجل هيوصلك رابط تغيير كلمة المرور.');
        }
        $r->validate(['token' => 'required|string', 'password' => User::NEW_PASSWORD_RULE]);
        $result = Password::reset($r->only('email', 'token', 'password', 'password_confirmation'), function ($u, $pass) {
            $u->password = $pass;
            $u->setRememberToken(Str::random(60));
            $u->save();
            DB::table('sessions')->where('user_id', $u->id)->delete();
        });
        ensureThat($result === Password::PASSWORD_RESET, 'الرابط غير صالح أو انتهت مدته.');

        return redirect('/login')->with('ok', 'تم تغيير كلمة المرور.');
    }

    public function status(Request $r)
    {
        $u = $r->user();

        return match ($u->state) {
            'active' => redirect('/home'),
            'draft' => redirect('/profile'),
            'pending' => view('auth.pending', [
                'skills' => DB::table('terms')->where(['kind' => 'skill', 'state' => 'active'])->orderBy('label')->get(),
                'revision' => ProfileController::pendingRevision($u),
            ]),
            default => view('auth.status')
        };
    }

    public function settings(Request $r)
    {
        $u = $r->user();
        if ($r->isMethod('post')) {
            $r->validate(['action' => 'nullable|in:delete,owner,password,login_email']);
            if ($r->action === 'delete') {
                ensureThat(!$u->super, 'مطلوب نقل مسؤولية الإدارة قبل طلب الحذف.');
                $r->validate(['confirm' => 'accepted']);
                DB::transaction(function () use ($u) {
                    User::lockForUpdate()->findOrFail($u->id);
                    if (!DB::table('reports')->where(['kind' => 'delete', 'user_id' => $u->id])->whereIn('state', ['open', 'assigned'])->exists()) {
                        DB::table('reports')->insert(['user_id' => $u->id, 'kind' => 'delete', 'target' => $u->id, 'subject' => $u->id, 'message' => 'طلب حذف الحساب', 'created_at' => now()]);
                    }
                });

                return back()->with('ok', 'وصل طلب الحذف للإدارة.');
            }
            if ($r->action === 'login_email') {
                abort_unless($u->super && $u->state === 'active' && !str_ends_with($u->email, '@mtc.invalid'), 403);
                $r->merge(['email' => Str::lower(trim((string) $r->string('email')))]);
                $r->validate(['current_password' => 'required|current_password', 'email' => 'required|email|max:180|unique:users'], [
                    'email.unique' => 'الإيميل مسجّل بالفعل. اختار إيميل جديد.',
                    'current_password.current_password' => 'كلمة المرور الحالية غير صحيحة.',
                ]);
                ensureThat(!str_ends_with($r->email, '@mtc.invalid'), 'استخدم بريد فعلي.');
                DB::transaction(function () use ($u, $r) {
                    $owner = User::whereKey($u->id)->where('super', true)->where('state', 'active')->lockForUpdate()->firstOrFail();
                    abort_unless($owner->email === $u->email && $owner->getAuthPassword() === $u->getAuthPassword(), 409);
                    DB::table('password_reset_tokens')->whereIn('email', [$owner->email, $r->email])->delete();
                    $owner->email = $r->email;
                    $owner->email_verified_at = null;
                    $owner->setRememberToken(Str::random(60));
                    $owner->save();
                    recordAction('تغيير إيميل دخول المدير', $owner->id);
                });
                $u->refresh();
                $r->session()->regenerate();

                return redirect('/settings')->with('ok', 'تم تغيير إيميل الدخول. استخدم الإيميل الجديد بنفس كلمة المرور.');
            }
            if ($r->action === 'owner') {
                abort_unless($u->super && str_ends_with($u->email, '@mtc.invalid'), 403);
                $r->merge(['email' => Str::lower(trim((string) $r->string('email')))]);
                $r->validate([
                    'email' => 'required|email|max:180|unique:users',
                    'current_password' => 'required|current_password',
                    'password' => User::NEW_PASSWORD_RULE . '|different:current_password',
                ], ['password.different' => 'اختار كلمة مرور مختلفة عن المؤقتة.']);
                ensureThat(!str_ends_with($r->email, '@mtc.invalid'), 'استخدم بريد فعلي.');
                $u->email = $r->email;
                $u->password = $r->password;
                $u->email_verified_at = now();
                $u->setRememberToken(Str::random(60));
                $u->save();
                $r->session()->forget('activation');
                DB::table('sessions')->where('user_id', $u->id)->delete();
                $r->session()->regenerate();

                return redirect('/settings')->with('ok', 'تم حفظ بريد الدخول وكلمة المرور الجديدة.');
            }
            if ($r->action === 'password') {
                $r->validate(['current_password' => 'required|current_password', 'password' => User::NEW_PASSWORD_RULE]);
                $u->password = $r->password;
                $u->setRememberToken(Str::random(60));
                $u->save();
            } else {
                if ($u->super && !$r->boolean('hidden')) {
                    ensureThat($u->whatsapp && $u->p('bio') && !str_ends_with($u->email, '@mtc.invalid'), 'استكمل بريدك وبروفايلك الأول قبل الظهور للأعضاء.');
                }
                DB::transaction(function () use ($u, $r) {
                    $owner = User::lockForUpdate()->findOrFail($u->id);
                    $owner->hidden = $r->boolean('hidden');
                    if ($r->has('hide_connections')) {
                        $owner->hide_connections = $r->boolean('hide_connections');
                    }
                    $owner->available = !$owner->hidden && $r->boolean('available');
                    $owner->save();
                });
                $u->refresh();
            }

            return back()->with('ok', 'تم الحفظ');
        }
        $blocked = User::whereIn('id', DB::table('blocks')->where('user_id', $u->id)->select('target'))->get();
        $deletion = DB::table('reports')->where(['kind' => 'delete', 'user_id' => $u->id])->latest('id')->first();

        return view('auth.settings', compact('blocked', 'deletion'));
    }
}
