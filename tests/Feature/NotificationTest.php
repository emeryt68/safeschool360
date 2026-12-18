<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Jobs\ProcessOutboxEvent;
use App\Models\InboxNotification;
use App\Models\Outbox;
use App\Modules\Notifications\RecipientResolver;
use App\Modules\Notifications\WebPushSender;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** T05: F-13..F-15 */
class NotificationTest extends TestCase
{
    public function test_new_incident_notifies_handlers_and_reading_does_not_change_status(): void
    {
        $h = $this->staff(Role::Handler);
        $this->joinGroup($h, 'technical');
        $i = $this->makeIncident($this->staff(Role::Teacher));

        $n = InboxNotification::where('user_id', $h->id)->firstOrFail();
        $this->assertSame('new_in_queue', $n->type);
        $this->loginAs($h)->postJson("/api/v1/notifications/{$n->public_id}/read")->assertNoContent();
        $this->assertNotNull($n->fresh()->read_at);
        $this->assertSame('new', $i->fresh()->status->value);
        $this->loginAs($h)->getJson('/api/v1/notifications?count_only=1')->assertJsonPath('unread', 0);
    }

    public function test_retry_does_not_duplicate_notifications(): void
    {
        $h = $this->staff(Role::Handler);
        $this->joinGroup($h, 'technical');
        $this->makeIncident($this->staff(Role::Teacher));
        $event = Outbox::firstOrFail();
        $event->forceFill(['processed_at' => null])->save(); // symulacja awarii po wysłaniu
        (new ProcessOutboxEvent($event->id))->handle(app(RecipientResolver::class), app(WebPushSender::class));
        $this->assertSame(1, InboxNotification::where('user_id', $h->id)->count());
    }

    public function test_queue_failure_keeps_incident_and_relay_restores(): void
    {
        config(['queue.default' => 'database']);
        $this->makeIncident($this->staff(Role::Teacher));
        $this->assertSame(1, Outbox::whereNull('processed_at')->count());
        Outbox::query()->update(['created_at' => now()->subMinutes(5)]);
        DB::table('jobs')->delete(); // „utrata” kolejki
        $this->artisan('outbox:relay')->assertSuccessful();
        $this->assertSame(1, DB::table('jobs')->count());
    }

    public function test_no_active_handler_routes_to_coordinator_with_config_error(): void
    {
        $c = $this->staff(Role::Coordinator);
        $this->grant($c, 'organizational');
        $this->makeIncident($this->staff(Role::Teacher), ['category_id' => $this->category('organizational')->id]);
        $this->assertSame('routing_error', InboxNotification::where('user_id', $c->id)->value('type'));
    }

    public function test_notification_click_rechecks_permissions(): void
    {
        $h = $this->staff(Role::Handler);
        $this->joinGroup($h, 'technical');
        $i = $this->makeIncident($this->staff(Role::Teacher));
        $n = InboxNotification::where('user_id', $h->id)->firstOrFail();
        $h->routingGroups()->detach();
        $this->loginAs($h)->get("/notifications/{$n->public_id}/open")->assertRedirect('/notifications');
    }
}
