<?php

declare(strict_types=1);

namespace App\Domain\Scheduling;

/**
 * A régua do dia, pronta para desenhar. Trabalha no relógio de parede do negócio.
 */
final class Ruler
{
    public const string FREE = 'free';

    public const string BUSY = 'busy';

    public const string UNAVAILABLE = 'unavailable';

    public const string CURRENT = 'current';

    /**
     * Agrupa a grade por hora. Ocupados vizinhos viram um bloco só, e hora sem expediente entre
     * duas atendidas fica vazia, para a pausa aparecer no lugar dela.
     *
     * @param  array<string, string>  $states  situação de cada início, pela hora local 'HH:MM'
     * @return list<array{hour: string, cells: list<array{time: string, state: string, column: int, span: int}>}>
     */
    public static function rows(array $states, int $slotInterval): array
    {
        if (empty($states)) {
            return [];
        }
        ksort($states);

        $rows = [];
        foreach (range((int) array_key_first($states), (int) array_key_last($states)) as $hour) {
            $rows[$hour] = ['hour' => sprintf('%02d', $hour), 'cells' => []];
        }

        foreach ($states as $time => $state) {
            [$hour, $minutes] = array_map(intval(...), explode(':', $time));
            $column = intdiv($minutes, $slotInterval) + 1;
            $last = array_key_last($rows[$hour]['cells']);
            $previous = $rows[$hour]['cells'][$last] ?? null;

            if ($state === self::BUSY && $previous && $previous['state'] === self::BUSY && $column === $previous['column'] + $previous['span']) {
                $rows[$hour]['cells'][$last]['span']++;

                continue;
            }

            $rows[$hour]['cells'][] = ['time' => $time, 'state' => $state, 'column' => $column, 'span' => 1];
        }

        return array_values($rows);
    }

    /**
     * O trecho da régua em volta de um horário, com uma hora de folga de cada lado.
     *
     * @return array{starts: string, ends: string, hours: list<string>, offset: float, width: float}
     */
    public static function around(string $time, int $durationMinutes): array
    {
        [$hour, $minutes] = array_map(intval(...), explode(':', $time));
        $starts = $hour * 60 + $minutes;
        $ends = $starts + $durationMinutes;
        $from = max(0, $hour - 1);
        $to = min(24, (int) ceil($ends / 60) + 1);
        $length = ($to - $from) * 60;

        return [
            'starts' => $time,
            'ends' => sprintf('%02d:%02d', intdiv($ends, 60) % 24, $ends % 60),
            'hours' => array_map(fn (int $mark): string => sprintf('%02d', $mark), range($from, $to - 1)),
            'offset' => round(($starts - $from * 60) / $length * 100, 3),
            'width' => round($durationMinutes / $length * 100, 3),
        ];
    }
}
