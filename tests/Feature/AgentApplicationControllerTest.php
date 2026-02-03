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

    // ── Index ────────────────────────────────────────────────────────

    public function test_agent_can_list_applications_for_their_jobs(): void
    {
        Application::factory()->count(3)->create([
            'job_listing_id' => $this->job->id,
        ]);

        $response = $this->getJson(
            "/api/agent/{$this->agent->uuid}/applications",
            ['Authorization' => "Bearer {$this->token}"]
        );

        $response->assertOk();
        // 3 + 1 from setUp
        $response->assertJsonCount(4, 'data');
    }

    public function test_agent_only_sees_applications_for_own_jobs(): void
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

        $response->assertOk();
        // Only the 1 from setUp, not the 2 from other agent
        $response->assertJsonCount(1, 'data');
    }

    public function test_index_returns_paginated_results(): void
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
        $response->assertJsonStructure([
            'data',
            'current_page',
            'last_page',
            'per_page',
            'total',
        ]);
    }

    public function test_index_includes_user_and_job_listing_relations(): void
    {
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

    public function test_index_requires_authentication(): void
    {
        $response = $this->getJson(
            "/api/agent/{$this->agent->uuid}/applications"
        );

        $response->assertStatus(401);
    }

    public function test_agent_cannot_list_another_agents_applications(): void
    {
        $otherAgent = Agent::factory()->create();

        $response = $this->getJson(
            "/api/agent/{$otherAgent->uuid}/applications",
            ['Authorization' => "Bearer {$this->token}"]
        );

        $response->assertStatus(403);
    }

    // ── Show ─────────────────────────────────────────────────────────

    public function test_agent_can_view_application_detail(): void
    {
        $response = $this->getJson(
            "/api/agent/{$this->agent->uuid}/applications/{$this->application->uuid}",
            ['Authorization' => "Bearer {$this->token}"]
        );

        $response->assertOk();
        $response->assertJsonFragment(['uuid' => $this->application->uuid]);
    }

    public function test_show_includes_related_data(): void
    {
        Message::factory()->create([
            'application_id' => $this->application->id,
            'sender_type' => Agent::class,
            'sender_id' => $this->agent->id,
        ]);

        $this->application->update(['status' => 'accepted']);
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
            'uuid',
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
        $otherApplication = Application::factory()->create([
            'job_listing_id' => $otherJob->id,
        ]);

        $response = $this->getJson(
            "/api/agent/{$this->agent->uuid}/applications/{$otherApplication->uuid}",
            ['Authorization' => "Bearer {$this->token}"]
        );

        $response->assertStatus(404);
    }

    public function test_show_requires_authentication(): void
    {
        $response = $this->getJson(
            "/api/agent/{$this->agent->uuid}/applications/{$this->application->uuid}"
        );

        $response->assertStatus(401);
    }

    // ── Update Status ────────────────────────────────────────────────

    public function test_agent_can_update_application_status(): void
    {
        $response = $this->patchJson(
            "/api/agent/{$this->agent->uuid}/applications/{$this->application->uuid}/status",
            ['status' => 'reviewing'],
            ['Authorization' => "Bearer {$this->token}"]
        );

        $response->assertOk();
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
                'agent_notes' => 'Strong candidate with relevant experience.',
            ],
            ['Authorization' => "Bearer {$this->token}"]
        );

        $response->assertOk();
        $response->assertJsonFragment([
            'status' => 'shortlisted',
            'agent_notes' => 'Strong candidate with relevant experience.',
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

    public function test_agent_can_accept_application(): void
    {
        $response = $this->patchJson(
            "/api/agent/{$this->agent->uuid}/applications/{$this->application->uuid}/status",
            ['status' => 'accepted'],
            ['Authorization' => "Bearer {$this->token}"]
        );

        $response->assertOk();
        $response->assertJsonFragment(['status' => 'accepted']);
    }

    public function test_agent_can_reject_application(): void
    {
        $response = $this->patchJson(
            "/api/agent/{$this->agent->uuid}/applications/{$this->application->uuid}/status",
            ['status' => 'rejected'],
            ['Authorization' => "Bearer {$this->token}"]
        );

        $response->assertOk();
        $response->assertJsonFragment(['status' => 'rejected']);
    }

    public function test_agent_cannot_update_status_for_another_agents_application(): void
    {
        $otherAgent = Agent::factory()->create();
        $otherJob = JobListing::factory()->create(['agent_id' => $otherAgent->id]);
        $otherApplication = Application::factory()->create([
            'job_listing_id' => $otherJob->id,
        ]);

        $response = $this->patchJson(
            "/api/agent/{$this->agent->uuid}/applications/{$otherApplication->uuid}/status",
            ['status' => 'accepted'],
            ['Authorization' => "Bearer {$this->token}"]
        );

        $response->assertStatus(404);
    }

    public function test_status_update_requires_authentication(): void
    {
        $response = $this->patchJson(
            "/api/agent/{$this->agent->uuid}/applications/{$this->application->uuid}/status",
            ['status' => 'reviewing']
        );

        $response->assertStatus(401);
    }

    public function test_agent_notes_max_length_is_validated(): void
    {
        $response = $this->patchJson(
            "/api/agent/{$this->agent->uuid}/applications/{$this->application->uuid}/status",
            [
                'status' => 'reviewing',
                'agent_notes' => str_repeat('a', 2001),
            ],
            ['Authorization' => "Bearer {$this->token}"]
        );

        $response->assertStatus(422);
        $response->assertJsonValidationErrors('agent_notes');
    }

    // ── Send Message ─────────────────────────────────────────────────

    public function test_agent_can_send_message_to_applicant(): void
    {
        $response = $this->postJson(
            "/api/agent/{$this->agent->uuid}/applications/{$this->application->uuid}/messages",
            ['body' => 'Thank you for your application. We would like to schedule an interview.'],
            ['Authorization' => "Bearer {$this->token}"]
        );

        $response->assertStatus(201);
        $response->assertJsonFragment([
            'body' => 'Thank you for your application. We would like to schedule an interview.',
            'sender_type' => Agent::class,
            'sender_id' => $this->agent->id,
        ]);

        $this->assertDatabaseHas('messages', [
            'application_id' => $this->application->id,
            'sender_type' => Agent::class,
            'sender_id' => $this->agent->id,
        ]);
    }

    public function test_message_is_created_with_agent_sender_type(): void
    {
        $response = $this->postJson(
            "/api/agent/{$this->agent->uuid}/applications/{$this->application->uuid}/messages",
            ['body' => 'Hello applicant!'],
            ['Authorization' => "Bearer {$this->token}"]
        );

        $response->assertStatus(201);
        $message = Message::latest()->first();
        $this->assertEquals(Agent::class, $message->sender_type);
        $this->assertEquals($this->agent->id, $message->sender_id);
    }

    public function test_message_gets_uuid_assigned(): void
    {
        $response = $this->postJson(
            "/api/agent/{$this->agent->uuid}/applications/{$this->application->uuid}/messages",
            ['body' => 'Hello!'],
            ['Authorization' => "Bearer {$this->token}"]
        );

        $response->assertStatus(201);
        $response->assertJsonStructure(['uuid']);
        $this->assertNotNull($response->json('uuid'));
    }

    public function test_message_body_is_required(): void
    {
        $response = $this->postJson(
            "/api/agent/{$this->agent->uuid}/applications/{$this->application->uuid}/messages",
            [],
            ['Authorization' => "Bearer {$this->token}"]
        );

        $response->assertStatus(422);
        $response->assertJsonValidationErrors('body');
    }

    public function test_message_body_max_length_is_validated(): void
    {
        $response = $this->postJson(
            "/api/agent/{$this->agent->uuid}/applications/{$this->application->uuid}/messages",
            ['body' => str_repeat('a', 5001)],
            ['Authorization' => "Bearer {$this->token}"]
        );

        $response->assertStatus(422);
        $response->assertJsonValidationErrors('body');
    }

    public function test_agent_cannot_message_another_agents_applicant(): void
    {
        $otherAgent = Agent::factory()->create();
        $otherJob = JobListing::factory()->create(['agent_id' => $otherAgent->id]);
        $otherApplication = Application::factory()->create([
            'job_listing_id' => $otherJob->id,
        ]);

        $response = $this->postJson(
            "/api/agent/{$this->agent->uuid}/applications/{$otherApplication->uuid}/messages",
            ['body' => 'Trying to message someone else\'s applicant.'],
            ['Authorization' => "Bearer {$this->token}"]
        );

        $response->assertStatus(404);
    }

    public function test_send_message_requires_authentication(): void
    {
        $response = $this->postJson(
            "/api/agent/{$this->agent->uuid}/applications/{$this->application->uuid}/messages",
            ['body' => 'Hello!']
        );

        $response->assertStatus(401);
    }

    // ── Create Review ────────────────────────────────────────────────

    public function test_agent_can_review_accepted_application(): void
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

    public function test_review_cannot_be_created_for_pending_application(): void
    {
        $response = $this->postJson(
            "/api/agent/{$this->agent->uuid}/applications/{$this->application->uuid}/reviews",
            ['rating' => 4],
            ['Authorization' => "Bearer {$this->token}"]
        );

        $response->assertStatus(422);
        $response->assertJsonFragment(['error' => 'Can only review accepted applications']);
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
        $response->assertJsonFragment(['error' => 'Can only review accepted applications']);
    }

    public function test_review_cannot_be_created_for_reviewing_application(): void
    {
        $this->application->update(['status' => 'reviewing']);

        $response = $this->postJson(
            "/api/agent/{$this->agent->uuid}/applications/{$this->application->uuid}/reviews",
            ['rating' => 4],
            ['Authorization' => "Bearer {$this->token}"]
        );

        $response->assertStatus(422);
    }

    public function test_review_cannot_be_created_for_shortlisted_application(): void
    {
        $this->application->update(['status' => 'shortlisted']);

        $response = $this->postJson(
            "/api/agent/{$this->agent->uuid}/applications/{$this->application->uuid}/reviews",
            ['rating' => 4],
            ['Authorization' => "Bearer {$this->token}"]
        );

        $response->assertStatus(422);
    }

    public function test_review_rating_is_required(): void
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
        $response->assertJsonFragment(['rating' => 4]);
    }

    public function test_review_comment_max_length_is_validated(): void
    {
        $this->application->update(['status' => 'accepted']);

        $response = $this->postJson(
            "/api/agent/{$this->agent->uuid}/applications/{$this->application->uuid}/reviews",
            [
                'rating' => 4,
                'comment' => str_repeat('a', 2001),
            ],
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
            ['rating' => 4]
        );

        $response->assertStatus(401);
    }

    public function test_review_is_created_with_agent_reviewer_type(): void
    {
        $this->application->update(['status' => 'accepted']);

        $response = $this->postJson(
            "/api/agent/{$this->agent->uuid}/applications/{$this->application->uuid}/reviews",
            ['rating' => 3, 'comment' => 'Decent work.'],
            ['Authorization' => "Bearer {$this->token}"]
        );

        $response->assertStatus(201);
        $review = Review::latest()->first();
        $this->assertEquals(Agent::class, $review->reviewer_type);
        $this->assertEquals($this->agent->id, $review->reviewer_id);
    }

    // ── Inactive Agent ───────────────────────────────────────────────

    public function test_inactive_agent_cannot_access_applications(): void
    {
        $this->agent->update(['status' => 'inactive']);

        $response = $this->getJson(
            "/api/agent/{$this->agent->uuid}/applications",
            ['Authorization' => "Bearer {$this->token}"]
        );

        $response->assertStatus(403);
    }

    // ── Multiple Jobs ────────────────────────────────────────────────

    public function test_index_returns_applications_across_multiple_jobs(): void
    {
        $secondJob = JobListing::factory()->create(['agent_id' => $this->agent->id]);
        Application::factory()->count(2)->create([
            'job_listing_id' => $secondJob->id,
        ]);

        $response = $this->getJson(
            "/api/agent/{$this->agent->uuid}/applications",
            ['Authorization' => "Bearer {$this->token}"]
        );

        $response->assertOk();
        // 1 from setUp + 2 from second job
        $response->assertJsonCount(3, 'data');
    }
}
