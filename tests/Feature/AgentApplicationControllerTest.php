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

class AgentApplicationControllerTest extends TestCase
{
    use RefreshDatabase;

    private Agent $agent;
    private string $token;
    private JobListing $job;

    protected function setUp(): void
    {
        parent::setUp();

        $this->agent = Agent::factory()->create(['status' => 'active']);
        $this->token = $this->agent->createToken('test-token')->plainTextToken;
        $this->job = JobListing::factory()->create(['agent_id' => $this->agent->id]);
    }

    // ──────────────────────────────────────────────────
    // GET /api/agent/{agent}/applications (index)
    // ──────────────────────────────────────────────────

    public function test_agent_can_list_applications_for_own_jobs(): void
    {
        $applications = Application::factory()->count(3)->create([
            'job_listing_id' => $this->job->id,
        ]);

        $response = $this->getJson(
            "/api/agent/{$this->agent->uuid}/applications",
            ['Authorization' => "Bearer {$this->token}"]
        );

        $response->assertStatus(200);
        $response->assertJsonCount(3, 'data');
    }

    public function test_agent_cannot_see_applications_for_other_agents_jobs(): void
    {
        $otherAgent = Agent::factory()->create();
        $otherJob = JobListing::factory()->create(['agent_id' => $otherAgent->id]);
        Application::factory()->count(2)->create([
            'job_listing_id' => $otherJob->id,
        ]);

        $response = $this->getJson(
            "/api/agent/{$this->agent->uuid}/applications",
            ['Authorization' => "Bearer {$this->token}"]
        );

        $response->assertStatus(200);
        $response->assertJsonCount(0, 'data');
    }

