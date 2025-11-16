<?php

namespace App\Http\Repositories;

use App\Models\Forum;
use App\Models\Comment;

class ForumRepository extends BaseRepository
{
    public function __construct(Forum $model)
    {
        parent::__construct($model);
    }

    public function index(array $data)
    {
        $query = $this->model->where(function ($query) use ($data) {
            $query->where('start_at', '<=', now());

            if (isset($data['search'])) {
                $query->where('title', 'like', '%' . $data['search'] . '%');
            }

            if (isset($data['status'])) {
                $query->where('status', $data['status']);
            }
        });

        return isset($data['per_page'])
            ? $query->paginate($data['per_page'])
            : $query->get();
    }

    public function findByIdWithRelations(int $id)
    {
        return Forum::with(['user:id,name,email', 'comments.user:id,name,email'])
            ->findOrFail($id);
    }

    public function getCommentsOrderedByVotes($forumId)
    {
        return Comment::withCount('votes')
            ->where('forum_id', $forumId)
            ->orderByDesc('votes_count')
            ->get();
    }

    public function deleteForum(int $id)
    {
        $forum = $this->model->findOrFail($id);
        $forum->delete();
    }
}
