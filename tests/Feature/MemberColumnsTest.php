<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MemberColumnsTest extends TestCase
{
    use RefreshDatabase;

    public function test_member_columns_show_saved_values_only_for_the_owner(): void
    {
        $owner = User::factory()->create(['super' => true, 'state' => 'active']);
        $member = User::factory()->create(['state' => 'active', 'whatsapp' => '01012345678',
            'profile' => ['years' => 12], 'profile_views' => 1234]);
        $url = '/admin/members?q='.$member->id;
        $this->actingAs($owner)->get($url)->assertOk()
            ->assertSeeTextInOrder(['رقم الموبايل', 'سنوات الخبرة', 'مشاهدات البروفايل', $member->name, '+201012345678', '12', '1,234'])
            ->assertSee('href="tel:+201012345678"', false)->assertSee('lucide-eye');
        $this->assertSame(1234, $member->refresh()->profile_views);
        $reviewer = User::factory()->create(['state' => 'active', 'permissions' => ['review']]);
        $this->actingAs($reviewer)->get($url)->assertOk()->assertSee($member->name)
            ->assertDontSee('member-phone')->assertDontSee('201012345678')
            ->assertDontSee('member-years')->assertDontSee('member-views')->assertDontSee('1,234');
        $this->actingAs($member)->get($url)->assertForbidden();
    }

    public function test_empty_fields_and_zero_experience_are_distinct(): void
    {
        $owner = User::factory()->create(['super' => true, 'state' => 'active']);
        $member = User::factory()->create(['state' => 'draft', 'profile' => null, 'whatsapp' => null]);
        $url = '/admin/members?q='.$member->id;
        $this->actingAs($owner)->get($url)->assertOk()->assertSeeText('غير مسجّل')
            ->assertSeeText('غير مسجّلة')->assertSee('<bdi dir="ltr">0</bdi>', false)
            ->assertDontSee('tel:')->assertDontSeeText('أقل من سنة');
        $member->forceFill(['profile' => ['years' => 0], 'whatsapp' => '123'])->save();
        $this->get($url)->assertOk()->assertSeeText('أقل من سنة')->assertSeeText('غير صالح')->assertDontSee('tel:');
    }
}
