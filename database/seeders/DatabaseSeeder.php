<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class DatabaseSeeder extends Seeder
{
    /** A repeat-safe preview for contributors, with no shared login credentials. */
    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            throw new RuntimeException('Demo content is only available in local and testing environments.');
        }

        DB::transaction(function () {
            if (User::whereIn('email', ['demo-designer@example.test', 'demo-developer@example.test'])->exists()) {
                return;
            }

            $people = [];
            foreach ([
                ['demo-designer', 'ندى التجريبية', 'Product Designer', 'Figma', 'مراجعة تصميم تطبيق على الموبايل'],
                ['demo-developer', 'عمر التجريبي', 'Software Engineer', 'Laravel', 'مراجعة مشروع Laravel وتقديم ملاحظات'],
            ] as [$id, $name, $role, $skill, $offer]) {
                $person = new User(['name' => $name, 'email' => $id.'@example.test', 'password' => Str::random(48)]);
                $person->state = 'active';
                $person->joined_at = now();
                $person->profile = [
                    'city' => 'المنصورة', 'role' => $role, 'years' => 4, 'bio' => $offer,
                    'skill' => DB::table('terms')->where('kind', 'skill')->where('label', $skill)->pluck('id')->all(),
                ];
                $person->save();
                DB::table('listings')->insert([
                    'user_id' => $person->id, 'kind' => 'مساعدة سريعة', 'side' => 'offer',
                    'description' => $offer, 'payment' => 'free', 'created_at' => now(),
                ]);
                $people[] = $person->id;
            }

            $event = DB::table('events')->insertGetId([
                'title' => 'Demo Meetup · من الفكرة للتجربة', 'place' => 'Demo space',
                'description' => 'لقاء تجريبي للتعارف وتجربة تسجيل الحضور.', 'author' => $people[0],
                'starts' => today()->addWeek()->setHour(17), 'ends' => today()->addWeek()->setHour(19),
                'state' => 'published', 'public_preview' => true, 'created_at' => now(),
            ]);
            DB::table('rsvps')->insert(['event_id' => $event, 'user_id' => $people[1], 'state' => 'confirmed', 'created_at' => now()]);
            $metadata = ['state' => 'published', 'created_at' => now(), 'updated_at' => now(), 'published_at' => now()];
            DB::table('opportunities')->insert($metadata + ['user_id' => $people[0], 'published' => json_encode([
                'title' => 'Prototype feedback', 'kind' => 'مساعدة سريعة', 'payment' => 'free',
                'description' => 'محتاجين رأيك في تجربة التسجيل في لقاء تجريبي.', 'place' => 'Online', 'skills' => 'UX',
            ], JSON_THROW_ON_ERROR)]);
            DB::table('companies')->insert($metadata + ['user_id' => $people[1], 'published' => json_encode([
                'name' => 'Demo Studio', 'city' => 'المنصورة', 'description' => 'فريق تجريبي لتطوير التطبيقات.',
                'specialties' => ['UX', 'Web Development'], 'links' => [], 'website' => 'https://example.org',
            ], JSON_THROW_ON_ERROR)]);
        });
    }
}
