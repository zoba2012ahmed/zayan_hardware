<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Response;
use App\Services\AuthService;
use App\Models\User;
use App\Models\Issue;
use App\Models\InteractionRating;
use App\Models\CommunityRank;
use App\Core\Csrf;
use App\Services\RateLimiter;

final class PageController extends Controller
{
    /** Public help and support page. */
    public function help(): Response
    {
        $layout = AuthService::user() !== null ? 'app' : 'guest';
        return $this->view('pages/help', [
            'title' => 'المساعدة والدعم',
            'active' => 'profile',
        ], 200, $layout);
    }

    /** Public policies page for platform rules and privacy information. */
    public function policies(): Response
    {
        $layout = AuthService::user() !== null ? 'app' : 'guest';
        return $this->view('pages/policies', [
            'title' => 'سياسات الموقع',
            'active' => 'profile',
        ], 200, $layout);
    }

    /** Account settings page. */
    public function settings(): Response
    {
        $user = AuthService::user();
        if (!$user) return $this->redirect('/login');
        $account = User::findById((int) $user['id']) ?? $user;

        return $this->view('pages/settings', [
            'title' => 'الإعدادات',
            'active' => 'profile',
            'currentUser' => $account,\n            'technicalSettings' => User::technicalSettings((int) $user['id']),
        ]);
    }

    /** Private, owner-only reputation and interaction-rating report. */
    public function reputationReport(): Response
    {
        $user = AuthService::user();
        if (!$user) return $this->redirect('/login');
        $profile = User::findProfileByUsername((string) $user['username']);
        if (!$profile) return $this->notFound();
        $points = User::communityPointSummary((int) $user['id']);
        $rank = CommunityRank::forPoints((int) $points['total']);
        return $this->view('pages/reputation-report', [
            'title' => 'تقريري وسمعتي',
            'active' => 'profile',
            'currentUser' => User::findById((int) $user['id']) ?? $user,
            'rating' => (float) ($profile['interaction_rating'] ?? 5.0),
            'rank' => $rank,
            'points' => $points,
            'pointHistory' => User::communityPointHistory((int) $user['id']),
            'ratingHistory' => InteractionRating::history((int) $user['id']),
            'ratingTrend' => InteractionRating::monthlyTrend((int) $user['id']),
            'pendingResponses' => Issue::pendingOwnerResponsesForUser((int) $user['id']),
        ]);
    }



    /** Save the social name and biography without changing technical data. */
    public function saveSocialProfile(): Response
    {
        $user = AuthService::user();
        if (!$user) return $this->redirect('/login');
        if (!Csrf::verify($this->request->input('_token'))) {
            $this->flash('error', 'انتهت صلاحية الصفحة. أعد المحاولة.');
            return $this->redirect('/settings');
        }
        if (!RateLimiter::allowForUser('settings.social-profile', (int) $user['id'], 8, 300, 60)) {
            $this->flash('error', 'عدد مرات تعديل الملف الشخصي تجاوز الحد المسموح. حاول لاحقًا.');
            return $this->redirect('/settings');
        }
        $displayName = $this->request->input('display_name');
        $biography = $this->request->input('social_bio');
        $displayName = is_string($displayName) ? trim($displayName) : '';
        $biography = is_string($biography) ? trim($biography) : '';
        if (mb_strlen($displayName) < 2 || mb_strlen($displayName) > 60 || mb_strlen($biography) > 500) {
            $this->flash('error', 'الاسم يجب أن يكون من حرفين إلى 60 حرفًا، والنبذة حتى 500 حرف.');
            return $this->redirect('/settings');
        }
        User::saveSocialProfile((int) $user['id'], $displayName, $biography);
        $this->flash('success', 'تم حفظ بيانات هويتك الاجتماعية.');
        return $this->redirect('/settings');
    }

    /** Save the signed-in member's editable technical profile. */
    public function saveTechnicalProfile(): Response
    {
        $user = AuthService::user();
        if (!$user) return $this->redirect('/login');
        if (!Csrf::verify($this->request->input('_token'))) {
            $this->flash('error', 'انتهت صلاحية الصفحة. أعد المحاولة.');
            return $this->redirect('/settings');
        }
        if (!RateLimiter::allowForUser('settings.technical-profile', (int) $user['id'], 8, 300, 60)) {
            $this->flash('error', 'عدد مرات تعديل الملف الفني تجاوز الحد المسموح. حاول لاحقًا.');
            return $this->redirect('/settings');
        }

        $devices = $this->request->input('devices', []);
        $skills = $this->request->input('skills', []);
        $experience = $this->request->input('board_experience');
        $workshop = $this->request->input('workshop_name');
        $biography = $this->request->input('biography');
        $devices = is_array($devices) ? $devices : [];
        $skills = is_array($skills) ? $skills : [];
        $experience = is_string($experience) ? $experience : null;
        $workshop = is_string($workshop) ? trim($workshop) : '';
        $biography = is_string($biography) ? trim($biography) : '';

        if (mb_strlen($workshop) > 100 || mb_strlen($biography) > 2000 || count($devices) > 2 || count($skills) > 30) {
            $this->flash('error', 'راجع حدود طول البيانات والاختيارات ثم أعد الحفظ.');
            return $this->redirect('/settings');
        }

        User::saveTechnicalSettings((int) $user['id'], $devices, $skills, $experience, $workshop, $biography);
        $this->flash('success', 'تم حفظ الملف الفني.');
        return $this->redirect('/settings');
    }

    /** Persist profile visibility preferences for the signed-in account. */
    public function saveProfilePrivacy(): Response
    {
        $user = AuthService::user();
        if (!$user) return $this->redirect('/login');
        if (!Csrf::verify($this->request->input('_token'))) {
            $this->flash('error', 'انتهت صلاحية الصفحة. أعد المحاولة.');
            return $this->redirect('/settings');
        }
        User::saveProfilePrivacy(
            (int) $user['id'],
            $this->request->input('community_rank_hidden') === '1',
            $this->request->input('show_last_activity') === '1',
            $this->request->input('technical_profile_public') === '1'
        );
        $this->flash('success', 'تم حفظ إعدادات ظهور ملفك الشخصي.');
        return $this->redirect('/settings');
    }

    /** Persist the member's personal-help availability preference. */
    public function saveHelpAvailability(): Response
    {
        $user = AuthService::user();
        if (!$user) return $this->redirect('/login');
        if (!Csrf::verify($this->request->input('_token'))) {
            $this->flash('error', 'انتهت صلاحية الصفحة. أعد المحاولة.');
            return $this->redirect('/settings');
        }
        User::setHelpRequestsEnabled((int) $user['id'], $this->request->input('accept_help_requests') === '1');
        $this->flash('success', 'تم حفظ تفضيل استقبال طلبات المساعدة.');
        return $this->redirect('/settings');
    }

    /** Pages from the navigation that are not built yet. */
    public function soon(): Response
    {
        if (!AuthService::user()) return $this->redirect('/login');

        $pages = [
            '/search'         => ['بحث', 'search'],
            '/market'         => ['السوق', 'market'],
            '/issues/create'  => ['إضافة عطل', 'add'],
            '/notifications'  => ['الإشعارات', 'home'],
        ];
        [$title, $active] = $pages[$this->request->path] ?? ['قريبًا', 'home'];

        return $this->view('pages/soon', [
            'title'      => $title,
            'active'     => $active,
            'showHeader' => false,
        ]);
    }
}
