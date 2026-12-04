<?php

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
