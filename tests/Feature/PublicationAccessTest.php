<?php

use App\Models\Formation;
use App\Models\Post;
use App\Models\Project;
use App\Models\Service;

it('does not expose draft or scheduled posts through their public URL', function () {
    $draft = Post::factory()->draft()->create();
    $scheduled = Post::factory()->scheduled()->create();

    $this->get(route('posts.show', $draft->slug))->assertNotFound();
    $this->get(route('posts.show', $scheduled->slug))->assertNotFound();
});

it('safely encodes article metadata inside the structured data script', function () {
    $post = Post::factory()->published()->create([
        'title' => '</script><script>alert(1)</script>',
        'slug' => 'article-xss-test',
    ]);

    $this->get(route('posts.show', $post->slug))
        ->assertSuccessful()
        ->assertDontSee('</script><script>alert(1)</script>', false);
});

it('does not expose inactive projects or services through their public URLs', function () {
    $project = Project::factory()->create(['is_active' => false]);
    $service = Service::factory()->create(['is_active' => false]);

    $this->get(route('projects.show', $project->slug))->assertNotFound();
    $this->get(route('services.show', $service->slug))->assertNotFound();
});

it('renders saved SEO metadata on public content detail pages', function () {
    $post = Post::factory()->published()->create([
        'meta_title' => 'SEO title for post',
        'meta_description' => 'SEO description for post',
    ]);
    $project = Project::factory()->create([
        'is_active' => true,
        'meta_title' => 'SEO title for project',
        'meta_description' => 'SEO description for project',
    ]);
    $service = Service::factory()->create([
        'is_active' => true,
        'meta_title' => 'SEO title for service',
        'meta_description' => 'SEO description for service',
    ]);
    $formation = Formation::factory()->create([
        'meta_title' => 'SEO title for formation',
        'meta_description' => 'SEO description for formation',
        'is_active' => true,
        'published_at' => now(),
    ]);

    foreach ([
        [route('posts.show', $post->slug), 'SEO title for post', 'SEO description for post'],
        [route('projects.show', $project->slug), 'SEO title for project', 'SEO description for project'],
        [route('services.show', $service->slug), 'SEO title for service', 'SEO description for service'],
        [route('formations.show', $formation->slug), 'SEO title for formation', 'SEO description for formation'],
    ] as [$url, $title, $description]) {
        $this->get($url)
            ->assertSuccessful()
            ->assertSee($title)
            ->assertSee('<meta name="description" content="'.$description.'">', false);
    }
});
