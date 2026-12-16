<?php

namespace Tests\Feature;

use App\Jobs\SendRequestEmail;
use App\Mail\RequestStatusMail;
use App\Models\EmailLog;
use App\Models\InventoryItem;
use App\Models\InventoryRequest;
use App\Models\RequestStatusLog;
use App\Models\StockTransaction;
use App\Models\User;
use App\Models\UserNotification;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class NotificationTest extends TestCase
{
    use RefreshDatabase;

    private User $supervisor;
    private User $staff;
    private User $controller;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);

        $this->supervisor = User::where('username', 'supervisor')->first();
        $this->staff = User::where('username', 'staff')->first();
        $this->controller = User::where('username', 'controller')->first();

        $this->supervisor->update(['email' => 'erica@example.com']);
        $this->staff->update(['email' => 'rj@example.com']);
        $this->controller->update(['email' => 'grace@example.com']);

        Mail::fake();
    }

    private function submit(?User $as = null, array $extra = []): InventoryRequest
    {
        $item = InventoryItem::where('name', 'Jasmine Rice')->first();

        $this->actingAs($as ?? $this->supervisor)->post(($as ?? $this->supervisor)->hasRole('staff') ? '/encoding' : '/inventory-requests', [
            'items' => [['inventory_item_id' => $item->id, 'quantity' => 12]],
            'notes' => 'Weekend rush',
        ] + $extra)->assertSessionHasNoErrors();

        return InventoryRequest::latest('id')->first();
    }

    public function test_controller_is_emailed_and_notified_when_a_request_is_submitted()
    {
        $request = $this->submit();

        Mail::assertSent(RequestStatusMail::class, fn ($m) => $m->hasTo('grace@example.com') && $m->event === UserNotification::SUBMITTED && $m->inventoryRequest->is($request));
        Mail::assertSent(RequestStatusMail::class, 1);

        $this->assertDatabaseHas('user_notifications', ['user_id' => $this->controller->id, 'inventory_request_id' => $request->id, 'type' => 'request_submitted']);
        $this->assertDatabaseHas('email_logs', ['inventory_request_id' => $request->id, 'to_email' => 'grace@example.com', 'status' => 'sent']);
        $this->assertDatabaseHas('request_status_logs', ['inventory_request_id' => $request->id, 'from_status' => null, 'to_status' => 'pending']);
    }

    public function test_approval_emails_only_the_requesting_supervisor_and_never_twice()
    {
        $request = $this->submit();
        Mail::fake();

        $this->actingAs($this->controller)->post("/approval/{$request->id}/approve", ['remarks' => 'Delivery on Friday'])->assertSessionHasNoErrors();
        $this->actingAs($this->controller)->post("/approval/{$request->id}/approve")->assertSessionHasErrors('request');

        Mail::assertSent(RequestStatusMail::class, 1);
        Mail::assertSent(RequestStatusMail::class, function ($m) use ($request) {
            $html = $m->render();

            return $m->hasTo('erica@example.com')
                && ! $m->hasTo('grace@example.com')
                && $m->event === UserNotification::APPROVED
                && str_contains($html, $request->request_code)
                && str_contains($html, 'Delivery on Friday')
                && str_contains($html, 'Jasmine Rice')
                && str_contains($html, 'approved');
        });

        $this->assertSame(1, UserNotification::where('user_id', $this->supervisor->id)->where('type', 'request_approved')->count());
        $this->assertDatabaseHas('request_status_logs', ['inventory_request_id' => $request->id, 'to_status' => 'approved', 'user_id' => $this->controller->id]);
    }

    public function test_rejection_email_contains_the_reason_and_resubmit_guidance()
    {
        $request = $this->submit();
        Mail::fake();

        $this->actingAs($this->controller)->post("/approval/{$request->id}/reject", ['reason' => 'Stock is still above reorder level'])->assertSessionHasNoErrors();

        Mail::assertSent(RequestStatusMail::class, function ($m) {
            $html = $m->render();

            return $m->hasTo('erica@example.com')
                && $m->event === UserNotification::REJECTED
                && str_contains($html, 'Stock is still above reorder level')
                && str_contains($html, 'Edit and resubmit');
        });

        $this->assertDatabaseHas('user_notifications', ['user_id' => $this->supervisor->id, 'type' => 'request_rejected']);
    }

    public function test_rejecting_requires_a_reason()
    {
        $request = $this->submit();
        Mail::fake();

        $this->actingAs($this->controller)->post("/approval/{$request->id}/reject", ['reason' => ''])->assertSessionHasErrors('reason');

        Mail::assertNothingSent();
        $this->assertSame('pending', $request->fresh()->status);
    }

    public function test_no_email_is_sent_when_the_database_update_fails()
    {
        $request = $this->submit();
        Mail::fake();

        RequestStatusLog::creating(fn () => throw new \RuntimeException('database failure'));

        try {
            $this->withoutExceptionHandling()->actingAs($this->controller)->post("/approval/{$request->id}/approve");
            $this->fail('Expected the approval to fail.');
        } catch (\RuntimeException) {
        }

        Mail::assertNothingSent();
        $this->assertSame('pending', $request->fresh()->status);
        $this->assertSame(0, UserNotification::where('type', 'request_approved')->count());
    }

    public function test_staff_encoded_requests_notify_the_staff_member()
    {
        $request = $this->submit($this->staff);
        Mail::fake();

        $this->actingAs($this->controller)->post("/approval/{$request->id}/approve")->assertSessionHasNoErrors();

        Mail::assertSent(RequestStatusMail::class, fn ($m) => $m->hasTo('rj@example.com'));
    }

    public function test_email_failures_are_logged_and_can_be_retried_without_repeating_the_decision()
    {
        $request = $this->submit();
        Mail::fake();

        config(['mail.default' => 'smtp', 'mail.mailers.smtp.username' => null, 'mail.mailers.smtp.password' => null]);

        $this->actingAs($this->controller)->post("/approval/{$request->id}/approve")->assertSessionHasNoErrors();

        $this->assertSame('approved', $request->fresh()->status);
        $log = EmailLog::where('event', 'request_approved')->first();
        $this->assertSame('failed', $log->status);
        $this->assertStringContainsString('not configured', $log->last_error);
        Mail::assertNothingSent();

        config(['mail.default' => 'array']);
        Artisan::call('lemongrass:retry-emails');

        $this->assertSame('sent', $log->fresh()->status);
        Mail::assertSent(RequestStatusMail::class, 1);
        $this->assertSame('approved', $request->fresh()->status);

        Artisan::call('lemongrass:retry-emails');
        Mail::assertSent(RequestStatusMail::class, 1);
    }

    public function test_users_without_an_email_still_get_in_system_notifications()
    {
        $this->supervisor->update(['email' => null]);
        $request = $this->submit();
        Mail::fake();

        $this->actingAs($this->controller)->post("/approval/{$request->id}/approve");

        Mail::assertNothingSent();
        $this->assertSame('skipped', EmailLog::where('event', 'request_approved')->first()->status);
        $this->assertSame(1, UserNotification::where('user_id', $this->supervisor->id)->count());
    }

    public function test_unread_counts_open_and_mark_read()
    {
        $request = $this->submit();
        $this->actingAs($this->controller)->post("/approval/{$request->id}/reject", ['reason' => 'No']);

        $this->actingAs($this->supervisor)->get('/dashboard')
            ->assertInertia(fn ($page) => $page->where('notifications.unread', 1)->has('notifications.recent', 1));

        $notification = UserNotification::where('user_id', $this->supervisor->id)->first();

        $this->actingAs($this->supervisor)->get("/notifications/{$notification->id}/open")->assertRedirect("/requests/{$request->id}");
        $this->assertNotNull($notification->fresh()->read_at);

        $this->actingAs($this->supervisor)->get('/dashboard')->assertInertia(fn ($page) => $page->where('notifications.unread', 0));

        $this->actingAs($this->controller)->get("/notifications/{$notification->id}/open")->assertNotFound();
        $this->actingAs($this->controller)->post("/notifications/{$notification->id}/read")->assertNotFound();
    }

    public function test_mark_all_read_only_touches_the_current_user()
    {
        $request = $this->submit();
        $this->assertSame(1, $this->controller->userNotifications()->unread()->count());

        $this->actingAs($this->supervisor)->post('/notifications/read-all');
        $this->assertSame(1, $this->controller->userNotifications()->unread()->count());

        $this->actingAs($this->controller)->post('/notifications/read-all');
        $this->assertSame(0, $this->controller->userNotifications()->unread()->count());
    }

    public function test_controller_sees_pending_count_in_shared_notifications()
    {
        $this->actingAs($this->controller)->get('/dashboard')
            ->assertInertia(fn ($page) => $page->where('notifications.pending_approvals', 2));
    }

    public function test_notification_history_page_lists_only_own_notifications()
    {
        $this->submit();

        $this->actingAs($this->controller)->get('/notifications')
            ->assertInertia(fn ($page) => $page->component('Notifications/Index', true)->has('notifications.data', 1));

        $this->actingAs($this->supervisor)->get('/notifications?filter=unread')
            ->assertInertia(fn ($page) => $page->has('notifications.data', 0));
    }

    public function test_only_controllers_can_decide_and_supervisors_see_only_their_own_requests()
    {
        $request = $this->submit();
        $other = User::factory()->supervisor()->create(['email' => 'other@example.com']);

        $this->actingAs($this->supervisor)->post("/approval/{$request->id}/approve")->assertForbidden();
        $this->actingAs($this->staff)->post("/approval/{$request->id}/reject", ['reason' => 'x'])->assertForbidden();
        $this->actingAs($other)->get("/requests/{$request->id}")->assertForbidden();
        $this->actingAs($this->supervisor)->get("/requests/{$request->id}")->assertOk()
            ->assertInertia(fn ($page) => $page->component('Requests/Show', true)->has('timeline', 1)->where('canReview', false));
        $this->actingAs($this->controller)->get("/requests/{$request->id}")
            ->assertInertia(fn ($page) => $page->where('canReview', true));
    }

    public function test_rejected_requests_can_be_resubmitted_once_by_their_owner()
    {
        $request = $this->submit();
        $this->actingAs($this->controller)->post("/approval/{$request->id}/reject", ['reason' => 'Reduce quantity']);
        Mail::fake();

        $item = InventoryItem::where('name', 'Jasmine Rice')->first();
        $payload = ['items' => [['inventory_item_id' => $item->id, 'quantity' => 5]], 'resubmit_of' => $request->id];

        $this->actingAs($this->staff)->post('/encoding', $payload)->assertSessionHasErrors('request');
        $this->actingAs($this->supervisor)->post('/inventory-requests', $payload)->assertSessionHasNoErrors();
        $this->actingAs($this->supervisor)->post('/inventory-requests', $payload)->assertSessionHasErrors('request');

        $new = InventoryRequest::latest('id')->first();
        $this->assertSame($request->id, $new->resubmitted_from_id);
        $this->assertSame('pending', $new->status);
        Mail::assertSent(RequestStatusMail::class, fn ($m) => $m->hasTo('grace@example.com') && $m->event === UserNotification::SUBMITTED);

        $this->actingAs($this->supervisor)->get("/requests/{$request->id}")->assertInertia(fn ($page) => $page->where('canResubmit', false)->where('request.resubmission.id', $new->id));
    }

    public function test_a_rejected_request_can_be_reversed_to_approved_with_a_new_notification()
    {
        $request = $this->submit();
        $this->actingAs($this->controller)->post("/approval/{$request->id}/reject", ['reason' => 'Mistake']);
        $before = InventoryItem::where('name', 'Jasmine Rice')->first()->qty_on_hand;
        Mail::fake();

        $this->actingAs($this->controller)->post("/approval/{$request->id}/approve")->assertSessionHasNoErrors();

        $this->assertSame('approved', $request->fresh()->status);
        $this->actingAs($this->staff)->post("/deliveries/{$request->id}/receive")->assertSessionHasNoErrors();
        $this->assertEquals($before + 12, InventoryItem::where('name', 'Jasmine Rice')->first()->qty_on_hand);
        Mail::assertSent(RequestStatusMail::class, fn ($m) => $m->event === UserNotification::APPROVED && $m->hasTo('erica@example.com'));
        $this->assertSame(['pending', 'rejected', 'approved', 'received'], $request->statusLogs()->pluck('to_status')->all());
    }

    public function test_approval_search_filters_by_code_and_requester()
    {
        $this->actingAs($this->controller)->get('/approval?status=all&q=IR-2026-004')
            ->assertInertia(fn ($page) => $page->has('requests.data', 1)->where('requests.data.0.request_code', 'IR-2026-004'));

        $this->actingAs($this->controller)->get('/approval?status=all&q=Erica')
            ->assertInertia(fn ($page) => $page->has('requests.data', 5));

        $this->actingAs($this->controller)->get('/approval?status=all&q=Nobody')
            ->assertInertia(fn ($page) => $page->has('requests.data', 0));
    }

    public function test_users_can_save_their_email_and_it_must_be_unique()
    {
        $this->actingAs($this->staff)->put('/account', ['email' => 'New@Example.com'])->assertSessionHasNoErrors();
        $this->assertSame('new@example.com', $this->staff->fresh()->email);

        $this->actingAs($this->staff)->put('/account', ['email' => 'erica@example.com'])->assertSessionHasErrors('email');
        $this->actingAs($this->staff)->put('/account', ['email' => 'nope'])->assertSessionHasErrors('email');
        $this->actingAs($this->staff)->get('/account')->assertOk();
    }

    public function test_staff_submission_notifies_every_controller_and_no_one_else()
    {
        $second = User::factory()->create(['role' => User::ROLE_CONTROLLER, 'email' => 'mark@example.com']);
        $request = $this->submit($this->staff);

        Mail::assertSent(RequestStatusMail::class, 2);
        Mail::assertSent(RequestStatusMail::class, fn ($m) => $m->hasTo('grace@example.com') && $m->event === UserNotification::SUBMITTED);
        Mail::assertSent(RequestStatusMail::class, fn ($m) => $m->hasTo('mark@example.com') && $m->event === UserNotification::SUBMITTED);
        Mail::assertNotSent(RequestStatusMail::class, fn ($m) => $m->hasTo('rj@example.com') || $m->hasTo('erica@example.com'));

        $this->assertEqualsCanonicalizing(
            [$this->controller->id, $second->id],
            UserNotification::where('inventory_request_id', $request->id)->pluck('user_id')->all(),
        );
        $this->assertSame(2, EmailLog::where('inventory_request_id', $request->id)->count());
    }

    public function test_extra_controller_emails_do_not_duplicate_a_controller_address()
    {
        config(['lemongrass.extra_controller_emails' => ['GRACE@example.com', 'boss@example.com', 'Boss@example.com']]);

        $this->submit($this->staff);

        Mail::assertSent(RequestStatusMail::class, 2);
        Mail::assertSent(RequestStatusMail::class, fn ($m) => $m->hasTo('grace@example.com'));
        Mail::assertSent(RequestStatusMail::class, fn ($m) => $m->hasTo('boss@example.com'));
    }

    public function test_approval_notifies_the_requester_and_every_supervisor()
    {
        $second = User::factory()->supervisor()->create(['email' => 'nina@example.com']);
        $request = $this->submit($this->staff);
        Mail::fake();

        $this->actingAs($this->controller)->post("/approval/{$request->id}/approve", ['remarks' => 'Delivery on Friday'])->assertSessionHasNoErrors();

        Mail::assertSent(RequestStatusMail::class, 3);
        Mail::assertSent(RequestStatusMail::class, fn ($m) => $m->hasTo('rj@example.com') && ! $m->forSupervisor
            && $m->envelope()->subject === "Your request {$request->request_code} has been approved");

        foreach (['erica@example.com', 'nina@example.com'] as $email) {
            Mail::assertSent(RequestStatusMail::class, function ($m) use ($email, $request) {
                $html = $m->render();
                $text = view('emails.request-text', $m->content()->with + ['message' => null])->render();

                return $m->hasTo($email)
                    && $m->forSupervisor
                    && $m->envelope()->subject === "Request {$request->request_code} approved"
                    && str_contains($html, $this->staff->name)
                    && str_contains($html, $this->controller->name)
                    && str_contains($html, 'Delivery on Friday')
                    && str_contains($html, 'Lemongrass Buffet - Agdao')
                    && str_contains($html, "/requests/{$request->id}")
                    && str_contains($text, "Decided by: {$this->controller->name}");
            });
        }

        foreach ([$this->staff, $this->supervisor, $second] as $user) {
            $this->assertSame(1, UserNotification::where('user_id', $user->id)->where('type', 'request_approved')->count());
        }
        $this->assertSame(0, UserNotification::where('user_id', $this->controller->id)->where('type', 'request_approved')->count());
        $this->assertStringContainsString('approved it', UserNotification::where('user_id', $this->supervisor->id)->where('type', 'request_approved')->first()->message);
    }

    public function test_a_supervisor_who_is_also_the_requester_is_notified_only_once()
    {
        User::factory()->supervisor()->create(['email' => 'nina@example.com']);
        $request = $this->submit();
        Mail::fake();

        $this->actingAs($this->controller)->post("/approval/{$request->id}/approve")->assertSessionHasNoErrors();

        Mail::assertSent(RequestStatusMail::class, 2);
        Mail::assertSent(RequestStatusMail::class, fn ($m) => $m->hasTo('erica@example.com') && ! $m->forSupervisor);
        Mail::assertSent(RequestStatusMail::class, fn ($m) => $m->hasTo('nina@example.com') && $m->forSupervisor);
        $this->assertSame(1, UserNotification::where('user_id', $this->supervisor->id)->where('type', 'request_approved')->count());
        $this->assertSame(1, EmailLog::where('user_id', $this->supervisor->id)->where('event', 'request_approved')->count());
    }

    public function test_rejection_notifies_the_requester_and_supervisors_with_the_reason()
    {
        $request = $this->submit($this->staff);
        Mail::fake();

        $this->actingAs($this->controller)->post("/approval/{$request->id}/reject", ['reason' => 'Stock is still above reorder level'])->assertSessionHasNoErrors();

        Mail::assertSent(RequestStatusMail::class, 2);
        Mail::assertSent(RequestStatusMail::class, fn ($m) => $m->hasTo('rj@example.com') && ! $m->forSupervisor
            && str_contains($m->render(), 'Stock is still above reorder level'));
        Mail::assertSent(RequestStatusMail::class, fn ($m) => $m->hasTo('erica@example.com') && $m->forSupervisor
            && $m->envelope()->subject === "Request {$request->request_code} rejected"
            && str_contains($m->render(), 'Stock is still above reorder level'));

        $this->assertStringContainsString('Stock is still above reorder level', UserNotification::where('user_id', $this->supervisor->id)->where('type', 'request_rejected')->first()->message);
        $this->assertStringContainsString('Stock is still above reorder level', UserNotification::where('user_id', $this->staff->id)->where('type', 'request_rejected')->first()->message);
    }

    public function test_no_decision_notifications_are_created_when_the_database_update_fails()
    {
        $request = $this->submit($this->staff);
        Mail::fake();
        Queue::fake();

        RequestStatusLog::creating(fn () => throw new \RuntimeException('database failure'));

        foreach (["/approval/{$request->id}/approve" => [], "/approval/{$request->id}/reject" => ['reason' => 'No']] as $url => $data) {
            try {
                $this->withoutExceptionHandling()->actingAs($this->controller)->post($url, $data);
                $this->fail('Expected the decision to fail.');
            } catch (\RuntimeException) {
            }
        }

        Mail::assertNothingSent();
        Queue::assertNothingPushed();
        $this->assertSame('pending', $request->fresh()->status);
        $this->assertSame(0, UserNotification::whereIn('type', ['request_approved', 'request_rejected'])->count());
        $this->assertSame(0, EmailLog::whereIn('event', ['request_approved', 'request_rejected'])->count());
    }

    public function test_decision_emails_are_dispatched_once_per_recipient_after_commit()
    {
        $this->staff->update(['email' => null]);
        $request = $this->submit($this->staff);
        Queue::fake();

        $this->actingAs($this->controller)->post("/approval/{$request->id}/approve")->assertSessionHasNoErrors();

        Queue::assertPushed(SendRequestEmail::class, 1);
        $this->assertSame(1, UserNotification::where('user_id', $this->staff->id)->where('type', 'request_approved')->count());
        $this->assertDatabaseHas('email_logs', ['user_id' => $this->staff->id, 'event' => 'request_approved', 'status' => 'skipped', 'to_email' => null]);
        $this->assertDatabaseHas('email_logs', ['user_id' => $this->supervisor->id, 'event' => 'request_approved', 'status' => 'pending', 'to_email' => 'erica@example.com']);
    }

    public function test_a_supervisor_without_an_email_gets_the_bell_and_a_skipped_log()
    {
        $this->supervisor->update(['email' => null]);
        $request = $this->submit($this->staff);
        Mail::fake();

        $this->actingAs($this->controller)->post("/approval/{$request->id}/reject", ['reason' => 'Too much']);

        Mail::assertSent(RequestStatusMail::class, 1);
        Mail::assertSent(RequestStatusMail::class, fn ($m) => $m->hasTo('rj@example.com'));
        $this->assertSame(1, UserNotification::where('user_id', $this->supervisor->id)->where('type', 'request_rejected')->count());
        $this->assertDatabaseHas('email_logs', ['user_id' => $this->supervisor->id, 'event' => 'request_rejected', 'status' => 'skipped']);

        $this->supervisor->update(['email' => 'erica@example.com']);
        Artisan::call('lemongrass:retry-emails');

        Mail::assertSent(RequestStatusMail::class, fn ($m) => $m->hasTo('erica@example.com') && $m->forSupervisor);
        $this->assertDatabaseHas('email_logs', ['user_id' => $this->supervisor->id, 'event' => 'request_rejected', 'status' => 'sent']);
    }

    public function test_test_email_command_sends_to_the_from_address_by_default()
    {
        config(['mail.from.address' => 'sender@example.com']);

        $this->artisan('lemongrass:test-email')
            ->expectsOutputToContain('Sent')
            ->assertSuccessful();
    }

    public function test_test_email_command_reports_failures_without_leaking_credentials()
    {
        $this->assertArrayHasKey('lemongrass:test-email', Artisan::all());

        config(['mail.mailers.smtp.username' => 'secret-user@gmail.com', 'mail.mailers.smtp.password' => 'abcdsecretpass']);
        Mail::shouldReceive('raw')->andThrow(new \RuntimeException('535 Login failed for secret-user@gmail.com with abcdsecretpass'));

        $this->artisan('lemongrass:test-email', ['address' => 'someone@example.com'])
            ->expectsOutputToContain('Failed: 535 Login failed for *** with ***')
            ->expectsOutputToContain('App Password')
            ->expectsOutputToContain('MAIL_FROM_ADDRESS must equal MAIL_USERNAME')
            ->expectsOutputToContain('config:clear')
            ->doesntExpectOutputToContain('abcdsecretpass')
            ->assertFailed();
    }

    public function test_brevo_sends_over_https_and_reports_why_it_failed()
    {
        Mail::swap(new \Illuminate\Mail\MailManager($this->app));
        (new \App\Providers\AppServiceProvider($this->app))->boot();
        config(['queue.default' => 'sync', 'mail.default' => 'brevo', 'services.brevo.key' => 'xkeysib-secret', 'mail.from.address' => 'lemongrass@gmail.com']);
        Http::preventStrayRequests();
        Http::fakeSequence()->push(['messageId' => '1'], 201)->push(['message' => 'Sender is not valid'], 400);

        $this->submit();
        $log = EmailLog::latest('id')->first();
        $this->assertSame(['sent', null], [$log->status, $log->last_error]);
        Http::assertSent(fn ($r) => $r->url() === 'https://api.brevo.com/v3/smtp/email'
            && $r->hasHeader('api-key', 'xkeysib-secret')
            && $r['sender']['email'] === 'lemongrass@gmail.com'
            && $r['to'][0]['email'] === 'grace@example.com'
            && str_contains($r['subject'], 'New request')
            && str_contains($r['htmlContent'], '/images/lemongrass-logo-email.jpg')
            && ! str_contains($r['htmlContent'], 'cid:')
            && filled($r['textContent']));

        $this->submit();
        $log = EmailLog::latest('id')->first();
        $this->assertSame('failed', $log->status);
        $this->assertStringContainsString('Sender is not valid', $log->last_error);

        config(['services.brevo.key' => null]);
        $this->submit();
        $this->assertStringContainsString('Brevo is not configured', EmailLog::latest('id')->first()->last_error);
    }

    public function test_logo_files_exist()
    {
        $this->assertFileExists(public_path('images/lemongrass-logo.jpg'));
        $this->assertFileExists(public_path('images/lemongrass-logo-email.jpg'));
    }
}
