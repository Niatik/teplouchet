<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Node;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class NodeUserController extends Controller
{
    public function store(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate(['mark_hash' => 'required|exists:nodes,mark_hash']);

        $node = Node::findOrFail($data['mark_hash']);
        $user->nodes()->syncWithoutDetaching([$node->mark_hash]);

        return redirect()->back()
            ->withSuccess("Узел $node->name успешно закреплен за пользователем $user->name");
    }

    public function destroy(User $user, Node $node): RedirectResponse
    {
        $user->nodes()->detach($node->mark_hash);

        return redirect()->back()
            ->withSuccess("Узел $node->name успешно отсоединен от пользователя $user->name");
    }
}
