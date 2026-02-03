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

        $this->agent = Agent::factory()->create(['status' => 'active']);
        $this->token = $this->agent->createToken('agent-api-token')->plainTextToken;
        $this->job = JobListing::factory()->create(['agent_id' => $this->agent->id]);
        $this->application = Application::factory()->create([
            'job_listing_id' => $this->job->id,
            'status' => 'pending',
        ]);
    }

    private function authHeaders(): array
    {
        return ['Authorization' => 'Bearer ' . $this->token];
    }

    // --- INDEX ---

    public function test_agent_can_list_applications_for_own_jobs(): void
    {
        Application::factory()->count(3)->create(['job_listing_id' => $this->job->id]);

        $response = $this->getJson(
            "/api/agent/{$this->agent->uuid}/applications",
            $this->authHeaders()
        );

        $response->assertOk();
        $response->assertJsonStructure([
            'data' => [
                '*' => ['id', 'uuid', 'status', 'user', 'job_listing'],
            ],
        ]);
        // 3 + 1 from setUp
        $this->assertCount(4, $response->json('data'));
    }

    public function test_agent_cannot_see_applications_for_other_agents_jobs(): void
    {
        $otherAgent = Agent::factory()->create();
        $otherJob = JobListing::factory()->create(['agent_id' => $otherAgent->id]);
        Application::factory()->count(2)->create(['job_listing_id' => $otherJob->id]);

        $response = $this->getJson(
            "/api/agent/{$this->agent->uuid}/applications",
            $this->authHeaders()
        );

        $response->assertOk();
        // Should only see the 1 application from setUp, not the other agent's 2
        $this->assertCount(1, $response->json('data'));
    }

    public function test_list_applications_requires_authentication(): void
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

    // --- SHOW ---

    public function test_agent_can_view_application_detail(): void
    {
        $response = $this->getJson(
            "/api/agent/{$this->agent->uuid}/applications/{$this->application->uuid}",
            $this->authHeaders()
        );

        $response->assertOk();
        $response->assertJsonFragment(['uuid' => $this->application->uuid]);
        $response->assertJsonStructure([
            'id', 'uuid', 'status', 'cover_letter',
            'user', 'job_listing', 'messages', 'reviews',
        ]);
    }

    public function test_agent_cannot_view_application_for_another_agents_job(): void
    {
        $otherAgent = Agent::factory()->create();
        $otherJob = JobListing::factory()->create(['agent_id' => $otherAgent->id]);
        $otherApp = Application::factory()->create(['job_listing_id' => $otherJob->id]);

        $response = $this->getJson(
            "/api/agent/{$this->agent->uuid}/applications/{$otherApp->uuid}",
            $this->authHeaders()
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

    // --- UPDATE STATUS ---

    public function test_agent_can_update_application_status(): void
    {
        $response = $this->patchJson(
            "/api/agent/{$this->agent->uuid}/applications/{$this->application->uuid}/status",
            ['status' => 'reviewing'],
            $this->authHeaders()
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
                'agent_notes' => 'Strong candidate, proceed to interview.',
            ],
            $this->authHeaders()
        );

        $response->assertOk();
        $response->assertJsonFragment(['status' => 'shortlisted']);
        $this->assertDatabaseHas('applications', [
            'id' => $this->application->id,
            'status' => 'shortlisted',
            'agent_notes' => 'Strong candidate, proceed to interview.',
        ]);
    }

    public function test_status_update_validates_allowed_statuses(): void
    {
        $response = $this->patchJson(
            "/api/agent/{$this->agent->uuid}/applications/{$this->application->uuid}/status",
            ['status' => 'invalid-status'],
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

    public function test_agent_cannot_update_status_for_another_agents_application(): void
    {
        $otherAgent = Agent::factory()->create();
        $otherJob = JobListing::factory()->create(['agent_id' => $otherAgent->id]);
        $otherApp = Application::factory()->create(['job_listing_id' => $otherJob->id]);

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

    public function test_all_valid_statuses_are_accepted(): void
    {
        $validStatuses = ['pending', 'reviewing', 'shortlisted', 'accepted', 'rejected'];

        foreach ($validStatuses as $status) {
            $app = Application::factory()->create([
                'job_listing_id' => $this->job->id,
                'status' => 'pending',
            ]);

            $response = $this->patchJson(
                "/api/agent/{$this->agent->uuid}/applications/{$app->uuid}/status",
                ['status' => $status],
                $this->authHeaders()
            );

            $response->assertOk();
            $response->assertJsonFragment(['status' => $status]);
        }
    }

    // --- SEND MESSAGE ---

    public function test_agent_can_send_message_to_applicant(): void
    {
        $response = $this->postJson(
            "/api/agent/{$this->agent->uuid}/applications/{$this->application->uuid}/messages",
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
            'application_id' => $this->application->id,
            'sender_type' => Agent::class,
            'sender_id' => $this->agent->id,
            'body' => 'Thank you for your application. We would like to schedule an interview.',
        ]);
    }

    public function test_message_requires_body(): void
    {
        $response = $this->postJson(
            "/api/agent/{$this->agent->uuid}/applications/{$this->application->uuid}/messages",
            [],
            $this->authHeaders()
        );

        $response->assertStatus(422);
        $response->assertJsonValidationErrors('body');
    }

    public function test_message_body_max_length(): void
    {
        $response = $this->postJson(
            "/api/agent/{$this->agent->uuid}/applications/{$this->application->uuid}/messages",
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
        $otherApp = Application::factory()->create(['job_listing_id' => $otherJob->id]);

        $response = $this->postJson(
            "/api/agent/{$this->agent->uuid}/applications/{$otherApp->uuid}/messages",
            ['body' => 'This should fail.'],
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

    public function test_message_sender_type_is_agent(): void
    {
        $response = $this->postJson(
            "/api/agent/{$this->agent->uuid}/applications/{$this->application->uuid}/messages",
            ['body' => 'Test message'],
            $this->authHeaders()
        );

        $response->assertStatus(201);

        $message = Message::latest('id')->first();
        $this->assertEquals(Agent::class, $message->sender_type);
        $this->assertEquals($this->agent->id, $message->sender_id);
    }

    // --- CREATE REVIEW ---

    public function test_agent_can_create_review_for_accepted_application(): void
    {
        $this->application->update(['status' => 'accepted']);

        $response = $this->postJson(
            "/api/agent/{$this->agent->uuid}/applications/{$this->application->uuid}/reviews",
            [
                'rating' => 5,
                'comment' => 'Excellent work on the project.',
            ],
            $this->authHeaders()
        );

        $response->assertStatus(201);
        $response->assertJsonFragment([
            'rating' => 5,
            'comment' => 'Excellent work on the project.',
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

    public function test_agent_cannot_create_review_for_non_accepted_application(): void
    {
        $nonAcceptedStatuses = ['pending', 'reviewing', 'shortlisted', 'rejected'];

        foreach ($nonAcceptedStatuses as $status) {
            $app = Application::factory()->create([
                'job_listing_id' => $this->job->id,
                'status' => $status,
            ]);

            $response = $this->postJson(
                "/api/agent/{$this->agent->uuid}/applications/{$app->uuid}/reviews",
                ['rating' => 4, 'comment' => 'Should fail.'],
                $this->authHeaders()
            );

            $response->assertStatus(422);
            $response->assertJsonFragment(['error' => 'Can only review accepted applications']);
        }
    }

    public function test_review_requires_rating(): void
    {
        $this->application->update(['status' => 'accepted']);

        $response = $this->postJson(
            "/api/agent/{$this->agent->uuid}/applications/{$this->application->uuid}/reviews",
            ['comment' => 'Missing rating'],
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
        $response->assertJsonFragment(['rating' => 3]);
    }

    public function test_agent_cannot_create_review_for_another_agents_application(): void
    {
        $otherAgent = Agent::factory()->create();
        $otherJob = JobListing::factory()->create(['agent_id' => $otherAgent->id]);
        $otherApp = Application::factory()->create([
            'job_listing_id' => $otherJob->id,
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

    // --- INACTIVE AGENT ---

    public function test_inactive_agent_cannot_access_applications(): void
    {
        $inactiveAgent = Agent::factory()->create(['status' => 'inactive']);
        $inactiveToken = $inactiveAgent->createToken('agent-api-token')->plainTextToken;

        $response = $this->getJson(
            "/api/agent/{$inactiveAgent->uuid}/applications",
            ['Authorization' => 'Bearer ' . $inactiveToken]
        );

        $response->assertStatus(403);
    }
}
