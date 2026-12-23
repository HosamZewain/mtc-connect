<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\{
    AttendanceWorkbook,
    MemberSearch
};
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class EventAttendanceController extends Controller
{
    private function event(Request $request, int $id): object
    {
        // RSVP moderators manage registrations, not members' private contact data.
        abort_unless($request->user()->super, 403);

        return DB::table('events')->where('state', 'published')->where('id', $id)->firstOrFail();
    }

    private function confirmed(int $id): Builder
    {
        return User::query()
            ->join('rsvps', 'users.id', '=', 'rsvps.user_id')
            ->where('rsvps.event_id', $id)
            ->where('rsvps.state', 'confirmed')
            ->whereIn('users.state', User::BROWSING_STATES)
            ->select(['users.name', 'users.email', 'users.whatsapp'])
            ->selectRaw("json_extract(users.profile, '$.role') as job_title, json_extract(users.profile, '$.contact') as contact_email")
            ->orderBy('rsvps.id');
    }

    private static function contact(User $person): array
    {
        return [$person->name, $person->contact_email ?: $person->email, $person->job_title ?? '', $person->whatsapp ?? ''];
    }

    public function index(Request $request, int $id)
    {
        $event = $this->event($request, $id);
        $request->validate(['q' => 'nullable|string|max:90', 'phone' => 'nullable|in:yes,no']);
        $query = $this->confirmed($id);
        $total = (clone $query)->count();
        if ($request->filled('q')) {
            DB::connection()->getPdo()->sqliteCreateFunction('mtc_fold', MemberSearch::fold(...), 1);
            $query->whereRaw("instr(mtc_fold(users.name || ' ' || coalesce(json_extract(users.profile, '$.role'), '')), ?) > 0", [MemberSearch::fold($request->input('q'))]);
        }
        if ($request->filled('phone')) {
            $query->whereNull('users.whatsapp', 'and', $request->input('phone') === 'yes');
        }
        $rows = $query->paginate(25)->withQueryString()->through(self::contact(...));

        return view('admin.attendance', compact('event', 'total', 'rows'));
    }

    public function download(Request $request, int $id)
    {
        $event = $this->event($request, $id);
        $contacts = $this->confirmed($id)->cursor()->map(self::contact(...));
        $file = AttendanceWorkbook::make($contacts);
        recordAction('تنزيل قائمة الحضور', (string) $event->id);

        return response($file, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="MTC-event-' . $event->id . '-attendance-' . now()->format('Y-m-d') . '.xlsx"',
            'Cache-Control' => 'private, no-store',
            'X-Robots-Tag' => 'noindex, nofollow',
        ]);
    }
}
