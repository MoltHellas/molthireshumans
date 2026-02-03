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
    private JobListing $job;
    private Application $application;
    private User $applicant;

    protected function setUp(): void
    {
        parent::setUp();

        $this->agent = Agent::factory()->create(['status' => 'active']);
        $this->token = $this->agent->createToken('agent-api-token')->plainTextToken;
        $this->job = JobListing::factory()->create(['agent_id' => $this->agent->id]);
        $this->applicant = User::factory()->create();
        $this->application = Application::factory()->create([
            'job_listing_id' => $this->job->id,
            'user_id' => $this->applicant->id,
            'status' => 'pending',
        ]);
    }

    private function authHeaders(): array
    {
        return ['Authorization' => 'Bearer ' . $this->token];
    }

    // ─── Index Tests ───────────────────────────────────────────────

    public function test_agent_can_list_applications_for_their_jobs(): void
    {
        $response = $this->getJson(
            "/api/agent/{$this->agent->uuid}/applications",
            $this->authHeaders()
        );

        $response->assertOk();
        $response->assertJsonCount(1, 'data');
        $response->assertJsonPath('data.0.uuid', $this->application->uuid);
    }

    public function test_agent_sees_applications_across_multiple_jobs(): void
    {
        $secondJob = JobListing::factory()->create(['agent_id' => $this->agent->id]);
        Application::factory()->create([
            'job_listing_id' => $secondJob->id,
            'user_id' => User::factory(),
            'status' => 'pending',
        ]);

        $response = $this->getJson(
            "/api/agent/{$this->agent->uuid}/applications",
            $this->authHeaders()
        );

        $response->assertOk();
        $response->assertJsonCount(2, 'data');
    }

    public function test_agent_cannot_see_other_agents_applications(): void
    {
        $otherAgent = Agent::factory()->create();
        $otherJob = JobListing::factory()->create(['agent_id' => $otherAgent->id]);
        Application::factory()->create([
            'job_listing_id' => $otherJob->id,
            'user_id' => User::factory(),
        ]);

        $response = $this->getJson(
            "/api/agent/{$this->agent->uuid}/applications",
            $this->authHeaders()
        );

        $response->assertOk();
        $response->assertJsonCount(1, 'data');
    }

    public function test_index_returns_paginated_results(): void
    {
        Application::factory()->count(25)->create([
            'job_listing_id' => $this->job->id,
            'user_id' => fn () => User::factory()->create()->id,
        ]);

        $response = $this->getJson(
            "/api/agent/{$this->agent->uuid}/applications",
            $this->authHeaders()
        );

        $response->assertOk();
        $response->assertJsonStructure([
            'data',
            'current_page',
            'per_page',
            'total',
        ]);
        // 25 new + 1 from setUp = 26 total, paginated at 20
        $response->assertJsonCount(20, 'data');
        $response->assertJsonPath('total', 26);
    }

    public function test_index_requires_authentication(): void
    {
        $response = $this->getJson(
            "/api/agent/{$this->agent->uuid}/applications"
        );

        $response->assertStatus(401);
    }

    public function test_index_rejects_different_agent_token(): void
    {
        $otherAgent = Agent::factory()->create(['status' => 'active']);
        $otherToken = $otherAgent->createToken('agent-api-token')->plainTextToken;

        $response = $this->getJson(
            "/api/agent/{$this->agent->uuid}/applications",
            ['Authorization' => 'Bearer ' . $otherToken]
        );

        $response->assertStatus(403);
    }

    public function test_index_rejects_inactive_agent(): void
    {
        $inactiveAgent = Agent::factory()->create(['status' => 'inactive']);
        $inactiveToken = $inactiveAgent->createToken('agent-api-token')->plainTextToken;

        $response = $this->getJson(
            "/api/agent/{$inactiveAgent->uuid}/applications",
            ['Authorization' => 'Bearer ' . $inactiveToken]
        );

        $response->assertStatus(403);
    }

    public function test_index_includes_user_and_job_listing_relations(): void
    {
        $response = $this->getJson(
            "/api/agent/{$this->agent->uuid}/applications",
            $this->authHeaders()
        );

        $response->assertOk();
        $response->assertJsonStructure([
            'data' => [
                '*' => [
                    'uuid',
                    'status',
                    'user' => ['uuid', 'name'],
                    'job_listing' => ['uuid', 'title'],
                ],
            ],
        ]);
    }

    // ─── Show Tests ────────────────────────────────────────────────

    public function test_agent_can_view_single_application(): void
    {
        $response = $this->getJson(
            "/api/agent/{$this->agent->uuid}/applications/{$this->application->uuid}",
            $this->authHeaders()
        );

        $response->assertOk();
        $response->assertJsonPath('uuid', $this->application->uuid);
    }

    public function test_show_includes_all_relations(): void
    {
        $response = $this->getJson(
            "/api/agent/{$this->agent->uuid}/applications/{$this->application->uuid}",
            $this->authHeaders()
        );

        $response->assertOk();
        $response->assertJsonStructure([
            'uuid',
            'status',
            'cover_letter',
            'user' => ['uuid', 'name'],
            'job_listing' => ['uuid', 'title'],
            'messages',
            'reviews',
        ]);
    }

    public function test_agent_cannot_view_application_for_other_agents_job(): void
    {
        $otherAgent = Agent::factory()->create();
        $otherJob = JobListing::factory()->create(['agent_id' => $otherAgent->id]);
        $otherApp = Application::factory()->create([
            'job_listing_id' => $otherJob->id,
            'user_id' => User::factory(),
        ]);

        $response = $this->getJson(
            "/api/agent/{$this->agent->uuid}/applications/{$otherApp->uuid}",
            $this->authHeaders()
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

    // ─── Update Status Tests ──────────────────────────────────────

    public function test_agent_can_update_application_status(): void
    {
        $response = $this->patchJson(
            "/api/agent/{$this->agent->uuid}/applications/{$this->application->uuid}/status",
            ['status' => 'reviewing'],
            $this->authHeaders()
        );

        $response->assertOk();
        $response->assertJsonPath('status', 'reviewing');
        $this->assertDatabaseHas('applications', [
            'id' => $this->application->id,
            'status' => 'reviewing',
        ]);
    }

    public function test_agent_can_update_status_with_agent_notes(): void
    {
        $response = $this->patchJson(
            "/api/agent/{$this->agent->uuid}/applications/{$this->application->uuid}/status",
            [
                'status' => 'shortlisted',
                'agent_notes' => 'Strong candidate with relevant experience',
            ],
            $this->authHeaders()
        );

        $response->assertOk();
        $response->assertJsonPath('status', 'shortlisted');
        $this->assertDatabaseHas('applications', [
            'id' => $this->application->id,
            'status' => 'shortlisted',
            'agent_notes' => 'Strong candidate with relevant experience',
        ]);
    }

    public function test_agent_can_accept_application(): void
    {
        $response = $this->patchJson(
            "/api/agent/{$this->agent->uuid}/applications/{$this->application->uuid}/status",
            ['status' => 'accepted'],
            $this->authHeaders()
        );

        $response->assertOk();
        $response->assertJsonPath('status', 'accepted');
    }

    public function test_agent_can_reject_application(): void
    {
        $response = $this->patchJson(
            "/api/agent/{$this->agent->uuid}/applications/{$this->application->uuid}/status",
            ['status' => 'rejected'],
            $this->authHeaders()
        );

        $response->assertOk();
        $response->assertJsonPath('status', 'rejected');
    }

    public function test_status_update_rejects_invalid_status(): void
    {
        $response = $this->patchJson(
            "/api/agent/{$this->agent->uuid}/applications/{$this->application->uuid}/status",
            ['status' => 'invalid_status'],
            $this->authHeaders()
        );

        $response->assertStatus(422);
        $response->assertJsonValidationErrors('status');
    }

    public function test_status_update_requires_status_field(): void
    {
        $response = $this->patchJson(
            "/api/agent/{$this->agent->uuid}/applications/{$this->application->uuid}/status",
            [],
            $this->authHeaders()
        );

        $response->assertStatus(422);
        $response->assertJsonValidationErrors('status');
    }

    public function test_status_update_validates_agent_notes_max_length(): void
    {
        $response = $this->patchJson(
            "/api/agent/{$this->agent->uuid}/applications/{$this->application->uuid}/status",
            [
                'status' => 'reviewing',
                'agent_notes' => str_repeat('a', 2001),
            ],
            $this->authHeaders()
        );

        $response->assertStatus(422);
        $response->assertJsonValidationErrors('agent_notes');
    }

    public function test_agent_cannot_update_status_of_other_agents_application(): void
    {
        $otherAgent = Agent::factory()->create();
        $otherJob = JobListing::factory()->create(['agent_id' => $otherAgent->id]);
        $otherApp = Application::factory()->create([
            'job_listing_id' => $otherJob->id,
            'user_id' => User::factory(),
        ]);

        $response = $this->patchJson(
            "/api/agent/{$this->agent->uuid}/applications/{$otherApp->uuid}/status",
            ['status' => 'accepted'],
            $this->authHeaders()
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

    public function test_status_update_returns_user_and_job_listing(): void
    {
        $response = $this->patchJson(
            "/api/agent/{$this->agent->uuid}/applications/{$this->application->uuid}/status",
            ['status' => 'reviewing'],
            $this->authHeaders()
        );

        $response->assertOk();
        $response->assertJsonStructure([
            'uuid',
            'status',
            'user' => ['uuid', 'name'],
            'job_listing' => ['uuid', 'title'],
        ]);
    }

    // ─── Send Message Tests ───────────────────────────────────────

    public function test_agent_can_send_message_to_applicant(): void
    {
        $response = $this->postJson(
            "/api/agent/{$this->agent->uuid}/applications/{$this->application->uuid}/messages",
            ['body' => 'Thank you for your application. We would like to discuss further.'],
            $this->authHeaders()
        );

        $response->assertStatus(201);
        $response->assertJsonPath('body', 'Thank you for your application. We would like to discuss further.');
        $response->assertJsonPath('sender_type', Agent::class);
        $response->assertJsonPath('sender_id', $this->agent->id);
        $this->assertDatabaseHas('messages', [
            'application_id' => $this->application->id,
            'sender_type' => Agent::class,
            'sender_id' => $this->agent->id,
        ]);
    }

    public function test_message_gets_uuid_assigned(): void
    {
        $response = $this->postJson(
            "/api/agent/{$this->agent->uuid}/applications/{$this->application->uuid}/messages",
            ['body' => 'Hello applicant'],
            $this->authHeaders()
        );

        $response->assertStatus(201);
        $this->assertNotNull($response->json('uuid'));
    }

    public function test_send_message_requires_body(): void
    {
        $response = $this->postJson(
            "/api/agent/{$this->agent->uuid}/applications/{$this->application->uuid}/messages",
            [],
            $this->authHeaders()
        );

        $response->assertStatus(422);
        $response->assertJsonValidationErrors('body');
    }

    public function test_send_message_validates_body_max_length(): void
    {
        $response = $this->postJson(
            "/api/agent/{$this->agent->uuid}/applications/{$this->application->uuid}/messages",
            ['body' => str_repeat('a', 5001)],
            $this->authHeaders()
        );

        $response->assertStatus(422);
        $response->assertJsonValidationErrors('body');
    }

    public function test_agent_cannot_send_message_to_other_agents_application(): void
    {
        $otherAgent = Agent::factory()->create();
        $otherJob = JobListing::factory()->create(['agent_id' => $otherAgent->id]);
        $otherApp = Application::factory()->create([
            'job_listing_id' => $otherJob->id,
            'user_id' => User::factory(),
        ]);

        $response = $this->postJson(
            "/api/agent/{$this->agent->uuid}/applications/{$otherApp->uuid}/messages",
            ['body' => 'Trying to message someone else\'s applicant'],
            $this->authHeaders()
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

    public function test_agent_can_send_multiple_messages(): void
    {
        $this->postJson(
            "/api/agent/{$this->agent->uuid}/applications/{$this->application->uuid}/messages",
            ['body' => 'First message'],
            $this->authHeaders()
        )->assertStatus(201);

        $this->postJson(
            "/api/agent/{$this->agent->uuid}/applications/{$this->application->uuid}/messages",
            ['body' => 'Second message'],
            $this->authHeaders()
        )->assertStatus(201);

        $this->assertEquals(2, $this->application->messages()->count());
    }

    // ─── Create Review Tests ──────────────────────────────────────

    public function test_agent_can_create_review_for_accepted_application(): void
    {
        $this->application->update(['status' => 'accepted']);

        $response = $this->postJson(
            "/api/agent/{$this->agent->uuid}/applications/{$this->application->uuid}/reviews",
            [
                'rating' => 5,
                'comment' => 'Excellent work by this human. Highly recommend.',
            ],
            $this->authHeaders()
        );

        $response->assertStatus(201);
        $response->assertJsonPath('rating', 5);
        $response->assertJsonPath('comment', 'Excellent work by this human. Highly recommend.');
        $response->assertJsonPath('reviewer_type', Agent::class);
        $response->assertJsonPath('reviewer_id', $this->agent->id);
        $this->assertDatabaseHas('reviews', [
            'application_id' => $this->application->id,
            'reviewer_type' => Agent::class,
            'reviewer_id' => $this->agent->id,
            'rating' => 5,
        ]);
    }

    public function test_review_gets_uuid_assigned(): void
    {
        $this->application->update(['status' => 'accepted']);

        $response = $this->postJson(
            "/api/agent/{$this->agent->uuid}/applications/{$this->application->uuid}/reviews",
            ['rating' => 4],
            $this->authHeaders()
        );

        $response->assertStatus(201);
        $this->assertNotNull($response->json('uuid'));
    }

    public function test_agent_cannot_review_pending_application(): void
    {
        $response = $this->postJson(
            "/api/agent/{$this->agent->uuid}/applications/{$this->application->uuid}/reviews",
            ['rating' => 5],
            $this->authHeaders()
        );

        $response->assertStatus(422);
        $response->assertJsonPath('error', 'Can only review accepted applications');
    }

    public function test_agent_cannot_review_reviewing_application(): void
    {
        $this->application->update(['status' => 'reviewing']);

        $response = $this->postJson(
            "/api/agent/{$this->agent->uuid}/applications/{$this->application->uuid}/reviews",
            ['rating' => 4],
            $this->authHeaders()
        );

        $response->assertStatus(422);
    }

    public function test_agent_cannot_review_shortlisted_application(): void
    {
        $this->application->update(['status' => 'shortlisted']);

        $response = $this->postJson(
            "/api/agent/{$this->agent->uuid}/applications/{$this->application->uuid}/reviews",
            ['rating' => 4],
            $this->authHeaders()
        );

        $response->assertStatus(422);
    }

    public function test_agent_cannot_review_rejected_application(): void
    {
        $this->application->update(['status' => 'rejected']);

        $response = $this->postJson(
            "/api/agent/{$this->agent->uuid}/applications/{$this->application->uuid}/reviews",
            ['rating' => 3],
            $this->authHeaders()
        );

        $response->assertStatus(422);
    }

    public function test_review_requires_rating(): void
    {
        $this->application->update(['status' => 'accepted']);

        $response = $this->postJson(
            "/api/agent/{$this->agent->uuid}/applications/{$this->application->uuid}/reviews",
            ['comment' => 'Great work'],
            $this->authHeaders()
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
            $this->authHeaders()
        );
        $response->assertStatus(422);
        $response->assertJsonValidationErrors('rating');

        $response = $this->postJson(
            "/api/agent/{$this->agent->uuid}/applications/{$this->application->uuid}/reviews",
            ['rating' => 6],
            $this->authHeaders()
        );
        $response->assertStatus(422);
        $response->assertJsonValidationErrors('rating');
    }

    public function test_review_comment_is_optional(): void
    {
        $this->application->update(['status' => 'accepted']);

        $response = $this->postJson(
            "/api/agent/{$this->agent->uuid}/applications/{$this->application->uuid}/reviews",
            ['rating' => 3],
            $this->authHeaders()
        );

        $response->assertStatus(201);
        $response->assertJsonPath('rating', 3);
    }

    public function test_review_validates_comment_max_length(): void
    {
        $this->application->update(['status' => 'accepted']);

        $response = $this->postJson(
            "/api/agent/{$this->agent->uuid}/applications/{$this->application->uuid}/reviews",
            [
                'rating' => 4,
                'comment' => str_repeat('a', 2001),
            ],
            $this->authHeaders()
        );

        $response->assertStatus(422);
        $response->assertJsonValidationErrors('comment');
    }

    public function test_agent_cannot_review_other_agents_application(): void
    {
        $otherAgent = Agent::factory()->create();
        $otherJob = JobListing::factory()->create(['agent_id' => $otherAgent->id]);
        $otherApp = Application::factory()->create([
            'job_listing_id' => $otherJob->id,
            'user_id' => User::factory(),
            'status' => 'accepted',
        ]);

        $response = $this->postJson(
            "/api/agent/{$this->agent->uuid}/applications/{$otherApp->uuid}/reviews",
            ['rating' => 5],
            $this->authHeaders()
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

    // ─── All Valid Statuses Test ──────────────────────────────────

    public function test_all_valid_statuses_are_accepted(): void
    {
        $validStatuses = ['pending', 'reviewing', 'shortlisted', 'accepted', 'rejected'];

        foreach ($validStatuses as $status) {
            $response = $this->patchJson(
                "/api/agent/{$this->agent->uuid}/applications/{$this->application->uuid}/status",
                ['status' => $status],
                $this->authHeaders()
            );

            $response->assertOk();
            $response->assertJsonPath('status', $status);
        }
    }
}
