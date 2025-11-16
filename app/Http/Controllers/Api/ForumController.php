<?php

namespace App\Http\Controllers;

use App\Http\Services\ForumService;
use App\Models\Comment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ForumController extends Controller
{
    public function __construct(private ForumService $forumService)
    {
        $this->middleware('auth');
        $this->middleware('can:create-forum')->only(['store', 'update', 'destroy']);
    }

    public function index()
    {
        $forums = Forum::where('start_at', '<=', now())->get();
        return response()->json($forums);
    }

    public function store(Request $request)
{
    $request->validate([
        'title' => 'required|string|max:255',
        'description' => 'required|string',
        'start_at' => 'required|date',
        'status' => 'in:aberto,fechado'
    ]);

    if (auth()->user()->type !== 'teacher') {
        return response()->json(['message' => 'Apenas professores podem criar fóruns'], 403);
    }

    $forum = Forum::create([
        'title' => $request->title,
        'description' => $request->description,
        'start_at' => $request->start_at,
        'status' => $request->status ?? 'aberto',
        'user_id' => auth()->id(),
    ]);

    return response()->json($forum, 201);
}

    public function show($id)
    {
        $forum = $this->forumService->getForumById($id);
        return response()->json($forum);
    }

    public function update(Request $request, $id)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:50',
            'description' => 'required|string',
            'start_at' => 'required|date|after_or_equal:now',
            'status' => 'required|in:aberto,fechado',
        ]);

        $forum = $this->forumService->updateForum($id, $validated);
        return response()->json($forum);
    }

    public function destroy($id)
    {
        $this->forumService->deleteForum($id);
        return response()->json(['message' => 'Fórum excluído com sucesso.']);
    }

    public function destroyComment(Comment $comment)
    {
        if ($comment->user_id !== auth()->id() && !auth()->user()->is_teacher) {
            return response()->json(['error' => 'Você não tem permissão para excluir este comentário.'], 403);
        }
        $comment->delete();
        return response()->json(['message' => 'Comentário excluído com sucesso.']);
    }

    public function updateComment(Request $request, Comment $comment)
    {
        if ($comment->created_at->diffInSeconds(now()) > 120) {
            return response()->json(['error' => 'Você só pode editar este comentário nos primeiros 120 segundos.'], 403);
        }
        $comment->update($request->only('content'));
        return response()->json(['message' => 'Comentário atualizado com sucesso.']);
    }

    public function voteComment(Request $request, Comment $comment)
    {
        $vote = $comment->votes()->where('user_id', auth()->id())->first();

        if ($vote) {
            $vote->update(['type' => $request->type]);
        } else {
            $comment->votes()->create([
                'user_id' => auth()->id(),
                'type' => $request->type,
            ]);
        }

        return response()->json(['message' => 'Voto registrado com sucesso.']);
    }
}
