<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Node;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class UserNodeController extends Controller
{
    public function store(Request $request, Node $node): RedirectResponse
    {
        $data = $request->validate(['user_id' => 'required|exists:users,id']);

        $user = User::findOrFail($data['user_id']);
        $user->nodes()->syncWithoutDetaching([$node->mark_hash]);

        return redirect()->back()
            ->withSuccess("Узел $node->name успешно закреплен за пользователем $user->name");
    }

    public function destroy(Node $node, User $user): RedirectResponse
    {
        $user->nodes()->detach($node->mark_hash);

        return redirect()->back()
            ->withSuccess("Узел $node->name успешно отсоединен от пользователя $user->name");
    }
}
