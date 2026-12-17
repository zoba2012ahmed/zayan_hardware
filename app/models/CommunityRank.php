<?php
declare(strict_types=1);

namespace App\Models;

final class CommunityRank
{
    private const LEVELS = [
        ['min' => 0, 'label' => 'عضو جديد'],
        ['min' => 10, 'label' => 'عضو مشارك'],
        ['min' => 30, 'label' => 'عضو متفاعل'],
        ['min' => 75, 'label' => 'عضو مميز'],
        ['min' => 150, 'label' => 'عضو مؤثر'],
    ];

    public static function forPoints(int $points): array
    {
        $points = max(0, $points);
        $index = 0;
        foreach (self::LEVELS as $i => $level) {
            if ($points >= $level['min']) $index = $i;
        }
        $current = self::LEVELS[$index];
        $next = self::LEVELS[$index + 1] ?? null;
        return [
            'label' => $current['label'],
            'next_label' => $next['label'] ?? null,
            'points_to_next' => $next !== null ? max(0, $next['min'] - $points) : 0,
            'next_min_points' => $next['min'] ?? null,
            'points' => $points,
        ];
    }
}
