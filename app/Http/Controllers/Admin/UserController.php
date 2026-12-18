<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\RoutingGroup;
use App\Models\User;
use App\Modules\Administration\AccountService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** F-03, F-02, F-20: konta. Dyrekcja ma odczyt, administrator zapis. */
class UserController extends Controller
{
    public function __construct(private AccountService $svc) {}

    public function index(Request $request)
    {
        $q = trim((string) $request->query('q'));
        $users = User::with('roles')->when($q, fn ($w) => $w->where(fn ($s) => $s->where('name', 'like', "%{$q}%")->orWhere('email', 'like', "%{$q}%")))
            ->orderBy('name')->paginate(25)->withQueryString();

        return view('admin.users.index', compact('users', 'q'));
    }

    public function create()
    {
        return view('admin.users.create');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:255'],
            'job_title' => ['nullable', 'string', 'max:120'],
            'roles' => ['array'], 'roles.*' => [Rule::in(Role::values())],
        ]);
        $user = $this->svc->create($request->user(), $data);

        return redirect()->route('admin.users.edit', $user)->with('status', 'Utworzono konto i wysłano zaproszenie (ważne 24 h).');
    }

    public function edit(User $user)
    {
        return view('admin.users.edit', [
            'user' => $user->load('roles', 'categoryGrants', 'routingGroups'),
            'categories' => Category::orderBy('id')->get(),
            'groups' => RoutingGroup::orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, User $user)
    {
        $data = $request->validate([
            'roles' => ['array'], 'roles.*' => [Rule::in(Role::values())],
            'grants' => ['array'], 'grants.*' => ['integer', 'exists:categories,id'],
            'groups' => ['array'], 'groups.*' => ['integer', 'exists:routing_groups,id'],
        ]);
        $roles = $data['roles'] ?? [];
        if (array_diff($roles, $user->getRoleNames()->all()) || array_diff($user->getRoleNames()->all(), $roles)) {
            $this->svc->setRoles($request->user(), $user, $roles);
        }
        $grants = array_map('intval', $data['grants'] ?? []);
        if (! in_array('dyrekcja', $roles) && ! in_array('koordynator', $roles)) {
            $grants = [];
        }
        $this->svc->setCategoryGrants($request->user(), $user, $grants);
        $this->svc->setRoutingGroups($request->user(), $user, array_map('intval', $data['groups'] ?? []));

        return back()->with('status', 'Zapisano uprawnienia. Użytkownik musi zalogować się ponownie.');
    }

    public function action(Request $request, User $user, string $action)
    {
        match ($action) {
            'block' => $this->svc->block($request->user(), $user),
            'unblock' => $this->svc->unblock($request->user(), $user),
            'reinvite' => $this->svc->reinvite($request->user(), $user),
            'reset-mfa' => $this->svc->resetMfa($request->user(), $user),
        };

        return back()->with('status', [
            'block' => 'Konto zablokowane, sesje unieważnione.', 'unblock' => 'Konto odblokowane.',
            'reinvite' => 'Wysłano nowe zaproszenie; poprzednie unieważniono.', 'reset-mfa' => 'Zresetowano MFA – użytkownik skonfiguruje je przy logowaniu.',
        ][$action]);
    }
}
