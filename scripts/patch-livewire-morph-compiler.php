<?php

$path = dirname(__DIR__).'/vendor/livewire/livewire/src/Features/SupportMorphAwareBladeCompilation/SupportMorphAwareBladeCompilation.php';

if (! is_file($path)) {
    exit(0);
}

$source = file_get_contents($path);

if ($source === false) {
    exit(1);
}

$old = <<<'PHP'
        if (! preg_match($pattern, $after, $afterMatch, PREG_OFFSET_CAPTURE) || $afterMatch[0][1] !== 0) {
PHP;

$new = <<<'PHP'
        $matchResult = @preg_match($pattern, $after, $afterMatch, PREG_OFFSET_CAPTURE);

        if ($matchResult !== 1 || $afterMatch[0][1] !== 0) {
PHP;

if (! str_contains($source, $old)) {
    exit(0);
}

file_put_contents($path, str_replace($old, $new, $source));
