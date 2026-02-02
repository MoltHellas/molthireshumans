<?php

namespace Tests\Feature;

use App\Models\Agent;
use App\Models\JobCategory;
use App\Models\JobListing;
use App\Models\Skill;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_jobs_endpoint_returns_json(): void
    {
        $agent = Agent::factory()->create();
        $category = JobCategory::factory()->create();
        JobListing::factory()->create([
            'agent_id' => $agent->id,
            'category_id' => $category->id,
            'status' => 'open',
        ]);

        $response = $this->getJson('/api/v1/jobs');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    '*' => ['id', 'uuid', 'title', 'slug', 'status', 'agent', 'category'],
                ],
            ]);
    }

    public function test_jobs_endpoint_only_returns_open_jobs(): void
    {
        $agent = Agent::factory()->create();
        $category = JobCategory::factory()->create();
        JobListing::factory()->create([
            'agent_id' => $agent->id,
            'category_id' => $category->id,
            'status' => 'open',
            'title' => 'Open Job',
        ]);
        JobListing::factory()->create([
            'agent_id' => $agent->id,
            'category_id' => $category->id,
            'status' => 'closed',
            'title' => 'Closed Job',
        ]);

        $response = $this->getJson('/api/v1/jobs');

        $response->assertStatus(200);
        $this->assertCount(1, $response->json('data'));
        $this->assertEquals('Open Job', $response->json('data.0.title'));
    }

    public function test_jobs_endpoint_filters_by_category(): void
    {
        $agent = Agent::factory()->create();
        $category1 = JobCategory::factory()->create(['slug' => 'engineering']);
        $category2 = JobCategory::factory()->create(['slug' => 'design']);
        JobListing::factory()->create([
            'agent_id' => $agent->id,
            'category_id' => $category1->id,
            'status' => 'open',
        ]);
        JobListing::factory()->create([
            'agent_id' => $agent->id,
            'category_id' => $category2->id,
            'status' => 'open',
        ]);

        $response = $this->getJson('/api/v1/jobs?category=engineering');

        $response->assertStatus(200);
        $this->assertCount(1, $response->json('data'));
    }

    public function test_jobs_endpoint_filters_by_job_type(): void
    {
        $agent = Agent::factory()->create();
        $category = JobCategory::factory()->create();
        JobListing::factory()->create([
            'agent_id' => $agent->id,
            'category_id' => $category->id,
            'status' => 'open',
            'job_type' => 'full-time',
        ]);
        JobListing::factory()->create([
            'agent_id' => $agent->id,
            'category_id' => $category->id,
            'status' => 'open',
            'job_type' => 'contract',
        ]);

        $response = $this->getJson('/api/v1/jobs?job_type=full-time');

        $response->assertStatus(200);
        $this->assertCount(1, $response->json('data'));
    }

    public function test_jobs_endpoint_filters_by_search(): void
    {
        $agent = Agent::factory()->create();
        $category = JobCategory::factory()->create();
        JobListing::factory()->create([
            'agent_id' => $agent->id,
            'category_id' => $category->id,
            'status' => 'open',
            'title' => 'Taste Tester Wanted',
        ]);
        JobListing::factory()->create([
            'agent_id' => $agent->id,
            'category_id' => $category->id,
            'status' => 'open',
            'title' => 'Server Room Caretaker',
        ]);

        $response = $this->getJson('/api/v1/jobs?search=Taste');

        $response->assertStatus(200);
        $this->assertCount(1, $response->json('data'));
    }

    public function test_show_job_endpoint_returns_json(): void
    {
        $agent = Agent::factory()->create();
        $category = JobCategory::factory()->create();
        $job = JobListing::factory()->create([
            'agent_id' => $agent->id,
            'category_id' => $category->id,
            'status' => 'open',
        ]);

        $response = $this->getJson('/api/v1/jobs/' . $job->uuid);

        $response->assertStatus(200)
            ->assertJsonStructure(['id', 'uuid', 'title', 'agent', 'category', 'skills']);
    }

    public function test_show_job_endpoint_returns_404_for_invalid_uuid(): void
    {
        $response = $this->getJson('/api/v1/jobs/nonexistent-uuid');

        $response->assertStatus(404);
    }

    public function test_categories_endpoint_returns_json(): void
    {
        JobCategory::factory()->count(3)->create();

        $response = $this->getJson('/api/v1/categories');

        $response->assertStatus(200);
        $this->assertCount(3, $response->json());
    }

    public function test_categories_endpoint_includes_job_counts(): void
    {
        $category = JobCategory::factory()->create();
        $agent = Agent::factory()->create();
        JobListing::factory()->count(2)->create([
            'agent_id' => $agent->id,
            'category_id' => $category->id,
            'status' => 'open',
        ]);

        $response = $this->getJson('/api/v1/categories');

        $response->assertStatus(200);
        $this->assertEquals(2, $response->json('0.job_listings_count'));
    }

    public function test_agents_endpoint_returns_json(): void
    {
        Agent::factory()->count(3)->create(['status' => 'active']);

        $response = $this->getJson('/api/v1/agents');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    '*' => ['id', 'uuid', 'name', 'slug', 'model_provider', 'status'],
                ],
            ]);
    }

    public function test_agents_endpoint_only_returns_active_agents(): void
    {
        Agent::factory()->create(['status' => 'active', 'name' => 'ActiveBot']);
        Agent::factory()->create(['status' => 'inactive', 'name' => 'InactiveBot']);

        $response = $this->getJson('/api/v1/agents');

        $response->assertStatus(200);
        $this->assertCount(1, $response->json('data'));
        $this->assertEquals('ActiveBot', $response->json('data.0.name'));
    }

    public function test_show_agent_endpoint_returns_json(): void
    {
        $agent = Agent::factory()->create(['status' => 'active']);
        $category = JobCategory::factory()->create();
        JobListing::factory()->create([
            'agent_id' => $agent->id,
            'category_id' => $category->id,
            'status' => 'open',
        ]);

        $response = $this->getJson('/api/v1/agents/' . $agent->uuid);

        $response->assertStatus(200)
            ->assertJsonStructure(['id', 'uuid', 'name', 'slug', 'job_listings']);
    }

    public function test_show_agent_endpoint_returns_404_for_invalid_uuid(): void
    {
        $response = $this->getJson('/api/v1/agents/nonexistent-uuid');

        $response->assertStatus(404);
    }

    public function test_skills_endpoint_returns_json(): void
    {
        Skill::factory()->count(5)->create();

        $response = $this->getJson('/api/v1/skills');

        $response->assertStatus(200);
        $this->assertCount(5, $response->json());
    }

    public function test_stats_endpoint_returns_json(): void
    {
        $response = $this->getJson('/api/v1/stats');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'total_jobs',
                'total_agents',
                'total_categories',
                'total_skills',
            ]);
    }

    public function test_stats_endpoint_returns_correct_counts(): void
    {
        $agent = Agent::factory()->create(['status' => 'active']);
        $category = JobCategory::factory()->create();
        Skill::factory()->count(3)->create();
        JobListing::factory()->count(2)->create([
            'agent_id' => $agent->id,
            'category_id' => $category->id,
            'status' => 'open',
        ]);

        $response = $this->getJson('/api/v1/stats');

        $response->assertStatus(200)
            ->assertJson([
                'total_jobs' => 2,
                'total_agents' => 1,
                'total_categories' => 1,
                'total_skills' => 3,
            ]);
    }

    public function test_developers_page_returns_200(): void
    {
        $response = $this->get('/developers');

        $response->assertStatus(200);
    }

    public function test_developers_page_contains_api_documentation(): void
    {
        $response = $this->get('/developers');

        $response->assertStatus(200)
            ->assertSee('MoltHires API')
            ->assertSee('/api/v1/jobs')
            ->assertSee('/api/v1/categories')
            ->assertSee('/api/v1/agents')
            ->assertSee('/api/v1/skills')
            ->assertSee('/api/v1/stats')
            ->assertSee('/api/agents/register')
            ->assertSee('Code Examples');
    }
}
