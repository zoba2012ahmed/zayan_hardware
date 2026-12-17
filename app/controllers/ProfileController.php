<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Response;
use App\Models\User;
use App\Models\Issue;
use App\Models\HelpRequest;
use App\Models\WorkbenchItem;
use App\Services\AuthService;

final class ProfileController extends Controller
{
    private const RANKS = [
        ['min' => 0, 'label' => 'عضو جديد'],
        ['min' => 10, 'label' => 'عضو مشارك'],
        ['min' => 30, 'label' => 'عضو متفاعل'],
        ['min' => 75, 'label' => 'عضو مميز'],
        ['min' => 150, 'label' => 'عضو مؤثر'],
    ];
    private const EXPERIENCE = [
        'lt1' => 'أقل من سنة',
        '1-3' => 'من 1 إلى 3 سنوات',
        '3-5' => 'من 3 إلى 5 سنوات',
        '5-10' => 'من 5 إلى 10 سنوات',
        'gt10' => 'أكثر من 10 سنوات',
    ];

    public function show(string $username): Response
    {
        $username = strtolower($username);
        if (preg_match('/^[a-z0-9_]{3,20}$/', $username) !== 1) return $this->notFound();

        $profile = User::findProfileByUsername($username);
        if ($profile === null || $profile['account_status'] !== 'active') return $this->notFound();

        $me = AuthService::user();
        $isOwner = $me !== null && (int) $me['id'] === (int) $profile['id'];
        $words = preg_split('/\s+/u', trim($profile['display_name'])) ?: [''];
        $initials = mb_strtoupper(mb_substr($words[0], 0, 1) . (isset($words[1]) ? mb_substr($words[1], 0, 1) : ''));
        $isBoard = ($profile['tech_level'] ?? '') === 'board';
        $deviceTypes = array_filter(explode(',', (string) ($profile['device_specializations'] ?? '')));
        if (!$deviceTypes && in_array(($profile['device_focus'] ?? ''), ['iphone', 'android'], true)) {
            $deviceTypes = [$profile['device_focus']];
        }
        $deviceLabels = ['iphone' => 'iPhone', 'android' => 'Android'];
        $deviceLabel = implode(' و ', array_map(static fn (string $type): string => $deviceLabels[$type] ?? '', $deviceTypes));
        $workbenchItems = WorkbenchItem::forProfile((int) $profile['id'], $me !== null ? (int) $me['id'] : null);
        $workbenchComments = WorkbenchItem::commentsForItems(array_map(static fn (array $item): int => (int) $item['id'], $workbenchItems));
        $communityPoints = (int) ($profile['community_points'] ?? 0);
        $communityRank = self::RANKS[0]['label'];
        foreach (self::RANKS as $rank) if ($communityPoints >= $rank['min']) $communityRank = $rank['label'];
        $technicalVisible = $isOwner || (int) ($profile['technical_profile_public'] ?? 1) === 1;
        $workbenchItems = WorkbenchItem::forProfile((int) $profile['id'], $me !== null ? (int) $me['id'] : null);
        $workbenchComments = WorkbenchItem::commentsForItems(array_map(static fn (array $item): int => (int) $item['id'], $workbenchItems));

        return $this->view('profile/show', [
            'title' => $profile['display_name'],
            'active' => $isOwner ? 'profile' : '',
            'skillRatings' => User::skillRatings((int) $profile['id']),
            'profile' => [
                'id' => (int) $profile['id'],
                'display_name' => $profile['display_name'],
                'avatar_src' => !empty($profile['avatar_path']) ? '/avatar/' . (int) $profile['id'] : '/assets/avatars/' . rawurlencode((string) ($profile['avatar_key'] ?? 'technician-blue')) . '.svg',
                'accept_help_requests' => (int) ($profile['accept_help_requests'] ?? 1) === 1,
                'username' => $profile['username'],
                'initials' => $initials,
                'community_rank' => $communityRank,
                'rank_hidden' => (int) ($profile['community_rank_hidden'] ?? 0) === 1,
                'interaction_rating' => max(0.0, min(5.0, (float) ($profile['interaction_rating'] ?? 5.0))),
                'last_activity' => ((int) ($profile['show_last_activity'] ?? 1) === 1 && !empty($profile['last_login_at'])) ? $profile['last_login_at'] : null,
                'technical_visible' => $technicalVisible,
                'device' => $deviceLabel,
                'level' => ['fast' => 'فني فاست', 'board' => 'فني بورد'][$profile['tech_level'] ?? ''] ?? '',
                'level_verified' => (int) ($profile['level_verified'] ?? 0),
                'experience' => $isBoard ? (self::EXPERIENCE[$profile['board_experience'] ?? ''] ?? '') : '',
                'workshop' => (string) ($profile['workshop_name'] ?? ''),
                'biography' => (string) ($profile['biography'] ?? ''),
                'joined' => substr((string) $profile['created_at'], 0, 10),
                'is_owner' => $isOwner,
            ],
            'profilePosts' => Issue::profilePosts((int) $profile['id']),
            'publicHelpPosts' => HelpRequest::publicPostsByUser((int) $profile['id']),
            'currentUser' => $me,
            'workbenchItems' => $workbenchItems,
            'workbenchComments' => $workbenchComments,
            'currentUser' => $me,
            'workbenchItems' => $workbenchItems,
            'workbenchComments' => $workbenchComments,
        ], 200, $me !== null ? 'app' : 'guest');
    }
}
