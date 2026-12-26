<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DirectorySearchTest extends TestCase
{
    use RefreshDatabase;

    private function member(): User
    {
        return User::factory()->create(['state' => 'active', 'hidden' => false, 'profile' => ['role' => 'Designer']]);
    }

    private function opportunity(User $owner, ?string $published, ?string $pending = null, string $kind = 'توظيف'): int
    {
        $version = fn (?string $title) => $title === null ? null
            : json_encode(['title' => $title, 'kind' => $kind, 'description' => 'تفاصيل الفرصة', 'payment' => 'paid'], JSON_UNESCAPED_UNICODE);

        return DB::table('opportunities')->insertGetId([
            'user_id' => $owner->id, 'state' => $published === null ? 'pending' : 'published',
            'published' => $version($published), 'pending' => $version($pending), 'created_at' => now(),
        ]);
    }

    private function company(User $owner, ?array $published, ?array $pending = null): int
    {
        $company = new Company;
        $company->forceFill([
            'user_id' => $owner->id, 'state' => $pending ? 'pending' : 'published',
            'published' => $published, 'pending' => $pending, 'published_at' => $published ? now() : null,
        ])->save();

        return $company->id;
    }

    private function assertFinds(array $ids, string $path, array $query): void
    {
        $found = $this->get("/$path?".http_build_query($query))->assertOk()
            ->viewData($path === 'companies' ? 'companies' : 'opps')->pluck('id')->all();
        $this->assertEqualsCanonicalizing($ids, $found, json_encode($query, JSON_UNESCAPED_UNICODE));
    }

    public function test_opportunity_search_accepts_arabic_spelling_variants(): void
    {
        $owner = $this->member();
        $engineer = $this->opportunity($owner, 'مهندس برمجيات أول Front-End');
        $designer = $this->opportunity($owner, 'مطلوب مصمّمة جرافيك', kind: 'تدريب');
        $this->actingAs($this->member());

        foreach (['أول', 'اول', 'بـرمجيات', 'front end', 'FRONT-END'] as $text) {
            $this->assertFinds([$engineer], 'opportunities', ['q' => $text]);
        }
        foreach (['مصممة', 'مصممه', 'مُصممة'] as $text) {
            $this->assertFinds([$designer], 'opportunities', ['q' => $text]);
        }
        $this->assertFinds([$designer], 'opportunities', ['q' => 'مصممه', 'kind' => 'تدريب']);
        $this->assertFinds([], 'opportunities', ['q' => 'مصممه', 'kind' => 'توظيف']);
        $this->assertFinds([], 'opportunities', ['q' => 'محاسب']);
    }

    public function test_company_search_accepts_arabic_spelling_variants_in_each_field(): void
    {
        $owner = $this->member();
        $agency = $this->company($owner, ['name' => 'مؤسسة الإبداع', 'description' => 'حلول رقمية للشركات الناشئة',
            'city' => 'المنصورة', 'specialties' => ['UI/UX', 'إدارة المشاريع']]);
        $this->company($owner, ['name' => 'Nile Labs', 'description' => null, 'city' => 'طنطا', 'specialties' => ['Hardware']]);
        $this->actingAs($this->member());

        foreach (['موسسه الابداع', 'رقميه', 'المنصوره', 'اداره المشاريع', 'ui/ux'] as $text) {
            $this->assertFinds([$agency], 'companies', ['q' => $text]);
        }
        $this->assertFinds([$agency], 'companies', ['city' => 'المنصوره']);
        $this->assertFinds([$agency], 'companies', ['specialty' => 'ادارة المشاريع']);
        $this->assertFinds([$agency], 'companies', ['specialty' => 'UI/UX']);
        $this->assertFinds([], 'companies', ['city' => 'المنصوره', 'specialty' => 'hardware']);
    }

    public function test_search_treats_wildcard_characters_as_text(): void
    {
        $owner = $this->member();
        $bonus = $this->opportunity($owner, 'عمولة 50% للمبيعات');
        $this->opportunity($owner, 'مدير مبيعات');
        $this->company($owner, ['name' => 'Nile Labs', 'description' => null, 'city' => null, 'specialties' => ['Web']]);
        $this->actingAs($this->member());

        $this->assertFinds([$bonus], 'opportunities', ['q' => '%']);
        $this->assertFinds([], 'opportunities', ['q' => 'م_ير']);
        $this->assertFinds([], 'companies', ['q' => 'N%s']);
    }

    public function test_search_keeps_pending_versions_and_blocked_owners_private(): void
    {
        $owner = $this->member();
        $peer = $this->member();
        $live = $this->opportunity($owner, 'فرصة أولى', 'نسخة أحدث');
        $draft = $this->opportunity($owner, null, 'مسودة أحدث');
        $details = ['description' => null, 'city' => null, 'specialties' => ['Web']];
        $listed = $this->company($owner, ['name' => 'شركة أولى'] + $details, ['name' => 'شركة أحدث'] + $details);
        $proposed = $this->company($owner, null, ['name' => 'مؤسسة أحدث'] + $details);

        $this->actingAs($peer);
        foreach (['opportunities' => $live, 'companies' => $listed] as $path => $visible) {
            $this->assertFinds([$visible], $path, ['q' => 'اولي']);
            $this->assertFinds([], $path, ['q' => 'احدث']);
        }

        $this->actingAs($owner);
        $this->assertFinds([$draft], 'opportunities', ['mine' => 1, 'q' => 'احدث']);
        $this->assertFinds([$live], 'opportunities', ['mine' => 1, 'q' => 'اولي']);
        $this->assertFinds([$listed, $proposed], 'companies', ['mine' => 1, 'q' => 'احدث']);

        DB::table('blocks')->insert(['user_id' => $owner->id, 'target' => $peer->id]);
        $this->actingAs($peer);
        $this->assertFinds([], 'opportunities', ['q' => 'اولي']);
        $this->assertFinds([], 'companies', ['q' => 'اولي']);
    }
}
