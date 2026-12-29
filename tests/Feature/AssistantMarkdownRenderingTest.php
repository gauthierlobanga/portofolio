<?php

use App\Ai\Agents\PortfolioAssistantAgent;
use App\Models\Post;
use App\Support\AssistantMarkdown;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->withoutVite();
});

it('renders standalone bold labels, lists, and inline bold as structured HTML without raw asterisks', function (): void {
    $markdown = <<<'MD'
Dans le contexte fourni, aucun projet précis n’est listé [1].

**Étape à suivre :**
1. Connectez-vous à votre compte GauDev.
2. Accédez à la section **Projets** et recherchez **« Livewire »**.

**Réponse générale :**
- des tableaux de bord administrateur,
- des formulaires interactifs.
MD;

    $html = AssistantMarkdown::toHtml($markdown, [
        ['type' => 'Formation', 'title' => 'Livewire', 'excerpt' => '', 'url' => 'https://example.com'],
    ], linkCitations: true);

    expect($html)
        ->toContain('<h3>Étape à suivre</h3>')
        ->toContain('<h3>Réponse générale</h3>')
        ->toContain('<ol>')
        ->toContain('<ul>')
        ->toContain('<strong>Projets</strong>')
        ->toContain('href="#assistant-source-1"')
        ->toContain('class="assistant-cite"')
        ->not->toContain('**');
});

it('converts unicode bullet items and preserves code blocks untouched', function (): void {
    $markdown = <<<'MD'
Ressources liées :
• Formation — Laravel [1]

```php
$items = [1];
```
MD;

    $html = AssistantMarkdown::toHtml($markdown);

    expect($html)
        ->toContain('<ul>')
        ->toContain('<li>Formation — Laravel <span class="assistant-cite">[1]</span></li>')
        ->toContain('class="assistant-code-block"')
        ->toContain('data-copy-code')
        ->toContain('<span class="assistant-code-lang">php</span>')
        ->toContain('<pre><code class="language-php">$items = [1];')
        ->not->toContain('•');
});

it('transforms GitHub-style alerts into soft callout cards', function (): void {
    $markdown = <<<'MD'
> [!TIP]
> Utilisez `wire:navigate` pour des transitions instantanées.

> [!WARNING]
> Ne partagez jamais vos clés API.
MD;

    $html = AssistantMarkdown::toHtml($markdown);

    expect($html)
        ->toContain('assistant-callout assistant-callout-tip')
        ->toContain('Astuce')
        ->toContain('assistant-callout assistant-callout-warning')
        ->toContain('Attention')
        ->not->toContain('[!TIP]')
        ->not->toContain('[!WARNING]');
});

it('links inline citations directly to verified resource URLs when directLinks is enabled and ignores unsafe URLs', function (): void {
    $html = AssistantMarkdown::toHtml(
        'Consultez le module [1] et ignorez [2].',
        [
            ['type' => 'Formation', 'title' => 'Livewire avancé', 'excerpt' => '', 'url' => 'https://gaudev.test/formations/livewire'],
            ['type' => 'Article', 'title' => 'Lien dangereux', 'excerpt' => '', 'url' => 'javascript:alert(1)'],
        ],
        linkCitations: true,
        directLinks: true,
    );

    expect($html)
        ->toContain('href="https://gaudev.test/formations/livewire"')
        ->toContain('wire:navigate')
        ->toContain('title="Ouvrir : Livewire avancé"')
        ->toContain('href="#assistant-source-2"')
        ->not->toContain('javascript:');
});

it('strips raw HTML and unsafe links to prevent XSS', function (): void {
    $html = AssistantMarkdown::toHtml('<script>alert(1)</script> [Cliquez](javascript:alert(2)) **texte sûr**');

    expect($html)
        ->toContain('<strong>texte sûr</strong>')
        ->not->toContain('<script>')
        ->not->toContain('javascript:');
});

it('detects service unavailable fallback notices', function (): void {
    expect(AssistantMarkdown::isUnavailableNotice('Le service de réponse intelligente est momentanément indisponible.'))->toBeTrue()
        ->and(AssistantMarkdown::isUnavailableNotice('L’assistant conversationnel n’est pas encore configuré.'))->toBeTrue()
        ->and(AssistantMarkdown::isUnavailableNotice('Voici une réponse normale avec des étapes.'))->toBeFalse();
});

it('renders markdown answers in the assistant page without raw markdown asterisks', function (): void {
    $post = Post::factory()->published()->create([
        'title' => 'Guide Livewire',
        'content' => 'Créer des interfaces réactives avec Livewire.',
    ]);

    config(['ai.providers.openai.key' => 'test-key']);
    PortfolioAssistantAgent::fake([
        "**Étape à suivre :**\n1. Consultez **{$post->title}** [1].",
    ]);

    Livewire::test('pages::assistant')
        ->set('question', 'Quels projets utilisent Livewire ?')
        ->call('ask')
        ->assertSee('<h3>Étape à suivre</h3>', false)
        ->assertSee('<strong>'.$post->title.'</strong>', false)
        ->assertSee('assistant-source-1', false)
        ->assertDontSee('**Étape à suivre :**', false);
});
