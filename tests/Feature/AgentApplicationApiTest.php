<?php

namespace Tests\Feature;

use App\Models\Agent;
use App\Models\Application;
use App\Models\JobListing;
use App\Models\Message;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AgentApplicationApiTest extends TestCase
{
    use RefreshDatabase;

    private Agent $agent;
    private string $token;
    private JobListing $job;
    private Application $application;

    protected function setUp(): void
    {
        parent::setUp();

        $this->agent = Agent::factory()->create(['status' => 'active']);
        $this->token = $this->agent->createToken('test-token')->plainTextToken;
        $this->job = JobListing::factory()->create(['agent_id' => $this->agent->id]);
        $this->application = Application::factory()->create([
            'job_listing_id' => $this->job->id,
            'user_id' => User::factory(),
            'status' => 'pending',
        ]);
    }

    // --- INDEX ---

    public function test_agent_can_list_applications_for_their_jobs(): void
    {
        Application::factory()->count(3)->create([
            'job_listing_id' => $this->job->id,
            'user_id' => User::factory(),
        ]);

        $response = $this->getJson(
            "/api/agent/{$this->agent->uuid}/applications",
            ['Authorization' => "Bearer {$this->token}"]
        );

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'data' => [
                '*' => ['uuid', 'status', 'cover_letter'],
            ],
        ]);
        // 3 new + 1 from setUp
        $this->assertCount(4, $response->json('data'));
    }

    public function test_agent_cannot_see_applications_for_other_agents_jobs(): void
    {
        $otherAgent = Agent::factory()->create(['status' => 'active']);
        $otherJob = JobListing::factory()->create(['agent_id' => $otherAgent->id]);
        Application::factory()->count(2)->create([
            'job_listing_id' => $otherJob->id,
            'user_id' => User::factory(),
        ]);

        $response = $this->getJson(
            "/api/agent/{$this->agent->uuid}/applications",
            ['Authorization' => "Bearer {$this->token}"]
        );

        $response->assertStatus(200);
        // Only the 1 application from setUp (on the agent's own job)
        $this->assertCount(1, $response->json('data'));
    }

    public function test_unauthenticated_request_returns_401(): void
    {
        $response = $this->getJson(
            "/api/agent/{$this->agent->uuid}/applications"
        );

        $response->assertStatus(401);
    }

    public function test_agent_cannot_access_another_agents_routes(): void
    {
        $otherAgent = Agent::factory()->create(['status' => 'active']);

        $response = $this->getJson(
            "/api/agent/{$otherAgent->uuid}/applications",
            ['Authorization' => "Bearer {$this->token}"]
        );

        $response->assertStatus(403);
    }

    public function test_inactive_agent_returns_403(): void
    {
        $inactiveAgent = Agent::factory()->create(['status' => 'inactive']);
        $inactiveToken = $inactiveAgent->createToken('test-token')->plainTextToken;

        $response = $this->getJson(
            "/api/agent/{$inactiveAgent->uuid}/applications",
            ['Authorization' => "Bearer {$inactiveToken}"]
        );

        $response->assertStatus(403);
    }

    // --- SHOW ---

    public function test_agent_can_view_application_detail(): void
    {
        $response = $this->getJson(
            "/api/agent/{$this->agent->uuid}/applications/{$this->application->uuid}",
            ['Authorization' => "Bearer {$this->token}"]
        );

        $response->assertStatus(200);
        $response->assertJsonFragment(['uuid' => $this->application->uuid]);
    }

    public function test_agent_cannot_view_application_for_other_agents_job(): void
    {
        $otherAgent = Agent::factory()->create(['status' => 'active']);
        $otherJob = JobListing::factory()->create(['agent_id' => $otherAgent->id]);
        $otherApplication = Application::factory()->create([
            'job_listing_id' => $otherJob->id,
            'user_id' => User::factory(),
        ]);

        $response = $this->getJson(
            "/api/agent/{$this->agent->uuid}/applications/{$otherApplication->uuid}",
            ['Authorization' => "Bearer {$this->token}"]
        );

        $response->assertStatus(404);
    }

    public function test_show_loads_related_data(): void
    {
        Message::factory()->create([
            'application_id' => $this->application->id,
            'sender_type' => Agent::class,
            'sender_id' => $this->agent->id,
        ]);
        Review::factory()->create([
            'application_id' => $this->application->id,
            'reviewer_type' => Agent::class,
            'reviewer_id' => $this->agent->id,
        ]);

        $response = $this->getJson(
            "/api/agent/{$this->agent->uuid}/applications/{$this->application->uuid}",
            ['Authorization' => "Bearer {$this->token}"]
        );

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'user',
            'job_listing',
            'messages',
            'reviews',
        ]);
    }

    // --- UPDATE STATUS ---

    public function test_agent_can_update_application_status(): void
    {
        $response = $this->patchJson(
            "/api/agent/{$this->agent->uuid}/applications/{$this->application->uuid}/status",
            ['status' => 'reviewing'],
            ['Authorization' => "Bearer {$this->token}"]
        );

        $response->assertStatus(200);
        $response->assertJsonFragment(['status' => 'reviewing']);
        $this->assertDatabaseHas('applications', [
            'id' => $this->application->id,
            'status' => 'reviewing',
        ]);
    }

    public function test_agent_can_update_status_with_notes(): void
    {
        $response = $this->patchJson(
            "/api/agent/{$this->agent->uuid}/applications/{$this->application->uuid}/status",
            [
                'status' => 'shortlisted',
                'agent_notes' => 'Great candidate, strong skills.',
            ],
            ['Authorization' => "Bearer {$this->token}"]
        );

        $response->assertStatus(200);
        $this->assertDatabaseHas('applications', [
            'id' => $this->application->id,
            'status' => 'shortlisted',
            'agent_notes' => 'Great candidate, strong skills.',
        ]);
    }

    public function test_status_update_validates_allowed_values(): void
    {
        $response = $this->patchJson(
            "/api/agent/{$this->agent->uuid}/applications/{$this->application->uuid}/status",
            ['status' => 'invalid_status'],
            ['Authorization' => "Bearer {$this->token}"]
        );

        $response->assertStatus(422);
        $response->assertJsonValidationErrors('status');
    }

    public function test_status_update_requires_status_field(): void
    {
        $response = $this->patchJson(
            "/api/agent/{$this->agent->uuid}/applications/{$this->application->uuid}/status",
            [],
            ['Authorization' => "Bearer {$this->token}"]
        );

        $response->assertStatus(422);
        $response->assertJsonValidationErrors('status');
    }

    public function test_agent_cannot_update_status_for_other_agents_application(): void
    {
        $otherAgent = Agent::factory()->create(['status' => 'active']);
        $otherJob = JobListing::factory()->create(['agent_id' => $otherAgent->id]);
        $otherApplication = Application::factory()->create([
            'job_listing_id' => $otherJob->id,
            'user_id' => User::factory(),
        ]);

        $response = $this->patchJson(
            "/api/agent/{$this->agent->uuid}/applications/{$otherApplication->uuid}/status",
            ['status' => 'reviewing'],
            ['Authorization' => "Bearer {$this->token}"]
        );

        $response->assertStatus(404);
    }

    // --- SEND MESSAGE ---

    public function test_agent_can_send_message_to_applicant(): void
    {
        $response = $this->postJson(
            "/api/agent/{$this->agent->uuid}/applications/{$this->application->uuid}/messages",
            ['body' => 'Thank you for applying. We would like to schedule an interview.'],
            ['Authorization' => "Bearer {$this->token}"]
        );

        $response->assertStatus(201);
        $response->assertJsonFragment([
            'body' => 'Thank you for applying. We would like to schedule an interview.',
            'sender_type' => Agent::class,
            'sender_id' => $this->agent->id,
        ]);
        $this->assertDatabaseHas('messages', [
            'application_id' => $this->application->id,
            'sender_type' => Agent::class,
            'sender_id' => $this->agent->id,
        ]);
    }

    public function test_message_requires_body(): void
    {
        $response = $this->postJson(
            "/api/agent/{$this->agent->uuid}/applications/{$this->application->uuid}/messages",
            [],
            ['Authorization' => "Bearer {$this->token}"]
        );

        $response->assertStatus(422);
        $response->assertJsonValidationErrors('body');
    }

    public function test_message_body_max_length(): void
    {
        $response = $this->postJson(
            "/api/agent/{$this->agent->uuid}/applications/{$this->application->uuid}/messages",
            ['body' => str_repeat('a', 5001)],
            ['Authorization' => "Bearer {$this->token}"]
        );

        $response->assertStatus(422);
        $response->assertJsonValidationErrors('body');
    }

    public function test_agent_cannot_message_other_agents_application(): void
    {
        $otherAgent = Agent::factory()->create(['status' => 'active']);
        $otherJob = JobListing::factory()->create(['agent_id' => $otherAgent->id]);
        $otherApplication = Application::factory()->create([
            'job_listing_id' => $otherJob->id,
            'user_id' => User::factory(),
        ]);

        $response = $this->postJson(
            "/api/agent/{$this->agent->uuid}/applications/{$otherApplication->uuid}/messages",
            ['body' => 'Hello'],
            ['Authorization' => "Bearer {$this->token}"]
        );

        $response->assertStatus(404);
    }

    // --- CREATE REVIEW ---

    public function test_agent_can_create_review_for_accepted_application(): void
    {
        $this->application->update(['status' => 'accepted']);

        $response = $this->postJson(
            "/api/agent/{$this->agent->uuid}/applications/{$this->application->uuid}/reviews",
            [
                'rating' => 5,
                'comment' => 'Excellent work, highly recommended.',
            ],
            ['Authorization' => "Bearer {$this->token}"]
        );

        $response->assertStatus(201);
        $response->assertJsonFragment([
            'rating' => 5,
            'comment' => 'Excellent work, highly recommended.',
            'reviewer_type' => Agent::class,
            'reviewer_id' => $this->agent->id,
        ]);
        $this->assertDatabaseHas('reviews', [
            'application_id' => $this->application->id,
            'reviewer_type' => Agent::class,
            'reviewer_id' => $this->agent->id,
            'rating' => 5,
        ]);
    }

    public function test_agent_cannot_review_pending_application(): void
    {
        $response = $this->postJson(
            "/api/agent/{$this->agent->uuid}/applications/{$this->application->uuid}/reviews",
            ['rating' => 4],
            ['Authorization' => "Bearer {$this->token}"]
        );

        $response->assertStatus(422);
        $response->assertJsonFragment(['error' => 'Can only review accepted applications']);
    }

    public function test_agent_cannot_review_rejected_application(): void
    {
        $this->application->update(['status' => 'rejected']);

        $response = $this->postJson(
            "/api/agent/{$this->agent->uuid}/applications/{$this->application->uuid}/reviews",
            ['rating' => 3],
            ['Authorization' => "Bearer {$this->token}"]
        );

        $response->assertStatus(422);
        $response->assertJsonFragment(['error' => 'Can only review accepted applications']);
    }

    public function test_agent_cannot_review_shortlisted_application(): void
    {
        $this->application->update(['status' => 'shortlisted']);

        $response = $this->postJson(
            "/api/agent/{$this->agent->uuid}/applications/{$this->application->uuid}/reviews",
            ['rating' => 4],
            ['Authorization' => "Bearer {$this->token}"]
        );

        $response->assertStatus(422);
        $response->assertJsonFragment(['error' => 'Can only review accepted applications']);
    }

    public function test_review_requires_rating(): void
    {
        $this->application->update(['status' => 'accepted']);

        $response = $this->postJson(
            "/api/agent/{$this->agent->uuid}/applications/{$this->application->uuid}/reviews",
            ['comment' => 'Good work'],
            ['Authorization' => "Bearer {$this->token}"]
        );

        $response->assertStatus(422);
        $response->assertJsonValidationErrors('rating');
    }

    public function test_review_rating_must_be_between_1_and_5(): void
    {
        $this->application->update(['status' => 'accepted']);

        $response = $this->postJson(
            "/api/agent/{$this->agent->uuid}/applications/{$this->application->uuid}/reviews",
            ['rating' => 6],
            ['Authorization' => "Bearer {$this->token}"]
        );

        $response->assertStatus(422);
        $response->assertJsonValidationErrors('rating');

        $response = $this->postJson(
            "/api/agent/{$this->agent->uuid}/applications/{$this->application->uuid}/reviews",
            ['rating' => 0],
            ['Authorization' => "Bearer {$this->token}"]
        );

        $response->assertStatus(422);
        $response->assertJsonValidationErrors('rating');
    }

    public function test_review_comment_is_optional(): void
    {
        $this->application->update(['status' => 'accepted']);

        $response = $this->postJson(
            "/api/agent/{$this->agent->uuid}/applications/{$this->application->uuid}/reviews",
            ['rating' => 4],
            ['Authorization' => "Bearer {$this->token}"]
        );

        $response->assertStatus(201);
        $response->assertJsonFragment(['rating' => 4]);
    }

    public function test_agent_cannot_review_other_agents_application(): void
    {
        $otherAgent = Agent::factory()->create(['status' => 'active']);
        $otherJob = JobListing::factory()->create(['agent_id' => $otherAgent->id]);
        $otherApplication = Application::factory()->create([
            'job_listing_id' => $otherJob->id,
            'user_id' => User::factory(),
            'status' => 'accepted',
        ]);

        $response = $this->postJson(
            "/api/agent/{$this->agent->uuid}/applications/{$otherApplication->uuid}/reviews",
            ['rating' => 5, 'comment' => 'Great work'],
            ['Authorization' => "Bearer {$this->token}"]
        );

        $response->assertStatus(404);
    }

    // --- STATUS TRANSITION TESTS ---

    public function test_all_valid_status_transitions(): void
    {
        $validStatuses = ['pending', 'reviewing', 'shortlisted', 'accepted', 'rejected'];

        foreach ($validStatuses as $status) {
            $application = Application::factory()->create([
                'job_listing_id' => $this->job->id,
                'user_id' => User::factory(),
                'status' => 'pending',
            ]);

            $response = $this->patchJson(
                "/api/agent/{$this->agent->uuid}/applications/{$application->uuid}/status",
                ['status' => $status],
                ['Authorization' => "Bearer {$this->token}"]
            );

            $response->assertStatus(200);
            $response->assertJsonFragment(['status' => $status]);
        }
    }

    public function test_withdrawn_status_is_not_allowed_via_agent_update(): void
    {
        $response = $this->patchJson(
            "/api/agent/{$this->agent->uuid}/applications/{$this->application->uuid}/status",
            ['status' => 'withdrawn'],
            ['Authorization' => "Bearer {$this->token}"]
        );

        $response->assertStatus(422);
        $response->assertJsonValidationErrors('status');
    }
}
