<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\UserFormRequest;
use App\Models\Node;
use App\Models\Profile;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;

class UserController extends Controller
{
    public function index()
    {
        $users = User::all();

        return view('admin.user.index', compact('users'));
    }

    public function create()
    {
        $user = new User;

        return view('admin.user.create', compact('user'));
    }

    public function store(UserFormRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $data['password'],
            'is_admin' => (bool) ($data['is_admin'] ?? false),
        ]);
        $user->profile()->save(new Profile(['contract_date' => $this->contractDate($data['contract_date'])]));

        return redirect('/admin/users/'.$user->id)
            ->withSuccess("Пользователь $user->name успешно создан.");
    }

    public function show(User $user)
    {
        $nodes = Node::all();

        return view('admin.user.show', compact('user', 'nodes'));
    }

    public function edit(User $user)
    {
        $nodes = Node::all();

        return view('admin.user.edit', compact('user', 'nodes'));
    }

    public function update(UserFormRequest $request, User $user): RedirectResponse
    {
        $data = $request->validated();

        $attributes = [
            'name' => $data['name'],
            'email' => $data['email'],
            'is_admin' => (bool) ($data['is_admin'] ?? false),
        ];
        // В форме редактирования пароль заполнен значением-заглушкой «password» — это «не менять».
        if ($data['password'] !== 'password') {
            $attributes['password'] = $data['password'];
        }
        $user->update($attributes);

        $user->profile()->updateOrCreate([], ['contract_date' => $this->contractDate($data['contract_date'])]);

        return redirect('/admin/users')
            ->withSuccess("Изменения пользователя $user->name успешно сохранены.");
    }

    public function destroy(User $user): RedirectResponse
    {
        $user->delete();

        return redirect('/admin/users')
            ->withSuccess("Пользователь $user->name была успешно удален.");
    }

    public function getLog(User $user)
    {
        return view('admin.user.logs', compact('user'));
    }

    private function contractDate(string $date): string
    {
        return Carbon::createFromFormat('!d.m.Y', $date)->format('Y-m-d');
    }
}
