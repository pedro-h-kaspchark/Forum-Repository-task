<?php

namespace App\Http\Services;

use App\Models\Forum;
use App\Http\Repositories\ForumRepository;
use Illuminate\Support\Facades\Auth;

class ForumService
{
    public function __construct(private ForumRepository $forumRepository) {}

    public function listAllForums()
    {
        return $this->forumRepository->index([]);
    }

    public function createForum(array $data)
    {
        return Forum::create([
            'title' => $data['title'],
            'description' => $data['description'],
            'start_at' => $data['start_at'],
            'status' => $data['status'],
            'user_id' => Auth::id(),
        ]);
    }

    public function updateForum(int $id, array $data)
    {
        $forum = Forum::findOrFail($id);
        
        if ($forum->user_id !== Auth::id() && !Auth::user()->is_teacher) {
            throw new \Exception("Você não tem permissão para editar este fórum.");
        }

        $forum->update($data);
        return $forum;
    }

    public function deleteForum(int $id)
    {
        $forum = Forum::findOrFail($id);
        
        if ($forum->user_id !== Auth::id() && !Auth::user()->is_teacher) {
            throw new \Exception("Você não tem permissão para excluir este fórum.");
        }

        $forum->delete();
    }

    public function getForumById(int $id)
    {
        return $this->forumRepository->findByIdWithRelations($id);
    }
}
