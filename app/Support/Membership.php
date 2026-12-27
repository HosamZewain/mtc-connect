<?php

namespace App\Support;

use App\Http\Controllers\EventsController;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class Membership
{
    public const PAGE_SIZE = 25;

    public const ACTIONS = [
        'active' => ['pending', 'accept', 'قبول العضوية'],
        'revise' => ['pending', 'reject', 'طلب استكمال'],
        'rejected' => ['pending', 'reject', 'رفض الطلب'],
        'suspended' => ['active', 'suspend', 'إيقاف العضوية'],
        'restore' => ['suspended', 'suspend', 'إعادة التفعيل'],
    ];

    public static function automatic(): bool
    {
        return setting('automatic_membership', false) === true;
    }

    public static function autoAccepts(User $person): bool
    {
        return $person->state === 'draft' && self::automatic();
    }

    public static function manageable(User $staff, User $person): bool
    {
        return ! $person->super && ! $person->is($staff) && ($staff->super || ! $person->permissions);
    }

    public static function revision(User $person): string
    {
        $fields = $person->only(['id', 'state', 'name', 'profile', 'permissions', 'updated_at']);

        return hash_hmac('sha256', json_encode($fields, JSON_THROW_ON_ERROR), config('app.key'));
    }

    // Called with the member locked inside the single or bulk review transaction.
    public static function decide(User $staff, User $u, string $action, ?string $note): void
    {
        [$state, $permission] = self::ACTIONS[$action];
        abort_unless($staff->allowed($permission) && self::manageable($staff, $u), 403);
        abort_unless($u->state === $state, 409);
        if (in_array($action, ['revise', 'rejected', 'suspended'])) {
            ensureThat(filled($note), 'اكتب سبب القرار.');
        }
        $publicOnApproval = $u->state === 'pending' ? $u->p('public_on_approval', []) : [];
        if ($publicOnApproval) {
            $profile = $u->profile;
            unset($profile['public_on_approval']);
            $u->profile = $profile;
        }
        $u->state = $action === 'restore' ? 'active' : $action;
        $u->review_note = $note;
        if ($action === 'active') {
            $u->joined_at = now();
            if ($publicOnApproval) {
                PublicProfile::setAudience($u, $publicOnApproval);
            }
        }
        if ($action === 'suspended') {
            $u->setRememberToken(null);
            DB::table('sessions')->where('user_id', $u->id)->delete();
            DB::table('subscriptions')->where('user_id', $u->id)->delete();
            DB::table('connections')->where(fn ($q) => $q->where('sender', $u->id)->orWhere('recipient', $u->id))->whereIn('state', ['accepted', 'pending'])->update(['state' => 'ended', 'updated_at' => now()]);
        }
        if (in_array($action, ['suspended', 'rejected'], true)) {
            EventsController::removeMember($u->id);
        }
        $u->save();
        inform($u->id, 'حالة عضويتك · '.stateLabel($u->state), '/status', $note);
        recordAction('قرار عضوية '.$action, $u->id, $note ?? '');
    }
}
