<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class MemberSortingTest extends TestCase
{
    use RefreshDatabase;

    private function member(string $name, array $attributes = []): User
    {
        return User::factory()->create($attributes + ['name' => $name, 'state' => 'active', 'hidden' => false]);
    }

    public function test_home_shuffles_only_eligible_profiles_for_each_audience(): void
    {
        $viewer = $this->member('Viewer', ['hidden' => true]);
        $public = ['share_featured' => true, 'share_fields' => ['name']];
        foreach (range(1, 4) as $id) {
            $this->member("Public $id", ['share_slug' => "member-$id"] + $public);
        }
        $this->member('Hidden', ['hidden' => true, 'share_slug' => 'hidden-member'] + $public);
        $this->member('Private');
        $this->member('Pending', ['state' => 'pending']);
        $blocked = $this->member('Blocked');
        DB::table('blocks')->insert(['user_id' => $blocked->id, 'target' => $viewer->id]);
        $first = $this->get('/')->assertOk()->viewData('featuredMembers')->pluck('name')->all();
        $second = $this->get('/')->assertOk()->viewData('featuredMembers')->pluck('name')->all();
        $this->assertEqualsCanonicalizing(['Public 1', 'Public 2', 'Public 3', 'Public 4'], $first);
        $this->assertEqualsCanonicalizing($first, $second);
        $this->assertNotSame($first, $second);

        $this->actingAs($viewer);
        $home = $this->get('/home')->assertOk()->viewData('people');
        $this->assertCount(5, $home);
        $this->assertContains('Private', $home->pluck('name'));
        $this->assertNotContains('Blocked', $home->pluck('name'));
        $this->assertNotSame($home->modelKeys(), $this->get('/')->viewData('people')->modelKeys());
        $this->member('One');
        $this->member('Two');
        $this->assertCount(6, $this->get('/')->viewData('people'));
    }

    public function test_sort_options_use_member_data_and_respect_visibility(): void
    {
        $this->actingAs($this->member('Viewer', ['hidden' => true]));
        $this->member('Alice', ['profile' => ['years' => 2], 'joined_at' => now()->subYear()]);
        $this->member('Ben', ['last_visit_at' => now(), 'joined_at' => now()->subMonth()]);
        $this->member('Carol', ['profile' => ['years' => 12], 'profile_views' => 6]);
        $this->member('Dan', ['profile_views' => 15, 'last_visit_at' => now()->subHour()]);
        $this->member('Ed', ['joined_at' => now()]);
        $this->member('Hidden', ['hidden' => true, 'profile_views' => 100]);
        foreach (['name' => 'Alice', 'active' => 'Ben', 'experience' => 'Carol', 'views' => 'Dan', 'newest' => 'Ed'] as $sort => $first) {
            $page = $this->get('/people?sort='.$sort)->assertOk()->assertViewHas('sort', $sort)->viewData('people');
            $this->assertSame($first, $page->first()->name);
            $this->assertSame(5, $page->total());
        }
        foreach (['/people', '/people?sort=bad', '/people?min=0'] as $url) {
            $this->get($url)->assertOk()->assertViewHas('sort', 'newest');
        }
        $this->assertSame('Ed', $this->get('/people')->viewData('people')->first()->name);
    }

    public function test_random_pages_keep_the_same_shuffle_and_filters(): void
    {
        $this->actingAs($this->member('Viewer', ['hidden' => true]));
        User::factory()->count(35)->create(['state' => 'active', 'hidden' => false, 'profile' => ['city' => 'Mansoura']]);
        $this->member('Other city');
        $page = $this->get('/people?sort=random&city=Mansoura')->assertOk()->viewData('people');
        $this->assertCount(24, $page);
        $this->assertStringContainsString('seed=', $page->nextPageUrl());
        $second = $this->get($page->nextPageUrl())->assertOk()->viewData('people');
        $this->assertCount(11, $second);
        $this->assertSame([], array_intersect($page->pluck('id')->all(), $second->pluck('id')->all()));
        $this->assertSame($page->pluck('id')->all(), $this->get($second->previousPageUrl())->viewData('people')->pluck('id')->all());
    }

    public function test_relevance_ranks_all_results_before_pagination_and_ignores_private_offers(): void
    {
        $this->actingAs($this->member('Viewer', ['hidden' => true]));
        User::factory()->count(25)->create(['state' => 'active', 'hidden' => false, 'name' => 'Alpha', 'profile' => ['bio' => 'I use Laravel']]);
        $skill = DB::table('terms')->where('label', 'Laravel')->value('id');
        $this->member('Zed', ['profile' => ['skill' => [$skill]]]);
        $this->member('Zoe', ['profile' => ['role' => 'Laravel Developer']]);
        $this->member('Laravel');
        $private = $this->member('Beta', ['profile' => ['bio' => 'I use Laravel']]);
        $offer = $this->member('Gamma');
        foreach ([$private, $offer] as $person) {
            DB::table('listings')->insert(['user_id' => $person->id, 'kind' => 'تدريب', 'description' => 'Laravel', 'payment' => 'free', 'side' => 'offer', 'private' => $person->is($private)]);
        }
        $results = $this->get('/people?q=Laravel')->assertOk()->assertViewHas('sort', 'relevance')->viewData('people');
        $this->assertSame(['Laravel', 'Zed', 'Zoe', 'Gamma'], $results->pluck('name')->take(4)->all());
        $this->assertSame('Zed', $this->get('/people?q='.urlencode('لارافيل'))->viewData('people')->pluck('name')[1]);
        $this->assertSame('Alpha', $this->get('/people?q=Laravel&sort=name')->viewData('people')->first()->name);
        $this->assertSame(['Gamma'], $this->get('/people?q=Laravel&payment=free')->viewData('people')->pluck('name')->all());
    }
}
