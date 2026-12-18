<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Mail\InvitationMail;
use App\Models\AuditLog;
use App\Models\Incident;
use App\Models\User;
use App\Modules\Audit\Audit;
use App\Modules\Procedures\ProcedureService;
use Database\Seeders\DemoSeeder;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/** T06, T07: F-16..F-22 */
class ProcedureAndAdminTest extends TestCase
{
    private function draft(User $p, array $over = [])
    {
        return app(ProcedureService::class)->createDraft($p, null, $over + [
            'title' => 'Ewakuacja', 'category' => 'Bezpieczeństwo', 'content' => '<p>Treść <script>alert(1)</script><a href="javascript:x">x</a></p>',
            'source' => 'Zarządzenie dyrektora', 'offline_allowed' => true,
        ]);
    }

    public function test_publication_lifecycle_and_visibility(): void
    {
        $p = $this->staff(Role::Principal);
        $t = $this->staff(Role::Teacher);
        $v1 = $this->draft($p);
        $this->assertStringNotContainsString('script', $v1->content);
        $this->assertStringNotContainsString('javascript', $v1->content);

        $this->loginAs($t)->get('/procedures')->assertDontSee('Ewakuacja');
        $this->loginAs($t)->get("/procedures/{$v1->procedure->public_id}")->assertNotFound();
        app(ProcedureService::class)->publish($p, $v1);
        $this->loginAs($t)->get('/procedures')->assertSee('Ewakuacja');

        $v2 = app(ProcedureService::class)->createDraft($p, $v1->procedure, ['content' => '<p>Wersja 2</p>', 'source' => 'Zarządzenie nr 2']);
        app(ProcedureService::class)->publish($p, $v2);
        $this->assertSame('superseded', $v1->fresh()->state);
        $this->loginAs($t)->get("/procedures/{$v1->procedure->public_id}")->assertSee('Wersja 2');

        app(ProcedureService::class)->withdraw($p, $v2->fresh(), 'Nieaktualna');
        $this->loginAs($t)->get("/procedures/{$v1->procedure->public_id}")->assertNotFound();
        $this->loginAs($t)->post('/admin/procedures')->assertForbidden();
    }

    public function test_offline_copy_only_for_allowed(): void
    {
        $p = $this->staff(Role::Principal);
        $v = $this->draft($p, ['offline_allowed' => false]);
        app(ProcedureService::class)->publish($p, $v);
        $this->loginAs($this->staff(Role::Teacher))->get("/procedures/{$v->procedure->public_id}?offline=1")->assertNotFound();
    }

    public function test_admin_creates_account_cannot_change_own_roles_and_changes_are_audited(): void
    {
        Mail::fake();
        $admin = $this->staff(Role::Admin);
        $this->loginAs($admin)->post('/admin/users', ['name' => 'Nowy Pracownik', 'email' => 'nowy@test.lo5.local', 'roles' => ['nauczyciel']])->assertRedirect();
        $u = User::where('email', 'nowy@test.lo5.local')->firstOrFail();
        $this->assertSame('invited', $u->status);
        Mail::assertSent(InvitationMail::class);

        $this->loginAs($admin)->put("/admin/users/{$admin->id}", ['roles' => ['admin', 'dyrekcja']])->assertSessionHasErrors('roles');
        $this->assertFalse($admin->fresh()->hasRole('dyrekcja'));
        $this->assertTrue(AuditLog::where('action', 'account.created')->exists());
    }

    public function test_cannot_remove_last_coordinator_of_category(): void
    {
        $admin = $this->staff(Role::Admin);
        $c = $this->staff(Role::Coordinator);
        $this->grant($c, 'organizational');
        $this->loginAs($admin)->post("/admin/users/{$c->id}/block")->assertSessionHasErrors('status');
        $this->assertSame('active', $c->fresh()->status);
    }

    public function test_audit_visible_only_to_auditor_and_contains_no_content(): void
    {
        $this->makeIncident($t = $this->staff(Role::Teacher), ['category_id' => $this->category('medical')->id]);
        $this->loginAs($this->staff(Role::Admin))->get('/admin/audit')->assertForbidden();
        $this->loginAs($this->staff(Role::Principal))->get('/admin/audit')->assertForbidden();
        $this->loginAs($this->staff(Role::Auditor))->get('/admin/audit')->assertOk();
        Audit::log('test', null, meta: ['password' => 'x', 'description' => 'tajne', 'ok' => 1]);
        $this->assertSame(['ok' => 1], AuditLog::where('action', 'test')->value('meta'));
    }

    public function test_pages_render_for_each_role(): void
    {
        $this->seed(DemoSeeder::class);
        $pages = [
            'nauczyciel@demo.lo5.local' => ['/dashboard', '/map', '/incidents', '/incidents/create', '/notifications', '/procedures', '/profile'],
            'dyrekcja@demo.lo5.local' => ['/dashboard', '/management', '/admin', '/admin/users', '/admin/maps', '/admin/procedures', '/admin/procedures/create'],
            'admin@demo.lo5.local' => ['/admin', '/admin/users', '/admin/users/create', '/admin/config', '/admin/maps'],
            'audytor@demo.lo5.local' => ['/admin/audit'],
            'technik@demo.lo5.local' => ['/dashboard', '/incidents'],
        ];
        foreach ($pages as $email => $urls) {
            $u = User::where('email', $email)->first();
            foreach ($urls as $url) {
                $this->loginAs($u)->get($url)->assertOk();
            }
        }
        $i = Incident::first();
        $this->loginAs(User::where('email', 'nauczyciel@demo.lo5.local')->first())->get("/incidents/{$i->public_id}")->assertOk();
    }
}
