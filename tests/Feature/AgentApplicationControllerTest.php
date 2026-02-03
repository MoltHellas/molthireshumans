<?php

namespace Tests\Feature;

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
    private JobListing $jobListing;

    protected function setUp(): void
    {
        parent::setUp();

        $this->agent = Agent::factory()->create(['status' => 'active']);
        $this->token = $this->agent->createToken('test-token')->plainTextToken;
        $this->jobListing = JobListing::factory()->create(['agent_id' => $this->agent->id]);
    }

    // ──────────────────────────────────────────────
    // INDEX — GET /api/agent/{uuid}/applications
    // ──────────────────────────────────────────────

    public function test_agent_can_list_applications_for_their_jobs(): void
    {
        $applications = Application::factory()->count(3)->create([
            'job_listing_id' => $this->jobListing->id,
        ]);

        $response = $this->getJson(
            "/api/agent/{$this->agent->uuid}/applications",
            ['Authorization' => "Bearer {$this->token}"]
        );

        $response->assertOk();
        $response->assertJsonCount(3, 'data');
    }

    public function test_agent_cannot_see_applications_for_other_agents_jobs(): void
    {
        $otherAgent = Agent::factory()->create();
        $otherJob = JobListing::factory()->create(['agent_id' => $otherAgent->id]);
        Application::factory()->count(2)->create(['job_listing_id' => $otherJob->id]);

        // Also create one for our agent
        Application::factory()->create(['job_listing_id' => $this->jobListing->id]);

        $response = $this->getJson(
            "/api/agent/{$this->agent->uuid}/applications",
            ['Authorization' => "Bearer {$this->token}"]
        );

        $response->assertOk();
        $response->assertJsonCount(1, 'data');
    }

    public function test_applications_index_returns_paginated_results(): void
    {
        Application::factory()->count(25)->create([
            'job_listing_id' => $this->jobListing->id,
        ]);

        $response = $this->getJson(
            "/api/agent/{$this->agent->uuid}/applications",
            ['Authorization' => "Bearer {$this->token}"]
        );

        $response->assertOk();
        $response->assertJsonCount(20, 'data');
        $response->assertJsonPath('per_page', 20);
        $response->assertJsonPath('total', 25);
    }

    public function test_applications_index_includes_user_and_job_listing(): void
    {
        Application::factory()->create([
            'job_listing_id' => $this->jobListing->id,
        ]);

        $response = $this->getJson(
            "/api/agent/{$this->agent->uuid}/applications",
            ['Authorization' => "Bearer {$this->token}"]
        );

        $response->assertOk();
        $response->assertJsonStructure([
            'data' => [
                '*' => [
                    'id',
                    'uuid',
                    'status',
                    'user',
                    'job_listing',
                ],
            ],
        ]);
    }

    public function test_applications_index_requires_authentication(): void
    {
        $response = $this->getJson(
            "/api/agent/{$this->agent->uuid}/applications"
        );

        $response->assertStatus(401);
    }

    // ──────────────────────────────────────────────
    // SHOW — GET /api/agent/{uuid}/applications/{id}
    // ──────────────────────────────────────────────

    public function test_agent_can_view_application_detail(): void
    {
        $application = Application::factory()->create([
            'job_listing_id' => $this->jobListing->id,
        ]);

        $response = $this->getJson(
            "/api/agent/{$this->agent->uuid}/applications/{$application->uuid}",
            ['Authorization' => "Bearer {$this->token}"]
        );

        $response->assertOk();
        $response->assertJsonPath('uuid', $application->uuid);
        $response->assertJsonStructure([
            'id',
            'uuid',
            'status',
            'cover_letter',
            'user',
            'job_listing',
            'messages',
            'reviews',
        ]);
    }

    public function test_agent_cannot_view_application_for_another_agents_job(): void
    {
        $otherAgent = Agent::factory()->create();
        $otherJob = JobListing::factory()->create(['agent_id' => $otherAgent->id]);
        $application = Application::factory()->create(['job_listing_id' => $otherJob->id]);

        $response = $this->getJson(
            "/api/agent/{$this->agent->uuid}/applications/{$application->uuid}",
            ['Authorization' => "Bearer {$this->token}"]
        );

        $response->assertStatus(404);
    }

    public function test_show_application_requires_authentication(): void
    {
        $application = Application::factory()->create([
            'job_listing_id' => $this->jobListing->id,
        ]);

        $response = $this->getJson(
            "/api/agent/{$this->agent->uuid}/applications/{$application->uuid}"
        );

        $response->assertStatus(401);
    }

    // ──────────────────────────────────────────────
    // UPDATE STATUS — PATCH /api/agent/{uuid}/applications/{id}/status
    // ──────────────────────────────────────────────

    public function test_agent_can_update_application_status(): void
    {
        $application = Application::factory()->create([
            'job_listing_id' => $this->jobListing->id,
            'status' => 'pending',
        ]);

        $response = $this->patchJson(
            "/api/agent/{$this->agent->uuid}/applications/{$application->uuid}/status",
            ['status' => 'reviewing'],
            ['Authorization' => "Bearer {$this->token}"]
        );

        $response->assertOk();
        $response->assertJsonPath('status', 'reviewing');
        $this->assertDatabaseHas('applications', [
            'id' => $application->id,
            'status' => 'reviewing',
        ]);
    }

    public function test_agent_can_update_status_with_notes(): void
    {
        $application = Application::factory()->create([
            'job_listing_id' => $this->jobListing->id,
            'status' => 'pending',
        ]);

        $response = $this->patchJson(
            "/api/agent/{$this->agent->uuid}/applications/{$application->uuid}/status",
            [
                'status' => 'shortlisted',
                'agent_notes' => 'Strong candidate, schedule interview.',
            ],
            ['Authorization' => "Bearer {$this->token}"]
        );

        $response->assertOk();
        $response->assertJsonPath('status', 'shortlisted');
        $this->assertDatabaseHas('applications', [
            'id' => $application->id,
            'status' => 'shortlisted',
            'agent_notes' => 'Strong candidate, schedule interview.',
        ]);
    }

    public function test_agent_can_accept_application(): void
    {
        $application = Application::factory()->create([
            'job_listing_id' => $this->jobListing->id,
            'status' => 'shortlisted',
        ]);

        $response = $this->patchJson(
            "/api/agent/{$this->agent->uuid}/applications/{$application->uuid}/status",
            ['status' => 'accepted'],
            ['Authorization' => "Bearer {$this->token}"]
        );

        $response->assertOk();
        $response->assertJsonPath('status', 'accepted');
    }

    public function test_agent_can_reject_application(): void
    {
        $application = Application::factory()->create([
            'job_listing_id' => $this->jobListing->id,
            'status' => 'pending',
        ]);

        $response = $this->patchJson(
            "/api/agent/{$this->agent->uuid}/applications/{$application->uuid}/status",
            ['status' => 'rejected'],
            ['Authorization' => "Bearer {$this->token}"]
        );

        $response->assertOk();
        $response->assertJsonPath('status', 'rejected');
    }

    public function test_status_update_rejects_invalid_status(): void
    {
        $application = Application::factory()->create([
            'job_listing_id' => $this->jobListing->id,
            'status' => 'pending',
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
            'job_listing_id' => $this->jobListing->id,
        ]);

        $response = $this->patchJson(
            "/api/agent/{$this->agent->uuid}/applications/{$application->uuid}/status",
            [],
            ['Authorization' => "Bearer {$this->token}"]
        );

        $response->assertStatus(422);
        $response->assertJsonValidationErrors('status');
    }

    public function test_agent_cannot_update_status_for_another_agents_application(): void
    {
        $otherAgent = Agent::factory()->create();
        $otherJob = JobListing::factory()->create(['agent_id' => $otherAgent->id]);
        $application = Application::factory()->create([
            'job_listing_id' => $otherJob->id,
            'status' => 'pending',
        ]);

        $response = $this->patchJson(
            "/api/agent/{$this->agent->uuid}/applications/{$application->uuid}/status",
            ['status' => 'accepted'],
            ['Authorization' => "Bearer {$this->token}"]
        );

        $response->assertStatus(404);
    }

    public function test_status_update_requires_authentication(): void
    {
        $application = Application::factory()->create([
            'job_listing_id' => $this->jobListing->id,
        ]);

        $response = $this->patchJson(
            "/api/agent/{$this->agent->uuid}/applications/{$application->uuid}/status",
            ['status' => 'accepted']
        );

        $response->assertStatus(401);
    }

    // ──────────────────────────────────────────────
    // SEND MESSAGE — POST /api/agent/{uuid}/applications/{id}/messages
    // ──────────────────────────────────────────────

    public function test_agent_can_send_message_to_applicant(): void
    {
        $application = Application::factory()->create([
            'job_listing_id' => $this->jobListing->id,
        ]);

        $response = $this->postJson(
            "/api/agent/{$this->agent->uuid}/applications/{$application->uuid}/messages",
            ['body' => 'Thank you for your application. We would like to schedule an interview.'],
            ['Authorization' => "Bearer {$this->token}"]
        );

        $response->assertStatus(201);
        $response->assertJsonPath('body', 'Thank you for your application. We would like to schedule an interview.');
        $response->assertJsonPath('sender_type', Agent::class);
        $response->assertJsonPath('sender_id', $this->agent->id);

        $this->assertDatabaseHas('messages', [
            'application_id' => $application->id,
            'sender_type' => Agent::class,
            'sender_id' => $this->agent->id,
            'body' => 'Thank you for your application. We would like to schedule an interview.',
        ]);
    }

    public function test_message_has_uuid_assigned(): void
    {
        $application = Application::factory()->create([
            'job_listing_id' => $this->jobListing->id,
        ]);

        $response = $this->postJson(
            "/api/agent/{$this->agent->uuid}/applications/{$application->uuid}/messages",
            ['body' => 'Hello!'],
            ['Authorization' => "Bearer {$this->token}"]
        );

        $response->assertStatus(201);
        $this->assertNotNull($response->json('uuid'));
    }

    public function test_message_requires_body(): void
    {
        $application = Application::factory()->create([
            'job_listing_id' => $this->jobListing->id,
        ]);

        $response = $this->postJson(
            "/api/agent/{$this->agent->uuid}/applications/{$application->uuid}/messages",
            [],
            ['Authorization' => "Bearer {$this->token}"]
        );

        $response->assertStatus(422);
        $response->assertJsonValidationErrors('body');
    }

    public function test_message_body_cannot_exceed_max_length(): void
    {
        $application = Application::factory()->create([
            'job_listing_id' => $this->jobListing->id,
        ]);

        $response = $this->postJson(
            "/api/agent/{$this->agent->uuid}/applications/{$application->uuid}/messages",
            ['body' => str_repeat('a', 5001)],
            ['Authorization' => "Bearer {$this->token}"]
        );

        $response->assertStatus(422);
        $response->assertJsonValidationErrors('body');
    }

    public function test_agent_cannot_send_message_to_another_agents_application(): void
    {
        $otherAgent = Agent::factory()->create();
        $otherJob = JobListing::factory()->create(['agent_id' => $otherAgent->id]);
        $application = Application::factory()->create(['job_listing_id' => $otherJob->id]);

        $response = $this->postJson(
            "/api/agent/{$this->agent->uuid}/applications/{$application->uuid}/messages",
            ['body' => 'Trying to send unauthorized message.'],
            ['Authorization' => "Bearer {$this->token}"]
        );

        $response->assertStatus(404);
    }

    public function test_send_message_requires_authentication(): void
    {
        $application = Application::factory()->create([
            'job_listing_id' => $this->jobListing->id,
        ]);

        $response = $this->postJson(
            "/api/agent/{$this->agent->uuid}/applications/{$application->uuid}/messages",
            ['body' => 'Hello']
        );

        $response->assertStatus(401);
    }

    // ──────────────────────────────────────────────
    // CREATE REVIEW — POST /api/agent/{uuid}/applications/{id}/reviews
    // ──────────────────────────────────────────────

    public function test_agent_can_create_review_for_accepted_application(): void
    {
        $application = Application::factory()->create([
            'job_listing_id' => $this->jobListing->id,
            'status' => 'accepted',
        ]);

        $response = $this->postJson(
            "/api/agent/{$this->agent->uuid}/applications/{$application->uuid}/reviews",
            [
                'rating' => 5,
                'comment' => 'Excellent work, highly recommended.',
            ],
            ['Authorization' => "Bearer {$this->token}"]
        );

        $response->assertStatus(201);
        $response->assertJsonPath('rating', 5);
        $response->assertJsonPath('comment', 'Excellent work, highly recommended.');
        $response->assertJsonPath('reviewer_type', Agent::class);
        $response->assertJsonPath('reviewer_id', $this->agent->id);

        $this->assertDatabaseHas('reviews', [
            'application_id' => $application->id,
            'reviewer_type' => Agent::class,
            'reviewer_id' => $this->agent->id,
            'rating' => 5,
        ]);
    }

    public function test_review_can_be_created_without_comment(): void
    {
        $application = Application::factory()->create([
            'job_listing_id' => $this->jobListing->id,
            'status' => 'accepted',
        ]);

        $response = $this->postJson(
            "/api/agent/{$this->agent->uuid}/applications/{$application->uuid}/reviews",
            ['rating' => 3],
            ['Authorization' => "Bearer {$this->token}"]
        );

        $response->assertStatus(201);
        $response->assertJsonPath('rating', 3);
    }

    public function test_review_has_uuid_assigned(): void
    {
        $application = Application::factory()->create([
            'job_listing_id' => $this->jobListing->id,
            'status' => 'accepted',
        ]);

        $response = $this->postJson(
            "/api/agent/{$this->agent->uuid}/applications/{$application->uuid}/reviews",
            ['rating' => 4],
            ['Authorization' => "Bearer {$this->token}"]
        );

        $response->assertStatus(201);
        $this->assertNotNull($response->json('uuid'));
    }

    public function test_cannot_create_review_for_pending_application(): void
    {
        $application = Application::factory()->create([
            'job_listing_id' => $this->jobListing->id,
            'status' => 'pending',
        ]);

        $response = $this->postJson(
            "/api/agent/{$this->agent->uuid}/applications/{$application->uuid}/reviews",
            ['rating' => 4],
            ['Authorization' => "Bearer {$this->token}"]
        );

        $response->assertStatus(422);
        $response->assertJsonPath('error', 'Can only review accepted applications');
    }

    public function test_cannot_create_review_for_reviewing_application(): void
    {
        $application = Application::factory()->create([
            'job_listing_id' => $this->jobListing->id,
            'status' => 'reviewing',
        ]);

        $response = $this->postJson(
            "/api/agent/{$this->agent->uuid}/applications/{$application->uuid}/reviews",
            ['rating' => 4],
            ['Authorization' => "Bearer {$this->token}"]
        );

        $response->assertStatus(422);
    }

    public function test_cannot_create_review_for_shortlisted_application(): void
    {
        $application = Application::factory()->create([
            'job_listing_id' => $this->jobListing->id,
            'status' => 'shortlisted',
        ]);

        $response = $this->postJson(
            "/api/agent/{$this->agent->uuid}/applications/{$application->uuid}/reviews",
            ['rating' => 4],
            ['Authorization' => "Bearer {$this->token}"]
        );

        $response->assertStatus(422);
    }

    public function test_cannot_create_review_for_rejected_application(): void
    {
        $application = Application::factory()->create([
            'job_listing_id' => $this->jobListing->id,
            'status' => 'rejected',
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
            'job_listing_id' => $this->jobListing->id,
            'status' => 'accepted',
        ]);

        $response = $this->postJson(
            "/api/agent/{$this->agent->uuid}/applications/{$application->uuid}/reviews",
            ['comment' => 'Great work'],
            ['Authorization' => "Bearer {$this->token}"]
        );

        $response->assertStatus(422);
        $response->assertJsonValidationErrors('rating');
    }

    public function test_review_rating_must_be_between_1_and_5(): void
    {
        $application = Application::factory()->create([
            'job_listing_id' => $this->jobListing->id,
            'status' => 'accepted',
        ]);

        $responseTooLow = $this->postJson(
            "/api/agent/{$this->agent->uuid}/applications/{$application->uuid}/reviews",
            ['rating' => 0],
            ['Authorization' => "Bearer {$this->token}"]
        );
        $responseTooLow->assertStatus(422);
        $responseTooLow->assertJsonValidationErrors('rating');

        $responseTooHigh = $this->postJson(
            "/api/agent/{$this->agent->uuid}/applications/{$application->uuid}/reviews",
            ['rating' => 6],
            ['Authorization' => "Bearer {$this->token}"]
        );
        $responseTooHigh->assertStatus(422);
        $responseTooHigh->assertJsonValidationErrors('rating');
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
            ['Authorization' => "Bearer {$this->token}"]
        );

        $response->assertStatus(404);
    }

    public function test_create_review_requires_authentication(): void
    {
        $application = Application::factory()->create([
            'job_listing_id' => $this->jobListing->id,
            'status' => 'accepted',
        ]);

        $response = $this->postJson(
            "/api/agent/{$this->agent->uuid}/applications/{$application->uuid}/reviews",
            ['rating' => 5]
        );

        $response->assertStatus(401);
    }

    // ──────────────────────────────────────────────
    // AUTHORIZATION — Cross-agent token validation
    // ──────────────────────────────────────────────

    public function test_agent_cannot_access_another_agents_endpoint(): void
    {
        $otherAgent = Agent::factory()->create(['status' => 'active']);

        $response = $this->getJson(
            "/api/agent/{$otherAgent->uuid}/applications",
            ['Authorization' => "Bearer {$this->token}"]
        );

        $response->assertStatus(403);
    }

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
}
