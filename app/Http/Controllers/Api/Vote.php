<?php

namespace App\Http\Controllers;

use App\Models\Vote;
use App\Models\Forum;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class VoteController extends Controller
{
    public function store(Request $request, $commentId)
    {
        $request->validate(['type' => 'required|in:up,down']);

        $comment = Comment::findOrFail($commentId);

        $vote = $comment->votes()->updateOrCreate(
            ['user_id' => auth()->id()],
            ['type' => $request->type]
        );

        $comment->update(['votes_count' => $comment->votes()->sum(DB::raw("CASE WHEN type='up' THEN 1 WHEN type='down' THEN -1 ELSE 0 END"))]);

        return response()->json(['message' => 'Voto registrado', 'vote' => $vote]);
    }

    public function destroy($forumId)
    {
        $vote = Vote::where('user_id', Auth::id())
                    ->where('forum_id', $forumId)
                    ->first();

        if (!$vote) {
            return response()->json(['message' => 'Voto não encontrado'], 404);
        }

        $vote->delete();

        return response()->json(['message' => 'Voto removido com sucesso']);
    }
}