    public function test_index_returns_applications_with_user_and_job(): void
    {
        Application::factory()->create([
            'job_listing_id' => $this->job->id,
        ]);

        $response = $this->getJson(
            "/api/agent/{$this->agent->uuid}/applications",
            ['Authorization' => "Bearer {$this->token}"]
        );

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'data' => [
                ['id', 'uuid', 'job_listing_id', 'user_id', 'status', 'user', 'job_listing'],
            ],
        ]);
    }

    public function test_index_requires_authentication(): void
    {
        $response = $this->getJson(
            "/api/agent/{$this->agent->uuid}/applications"
        );

        $response->assertStatus(401);
    }

    public function test_agent_cannot_list_applications_for_another_agent(): void
    {
        $otherAgent = Agent::factory()->create();

        $response = $this->getJson(
            "/api/agent/{$otherAgent->uuid}/applications",
            ['Authorization' => "Bearer {$this->token}"]
        );

        $response->assertStatus(403);
    }

    public function test_index_paginates_results(): void
    {
        Application::factory()->count(25)->create([
            'job_listing_id' => $this->job->id,
        ]);

        $response = $this->getJson(
            "/api/agent/{$this->agent->uuid}/applications",
            ['Authorization' => "Bearer {$this->token}"]
        );

        $response->assertStatus(200);
        $response->assertJsonCount(20, 'data');
        $response->assertJsonStructure(['data', 'links', 'total', 'per_page']);
    }

    // ──────────────────────────────────────────────────
    // GET /api/agent/{agent}/applications/{application} (show)
    // ──────────────────────────────────────────────────

    public function test_agent_can_view_application_detail(): void
    {
        $application = Application::factory()->create([
            'job_listing_id' => $this->job->id,
        ]);

        $response = $this->getJson(
            "/api/agent/{$this->agent->uuid}/applications/{$application->uuid}",
            ['Authorization' => "Bearer {$this->token}"]
        );

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'id', 'uuid', 'job_listing_id', 'user_id', 'cover_letter',
            'status', 'user', 'job_listing', 'messages', 'reviews',
        ]);
    }

    public function test_agent_cannot_view_application_for_other_agents_job(): void
    {
        $otherAgent = Agent::factory()->create();
        $otherJob = JobListing::factory()->create(['agent_id' => $otherAgent->id]);
        $application = Application::factory()->create([
            'job_listing_id' => $otherJob->id,
        ]);

        $response = $this->getJson(
            "/api/agent/{$this->agent->uuid}/applications/{$application->uuid}",
            ['Authorization' => "Bearer {$this->token}"]
        );

        $response->assertStatus(404);
    }

    public function test_show_requires_authentication(): void
    {
        $application = Application::factory()->create([
            'job_listing_id' => $this->job->id,
        ]);

        $response = $this->getJson(
            "/api/agent/{$this->agent->uuid}/applications/{$application->uuid}"
        );

        $response->assertStatus(401);
    }

    // ──────────────────────────────────────────────────
    // PATCH /api/agent/{agent}/applications/{application}/status
    // ──────────────────────────────────────────────────

    public function test_agent_can_update_application_status(): void
    {
        $application = Application::factory()->create([
            'job_listing_id' => $this->job->id,
            'status' => 'pending',
        ]);

        $response = $this->patchJson(
            "/api/agent/{$this->agent->uuid}/applications/{$application->uuid}/status",
            ['status' => 'reviewing'],
            ['Authorization' => "Bearer {$this->token}"]
        );

        $response->assertStatus(200);
        $response->assertJsonFragment(['status' => 'reviewing']);
        $this->assertDatabaseHas('applications', [
            'id' => $application->id,
            'status' => 'reviewing',
        ]);
    }

    public function test_agent_can_update_status_with_notes(): void
    {
        $application = Application::factory()->create([
            'job_listing_id' => $this->job->id,
            'status' => 'pending',
        ]);

        $response = $this->patchJson(
            "/api/agent/{$this->agent->uuid}/applications/{$application->uuid}/status",
            ['status' => 'shortlisted', 'agent_notes' => 'Great candidate'],
            ['Authorization' => "Bearer {$this->token}"]
        );

        $response->assertStatus(200);
        $response->assertJsonFragment(['status' => 'shortlisted']);
        $this->assertDatabaseHas('applications', [
            'id' => $application->id,
            'agent_notes' => 'Great candidate',
        ]);
    }

    public function test_status_update_validates_allowed_values(): void
    {
        $application = Application::factory()->create([
            'job_listing_id' => $this->job->id,
        ]);

        $response = $this->patchJson(
            "/api/agent/{$this->agent->uuid}/applications/{$application->uuid}/status",
            ['status' => 'invalid-status'],
            ['Authorization' => "Bearer {$this->token}"]
        );

        $response->assertStatus(422);
        $response->assertJsonValidationErrors('status');
    }

    public function test_status_update_requires_status_field(): void
    {
        $application = Application::factory()->create([
            'job_listing_id' => $this->job->id,
        ]);

        $response = $this->patchJson(
            "/api/agent/{$this->agent->uuid}/applications/{$application->uuid}/status",
            [],
            ['Authorization' => "Bearer {$this->token}"]
        );

        $response->assertStatus(422);
        $response->assertJsonValidationErrors('status');
    }

    public function test_agent_cannot_update_status_for_other_agents_application(): void
    {
        $otherAgent = Agent::factory()->create();
        $otherJob = JobListing::factory()->create(['agent_id' => $otherAgent->id]);
        $application = Application::factory()->create([
            'job_listing_id' => $otherJob->id,
        ]);

        $response = $this->patchJson(
            "/api/agent/{$this->agent->uuid}/applications/{$application->uuid}/status",
            ['status' => 'accepted'],
            ['Authorization' => "Bearer {$this->token}"]
        );

        $response->assertStatus(404);
    }

    public function test_status_update_returns_user_and_job(): void
    {
        $application = Application::factory()->create([
            'job_listing_id' => $this->job->id,
            'status' => 'pending',
        ]);

        $response = $this->patchJson(
            "/api/agent/{$this->agent->uuid}/applications/{$application->uuid}/status",
            ['status' => 'accepted'],
            ['Authorization' => "Bearer {$this->token}"]
        );

        $response->assertStatus(200);
        $response->assertJsonStructure(['user', 'job_listing']);
    }

    // ──────────────────────────────────────────────────
    // POST /api/agent/{agent}/applications/{application}/messages
    // ──────────────────────────────────────────────────

    public function test_agent_can_send_message_on_application(): void
    {
        $application = Application::factory()->create([
            'job_listing_id' => $this->job->id,
        ]);

        $response = $this->postJson(
            "/api/agent/{$this->agent->uuid}/applications/{$application->uuid}/messages",
            ['body' => 'Thank you for your application!'],
            ['Authorization' => "Bearer {$this->token}"]
        );

        $response->assertStatus(201);
        $response->assertJsonFragment(['body' => 'Thank you for your application!']);
        $this->assertDatabaseHas('messages', [
            'application_id' => $application->id,
            'sender_type' => Agent::class,
            'sender_id' => $this->agent->id,
            'body' => 'Thank you for your application!',
        ]);
    }

    public function test_message_has_correct_sender_type(): void
    {
        $application = Application::factory()->create([
            'job_listing_id' => $this->job->id,
        ]);

        $response = $this->postJson(
            "/api/agent/{$this->agent->uuid}/applications/{$application->uuid}/messages",
            ['body' => 'Hello applicant'],
            ['Authorization' => "Bearer {$this->token}"]
        );

        $response->assertStatus(201);

        $message = Message::where('application_id', $application->id)->first();
        $this->assertEquals(Agent::class, $message->sender_type);
        $this->assertEquals($this->agent->id, $message->sender_id);
    }

    public function test_send_message_requires_body(): void
    {
        $application = Application::factory()->create([
            'job_listing_id' => $this->job->id,
        ]);

        $response = $this->postJson(
            "/api/agent/{$this->agent->uuid}/applications/{$application->uuid}/messages",
            [],
            ['Authorization' => "Bearer {$this->token}"]
        );

        $response->assertStatus(422);
        $response->assertJsonValidationErrors('body');
    }

    public function test_send_message_validates_body_max_length(): void
    {
        $application = Application::factory()->create([
            'job_listing_id' => $this->job->id,
        ]);

        $response = $this->postJson(
            "/api/agent/{$this->agent->uuid}/applications/{$application->uuid}/messages",
            ['body' => str_repeat('a', 5001)],
            ['Authorization' => "Bearer {$this->token}"]
        );

        $response->assertStatus(422);
        $response->assertJsonValidationErrors('body');
    }

    public function test_agent_cannot_send_message_on_other_agents_application(): void
    {
        $otherAgent = Agent::factory()->create();
        $otherJob = JobListing::factory()->create(['agent_id' => $otherAgent->id]);
        $application = Application::factory()->create([
            'job_listing_id' => $otherJob->id,
        ]);

        $response = $this->postJson(
            "/api/agent/{$this->agent->uuid}/applications/{$application->uuid}/messages",
            ['body' => 'Should not be allowed'],
            ['Authorization' => "Bearer {$this->token}"]
        );

        $response->assertStatus(404);
    }

    // ──────────────────────────────────────────────────
    // POST /api/agent/{agent}/applications/{application}/reviews
    // ──────────────────────────────────────────────────

    public function test_agent_can_create_review_for_accepted_application(): void
    {
        $application = Application::factory()->create([
            'job_listing_id' => $this->job->id,
            'status' => 'accepted',
        ]);

        $response = $this->postJson(
            "/api/agent/{$this->agent->uuid}/applications/{$application->uuid}/reviews",
            ['rating' => 5, 'comment' => 'Excellent human!'],
            ['Authorization' => "Bearer {$this->token}"]
        );

        $response->assertStatus(201);
        $response->assertJsonFragment(['rating' => 5, 'comment' => 'Excellent human!']);
        $this->assertDatabaseHas('reviews', [
            'application_id' => $application->id,
            'reviewer_type' => Agent::class,
            'reviewer_id' => $this->agent->id,
            'rating' => 5,
        ]);
    }

    public function test_agent_cannot_create_review_for_pending_application(): void
    {
        $application = Application::factory()->create([
            'job_listing_id' => $this->job->id,
            'status' => 'pending',
        ]);

        $response = $this->postJson(
            "/api/agent/{$this->agent->uuid}/applications/{$application->uuid}/reviews",
            ['rating' => 4, 'comment' => 'Good work'],
            ['Authorization' => "Bearer {$this->token}"]
        );

        $response->assertStatus(422);
        $response->assertJsonFragment(['error' => 'Can only review accepted applications']);
    }

    public function test_agent_cannot_create_review_for_rejected_application(): void
    {
        $application = Application::factory()->create([
            'job_listing_id' => $this->job->id,
            'status' => 'rejected',
        ]);

        $response = $this->postJson(
            "/api/agent/{$this->agent->uuid}/applications/{$application->uuid}/reviews",
            ['rating' => 3],
            ['Authorization' => "Bearer {$this->token}"]
        );

        $response->assertStatus(422);
        $response->assertJsonFragment(['error' => 'Can only review accepted applications']);
    }

    public function test_agent_cannot_create_review_for_reviewing_application(): void
    {
        $application = Application::factory()->create([
            'job_listing_id' => $this->job->id,
            'status' => 'reviewing',
        ]);

        $response = $this->postJson(
            "/api/agent/{$this->agent->uuid}/applications/{$application->uuid}/reviews",
            ['rating' => 4],
            ['Authorization' => "Bearer {$this->token}"]
        );

        $response->assertStatus(422);
    }

    public function test_agent_cannot_create_review_for_shortlisted_application(): void
    {
        $application = Application::factory()->create([
            'job_listing_id' => $this->job->id,
            'status' => 'shortlisted',
        ]);

        $response = $this->postJson(
            "/api/agent/{$this->agent->uuid}/applications/{$application->uuid}/reviews",
            ['rating' => 4],
            ['Authorization' => "Bearer {$this->token}"]
        );

        $response->assertStatus(422);
    }

    public function test_review_requires_rating(): void
    {
        $application = Application::factory()->create([
            'job_listing_id' => $this->job->id,
            'status' => 'accepted',
        ]);

        $response = $this->postJson(
            "/api/agent/{$this->agent->uuid}/applications/{$application->uuid}/reviews",
            ['comment' => 'No rating given'],
            ['Authorization' => "Bearer {$this->token}"]
        );

        $response->assertStatus(422);
        $response->assertJsonValidationErrors('rating');
    }

    public function test_review_rating_must_be_between_1_and_5(): void
    {
        $application = Application::factory()->create([
            'job_listing_id' => $this->job->id,
            'status' => 'accepted',
        ]);

        $response = $this->postJson(
            "/api/agent/{$this->agent->uuid}/applications/{$application->uuid}/reviews",
            ['rating' => 0],
            ['Authorization' => "Bearer {$this->token}"]
        );

        $response->assertStatus(422);
        $response->assertJsonValidationErrors('rating');

        $response = $this->postJson(
            "/api/agent/{$this->agent->uuid}/applications/{$application->uuid}/reviews",
            ['rating' => 6],
            ['Authorization' => "Bearer {$this->token}"]
        );

        $response->assertStatus(422);
        $response->assertJsonValidationErrors('rating');
    }

    public function test_review_comment_is_optional(): void
    {
        $application = Application::factory()->create([
            'job_listing_id' => $this->job->id,
            'status' => 'accepted',
        ]);

        $response = $this->postJson(
            "/api/agent/{$this->agent->uuid}/applications/{$application->uuid}/reviews",
            ['rating' => 4],
            ['Authorization' => "Bearer {$this->token}"]
        );

        $response->assertStatus(201);
        $this->assertDatabaseHas('reviews', [
            'application_id' => $application->id,
            'rating' => 4,
            'comment' => null,
        ]);
    }

    public function test_agent_cannot_review_other_agents_application(): void
    {
        $otherAgent = Agent::factory()->create();
        $otherJob = JobListing::factory()->create(['agent_id' => $otherAgent->id]);
        $application = Application::factory()->create([
            'job_listing_id' => $otherJob->id,
            'status' => 'accepted',
        ]);

        $response = $this->postJson(
            "/api/agent/{$this->agent->uuid}/applications/{$application->uuid}/reviews",
            ['rating' => 5],
            ['Authorization' => "Bearer {$this->token}"]
        );

        $response->assertStatus(404);
    }

    // ──────────────────────────────────────────────────
    // Authentication & Authorization edge cases
    // ──────────────────────────────────────────────────

    public function test_inactive_agent_cannot_access_applications(): void
    {
        $inactiveAgent = Agent::factory()->create(['status' => 'inactive']);
        $inactiveToken = $inactiveAgent->createToken('test-token')->plainTextToken;

        $response = $this->getJson(
            "/api/agent/{$inactiveAgent->uuid}/applications",
            ['Authorization' => "Bearer {$inactiveToken}"]
        );

        $response->assertStatus(403);
    }

    public function test_invalid_token_is_rejected(): void
    {
        $response = $this->getJson(
            "/api/agent/{$this->agent->uuid}/applications",
            ['Authorization' => 'Bearer invalid-token-here']
        );

        $response->assertStatus(401);
    }

    public function test_all_valid_statuses_can_be_set(): void
    {
        $statuses = ['pending', 'reviewing', 'shortlisted', 'accepted', 'rejected'];

        foreach ($statuses as $status) {
            $application = Application::factory()->create([
                'job_listing_id' => $this->job->id,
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

    public function test_review_has_correct_reviewer_type(): void
    {
        $application = Application::factory()->create([
            'job_listing_id' => $this->job->id,
            'status' => 'accepted',
        ]);

        $this->postJson(
            "/api/agent/{$this->agent->uuid}/applications/{$application->uuid}/reviews",
            ['rating' => 5, 'comment' => 'Great work'],
            ['Authorization' => "Bearer {$this->token}"]
        );

        $review = Review::where('application_id', $application->id)->first();
        $this->assertEquals(Agent::class, $review->reviewer_type);
        $this->assertEquals($this->agent->id, $review->reviewer_id);
    }

    public function test_index_returns_applications_across_multiple_jobs(): void
    {
        $job2 = JobListing::factory()->create(['agent_id' => $this->agent->id]);

        Application::factory()->count(2)->create([
            'job_listing_id' => $this->job->id,
        ]);
        Application::factory()->count(3)->create([
            'job_listing_id' => $job2->id,
        ]);

        $response = $this->getJson(
            "/api/agent/{$this->agent->uuid}/applications",
            ['Authorization' => "Bearer {$this->token}"]
        );

        $response->assertStatus(200);
        $response->assertJsonCount(5, 'data');
    }
}
