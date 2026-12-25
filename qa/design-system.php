<?php

declare(strict_types=1);

use App\Domain\Scheduling\Ruler;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;

/*
 * Gera docs/design-system.html com os componentes do produto e o CSS compilado, em um arquivo só.
 * Uso: npm run build && php qa/design-system.php
 */
require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$manifest = json_decode((string) file_get_contents(public_path('build/manifest.json')), true, 512, JSON_THROW_ON_ERROR);
$css = (string) file_get_contents(public_path('build/'.$manifest['resources/css/app.css']['file']));

$css = preg_replace_callback('/@font-face\{[^}]*?url\(([^)]+)\)[^}]*\}/', function (array $match): string {
    if (! preg_match('/-latin-wght/', $match[1])) {
        return '';
    }
    $font = base64_encode((string) file_get_contents(public_path(trim($match[1], '"\''))));

    return str_replace($match[1], "data:font/woff2;base64,{$font}", $match[0]);
}, $css);

// Os valores do tema claro vêm antes dos do escuro.
[$light, $dark] = array_map(function (string $theme): array {
    preg_match_all('/--color-([\w-]+): (#\w{6});/', $theme, $colors);

    return array_combine($colors[1], $colors[2]);
}, explode('prefers-color-scheme: dark', (string) file_get_contents(resource_path('css/app.css')), 2));

$entry = fn (string $title, string $starts, string $ends, string $rows, bool $isBlock = false): array => [
    'id' => '0', 'isBlock' => $isBlock, 'starts' => $starts, 'ends' => $ends, 'rows' => $rows, 'title' => $title, 'procedure' => 'Corte', 'phone' => '(11) 90000-0001',
];

$errors = (new ViewErrorBag)->put('default', new MessageBag(['ds_email' => 'Preencha "e-mail".']));
view()->share('errors', $errors);

$html = view()->file(__DIR__.'/design-system.blade.php', [
    'css' => $css,
    'light' => $light,
    'dark' => $dark,
    'board' => [
        'rows' => 36,
        'hours' => [['label' => '09h', 'row' => 1], ['label' => '10h', 'row' => 13], ['label' => '', 'row' => 25]],
        'now' => ['time' => '11:10', 'row' => 27],
        'shown' => 1,
        'columns' => [
            ['id' => 1, 'name' => 'Lia Prado', 'isDayOff' => false, 'closed' => [], 'entries' => [$entry('Ana Lima', '09:00', '10:00', '1 / 13'), $entry('Bruno Reis', '10:30', '10:45', '19 / 22')]],
            ['id' => 2, 'name' => 'Caio Nunes', 'isDayOff' => true, 'closed' => [['rows' => '1 / 37', 'label' => 'Folga', 'labelRows' => '1 / 37']], 'entries' => [$entry('Bloqueio: curso', '10:00', '11:00', '13 / 25', true)]],
        ],
    ],
    'rows' => Ruler::rows([
        '09:00' => Ruler::FREE, '09:30' => Ruler::UNAVAILABLE,
        '10:00' => Ruler::BUSY, '10:30' => Ruler::BUSY,
        '12:00' => Ruler::CURRENT, '12:30' => Ruler::FREE,
    ], 30),
    'piece' => Ruler::around('10:30', 45),
    'procedure' => ['name' => 'Corte', 'description' => 'Lavagem, corte e finalização.', 'price' => 'R$ 70,00', 'minutes' => 45, 'share' => 60],
])->render();
// Os endereços do exemplo não levam a lugar nenhum.
$html = preg_replace('~href="https?://[^"]+"~', 'href="#board"', $html);

file_put_contents(base_path('docs/design-system.html'), $html);
echo 'docs/design-system.html: '.intdiv(strlen($html), 1024)." KB\n";
