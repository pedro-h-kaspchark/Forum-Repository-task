<?php

namespace App\Http\Controllers;

use App\Models\Comment;
use App\Models\Forum;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CommentController extends Controller
{

    public function index($forumId)
    {
        $forum = Forum::findOrFail($forumId);
        return response()->json($forum->comments()->with('user')->latest()->get());
    }

    public function store(Request $request, $forumId)
    {
        $request->validate([
            'content' => 'required|string',
            'parent_id' => 'nullable|exists:comments,id',
        ]);

        $forum = Forum::findOrFail($forumId);

        if ($forum->status === 'fechado') {
            return response()->json(['message' => 'Fórum fechado para novos comentários'], 403);
        }

        if ($forum->start_at > now()) {
            return response()->json(['message' => 'Fórum ainda não está ativo'], 403);
        }

        $comment = Comment::create([
            'forum_id' => $forum->id,
            'user_id' => auth()->id(),
            'parent_id' => $request->parent_id,
            'content' => $request->content,
        ]);

        return response()->json($comment->load('user'), 201);
    }

    public function update(Request $request, $id)
    {
        $comment = Comment::findOrFail($id);
        $user = auth()->user();

        if ($comment->user_id !== $user->id) {
            return response()->json(['message' => 'Não autorizado'], 403);
        }

        if ($comment->created_at->diffInSeconds(now()) > 120) {
            return response()->json(['message' => 'Tempo para edição expirado'], 403);
        }

        $request->validate(['content' => 'required|string']);
        $comment->update(['content' => $request->content]);

        return response()->json($comment);
    }

    public function destroy($id)
    {
        $comment = Comment::findOrFail($id);
        $user = auth()->user();

        if ($user->type !== 'teacher' && $comment->user_id !== $user->id) {
            return response()->json(['message' => 'Não autorizado'], 403);
        }

        $comment->delete();
        return response()->json(['message' => 'Comentário deletado']);
    }
}
