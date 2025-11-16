<?php

namespace App\Http\Controllers;

use App\Models\Comment;
use App\Models\Forum;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class CommentController extends Controller
{
    public function index($forumId)
    {
        $forum = Forum::findOrFail($forumId);

        $comments = Comment::where('forum_id', $forum->id)
        ->where(function($q) {
            if (auth()->user()->type !== 'teacher') {
                $q->where('hidden', false);
            }
        })
        ->whereNull('parent_id')
        ->orderByDesc('votes_count')
        ->with(['user', 'replies'])
        ->get();

        return response()->json($comments);
    }

    public function store(Request $request, $forumId)
    {
        $user = Auth::user();
        $forum = Forum::findOrFail($forumId);

        if ($forum->start_at && $forum->start_at->isFuture()) {
            return response()->json(['message' => 'Fórum ainda não está ativo.'], 403);
        }

        if ($forum->status === 'fechado') {
            return response()->json(['message' => 'Fórum está fechado para novos comentários.'], 403);
        }

        $validated = $request->validate([
            'content' => 'required|string|max:2000',
            'parent_id' => 'nullable|exists:comments,id',
        ]);

        return DB::transaction(function () use ($validated, $forum, $user) {
            $comment = Comment::create([
                'forum_id' => $forum->id,
                'user_id' => $user->id,
                'parent_id' => $validated['parent_id'] ?? null,
                'content' => $validated['content'],
            ]);

            $forum->increment('comments_count');
            $forum->last_activity_at = now();
            $forum->save();

            return response()->json($comment->load('user:id,name'), 201);
        });
    }


    public function update(Request $request, $commentId)
    {
        $user = Auth::user();
        $comment = Comment::findOrFail($commentId);

        if ($comment->user_id !== $user->id) {
            return response()->json(['message' => 'Apenas o autor pode editar este comentário.'], 403);
        }

        if ($comment->created_at->diffInSeconds(now()) > 120) {
            return response()->json(['message' => 'Tempo para edição expirado (120s).'], 403);
        }

        $validated = $request->validate(['content' => 'required|string|max:2000']);

        $comment->update(['content' => $validated['content']]);

        return response()->json($comment->fresh()->load('user:id,name'));
    }

    public function destroy($commentId)
    {
        $user = Auth::user();
        $comment = Comment::findOrFail($commentId);

        if ($user->type !== 'teacher' && $comment->user_id !== $user->id) {
            return response()->json(['message' => 'Você não tem permissão para deletar este comentário.'], 403);
        }

        $forum = $comment->forum;

        $comment->delete();

        if ($forum) {
            $forum->decrement('comments_count');
            $forum->last_activity_at = now();
            $forum->save();
        }

        return response()->json(['message' => 'Comentário excluído com sucesso.']);
    }
}
