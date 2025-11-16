<?php

namespace App\Http\Controllers;

use App\Models\Vote;
use App\Models\Comment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class VoteController extends Controller
{
    public function store(Request $request)
    {
        $validated = $request->validate([
            'message_forum_id' => 'required|exists:comments,id',
            'type' => 'required|in:good,bad',
        ]);

        $comment = Comment::findOrFail($validated['message_forum_id']);
        $userId = Auth::id();

        $vote = Vote::where('message_forum_id', $comment->id)
                    ->where('user_id', $userId)
                    ->first();

        if ($vote) {
            $vote->update(['type' => $validated['type']]);
        } else {
            $vote = Vote::create([
                'message_forum_id' => $comment->id,
                'user_id' => $userId,
                'type' => $validated['type'],
            ]);
        }

        return response()->json([
            'message' => 'Voto registrado com sucesso.',
            'vote' => $vote
        ]);
    }

    public function index($commentId)
    {
        $comment = Comment::findOrFail($commentId);

        return response()->json([
            'message_forum_id' => $comment->id,
            'votes' => [
                'good' => $comment->votes()->where('type', 'good')->count(),
                'bad'  => $comment->votes()->where('type', 'bad')->count(),
            ]
        ]);
    }

    public function destroy($id)
    {
        $vote = Vote::findOrFail($id);

        if ($vote->user_id !== Auth::id()) {
            return response()->json(['message' => 'Você não pode remover este voto.'], 403);
        }

        $vote->delete();

        return response()->json(['message' => 'Voto removido com sucesso.']);
    }
}
