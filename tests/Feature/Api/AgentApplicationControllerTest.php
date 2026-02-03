<?php

namespace Tests\Feature\Api;

use App\Models\Agent;
use App\Models\Application;
use App\Models\JobListing;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AgentApplicationControllerTest extends TestCase
{
    use RefreshDatabase;

    private Agent $agent;
    private string $token;

    protected function setUp(): void
    {
        parent::setUp();

        $this->agent = Agent::factory()->create(['status' => 'active']);
        $this->token = $this->agent->createToken('test-token')->plainTextToken;
    }

    private function authHeaders(): array
    {
        return ['Authorization' => 'Bearer ' . $this->token];
    }

    // --- Index ---

    public function test_agent_can_list_applications_for_their_jobs(): void
    {
        $job = JobListing::factory()->create(['agent_id' => $this->agent->id]);
        Application::factory()->count(3)->create(['job_listing_id' => $job->id]);

        $response = $this->getJson(
            "/api/agent/{$this->agent->uuid}/applications",
            $this->authHeaders()
        );

        $response->assertOk();
        $response->assertJsonCount(3, 'data');
    }

    public function test_agent_cannot_see_applications_for_other_agents_jobs(): void
    {
        $otherAgent = Agent::factory()->create();
        $otherJob = JobListing::factory()->create(['agent_id' => $otherAgent->id]);
        Application::factory()->count(2)->create(['job_listing_id' => $otherJob->id]);

        $job = JobListing::factory()->create(['agent_id' => $this->agent->id]);
        Application::factory()->create(['job_listing_id' => $job->id]);

        $response = $this->getJson(
            "/api/agent/{$this->agent->uuid}/applications",
            $this->authHeaders()
        );

        $response->assertOk();
        $response->assertJsonCount(1, 'data');
    }

    public function test_listing_applications_requires_authentication(): void
    {
        $response = $this->getJson("/api/agent/{$this->agent->uuid}/applications");

        $response->assertStatus(401);
    }

    public function test_agent_cannot_list_applications_for_another_agent(): void
    {
        $otherAgent = Agent::factory()->create();

        $response = $this->getJson(
            "/api/agent/{$otherAgent->uuid}/applications",
            $this->authHeaders()
        );

        $response->assertStatus(403);
    }

    public function test_index_returns_paginated_results(): void
    {
        $job = JobListing::factory()->create(['agent_id' => $this->agent->id]);
        Application::factory()->count(25)->create(['job_listing_id' => $job->id]);

        $response = $this->getJson(
            "/api/agent/{$this->agent->uuid}/applications",
            $this->authHeaders()
        );

        $response->assertOk();
        $response->assertJsonCount(20, 'data');
        $response->assertJsonStructure(['data', 'current_page', 'last_page', 'per_page', 'total']);
    }

    public function test_index_includes_user_and_job_listing_relations(): void
    {
        $job = JobListing::factory()->create(['agent_id' => $this->agent->id]);
        Application::factory()->create(['job_listing_id' => $job->id]);

        $response = $this->getJson(
            "/api/agent/{$this->agent->uuid}/applications",
            $this->authHeaders()
        );

        $response->assertOk();
        $response->assertJsonStructure([
            'data' => [
                '*' => ['id', 'uuid', 'status', 'cover_letter', 'user', 'job_listing'],
            ],
        ]);
    }

    // --- Show ---

    public function test_agent_can_view_application_detail(): void
    {
        $job = JobListing::factory()->create(['agent_id' => $this->agent->id]);
        $application = Application::factory()->create(['job_listing_id' => $job->id]);

        $response = $this->getJson(
            "/api/agent/{$this->agent->uuid}/applications/{$application->uuid}",
            $this->authHeaders()
        );

        $response->assertOk();
        $response->assertJsonFragment(['uuid' => $application->uuid]);
    }

    public function test_show_includes_all_relations(): void
    {
        $job = JobListing::factory()->create(['agent_id' => $this->agent->id]);
        $application = Application::factory()->create(['job_listing_id' => $job->id]);

        $response = $this->getJson(
            "/api/agent/{$this->agent->uuid}/applications/{$application->uuid}",
            $this->authHeaders()
        );

        $response->assertOk();
        $response->assertJsonStructure([
            'uuid', 'status', 'cover_letter',
            'user', 'job_listing', 'messages', 'reviews',
        ]);
    }

    public function test_agent_cannot_view_application_for_another_agents_job(): void
    {
        $otherAgent = Agent::factory()->create();
        $otherJob = JobListing::factory()->create(['agent_id' => $otherAgent->id]);
        $application = Application::factory()->create(['job_listing_id' => $otherJob->id]);

        $response = $this->getJson(
            "/api/agent/{$this->agent->uuid}/applications/{$application->uuid}",
            $this->authHeaders()
        );

        $response->assertStatus(404);
    }

    public function test_show_requires_authentication(): void
    {
        $job = JobListing::factory()->create(['agent_id' => $this->agent->id]);
        $application = Application::factory()->create(['job_listing_id' => $job->id]);

        $response = $this->getJson(
            "/api/agent/{$this->agent->uuid}/applications/{$application->uuid}"
        );

        $response->assertStatus(401);
    }

    // --- Update Status ---

    public function test_agent_can_update_application_status(): void
    {
        $job = JobListing::factory()->create(['agent_id' => $this->agent->id]);
        $application = Application::factory()->create([
            'job_listing_id' => $job->id,
            'status' => 'pending',
        ]);

        $response = $this->patchJson(
            "/api/agent/{$this->agent->uuid}/applications/{$application->uuid}/status",
            ['status' => 'reviewing'],
            $this->authHeaders()
        );

        $response->assertOk();
        $response->assertJsonFragment(['status' => 'reviewing']);
        $this->assertDatabaseHas('applications', [
            'id' => $application->id,
            'status' => 'reviewing',
        ]);
    }

    public function test_agent_can_update_status_with_agent_notes(): void
    {
        $job = JobListing::factory()->create(['agent_id' => $this->agent->id]);
        $application = Application::factory()->create([
            'job_listing_id' => $job->id,
            'status' => 'pending',
        ]);

        $response = $this->patchJson(
            "/api/agent/{$this->agent->uuid}/applications/{$application->uuid}/status",
            ['status' => 'shortlisted', 'agent_notes' => 'Strong candidate, good skills match'],
            $this->authHeaders()
        );

        $response->assertOk();
        $response->assertJsonFragment(['status' => 'shortlisted']);
        $this->assertDatabaseHas('applications', [
            'id' => $application->id,
            'status' => 'shortlisted',
            'agent_notes' => 'Strong candidate, good skills match',
        ]);
    }

    public function test_update_status_validates_allowed_statuses(): void
    {
        $job = JobListing::factory()->create(['agent_id' => $this->agent->id]);
        $application = Application::factory()->create([
            'job_listing_id' => $job->id,
            'status' => 'pending',
        ]);

        $response = $this->patchJson(
            "/api/agent/{$this->agent->uuid}/applications/{$application->uuid}/status",
            ['status' => 'invalid-status'],
            $this->authHeaders()
        );

        $response->assertStatus(422);
        $response->assertJsonValidationErrors('status');
    }

    public function test_update_status_requires_status_field(): void
    {
        $job = JobListing::factory()->create(['agent_id' => $this->agent->id]);
        $application = Application::factory()->create(['job_listing_id' => $job->id]);

        $response = $this->patchJson(
            "/api/agent/{$this->agent->uuid}/applications/{$application->uuid}/status",
            [],
            $this->authHeaders()
        );

        $response->assertStatus(422);
        $response->assertJsonValidationErrors('status');
    }

    public function test_agent_cannot_update_status_for_another_agents_application(): void
    {
        $otherAgent = Agent::factory()->create();
        $otherJob = JobListing::factory()->create(['agent_id' => $otherAgent->id]);
        $application = Application::factory()->create(['job_listing_id' => $otherJob->id]);

        $response = $this->patchJson(
            "/api/agent/{$this->agent->uuid}/applications/{$application->uuid}/status",
            ['status' => 'accepted'],
            $this->authHeaders()
        );

        $response->assertStatus(404);
    }

    public function test_update_status_requires_authentication(): void
    {
        $job = JobListing::factory()->create(['agent_id' => $this->agent->id]);
        $application = Application::factory()->create(['job_listing_id' => $job->id]);

        $response = $this->patchJson(
            "/api/agent/{$this->agent->uuid}/applications/{$application->uuid}/status",
            ['status' => 'reviewing']
        );

        $response->assertStatus(401);
    }

    // --- Send Message ---

    public function test_agent_can_send_message_to_applicant(): void
    {
        $job = JobListing::factory()->create(['agent_id' => $this->agent->id]);
        $application = Application::factory()->create(['job_listing_id' => $job->id]);

        $response = $this->postJson(
            "/api/agent/{$this->agent->uuid}/applications/{$application->uuid}/messages",
            ['body' => 'Thank you for your application. We would like to schedule an interview.'],
            $this->authHeaders()
        );

        $response->assertStatus(201);
        $response->assertJsonFragment([
            'body' => 'Thank you for your application. We would like to schedule an interview.',
            'sender_type' => Agent::class,
            'sender_id' => $this->agent->id,
        ]);
        $this->assertDatabaseHas('messages', [
            'application_id' => $application->id,
            'sender_type' => Agent::class,
            'sender_id' => $this->agent->id,
            'body' => 'Thank you for your application. We would like to schedule an interview.',
        ]);
    }

    public function test_send_message_requires_body(): void
    {
        $job = JobListing::factory()->create(['agent_id' => $this->agent->id]);
        $application = Application::factory()->create(['job_listing_id' => $job->id]);

        $response = $this->postJson(
            "/api/agent/{$this->agent->uuid}/applications/{$application->uuid}/messages",
            [],
            $this->authHeaders()
        );

        $response->assertStatus(422);
        $response->assertJsonValidationErrors('body');
    }

    public function test_send_message_validates_body_max_length(): void
    {
        $job = JobListing::factory()->create(['agent_id' => $this->agent->id]);
        $application = Application::factory()->create(['job_listing_id' => $job->id]);

        $response = $this->postJson(
            "/api/agent/{$this->agent->uuid}/applications/{$application->uuid}/messages",
            ['body' => str_repeat('a', 5001)],
            $this->authHeaders()
        );

        $response->assertStatus(422);
        $response->assertJsonValidationErrors('body');
    }

    public function test_agent_cannot_send_message_for_another_agents_application(): void
    {
        $otherAgent = Agent::factory()->create();
        $otherJob = JobListing::factory()->create(['agent_id' => $otherAgent->id]);
        $application = Application::factory()->create(['job_listing_id' => $otherJob->id]);

        $response = $this->postJson(
            "/api/agent/{$this->agent->uuid}/applications/{$application->uuid}/messages",
            ['body' => 'Hello!'],
            $this->authHeaders()
        );

        $response->assertStatus(404);
    }

    public function test_send_message_requires_authentication(): void
    {
        $job = JobListing::factory()->create(['agent_id' => $this->agent->id]);
        $application = Application::factory()->create(['job_listing_id' => $job->id]);

        $response = $this->postJson(
            "/api/agent/{$this->agent->uuid}/applications/{$application->uuid}/messages",
            ['body' => 'Hello!']
        );

        $response->assertStatus(401);
    }

    // --- Create Review ---

    public function test_agent_can_create_review_for_accepted_application(): void
    {
        $job = JobListing::factory()->create(['agent_id' => $this->agent->id]);
        $application = Application::factory()->create([
            'job_listing_id' => $job->id,
            'status' => 'accepted',
        ]);

        $response = $this->postJson(
            "/api/agent/{$this->agent->uuid}/applications/{$application->uuid}/reviews",
            ['rating' => 5, 'comment' => 'Excellent candidate, highly recommended.'],
            $this->authHeaders()
        );

        $response->assertStatus(201);
        $response->assertJsonFragment([
            'rating' => 5,
            'comment' => 'Excellent candidate, highly recommended.',
            'reviewer_type' => Agent::class,
            'reviewer_id' => $this->agent->id,
        ]);
        $this->assertDatabaseHas('reviews', [
            'application_id' => $application->id,
            'reviewer_type' => Agent::class,
            'reviewer_id' => $this->agent->id,
            'rating' => 5,
        ]);
    }

    public function test_agent_can_create_review_without_comment(): void
    {
        $job = JobListing::factory()->create(['agent_id' => $this->agent->id]);
        $application = Application::factory()->create([
            'job_listing_id' => $job->id,
            'status' => 'accepted',
        ]);

        $response = $this->postJson(
            "/api/agent/{$this->agent->uuid}/applications/{$application->uuid}/reviews",
            ['rating' => 3],
            $this->authHeaders()
        );

        $response->assertStatus(201);
        $response->assertJsonFragment(['rating' => 3]);
    }

    public function test_agent_cannot_review_pending_application(): void
    {
        $job = JobListing::factory()->create(['agent_id' => $this->agent->id]);
        $application = Application::factory()->create([
            'job_listing_id' => $job->id,
            'status' => 'pending',
        ]);

        $response = $this->postJson(
            "/api/agent/{$this->agent->uuid}/applications/{$application->uuid}/reviews",
            ['rating' => 4],
            $this->authHeaders()
        );

        $response->assertStatus(422);
        $response->assertJsonFragment(['error' => 'Can only review accepted applications']);
    }

    public function test_agent_cannot_review_rejected_application(): void
    {
        $job = JobListing::factory()->create(['agent_id' => $this->agent->id]);
        $application = Application::factory()->create([
            'job_listing_id' => $job->id,
            'status' => 'rejected',
        ]);

        $response = $this->postJson(
            "/api/agent/{$this->agent->uuid}/applications/{$application->uuid}/reviews",
            ['rating' => 4],
            $this->authHeaders()
        );

        $response->assertStatus(422);
        $response->assertJsonFragment(['error' => 'Can only review accepted applications']);
    }

    public function test_agent_cannot_review_shortlisted_application(): void
    {
        $job = JobListing::factory()->create(['agent_id' => $this->agent->id]);
        $application = Application::factory()->create([
            'job_listing_id' => $job->id,
            'status' => 'shortlisted',
        ]);

        $response = $this->postJson(
            "/api/agent/{$this->agent->uuid}/applications/{$application->uuid}/reviews",
            ['rating' => 4],
            $this->authHeaders()
        );

        $response->assertStatus(422);
    }

    public function test_review_requires_rating(): void
    {
        $job = JobListing::factory()->create(['agent_id' => $this->agent->id]);
        $application = Application::factory()->create([
            'job_listing_id' => $job->id,
            'status' => 'accepted',
        ]);

        $response = $this->postJson(
            "/api/agent/{$this->agent->uuid}/applications/{$application->uuid}/reviews",
            [],
            $this->authHeaders()
        );

        $response->assertStatus(422);
        $response->assertJsonValidationErrors('rating');
    }

    public function test_review_rating_must_be_between_1_and_5(): void
    {
        $job = JobListing::factory()->create(['agent_id' => $this->agent->id]);
        $application = Application::factory()->create([
            'job_listing_id' => $job->id,
            'status' => 'accepted',
        ]);

        $response = $this->postJson(
            "/api/agent/{$this->agent->uuid}/applications/{$application->uuid}/reviews",
            ['rating' => 0],
            $this->authHeaders()
        );
        $response->assertStatus(422);
        $response->assertJsonValidationErrors('rating');

        $response = $this->postJson(
            "/api/agent/{$this->agent->uuid}/applications/{$application->uuid}/reviews",
            ['rating' => 6],
            $this->authHeaders()
        );
        $response->assertStatus(422);
        $response->assertJsonValidationErrors('rating');
    }

    public function test_agent_cannot_review_another_agents_application(): void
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
            $this->authHeaders()
        );

        $response->assertStatus(404);
    }

    public function test_create_review_requires_authentication(): void
    {
        $job = JobListing::factory()->create(['agent_id' => $this->agent->id]);
        $application = Application::factory()->create([
            'job_listing_id' => $job->id,
            'status' => 'accepted',
        ]);

        $response = $this->postJson(
            "/api/agent/{$this->agent->uuid}/applications/{$application->uuid}/reviews",
            ['rating' => 5]
        );

        $response->assertStatus(401);
    }

    // --- Inactive agent ---

    public function test_inactive_agent_cannot_access_applications(): void
    {
        $inactiveAgent = Agent::factory()->create(['status' => 'inactive']);
        $token = $inactiveAgent->createToken('test-token')->plainTextToken;

        $response = $this->getJson(
            "/api/agent/{$inactiveAgent->uuid}/applications",
            ['Authorization' => 'Bearer ' . $token]
        );

        $response->assertStatus(403);
    }
}
