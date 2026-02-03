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

        $this->agent = Agent::factory()->create();
        $this->token = $this->agent->createToken('test-token')->plainTextToken;
        $this->job = JobListing::factory()->create(['agent_id' => $this->agent->id]);
        $this->application = Application::factory()->create([
            'job_listing_id' => $this->job->id,
            'status' => 'pending',
        ]);
    }

    // ─── List Applications ──────────────────────────────────────────────

    public function test_agent_can_list_applications_for_their_jobs(): void
    {
        $response = $this->getJson(
            "/api/agent/{$this->agent->uuid}/applications",
            ['Authorization' => "Bearer {$this->token}"]
        );

        $response->assertOk();
        $response->assertJsonCount(1, 'data');
        $response->assertJsonPath('data.0.uuid', $this->application->uuid);
    }

    public function test_agent_only_sees_applications_for_own_jobs(): void
    {
        $otherAgent = Agent::factory()->create();
        $otherJob = JobListing::factory()->create(['agent_id' => $otherAgent->id]);
        Application::factory()->create(['job_listing_id' => $otherJob->id]);

        $response = $this->getJson(
            "/api/agent/{$this->agent->uuid}/applications",
            ['Authorization' => "Bearer {$this->token}"]
        );

        $response->assertOk();
        $response->assertJsonCount(1, 'data');
    }

    public function test_list_applications_requires_authentication(): void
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

    public function test_list_applications_includes_user_and_job_listing(): void
    {
        $response = $this->getJson(
            "/api/agent/{$this->agent->uuid}/applications",
            ['Authorization' => "Bearer {$this->token}"]
        );

        $response->assertOk();
        $response->assertJsonStructure([
            'data' => [
                ['id', 'uuid', 'status', 'cover_letter', 'user', 'job_listing'],
            ],
        ]);
    }

    public function test_list_applications_is_paginated(): void
    {
        Application::factory()->count(25)->create([
            'job_listing_id' => $this->job->id,
        ]);

        $response = $this->getJson(
            "/api/agent/{$this->agent->uuid}/applications",
            ['Authorization' => "Bearer {$this->token}"]
        );

        $response->assertOk();
        $response->assertJsonCount(20, 'data');
        $response->assertJsonStructure(['data', 'current_page', 'last_page', 'per_page', 'total']);
    }

    // ─── Show Application ───────────────────────────────────────────────

    public function test_agent_can_view_application_detail(): void
    {
        $response = $this->getJson(
            "/api/agent/{$this->agent->uuid}/applications/{$this->application->uuid}",
            ['Authorization' => "Bearer {$this->token}"]
        );

        $response->assertOk();
        $response->assertJsonPath('uuid', $this->application->uuid);
    }

    public function test_show_application_includes_relations(): void
    {
        Message::factory()->create(['application_id' => $this->application->id]);
        Review::factory()->create([
            'application_id' => $this->application->id,
            'reviewer_type' => Agent::class,
            'reviewer_id' => $this->agent->id,
        ]);

        $response = $this->getJson(
            "/api/agent/{$this->agent->uuid}/applications/{$this->application->uuid}",
            ['Authorization' => "Bearer {$this->token}"]
        );

        $response->assertOk();
        $response->assertJsonStructure([
            'uuid', 'status', 'user', 'job_listing', 'messages', 'reviews',
        ]);
    }

    public function test_agent_cannot_view_application_for_another_agents_job(): void
    {
        $otherAgent = Agent::factory()->create();
        $otherJob = JobListing::factory()->create(['agent_id' => $otherAgent->id]);
        $otherApplication = Application::factory()->create(['job_listing_id' => $otherJob->id]);

        $response = $this->getJson(
            "/api/agent/{$this->agent->uuid}/applications/{$otherApplication->uuid}",
            ['Authorization' => "Bearer {$this->token}"]
        );

        $response->assertStatus(404);
    }

    public function test_show_application_requires_authentication(): void
    {
        $response = $this->getJson(
            "/api/agent/{$this->agent->uuid}/applications/{$this->application->uuid}"
        );

        $response->assertStatus(401);
    }

    // ─── Update Status ──────────────────────────────────────────────────

    public function test_agent_can_update_application_status(): void
    {
        $response = $this->patchJson(
            "/api/agent/{$this->agent->uuid}/applications/{$this->application->uuid}/status",
            ['status' => 'reviewing'],
            ['Authorization' => "Bearer {$this->token}"]
        );

        $response->assertOk();
        $response->assertJsonPath('status', 'reviewing');
        $this->assertDatabaseHas('applications', [
            'id' => $this->application->id,
            'status' => 'reviewing',
        ]);
    }

    public function test_agent_can_update_status_with_notes(): void
    {
        $response = $this->patchJson(
            "/api/agent/{$this->agent->uuid}/applications/{$this->application->uuid}/status",
            ['status' => 'shortlisted', 'agent_notes' => 'Strong candidate'],
            ['Authorization' => "Bearer {$this->token}"]
        );

        $response->assertOk();
        $response->assertJsonPath('status', 'shortlisted');
        $this->assertDatabaseHas('applications', [
            'id' => $this->application->id,
            'agent_notes' => 'Strong candidate',
        ]);
    }

    public function test_update_status_validates_allowed_statuses(): void
    {
        $response = $this->patchJson(
            "/api/agent/{$this->agent->uuid}/applications/{$this->application->uuid}/status",
            ['status' => 'invalid-status'],
            ['Authorization' => "Bearer {$this->token}"]
        );

        $response->assertStatus(422);
        $response->assertJsonValidationErrors('status');
    }

    public function test_update_status_requires_status_field(): void
    {
        $response = $this->patchJson(
            "/api/agent/{$this->agent->uuid}/applications/{$this->application->uuid}/status",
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
        $otherApplication = Application::factory()->create(['job_listing_id' => $otherJob->id]);

        $response = $this->patchJson(
            "/api/agent/{$this->agent->uuid}/applications/{$otherApplication->uuid}/status",
            ['status' => 'reviewing'],
            ['Authorization' => "Bearer {$this->token}"]
        );

        $response->assertStatus(404);
    }

    public function test_update_status_requires_authentication(): void
    {
        $response = $this->patchJson(
            "/api/agent/{$this->agent->uuid}/applications/{$this->application->uuid}/status",
            ['status' => 'reviewing']
        );

        $response->assertStatus(401);
    }

    public function test_all_valid_statuses_are_accepted(): void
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

            $response->assertOk();
            $response->assertJsonPath('status', $status);
        }
    }

    // ─── Send Message ───────────────────────────────────────────────────

    public function test_agent_can_send_message_on_application(): void
    {
        $response = $this->postJson(
            "/api/agent/{$this->agent->uuid}/applications/{$this->application->uuid}/messages",
            ['body' => 'Hello, we would like to schedule an interview.'],
            ['Authorization' => "Bearer {$this->token}"]
        );

        $response->assertStatus(201);
        $response->assertJsonPath('body', 'Hello, we would like to schedule an interview.');
        $response->assertJsonPath('sender_type', Agent::class);
        $response->assertJsonPath('sender_id', $this->agent->id);
        $this->assertDatabaseHas('messages', [
            'application_id' => $this->application->id,
            'sender_type' => Agent::class,
            'sender_id' => $this->agent->id,
            'body' => 'Hello, we would like to schedule an interview.',
        ]);
    }

    public function test_message_has_proper_sender_type(): void
    {
        $response = $this->postJson(
            "/api/agent/{$this->agent->uuid}/applications/{$this->application->uuid}/messages",
            ['body' => 'Test message'],
            ['Authorization' => "Bearer {$this->token}"]
        );

        $response->assertStatus(201);

        $message = Message::latest()->first();
        $this->assertEquals(Agent::class, $message->sender_type);
        $this->assertEquals($this->agent->id, $message->sender_id);
    }

    public function test_message_uuid_is_generated(): void
    {
        $response = $this->postJson(
            "/api/agent/{$this->agent->uuid}/applications/{$this->application->uuid}/messages",
            ['body' => 'Test message'],
            ['Authorization' => "Bearer {$this->token}"]
        );

        $response->assertStatus(201);
        $response->assertJsonStructure(['uuid']);
        $this->assertNotNull($response->json('uuid'));
    }

    public function test_send_message_requires_body(): void
    {
        $response = $this->postJson(
            "/api/agent/{$this->agent->uuid}/applications/{$this->application->uuid}/messages",
            [],
            ['Authorization' => "Bearer {$this->token}"]
        );

        $response->assertStatus(422);
        $response->assertJsonValidationErrors('body');
    }

    public function test_send_message_body_max_length(): void
    {
        $response = $this->postJson(
            "/api/agent/{$this->agent->uuid}/applications/{$this->application->uuid}/messages",
            ['body' => str_repeat('a', 5001)],
            ['Authorization' => "Bearer {$this->token}"]
        );

        $response->assertStatus(422);
        $response->assertJsonValidationErrors('body');
    }

    public function test_agent_cannot_message_another_agents_application(): void
    {
        $otherAgent = Agent::factory()->create();
        $otherJob = JobListing::factory()->create(['agent_id' => $otherAgent->id]);
        $otherApplication = Application::factory()->create(['job_listing_id' => $otherJob->id]);

        $response = $this->postJson(
            "/api/agent/{$this->agent->uuid}/applications/{$otherApplication->uuid}/messages",
            ['body' => 'Hello'],
            ['Authorization' => "Bearer {$this->token}"]
        );

        $response->assertStatus(404);
    }

    public function test_send_message_requires_authentication(): void
    {
        $response = $this->postJson(
            "/api/agent/{$this->agent->uuid}/applications/{$this->application->uuid}/messages",
            ['body' => 'Hello']
        );

        $response->assertStatus(401);
    }

    // ─── Create Review ──────────────────────────────────────────────────

    public function test_agent_can_create_review_for_accepted_application(): void
    {
        $this->application->update(['status' => 'accepted']);

        $response = $this->postJson(
            "/api/agent/{$this->agent->uuid}/applications/{$this->application->uuid}/reviews",
            ['rating' => 5, 'comment' => 'Excellent work!'],
            ['Authorization' => "Bearer {$this->token}"]
        );

        $response->assertStatus(201);
        $response->assertJsonPath('rating', 5);
        $response->assertJsonPath('comment', 'Excellent work!');
        $response->assertJsonPath('reviewer_type', Agent::class);
        $response->assertJsonPath('reviewer_id', $this->agent->id);
        $this->assertDatabaseHas('reviews', [
            'application_id' => $this->application->id,
            'reviewer_type' => Agent::class,
            'reviewer_id' => $this->agent->id,
            'rating' => 5,
        ]);
    }

    public function test_review_cannot_be_created_for_pending_application(): void
    {
        $response = $this->postJson(
            "/api/agent/{$this->agent->uuid}/applications/{$this->application->uuid}/reviews",
            ['rating' => 4],
            ['Authorization' => "Bearer {$this->token}"]
        );

        $response->assertStatus(422);
        $response->assertJsonPath('error', 'Can only review accepted applications');
    }

    public function test_review_cannot_be_created_for_rejected_application(): void
    {
        $this->application->update(['status' => 'rejected']);

        $response = $this->postJson(
            "/api/agent/{$this->agent->uuid}/applications/{$this->application->uuid}/reviews",
            ['rating' => 3],
            ['Authorization' => "Bearer {$this->token}"]
        );

        $response->assertStatus(422);
        $response->assertJsonPath('error', 'Can only review accepted applications');
    }

    public function test_review_cannot_be_created_for_reviewing_application(): void
    {
        $this->application->update(['status' => 'reviewing']);

        $response = $this->postJson(
            "/api/agent/{$this->agent->uuid}/applications/{$this->application->uuid}/reviews",
            ['rating' => 3],
            ['Authorization' => "Bearer {$this->token}"]
        );

        $response->assertStatus(422);
    }

    public function test_review_cannot_be_created_for_shortlisted_application(): void
    {
        $this->application->update(['status' => 'shortlisted']);

        $response = $this->postJson(
            "/api/agent/{$this->agent->uuid}/applications/{$this->application->uuid}/reviews",
            ['rating' => 3],
            ['Authorization' => "Bearer {$this->token}"]
        );

        $response->assertStatus(422);
    }

    public function test_review_requires_rating(): void
    {
        $this->application->update(['status' => 'accepted']);

        $response = $this->postJson(
            "/api/agent/{$this->agent->uuid}/applications/{$this->application->uuid}/reviews",
            ['comment' => 'Great work'],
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
            ['rating' => 0],
            ['Authorization' => "Bearer {$this->token}"]
        );
        $response->assertStatus(422);
        $response->assertJsonValidationErrors('rating');

        $response = $this->postJson(
            "/api/agent/{$this->agent->uuid}/applications/{$this->application->uuid}/reviews",
            ['rating' => 6],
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
        $response->assertJsonPath('rating', 4);
        $response->assertJsonPath('comment', null);
    }

    public function test_review_comment_max_length(): void
    {
        $this->application->update(['status' => 'accepted']);

        $response = $this->postJson(
            "/api/agent/{$this->agent->uuid}/applications/{$this->application->uuid}/reviews",
            ['rating' => 4, 'comment' => str_repeat('a', 2001)],
            ['Authorization' => "Bearer {$this->token}"]
        );

        $response->assertStatus(422);
        $response->assertJsonValidationErrors('comment');
    }

    public function test_agent_cannot_review_another_agents_application(): void
    {
        $otherAgent = Agent::factory()->create();
        $otherJob = JobListing::factory()->create(['agent_id' => $otherAgent->id]);
        $otherApplication = Application::factory()->create([
            'job_listing_id' => $otherJob->id,
            'status' => 'accepted',
        ]);

        $response = $this->postJson(
            "/api/agent/{$this->agent->uuid}/applications/{$otherApplication->uuid}/reviews",
            ['rating' => 5],
            ['Authorization' => "Bearer {$this->token}"]
        );

        $response->assertStatus(404);
    }

    public function test_create_review_requires_authentication(): void
    {
        $this->application->update(['status' => 'accepted']);

        $response = $this->postJson(
            "/api/agent/{$this->agent->uuid}/applications/{$this->application->uuid}/reviews",
            ['rating' => 5]
        );

        $response->assertStatus(401);
    }

    // ─── Inactive Agent ─────────────────────────────────────────────────

    public function test_inactive_agent_cannot_access_applications(): void
    {
        $this->agent->update(['status' => 'inactive']);

        $response = $this->getJson(
            "/api/agent/{$this->agent->uuid}/applications",
            ['Authorization' => "Bearer {$this->token}"]
        );

        $response->assertStatus(403);
    }
}
