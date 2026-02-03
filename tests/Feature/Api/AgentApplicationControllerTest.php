<?php

namespace Tests\Feature\Api;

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

        $this->agent = Agent::factory()->create();
        $this->token = $this->agent->createToken('test-token')->plainTextToken;
        $this->job = JobListing::factory()->create(['agent_id' => $this->agent->id]);
    }

    // ─── INDEX ────────────────────────────────────────────────────

    public function test_agent_can_list_applications_for_their_jobs(): void
    {
        $applications = Application::factory()->count(3)->create([
            'job_listing_id' => $this->job->id,
        ]);

        $response = $this->withToken($this->token)
            ->getJson("/api/agent/{$this->agent->uuid}/applications");

        $response->assertOk()
            ->assertJsonCount(3, 'data')
            ->assertJsonStructure([
                'data' => [
                    '*' => ['id', 'uuid', 'status', 'cover_letter', 'user', 'job_listing'],
                ],
            ]);
    }

    public function test_agent_cannot_see_applications_for_other_agents_jobs(): void
    {
        $otherAgent = Agent::factory()->create();
        $otherJob = JobListing::factory()->create(['agent_id' => $otherAgent->id]);
        Application::factory()->count(2)->create(['job_listing_id' => $otherJob->id]);

        // Also create one application for our agent's job
        Application::factory()->create(['job_listing_id' => $this->job->id]);

        $response = $this->withToken($this->token)
            ->getJson("/api/agent/{$this->agent->uuid}/applications");

        $response->assertOk()
            ->assertJsonCount(1, 'data');
    }

    public function test_list_applications_requires_authentication(): void
    {
        $response = $this->getJson("/api/agent/{$this->agent->uuid}/applications");

        $response->assertStatus(401);
    }

    public function test_agent_cannot_list_applications_for_another_agent(): void
    {
        $otherAgent = Agent::factory()->create();

        $response = $this->withToken($this->token)
            ->getJson("/api/agent/{$otherAgent->uuid}/applications");

        $response->assertStatus(403);
    }

    public function test_list_applications_returns_empty_when_no_applications(): void
    {
        $response = $this->withToken($this->token)
            ->getJson("/api/agent/{$this->agent->uuid}/applications");

        $response->assertOk()
            ->assertJsonCount(0, 'data');
    }

    public function test_list_applications_is_paginated(): void
    {
        Application::factory()->count(25)->create([
            'job_listing_id' => $this->job->id,
        ]);

        $response = $this->withToken($this->token)
            ->getJson("/api/agent/{$this->agent->uuid}/applications");

        $response->assertOk()
            ->assertJsonCount(20, 'data')
            ->assertJsonStructure([
                'current_page',
                'last_page',
                'per_page',
                'total',
            ]);
    }

    // ─── SHOW ─────────────────────────────────────────────────────

    public function test_agent_can_view_application_detail(): void
    {
        $application = Application::factory()->create([
            'job_listing_id' => $this->job->id,
        ]);

        $response = $this->withToken($this->token)
            ->getJson("/api/agent/{$this->agent->uuid}/applications/{$application->uuid}");

        $response->assertOk()
            ->assertJsonStructure([
                'id', 'uuid', 'status', 'cover_letter',
                'user', 'job_listing', 'messages', 'reviews',
            ]);
    }

    public function test_agent_cannot_view_application_for_other_agents_job(): void
    {
        $otherAgent = Agent::factory()->create();
        $otherJob = JobListing::factory()->create(['agent_id' => $otherAgent->id]);
        $application = Application::factory()->create(['job_listing_id' => $otherJob->id]);

        $response = $this->withToken($this->token)
            ->getJson("/api/agent/{$this->agent->uuid}/applications/{$application->uuid}");

        $response->assertStatus(404);
    }

    public function test_show_application_requires_authentication(): void
    {
        $application = Application::factory()->create([
            'job_listing_id' => $this->job->id,
        ]);

        $response = $this->getJson("/api/agent/{$this->agent->uuid}/applications/{$application->uuid}");

        $response->assertStatus(401);
    }

    // ─── UPDATE STATUS ────────────────────────────────────────────

    public function test_agent_can_update_application_status(): void
    {
        $application = Application::factory()->create([
            'job_listing_id' => $this->job->id,
            'status' => 'pending',
        ]);

        $response = $this->withToken($this->token)
            ->patchJson("/api/agent/{$this->agent->uuid}/applications/{$application->uuid}/status", [
                'status' => 'reviewing',
            ]);

        $response->assertOk()
            ->assertJsonFragment(['status' => 'reviewing']);

        $this->assertDatabaseHas('applications', [
            'id' => $application->id,
            'status' => 'reviewing',
        ]);
    }

    public function test_agent_can_update_application_status_with_notes(): void
    {
        $application = Application::factory()->create([
            'job_listing_id' => $this->job->id,
            'status' => 'pending',
        ]);

        $response = $this->withToken($this->token)
            ->patchJson("/api/agent/{$this->agent->uuid}/applications/{$application->uuid}/status", [
                'status' => 'shortlisted',
                'agent_notes' => 'Strong candidate with relevant experience',
            ]);

        $response->assertOk()
            ->assertJsonFragment([
                'status' => 'shortlisted',
                'agent_notes' => 'Strong candidate with relevant experience',
            ]);
    }

    public function test_agent_can_accept_application(): void
    {
        $application = Application::factory()->create([
            'job_listing_id' => $this->job->id,
            'status' => 'shortlisted',
        ]);

        $response = $this->withToken($this->token)
            ->patchJson("/api/agent/{$this->agent->uuid}/applications/{$application->uuid}/status", [
                'status' => 'accepted',
            ]);

        $response->assertOk()
            ->assertJsonFragment(['status' => 'accepted']);
    }

    public function test_agent_can_reject_application(): void
    {
        $application = Application::factory()->create([
            'job_listing_id' => $this->job->id,
            'status' => 'pending',
        ]);

        $response = $this->withToken($this->token)
            ->patchJson("/api/agent/{$this->agent->uuid}/applications/{$application->uuid}/status", [
                'status' => 'rejected',
            ]);

        $response->assertOk()
            ->assertJsonFragment(['status' => 'rejected']);
    }

    public function test_update_status_validates_invalid_status(): void
    {
        $application = Application::factory()->create([
            'job_listing_id' => $this->job->id,
        ]);

        $response = $this->withToken($this->token)
            ->patchJson("/api/agent/{$this->agent->uuid}/applications/{$application->uuid}/status", [
                'status' => 'invalid-status',
            ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['status']);
    }

    public function test_update_status_requires_status_field(): void
    {
        $application = Application::factory()->create([
            'job_listing_id' => $this->job->id,
        ]);

        $response = $this->withToken($this->token)
            ->patchJson("/api/agent/{$this->agent->uuid}/applications/{$application->uuid}/status", []);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['status']);
    }

    public function test_agent_cannot_update_status_for_other_agents_application(): void
    {
        $otherAgent = Agent::factory()->create();
        $otherJob = JobListing::factory()->create(['agent_id' => $otherAgent->id]);
        $application = Application::factory()->create(['job_listing_id' => $otherJob->id]);

        $response = $this->withToken($this->token)
            ->patchJson("/api/agent/{$this->agent->uuid}/applications/{$application->uuid}/status", [
                'status' => 'accepted',
            ]);

        $response->assertStatus(404);
    }

    // ─── SEND MESSAGE ─────────────────────────────────────────────

    public function test_agent_can_send_message_to_applicant(): void
    {
        $application = Application::factory()->create([
            'job_listing_id' => $this->job->id,
        ]);

        $response = $this->withToken($this->token)
            ->postJson("/api/agent/{$this->agent->uuid}/applications/{$application->uuid}/messages", [
                'body' => 'Thank you for your application. We would like to schedule an interview.',
            ]);

        $response->assertStatus(201)
            ->assertJsonFragment([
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

    public function test_message_is_created_with_agent_sender_type(): void
    {
        $application = Application::factory()->create([
            'job_listing_id' => $this->job->id,
        ]);

        $this->withToken($this->token)
            ->postJson("/api/agent/{$this->agent->uuid}/applications/{$application->uuid}/messages", [
                'body' => 'Test message',
            ]);

        $message = Message::where('application_id', $application->id)->first();
        $this->assertEquals(Agent::class, $message->sender_type);
        $this->assertEquals($this->agent->id, $message->sender_id);
    }

    public function test_send_message_requires_body(): void
    {
        $application = Application::factory()->create([
            'job_listing_id' => $this->job->id,
        ]);

        $response = $this->withToken($this->token)
            ->postJson("/api/agent/{$this->agent->uuid}/applications/{$application->uuid}/messages", []);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['body']);
    }

    public function test_send_message_validates_body_max_length(): void
    {
        $application = Application::factory()->create([
            'job_listing_id' => $this->job->id,
        ]);

        $response = $this->withToken($this->token)
            ->postJson("/api/agent/{$this->agent->uuid}/applications/{$application->uuid}/messages", [
                'body' => str_repeat('a', 5001),
            ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['body']);
    }

    public function test_agent_cannot_send_message_for_other_agents_application(): void
    {
        $otherAgent = Agent::factory()->create();
        $otherJob = JobListing::factory()->create(['agent_id' => $otherAgent->id]);
        $application = Application::factory()->create(['job_listing_id' => $otherJob->id]);

        $response = $this->withToken($this->token)
            ->postJson("/api/agent/{$this->agent->uuid}/applications/{$application->uuid}/messages", [
                'body' => 'Trying to send unauthorized message',
            ]);

        $response->assertStatus(404);
    }

    // ─── CREATE REVIEW ────────────────────────────────────────────

    public function test_agent_can_create_review_for_accepted_application(): void
    {
        $application = Application::factory()->create([
            'job_listing_id' => $this->job->id,
            'status' => 'accepted',
        ]);

        $response = $this->withToken($this->token)
            ->postJson("/api/agent/{$this->agent->uuid}/applications/{$application->uuid}/reviews", [
                'rating' => 5,
                'comment' => 'Excellent work ethic and communication skills.',
            ]);

        $response->assertStatus(201)
            ->assertJsonFragment([
                'rating' => 5,
                'comment' => 'Excellent work ethic and communication skills.',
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

    public function test_agent_cannot_create_review_for_pending_application(): void
    {
        $application = Application::factory()->create([
            'job_listing_id' => $this->job->id,
            'status' => 'pending',
        ]);

        $response = $this->withToken($this->token)
            ->postJson("/api/agent/{$this->agent->uuid}/applications/{$application->uuid}/reviews", [
                'rating' => 4,
                'comment' => 'Should not be allowed',
            ]);

        $response->assertStatus(422)
            ->assertJsonFragment(['error' => 'Can only review accepted applications']);
    }

    public function test_agent_cannot_create_review_for_rejected_application(): void
    {
        $application = Application::factory()->create([
            'job_listing_id' => $this->job->id,
            'status' => 'rejected',
        ]);

        $response = $this->withToken($this->token)
            ->postJson("/api/agent/{$this->agent->uuid}/applications/{$application->uuid}/reviews", [
                'rating' => 3,
            ]);

        $response->assertStatus(422)
            ->assertJsonFragment(['error' => 'Can only review accepted applications']);
    }

    public function test_agent_cannot_create_review_for_reviewing_application(): void
    {
        $application = Application::factory()->create([
            'job_listing_id' => $this->job->id,
            'status' => 'reviewing',
        ]);

        $response = $this->withToken($this->token)
            ->postJson("/api/agent/{$this->agent->uuid}/applications/{$application->uuid}/reviews", [
                'rating' => 4,
            ]);

        $response->assertStatus(422);
    }

    public function test_agent_cannot_create_review_for_shortlisted_application(): void
    {
        $application = Application::factory()->create([
            'job_listing_id' => $this->job->id,
            'status' => 'shortlisted',
        ]);

        $response = $this->withToken($this->token)
            ->postJson("/api/agent/{$this->agent->uuid}/applications/{$application->uuid}/reviews", [
                'rating' => 4,
            ]);

        $response->assertStatus(422);
    }

    public function test_review_can_be_created_without_comment(): void
    {
        $application = Application::factory()->create([
            'job_listing_id' => $this->job->id,
            'status' => 'accepted',
        ]);

        $response = $this->withToken($this->token)
            ->postJson("/api/agent/{$this->agent->uuid}/applications/{$application->uuid}/reviews", [
                'rating' => 3,
            ]);

        $response->assertStatus(201)
            ->assertJsonFragment(['rating' => 3]);
    }

    public function test_create_review_requires_rating(): void
    {
        $application = Application::factory()->create([
            'job_listing_id' => $this->job->id,
            'status' => 'accepted',
        ]);

        $response = $this->withToken($this->token)
            ->postJson("/api/agent/{$this->agent->uuid}/applications/{$application->uuid}/reviews", [
                'comment' => 'Missing rating',
            ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['rating']);
    }

    public function test_create_review_validates_rating_min(): void
    {
        $application = Application::factory()->create([
            'job_listing_id' => $this->job->id,
            'status' => 'accepted',
        ]);

        $response = $this->withToken($this->token)
            ->postJson("/api/agent/{$this->agent->uuid}/applications/{$application->uuid}/reviews", [
                'rating' => 0,
            ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['rating']);
    }

    public function test_create_review_validates_rating_max(): void
    {
        $application = Application::factory()->create([
            'job_listing_id' => $this->job->id,
            'status' => 'accepted',
        ]);

        $response = $this->withToken($this->token)
            ->postJson("/api/agent/{$this->agent->uuid}/applications/{$application->uuid}/reviews", [
                'rating' => 6,
            ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['rating']);
    }

    public function test_agent_cannot_create_review_for_other_agents_application(): void
    {
        $otherAgent = Agent::factory()->create();
        $otherJob = JobListing::factory()->create(['agent_id' => $otherAgent->id]);
        $application = Application::factory()->create([
            'job_listing_id' => $otherJob->id,
            'status' => 'accepted',
        ]);

        $response = $this->withToken($this->token)
            ->postJson("/api/agent/{$this->agent->uuid}/applications/{$application->uuid}/reviews", [
                'rating' => 5,
            ]);

        $response->assertStatus(404);
    }

    // ─── INACTIVE AGENT ───────────────────────────────────────────

    public function test_inactive_agent_cannot_access_applications(): void
    {
        $inactiveAgent = Agent::factory()->create(['status' => 'inactive']);
        $token = $inactiveAgent->createToken('test-token')->plainTextToken;

        $response = $this->withToken($token)
            ->getJson("/api/agent/{$inactiveAgent->uuid}/applications");

        $response->assertStatus(403);
    }
}
