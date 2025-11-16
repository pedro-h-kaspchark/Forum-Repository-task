<?php

namespace App\Http\Controllers;

use App\Models\Forum;
use App\Models\Comment;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ForumController extends Controller
{
    public function index()
    {
        $forums = Forum::select(['id','title','slug','user_id','status','start_at','created_at','comments_count','last_activity_at'])
                ->with(['user:id,name'])
                ->orderByDesc('last_activity_at')
                ->get();

        return response()->json($forums);
    }

    public function show($id)
    {
        $forum = Forum::with(['user:id,name', 'comments' => function($q) {
            // carregar comentários raiz (sem parent) ordenados por votes_count desc e suas replies
            $q->with(['user:id,name', 'replies.user'])->withCount(['votes as votes_count' => function($q2){
                $q2->select(DB::raw("SUM(CASE WHEN type='up' THEN 1 WHEN type='down' THEN -1 ELSE 0 END)"));
            }])->orderByDesc('votes_count');
        }])->findOrFail($id);

        $user = auth()->user();
        if ($forum->start_at && $forum->start_at->isFuture() && $user && $user->type === 'student') {
            return response()->json(['message' => 'Fórum ainda não está disponível'], 403);
        }

        return response()->json($forum);
    }

    public function store(Request $request)
    {
        $user = Auth::user();
        if ($user->type !== 'teacher') {
            return response()->json(['message' => 'Apenas professores podem criar fóruns.'], 403);
        }

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'required|string',
            'start_at' => 'required|date',
            'status' => 'nullable|in:aberto,fechado',
        ]);

        return DB::transaction(function () use ($validated, $user) {
            $forum = Forum::create([
                'title' => $validated['title'],
                'slug' => Str::slug($validated['title']) . '-' . substr(uniqid(), -6),
                'description' => $validated['description'],
                'start_at' => $validated['start_at'],
                'status' => $validated['status'] ?? 'aberto',
                'user_id' => $user->id,
                'last_activity_at' => now(),
            ]);

            $forum->comments()->create([
                'user_id' => $user->id,
                'content' => $validated['description'],
                'parent_id' => null,
            ]);

            return response()->json($forum->load('user:id,name'), 201);
        });
    }

    public function update(Request $request, $id)
    {
        $forum = Forum::findOrFail($id);
        $user = Auth::user();

        if ($forum->user_id !== $user->id || $user->type !== 'teacher') {
            return response()->json(['message' => 'Apenas o professor autor pode editar este fórum.'], 403);
        }

        $validated = $request->validate([
            'title' => 'sometimes|required|string|max:255',
            'description' => 'sometimes|required|string',
            'start_at' => 'sometimes|required|date',
            'status' => 'sometimes|required|in:aberto,fechado',
        ]);

        if (isset($validated['start_at']) && $forum->start_at && $forum->start_at->isPast()) {
            return response()->json(['message' => 'Data de início não pode ser alterada após o início do fórum.'], 403);
        }

        $forum->fill($validated);
        $forum->save();

        return response()->json($forum->fresh()->load('user:id,name'));
    }

    public function destroy($id)
    {
        $forum = Forum::findOrFail($id);
        $user = Auth::user();

        if ($forum->user_id !== $user->id || $user->type !== 'teacher') {
            return response()->json(['message' => 'Apenas o professor autor pode excluir este fórum.'], 403);
        }

        $forum->delete();

        return response()->json(['message' => 'Fórum excluído (soft delete) com sucesso.']);
    }
}
