<?php

namespace App\Support;

use App\Models\ProfileDraft;
use App\Models\User;
use App\Rules\PlainText;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

final class MemberBasics
{
    public const FIELDS = ['role', 'whatsapp'];

    public static function rules(array $fields = self::FIELDS): array
    {
        return array_intersect_key([
            'role' => ['bail', 'required', 'string', 'max:90', new PlainText],
            'whatsapp' => ['bail', 'required', 'string', 'max:40', static function ($attribute, $value, $fail) {
                if (! internationalPhone($value, mobileOnly: true)) {
                    $fail('اكتب رقم موبايل صحيح. لو الرقم خارج مصر، ابدأ بكود الدولة.');
                }
            }],
        ], array_flip($fields));
    }

    public const MESSAGES = [
        'role.required' => 'اكتب المسمى الوظيفي، ولو بتدرس ممكن تكتب طالب.',
        'role.string' => 'اكتب المسمى الوظيفي كنص.',
        'role.max' => 'المسمى الوظيفي لازم يكون ٩٠ حرف أو أقل.',
        'whatsapp.required' => 'اكتب رقم الموبايل.',
        'whatsapp.string' => 'اكتب رقم موبايل واحد.',
    ];

    public static function missing(User $user): array
    {
        $fields = [];
        if (blank($user->p('role'))) {
            $fields[] = 'role';
        }
        if (! internationalPhone($user->whatsapp, mobileOnly: true)) {
            $fields[] = 'whatsapp';
        }

        return $fields;
    }

    // Called inside the RSVP transaction, with the account locked.
    public static function complete(User $user, Request $request): void
    {
        $missing = self::missing($user);
        if (! $missing) {
            return;
        }
        $data = $request->validate(self::rules($missing), self::MESSAGES);
        if (isset($data['role'])) {
            $user->profile = array_replace($user->profile ?? [], ['role' => $data['role']]);
        }
        if (isset($data['whatsapp'])) {
            $user->whatsapp = internationalPhone($data['whatsapp'], mobileOnly: true);
        }
        $user->save();

        // Fill empty draft fields without publishing or replacing edits in progress.
        $draft = ProfileDraft::whereKey($user->id)->lockForUpdate()->first();
        if ($draft) {
            $payload = $draft->payload;
            if (isset($data['role']) && blank($payload['profile']['role'] ?? null)) {
                $payload['profile']['role'] = $data['role'];
            }
            if (isset($data['whatsapp']) && blank($payload['whatsapp'] ?? null)) {
                $payload['whatsapp'] = $user->whatsapp;
            }
            if ($payload !== $draft->payload) {
                $draft->payload = $payload;
                $draft->revision = (string) Str::uuid();
                $draft->save();
            }
        }
    }
}
