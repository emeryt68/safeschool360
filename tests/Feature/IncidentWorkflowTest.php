<?php

namespace Tests\Feature;

use App\Enums\IncidentStatus;
use App\Enums\Role;
use App\Livewire\IncidentForm;
use App\Models\Incident;
use App\Models\IncidentEvent;
use App\Modules\Incidents\IncidentService;
use Livewire\Livewire;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Tests\TestCase;

/** T03, T04: F-09..F-12 */
class IncidentWorkflowTest extends TestCase
{
    public function test_create_is_idempotent_and_conflicting_payload_gives_409(): void
    {
        $t = $this->staff(Role::Teacher);
        $p = $this->payload();
        $r1 = $this->loginAs($t)->postJson('/api/v1/incidents', $p)->assertCreated()->assertJsonPath('status', 'new');
        $this->loginAs($t)->postJson('/api/v1/incidents', $p)->assertOk()->assertJsonPath('id', $r1->json('id'));
        $this->assertSame(1, Incident::count());
        $this->loginAs($t)->postJson('/api/v1/incidents', ['description' => 'Zupełnie inna treść zgłoszenia.'] + $p)->assertStatus(409)->assertJsonPath('code', 'conflict');
        $this->assertMatchesRegularExpression('/^ZG-\d{4}-\d{6}$/', $r1->json('number'));
    }

    public function test_missing_field_returns_422(): void
    {
        $t = $this->staff(Role::Teacher);
        $p = $this->payload();
        unset($p['description']);
        $this->loginAs($t)->postJson('/api/v1/incidents', $p)->assertStatus(422)->assertJsonValidationErrors('description');
        $this->loginAs($t)->postJson('/api/v1/incidents', $this->payload(['description' => 'krótko']))->assertStatus(422);
    }

    public function test_full_lifecycle_with_history(): void
    {
        $t = $this->staff(Role::Teacher);
        $h = $this->staff(Role::Handler);
        $this->joinGroup($h, 'technical');
        $c = $this->staff(Role::Coordinator);
        $this->grant($c, 'technical');
        $i = $this->makeIncident($t);
        $api = fn ($u, $url, $data) => $this->loginAs($u)->postJson("/api/v1/incidents/{$i->public_id}/{$url}", $data);

        $api($c, 'assign', ['assignee_id' => $h->id, 'version' => 1])->assertOk()->assertJsonPath('status', 'accepted');
        $api($h, 'transition', ['target_status' => 'in_progress', 'version' => 2])->assertOk();
        $api($h, 'transition', ['target_status' => 'waiting', 'version' => 3])->assertStatus(422); // brak powodu
        $api($h, 'transition', ['target_status' => 'waiting', 'reason' => 'Czekam na część', 'version' => 3])->assertOk();
        $api($h, 'transition', ['target_status' => 'in_progress', 'reason' => 'Część dotarła', 'version' => 4])->assertOk();
        $api($h, 'transition', ['target_status' => 'resolved', 'reason' => 'Wymieniono kabel HDMI', 'version' => 5])->assertOk();
        $api($h, 'transition', ['target_status' => 'closed', 'version' => 6])->assertForbidden(); // zamyka koordynator
        $api($c, 'transition', ['target_status' => 'closed', 'version' => 6])->assertOk()->assertJsonPath('status', 'closed');
        $api($c, 'transition', ['target_status' => 'in_progress', 'reason' => 'x x x', 'version' => 7])->assertStatus(422); // terminalny

        $this->assertSame(IncidentStatus::Closed, $i->fresh()->status);
        $statusEvents = IncidentEvent::where('incident_id', $i->id)->where('type', 'status')->count();
        $this->assertSame(6, $statusEvents); // 100% zmian statusu w historii
        $this->assertNotNull(IncidentEvent::where('new_value', 'waiting')->value('reason'));
    }

    public function test_two_handlers_cannot_take_same_case(): void
    {
        $i = $this->makeIncident($this->staff(Role::Teacher));
        $h1 = $this->staff(Role::Handler);
        $h2 = $this->staff(Role::Handler);
        $this->joinGroup($h1, 'technical');
        $this->joinGroup($h2, 'technical');
        $svc = app(IncidentService::class);

        $svc->take($h1, $i, 1);
        try {
            $svc->take($h2, $i, 1); // nieaktualny stan i wersja
            $this->fail('Drugie przejęcie powinno zostać odrzucone.');
        } catch (ConflictHttpException|\Illuminate\Auth\Access\AuthorizationException) {
        }
        $this->assertSame($h1->id, $i->fresh()->assignee_id);

        // Równoczesność na poziomie bazy: zapis warunkowy na wersji – drugi zapis z tą samą wersją daje 409.
        $j = $this->makeIncident($this->staff(Role::Teacher));
        $c = $this->staff(Role::Coordinator);
        $this->grant($c, 'technical');
        $svc->assign($c, $j, $h1->id, null, 1);
        $this->expectException(ConflictHttpException::class);
        $svc->assign($c, $j, $h2->id, 'zmiana', 1);
    }

    public function test_stale_version_returns_409(): void
    {
        $c = $this->staff(Role::Coordinator);
        $this->grant($c, 'technical');
        $i = $this->makeIncident($this->staff(Role::Teacher));
        $this->loginAs($c)->postJson("/api/v1/incidents/{$i->public_id}/transition", ['target_status' => 'cancelled', 'reason' => 'Duplikat', 'version' => 99])
            ->assertStatus(409);
    }

    public function test_author_can_comment_but_not_change_status(): void
    {
        $t = $this->staff(Role::Teacher);
        $i = $this->makeIncident($t);
        $this->loginAs($t)->postJson("/api/v1/incidents/{$i->public_id}/comments", ['body' => 'Dodatkowa informacja.'])->assertCreated();
        $this->loginAs($t)->postJson("/api/v1/incidents/{$i->public_id}/transition", ['target_status' => 'cancelled', 'reason' => 'abc', 'version' => 1])->assertForbidden();
    }

    public function test_list_page_and_detail_render(): void
    {
        $t = $this->staff(Role::Teacher);
        $i = $this->makeIncident($t);
        $this->loginAs($t)->get('/incidents')->assertOk()->assertSee($i->number);
        $this->loginAs($t)->get("/incidents/{$i->public_id}")->assertOk()->assertSee('Historia');
        $this->loginAs($t)->get('/incidents/create')->assertOk()->assertSee('Opis');
        $this->loginAs($t)->get('/incidents/create?help=1')->assertOk()->assertSee('P3 pilny');
    }

    public function test_livewire_form_creates_one_record_on_double_submit_and_shows_112_for_p4(): void
    {
        $t = $this->staff(Role::Teacher);
        $loc = $this->location();
        $c = Livewire::actingAs($t)->test(IncidentForm::class)
            ->set('location_id', $loc->public_id)
            ->set('category_id', $this->category('technical')->id)
            ->set('priority', 4)->assertSee('112')
            ->set('description', 'Iskrzy gniazdko przy tablicy.');
        $key = $c->get('idempotency_key');
        $c->call('submit')->assertSet('created.status', 'Nowe');
        // Ponowienie z tym samym kluczem (np. po niejednoznacznym błędzie sieci)
        app(IncidentService::class)->create($t, $this->payload([
            'location_id' => $loc->public_id, 'priority' => 4, 'description' => 'Iskrzy gniazdko przy tablicy.', 'idempotency_key' => $key,
        ]));
        $this->assertSame(1, Incident::count());
    }
}
