<?php
declare(strict_types=1);

use App\Controllers\AuthController;
use App\Controllers\AccountController;
use App\Controllers\AvatarController;
use App\Controllers\HelpRequestController;
use App\Controllers\DeviceCatalogController;
use App\Controllers\AdminUserController;
use App\Controllers\AdminFeaturedPostsController;
use App\Controllers\AdminUpdateController;
use App\Controllers\AdminTerminalController;
use App\Controllers\AdminSkillTestController;
use App\Controllers\FeedController;
use App\Controllers\HomeController;
use App\Controllers\IssueController;
use App\Controllers\NotificationController;
use App\Controllers\PushController;
use App\Controllers\WorkbenchController;
use App\Controllers\MyPostsController;
use App\Controllers\PageController;
use App\Controllers\ProfileController;
use App\Controllers\SkillTestController;
use App\Core\Router;

return static function (Router $router): void {
    $router->getPublic('/', [HomeController::class, 'index']);
    $router->getPublic('/help', [PageController::class, 'help']);
    $router->getPublic('/policies', [PageController::class, 'policies']);
    $router->get('/settings', [PageController::class, 'settings']);
    $router->get('/settings/reputation', [PageController::class, 'reputationReport']);
    $router->post('/settings/help-availability', [PageController::class, 'saveHelpAvailability']);
    $router->post('/settings/profile-privacy', [PageController::class, 'saveProfilePrivacy']);\n    $router->post('/settings/technical-profile', [PageController::class, 'saveTechnicalProfile']);
    $router->post('/settings/social-profile', [PageController::class, 'saveSocialProfile']);
    $router->get('/feed', [FeedController::class, 'index']);
    $router->get('/workbench', [WorkbenchController::class, 'index']);
    $router->post('/workbench/items', [WorkbenchController::class, 'createItem']);
    $router->post('/workbench/items/{id}/edit', [WorkbenchController::class, 'editItem']);
    $router->post('/workbench/items/{id}/visibility', [WorkbenchController::class, 'setVisibility']);
    $router->post('/workbench/items/{id}/delete', [WorkbenchController::class, 'deleteItem']);
    $router->post('/workbench/items/{id}/like', [WorkbenchController::class, 'likeItem']);
    $router->post('/workbench/items/{id}/comments', [WorkbenchController::class, 'addComment']);
    $router->post('/workbench/comments/{commentId}/delete', [WorkbenchController::class, 'deleteComment']);
    $router->getPublic('/workbench/items/{id}/image', [WorkbenchController::class, 'image']);
    $router->get('/my-posts', [MyPostsController::class, 'index']);
    $router->get('/issues/create', [IssueController::class, 'create']);
    $router->post('/issues/create', [IssueController::class, 'create']);

    $router->get('/devices/manufacturers', [DeviceCatalogController::class, 'manufacturers']);
    $router->get('/devices/models', [DeviceCatalogController::class, 'models']);
    $router->post('/devices/suggestions', [DeviceCatalogController::class, 'suggest']);
    $router->get('/admin/device-model-suggestions', [DeviceCatalogController::class, 'adminIndex']);
    $router->post('/admin/device-model-suggestions/{id}', [DeviceCatalogController::class, 'moderate']);

    $router->get('/issues/{id}', [IssueController::class, 'show']);
    $router->get('/issues/{id}/edit', [IssueController::class, 'edit']);
    $router->get('/attachments/{id}', [IssueController::class, 'attachment']);
    $router->get('/issues/{id}/audio', [IssueController::class, 'audio']);
    $router->post('/issues/{id}/reply', [IssueController::class, 'reply']);
    $router->post('/issues/{id}/replies/{replyId}/edit', [IssueController::class, 'editReply']);
    $router->post('/issues/{id}/replies/{replyId}/delete', [IssueController::class, 'deleteReply']);
    $router->post('/issues/{id}/diagnostic-updates', [IssueController::class, 'diagnosticUpdate']);
    $router->post('/issues/{id}/diagnostic-updates/{updateId}/edit', [IssueController::class, 'editDiagnosticUpdate']);
    $router->post('/issues/{id}/diagnostic-updates/{updateId}/delete', [IssueController::class, 'deleteDiagnosticUpdate']);
    $router->post('/issues/{id}/confirm-repair', [IssueController::class, 'confirmRepair']);
    $router->post('/issues/{id}/reject-repair', [IssueController::class, 'rejectRepairConfirmation']);
    $router->post('/issues/{id}/edit', [IssueController::class, 'edit']);
    $router->post('/issues/{id}/delete', [IssueController::class, 'deleteIssue']);
    $router->post('/issues/{id}/vote', [IssueController::class, 'vote']);
    $router->post('/issues/{id}/like', [IssueController::class, 'like']);
    $router->post('/issues/{id}/replies/{replyId}/outcome', [IssueController::class, 'setReplyOutcome']);
    $router->post('/issues/{id}/accept', [IssueController::class, 'accept']);
    $router->post('/issues/{id}/close', [IssueController::class, 'close']);
    $router->post('/issues/{id}/pause', [IssueController::class, 'pause']);
    $router->post('/issues/{id}/resume', [IssueController::class, 'resume']);
    $router->post('/issues/{id}/reopen', [IssueController::class, 'reopen']);
    $router->post('/issues/{id}/review-result', [IssueController::class, 'reviewResult']);
    $router->get('/notifications', [NotificationController::class, 'index']);
    $router->post('/notifications/read-all', [NotificationController::class, 'readAll']);
    $router->post('/notifications/{id}/open', [NotificationController::class, 'open']);
    $router->get('/push/public-key', [PushController::class, 'publicKey']);
    $router->post('/push/subscribe', [PushController::class, 'subscribe']);
    $router->post('/push/unsubscribe', [PushController::class, 'unsubscribe']);

    $router->getPublic('/login', [AuthController::class, 'showLogin']);
    $router->postPublic('/login', [AuthController::class, 'login']);
    $router->getPublic('/register', [AuthController::class, 'showRegister']);
    $router->postPublic('/register', [AuthController::class, 'register']);
    $router->getPublic('/register/usernames', [AuthController::class, 'usernames']);
    $router->post('/logout', [AuthController::class, 'logout']);
    $router->post('/account/deletion-request', [AccountController::class, 'requestDeletion']);
    $router->get('/skills/tests', [SkillTestController::class, 'index']);
    $router->get('/admin/skill-tests', [AdminSkillTestController::class, 'index']);
    $router->post('/admin/skill-tests', [AdminSkillTestController::class, 'create']);
    $router->post('/admin/skill-tests/{id}/status', [AdminSkillTestController::class, 'setStatus']);
    $router->get('/skills/tests/{id}', [SkillTestController::class, 'show']);
    $router->post('/skills/tests/{id}/submit', [SkillTestController::class, 'submit']);
    $router->get('/admin', [AdminFeaturedPostsController::class, 'index']);
    $router->get('/admin/update', [AdminUpdateController::class, 'index']);
    $router->post('/admin/update', [AdminUpdateController::class, 'run']);
    $router->get('/admin/terminal', [AdminTerminalController::class, 'index']);
    $router->post('/admin/terminal', [AdminTerminalController::class, 'run']);
    $router->post('/admin/featured-posts/{id}', [AdminFeaturedPostsController::class, 'update']);
    $router->get('/admin/users', [AdminUserController::class, 'index']);
    $router->post('/admin/users/{id}/password-reset', [AdminUserController::class, 'resetPassword']);
    $router->post('/admin/users/{id}/status', [AdminUserController::class, 'setStatus']);
    $router->post('/admin/users/{id}/role', [AdminUserController::class, 'setRole']);

    $router->getPublic('/profile/{username}', [ProfileController::class, 'show']);
    $router->post('/profile/avatar', [AvatarController::class, 'update']);
    $router->getPublic('/avatar/{userId}', [AvatarController::class, 'show']);
    $router->get('/help-requests', [HelpRequestController::class, 'index']);
    $router->get('/help-requests/attachments/{id}', [HelpRequestController::class, 'attachment']);
    $router->get('/help-requests/{id}', [HelpRequestController::class, 'show']);
    $router->post('/help-requests/create', [HelpRequestController::class, 'create']);
    $router->post('/help-requests/{id}/accept', [HelpRequestController::class, 'accept']);
    $router->post('/help-requests/{id}/decline', [HelpRequestController::class, 'decline']);
    $router->post('/help-requests/{id}/messages', [HelpRequestController::class, 'send']);
    $router->post('/help-requests/{id}/close', [HelpRequestController::class, 'close']);
    $router->post('/help-requests/{id}/publication', [HelpRequestController::class, 'proposePublication']);
    $router->post('/help-publications/{id}/respond', [HelpRequestController::class, 'respondPublication']);
    $router->getPublic('/help-library', [HelpRequestController::class, 'library']);
    $router->getPublic('/help-library/{id}', [HelpRequestController::class, 'publicPost']);

    // Navigation targets that are not built yet.
    foreach (['/search', '/market'] as $path) {
        $router->get($path, [PageController::class, 'soon']);
    }
};
