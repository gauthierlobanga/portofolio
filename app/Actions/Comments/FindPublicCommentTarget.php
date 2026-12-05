<?php

namespace App\Actions\Comments;

use App\Models\CommunityPost;
use App\Models\Formation;
use App\Models\Post;
use App\Models\Project;
use App\Models\Service;
use Illuminate\Database\Eloquent\Model;

class FindPublicCommentTarget
{
    public function execute(string $modelType, string $modelId): ?Model
    {
        return match ($modelType) {
            Post::class => Post::published()->find($modelId),
            Project::class => Project::active()->find($modelId),
            Service::class => Service::active()->find($modelId),
            Formation::class => Formation::published()->find($modelId),
            CommunityPost::class => CommunityPost::query()->find($modelId),
            default => null,
        };
    }
}
