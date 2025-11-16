<?php

namespace App\Http\Controllers;

use App\Models\Comment;
use Illuminate\Http\Request;

class CommentModerationController extends Controller
{
    public function hide(Request $request, $id)
    {
        $request->validate([
            'hidden' => 'required|boolean',
            'reason' => 'nullable|string|max:500',
        ]);

        if (auth()->user()->type !== 'teacher') {
            return response()->json(['message' => 'Apenas professores podem ocultar comentários.'], 403);
        }

        $comment = Comment::findOrFail($id);

        $comment->hidden = $request->hidden;
        $comment->hidden_by = auth()->id();
        $comment->hidden_reason = $request->reason;
        $comment->hidden_at = now();

        $comment->save();

        return response()->json([
            'message' => 'Comentário ocultado com sucesso.',
            'comment' => $comment
        ]);
    }
}
