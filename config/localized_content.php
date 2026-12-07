<?php

use App\Models\Faq;
use App\Models\Formation;
use App\Models\Post;
use App\Models\Project;
use App\Models\Service;

return [
    'models' => [
        Formation::class => ['title', 'subtitle', 'excerpt', 'content', 'location', 'payment_instructions'],
        Post::class => ['title', 'excerpt', 'content', 'meta_title', 'meta_description'],
        Project::class => ['title', 'excerpt', 'content', 'problematic', 'solution', 'results', 'meta_title', 'meta_description'],
        Service::class => ['title', 'excerpt', 'content'],
        Faq::class => ['question', 'answer'],
    ],
];
