<?php

declare(strict_types=1);

namespace Tests\Feature\Isolation;

use Illuminate\Support\Facades\File;
use Livewire\Component;
use PhpToken;
use ReflectionClass;
use Tests\TestCase;

/**
 * Reprova componente Livewire que nenhum teste desta pasta cita com ::class. Citar não prova o
 * isolamento; a revisão do teste continua sendo de gente.
 */
final class CompletenessTest extends TestCase
{
    public function test_every_livewire_component_has_an_isolation_test(): void
    {
        $components = [];
        foreach (File::allFiles(app_path('Livewire')) as $file) {
            $class = 'App\\Livewire\\'.str_replace(['/', '.php'], ['\\', ''], $file->getRelativePathname());
            if (class_exists($class) && is_subclass_of($class, Component::class) && ! (new ReflectionClass($class))->isAbstract()) {
                $components[] = $class;
            }
        }

        $tested = [];
        foreach (File::files(__DIR__) as $file) {
            $tested = [...$tested, ...$this->classesNamedIn($file->getContents())];
        }

        $this->assertNotEmpty($components);
        $this->assertSame([], array_values(array_diff($components, $tested)), 'Components without an isolation test.');
    }

    /**
     * @return list<string> cada X::class do arquivo, com o nome completo pelos imports
     */
    private function classesNamedIn(string $source): array
    {
        preg_match_all('/^use ([\w\\\\]+);/m', $source, $matches);
        $imports = [];
        foreach ($matches[1] as $import) {
            $imports[basename(str_replace('\\', '/', $import))] = $import;
        }

        $tokens = array_values(array_filter(PhpToken::tokenize($source), fn (PhpToken $token): bool => ! $token->isIgnorable()));
        $classes = [];
        foreach ($tokens as $index => $token) {
            if ($token->id !== T_DOUBLE_COLON || ($tokens[$index + 1]->text ?? '') !== 'class') {
                continue;
            }
            [$first, $rest] = [...explode('\\', $tokens[$index - 1]->text, 2), null];
            $classes[] = ($imports[$first] ?? $first).(is_null($rest) ? '' : "\\{$rest}");
        }

        return $classes;
    }
}
