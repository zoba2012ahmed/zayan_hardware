<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\App;
use App\Core\Csrf;
use App\Core\Response;
use App\Models\Issue;
use App\Models\Database;
use App\Services\ContentEditorService;
use App\Services\ContentWriteService;
use App\Services\NotificationService;
use App\Services\AuthService;
use App\Services\RateLimiter;

final class IssueController extends Controller
{
    public function attachment(int $id): Response
    {
        $user = AuthService::user();
        $attachment = Issue::attachmentById($id);
        if (!$attachment) return $this->notFound();
        $isPublicShowcaseImage = ($attachment['content_type'] ?? '') === 'work_showcase'
            && str_starts_with((string) ($attachment['mime_type'] ?? ''), 'image/');
        if ($user === null && !$isPublicShowcaseImage) {
            return $this->redirect('/login');
        }
        if ($user !== null && !$isPublicShowcaseImage
            && !in_array((int) $user['id'], Issue::participantIds((int) $attachment['issue_id']), true)
            && !in_array((string) ($user['role'] ?? ''), ['admin', 'moderator'], true)) {
            return $this->notFound();
        }
        return $this->privateFileResponse(
            (string) $attachment['file_path'],
            'attachment-' . $id,
            [
                'image/jpeg', 'image/png', 'image/webp', 'image/gif',
                'video/mp4', 'video/webm', 'video/quicktime',
                'audio/mpeg', 'audio/wav', 'audio/x-wav', 'audio/ogg', 'audio/webm',
                'application/pdf',
            ]
        );
    }

    public function audio(int $id): Response
    {
        if (!AuthService::user()) return $this->redirect('/login');
        $issue = Issue::find($id);
        if (!$issue || empty($issue['audio_path'])) return $this->notFound();
        return $this->privateFileResponse(
            (string) $issue['audio_path'],
            'voice-note-' . $id,
            ['audio/mpeg', 'audio/wav', 'audio/x-wav', 'audio/ogg', 'audio/webm', 'audio/mp4', 'audio/aac']
        );
    }

    public function create(): Response
    {
        $user = AuthService::user();
        if (!$user) return $this->redirect('/login');
        $returnPath = (($this->request->query['type'] ?? '') === 'work_showcase')
            ? '/issues/create?type=work_showcase'
            : '/issues/create';
        if (!$this->request->isPost()) return $this->renderComposer($user);
        if (!Csrf::verify($this->request->input('_token'))) return $this->fail($returnPath, 'انتهت صلاحية الصفحة. حدّث الصفحة وحاول مرة أخرى.');
        if (!RateLimiter::allowForUser('issues.create', (int) $user['id'], 5, 600, 25)) return $this->fail($returnPath, 'عدد المنشورات في فترة قصيرة تجاوز الحد المسموح. انتظر قليلًا ثم حاول مرة أخرى.');

        $type = $this->string('content_type');
        $description = trim($this->string('description'));
        $deviceModel = trim($this->string('device_model'));
        if (!in_array($type, ['help_request', 'knowledge_share', 'work_showcase'], true)) return $this->fail($returnPath, 'اختار نوع المنشور.');
        $descriptionLength = mb_strlen($description);
        if (($type === 'work_showcase' && $descriptionLength > 1000)
            || ($type !== 'work_showcase' && ($descriptionLength < 10 || $descriptionLength > 100))
            || ($type !== 'work_showcase' && mb_strlen($deviceModel) > 100)) {
            return $this->fail($returnPath, $type === 'work_showcase'
                ? 'الوصف المختصر اختياري ويجب ألا يتجاوز 1000 حرف.'
                : 'اكتب وصف العطل من 10 إلى 100 حرف، وتأكد أن اسم الجهاز لا يتجاوز 100 حرف.');
        }

        // The composer presents one open multiline steps field; each non-empty line
        // becomes one ordered step. Keep the legacy steps[] input compatible.
        $stepsText = $this->request->input('steps_text', '');
        if (is_string($stepsText) && trim($stepsText) !== '') {
            $steps = preg_split('/\\R/u', trim($stepsText)) ?: [];
        } else {
            $steps = $this->request->input('steps', []);
        }
        if (!is_array($steps)) $steps = [];
        $steps = array_values(array_filter(
            array_map(static fn ($step): string => is_string($step) ? trim($step) : '', array_slice($steps, 0, 30)),
            static fn (string $step): bool => $step !== ''
        ));
        foreach ($steps as $step) {
            if (mb_strlen($step) > 100) return $this->fail($returnPath, 'كل خطوة يجب ألا تتجاوز 100 حرف.');
        }

        try {
            $uploads = ContentEditorService::validateUploads($_FILES['attachments'] ?? null, []);
            foreach ($uploads as $upload) if (!str_starts_with((string) ($upload['mime'] ?? ''), 'image/')) throw new \DomainException('image_only');
        } catch (\DomainException $error) {
            $message = match ($error->getMessage()) {
                'too_many_uploads' => 'الحد الأقصى 8 صور للمنشور الواحد.',
                'invalid_upload_size' => 'إحدى الصور غير صالحة أو أكبر من 8 ميجابايت.',
                'invalid_image_dimensions' => 'أبعاد إحدى الصور كبيرة جدًا.',
                'image_only', 'invalid_upload_type' => 'المسموح به صور JPG أو PNG أو WEBP أو GIF فقط.',
                default => 'تعذر قراءة الصور. اختار الصور مرة أخرى.',
            };
            return $this->fail($returnPath, $message);
        }

        if ($type === 'work_showcase' && $uploads === []) {
            return $this->fail($returnPath, 'أضف صورة واحدة على الأقل لعرض شغلك في طاولتك.');
        }

        // Keep a neutral type label in the legacy title column. The body is the
        // single user-authored text source, preventing first-sentence duplication.
        $title = match ($type) {
            'help_request' => 'طلب مساعدة فنية',
            'knowledge_share' => 'مشاركة فنية',
            'work_showcase' => 'عرض عمل',
        };

        try {
            $issueId = (new ContentWriteService(Database::connection()))->createIssue(
                (int) $user['id'], $type, $title, $deviceModel !== '' ? $deviceModel : null,
                null, $description, '', $uploads, $steps
            );
            $this->flash('success', 'تم نشر المنشور وحفظ الصور بنجاح.');
            return $this->redirect($type === 'work_showcase' ? '/profile/' . rawurlencode((string) ($user['username'] ?? '')) : '/issues/' . $issueId);
        } catch (\DomainException $error) {
            App::logException('ERROR', 'issue.publish_failed', $error, ['user_id' => (int) $user['id']]);
            return $this->fail($returnPath, 'تعذر حفظ المنشور أو إحدى الصور. لم يتم اعتماد العملية؛ حاول مرة أخرى.');
        } catch (\Throwable $error) {
            App::logException('ERROR', 'issue.publish_failed', $error, ['user_id' => (int) $user['id']]);
            return $this->fail($returnPath, 'تعذر نشر المنشور بسبب خطأ داخلي.');
        }
    }

    private function renderComposer(array $user): Response
    {
        $requestedType = $this->request->query['type'] ?? '';
        $requestedType = is_string($requestedType) ? $requestedType : '';
        $initialContentType = $requestedType === 'work_showcase' ? 'work_showcase' : 'help_request';
        return $this->view('issues/create', ['title' => 'إنشاء منشور', 'active' => 'add', 'currentUser' => $user, 'initialContentType' => $initialContentType]);
    }

    public function deleteIssue(int $id): Response
    {
        if (!Csrf::verify($this->request->input('_token'))) return $this->fail('/issues/' . $id, 'انتهت صلاحية الصفحة. أعد المحاولة.');
        $user = AuthService::user();
        if (!$user) return $this->redirect('/login');
        try {
            Issue::deleteIssue($id, (int) $user['id']);
            $this->flash('success', 'تم إخفاء المنشور من المنصة. تم الاحتفاظ بسجله الفني وروابطه الداخلية.');
            return $this->redirect('/my-posts');
        } catch (\DomainException) {
            return $this->fail('/issues/' . $id, 'لا تملك صلاحية حذف هذا المنشور أو أنه محذوف بالفعل.');
        }
    }

    /** Toggle a like on a photo-first workshop portfolio entry. */
    public function togglePostLike(int $id): Response
    {
        $user = AuthService::user();
        if (!$user) return $this->string('_ajax') === '1' ? Response::json(['ok' => false, 'message' => 'سجل الدخول أولًا.'], 401) : $this->redirect('/login');
        if (!Csrf::verify($this->request->input('_token'))) return $this->string('_ajax') === '1' ? Response::json(['ok' => false, 'message' => 'انتهت صلاحية الصفحة.'], 419) : $this->fail('/issues/' . $id, 'انتهت صلاحية الصفحة. أعد المحاولة.');
        if (!RateLimiter::allowForUser('issues.like', (int) $user['id'], 40, 600, 60)) {
            return $this->string('_ajax') === '1' ? Response::json(['ok' => false, 'message' => 'تفاعلات كثيرة في وقت قصير.'], 429) : $this->fail('/issues/' . $id, 'تفاعلات كثيرة في وقت قصير. انتظر قليلًا ثم حاول مرة أخرى.');
        }
        $issue = Issue::find($id);
        if (!$issue) return $this->string('_ajax') === '1' ? Response::json(['ok' => false, 'message' => 'المنشور غير موجود.'], 404) : $this->notFound();
        try {
            if (($issue['content_type'] ?? '') === 'work_showcase') {
                Issue::toggleWorkshopLike($id, (int) $user['id']);
            } else {
                Issue::togglePostLike($id, (int) $user['id']);
            }
            $engagement = Issue::postEngagement($id, (int) $user['id']);
            if ($this->string('_ajax') === '1') return Response::json(['ok' => true, 'liked' => $engagement['liked_by_viewer'], 'engagement' => $engagement]);
            if (($issue['content_type'] ?? '') === 'work_showcase' && !empty($issue['username'])) {
                return $this->redirect('/profile/' . rawurlencode((string) $issue['username']) . '#workshop');
            }
            return $this->redirect('/issues/' . $id);
        } catch (\DomainException $error) {
            $message = $error->getMessage() === 'cannot_like_own_post' || $error->getMessage() === 'cannot_like_own_work'
                ? 'لا يمكنك الإعجاب بمنشورك أنت.'
                : 'المنشور غير متاح أو لم يعد موجودًا.';
            return $this->string('_ajax') === '1' ? Response::json(['ok' => false, 'message' => $message], 403) : $this->fail('/issues/' . $id, $message);
        }
    }

    public function toggleBookmark(int $id): Response
    {
        if (!Csrf::verify($this->request->input('_token'))) return $this->string('_ajax') === '1' ? Response::json(['ok' => false, 'message' => 'انتهت صلاحية الصفحة.'], 419) : $this->fail('/issues/' . $id, 'انتهت صلاحية الصفحة. أعد المحاولة.');
        $user = AuthService::user();
        if (!$user) return $this->string('_ajax') === '1' ? Response::json(['ok' => false, 'message' => 'سجل الدخول أولًا.'], 401) : $this->redirect('/login');
        if (!RateLimiter::allowForUser('issues.bookmark', (int) $user['id'], 40, 600, 60)) {
            return $this->string('_ajax') === '1' ? Response::json(['ok' => false, 'message' => 'طلبات كثيرة في وقت قصير.'], 429) : $this->fail('/issues/' . $id, 'طلبات كثيرة في وقت قصير. حاول مرة أخرى لاحقًا.');
        }
        try {
            $saved = Issue::toggleBookmark($id, (int) $user['id']);
            if ($this->string('_ajax') === '1') return Response::json(['ok' => true, 'saved' => $saved, 'engagement' => Issue::postEngagement($id, (int) $user['id'])]);
            $this->flash('success', $saved ? 'تم حفظ المنشور في المحفوظات.' : 'تمت إزالة المنشور من المحفوظات.');
        } catch (\DomainException) {
            return $this->string('_ajax') === '1' ? Response::json(['ok' => false, 'message' => 'المنشور غير متاح.'], 404) : $this->fail('/issues/' . $id, 'المنشور غير متاح أو لم يعد موجودًا.');
        }
        return $this->redirect('/issues/' . $id);
    }

    public function toggleFollow(int $id): Response
    {
        if (!Csrf::verify($this->request->input('_token'))) return $this->string('_ajax') === '1' ? Response::json(['ok' => false, 'message' => 'انتهت صلاحية الصفحة.'], 419) : $this->fail('/issues/' . $id, 'انتهت صلاحية الصفحة. أعد المحاولة.');
        $user = AuthService::user();
        if (!$user) return $this->string('_ajax') === '1' ? Response::json(['ok' => false, 'message' => 'سجل الدخول أولًا.'], 401) : $this->redirect('/login');
        if (!RateLimiter::allowForUser('issues.follow', (int) $user['id'], 30, 600, 60)) {
            return $this->string('_ajax') === '1' ? Response::json(['ok' => false, 'message' => 'طلبات متابعة كثيرة.'], 429) : $this->fail('/issues/' . $id, 'طلبات متابعة كثيرة في وقت قصير. حاول لاحقًا.');
        }
        try {
            $following = Issue::toggleFollow($id, (int) $user['id']);
            if ($this->string('_ajax') === '1') return Response::json(['ok' => true, 'following' => $following, 'engagement' => Issue::postEngagement($id, (int) $user['id'])]);
            $this->flash('success', $following ? 'تمت متابعة المنشور.' : 'تم إلغاء متابعة المنشور.');
        } catch (\DomainException) {
            return $this->string('_ajax') === '1' ? Response::json(['ok' => false, 'message' => 'المنشور غير متاح.'], 404) : $this->fail('/issues/' . $id, 'المنشور غير متاح أو لم يعد موجودًا.');
        }
        return $this->redirect('/issues/' . $id);
    }

    public function discussionPage(int $id): Response
    {
        $user = AuthService::user();
        if (!$user) return new Response('Unauthorized', 401);
        if (!RateLimiter::allowForUser('issues.discussion_page', (int) $user['id'], 200, 300, 400)) {
            return new Response('Too many requests', 429);
        }
        $issue = Issue::find($id);
        if (!$issue) return new Response('Not found', 404);

        $sort = $this->request->query['sort'] ?? 'newest';
        $sort = is_string($sort) && in_array($sort, ['newest', 'oldest', 'most_liked', 'best_answers'], true) ? $sort : 'newest';
        $search = $this->request->query['q'] ?? '';
        $search = is_string($search) ? trim(mb_substr($search, 0, 100)) : '';
        $offsetRaw = $this->request->query['offset'] ?? '0';
        $offset = filter_var($offsetRaw, FILTER_VALIDATE_INT);
        if ($offset === false || $offset < 0) return new Response('Invalid offset', 400);
        $afterIdRaw = $this->request->query['after_id'] ?? '0';
        $afterId = filter_var($afterIdRaw, FILTER_VALIDATE_INT);
        if ($afterId === false || $afterId < 0) return new Response('Invalid cursor', 400);
        if ($afterId > 0) $offset = 0;
        $commentStartRaw = $this->request->query['comment_start'] ?? '0';
        $commentStart = filter_var($commentStartRaw, FILTER_VALIDATE_INT);
        if ($commentStart === false || $commentStart < 0) $commentStart = 0;

        $rows = Issue::replies($id, $sort, $search, (int) $user['id'], 21, $offset, $afterId);
        $engagement = Issue::postEngagement($id, (int) $user['id']);
        $hasMoreReplies = count($rows) > 20;
        if ($hasMoreReplies) array_pop($rows);
        $isOwner = (int) $user['id'] === (int) $issue['user_id'];
        $resolved = ($issue['status'] ?? '') === 'resolved';
        $archived = ($issue['status'] ?? '') === 'closed_unresolved';
        $open = !$resolved && !$archived;
        $canManagePin = $isOwner || in_array((string) ($user['role'] ?? ''), ['admin', 'moderator'], true);

        return $this->view('issues/replies-fragment', [
            'title' => $issue['title'],
            'issue' => $issue,
            'replies' => $rows,
            'attachments' => Issue::attachments($id),
            'engagement' => $engagement,
            'currentUser' => $user,
            'isOwner' => $isOwner,
            'resolved' => $resolved,
            'open' => $open,
            'canManagePin' => $canManagePin,
            'commentStart' => $commentStart,
            'hasMoreReplies' => $hasMoreReplies,
            'nextReplyOffset' => $offset + count($rows),
        ], 200, '');
    }

    public function show(int $id): Response
    {
        $user = AuthService::user();
        if (!$user) return $this->redirect('/login');
        $issue = Issue::find($id);
        if (!$issue) return $this->notFound();
        Issue::recordView($id);
        Issue::ensureOwnerFollow($id);
        $engagement = Issue::postEngagement($id, (int) $user['id']);
        $sort = $this->request->query['sort'] ?? 'newest';
        $sort = is_string($sort) && in_array($sort, ['newest', 'oldest', 'most_liked', 'best_answers'], true) ? $sort : 'newest';
        $search = $this->request->query['q'] ?? '';
        $search = is_string($search) ? trim(mb_substr($search, 0, 100)) : '';
        $isOwner = (int) $user['id'] === (int) $issue['user_id'];
        $replyRows = Issue::replies($id, $sort, $search, (int) $user['id'], 21, 0);
        $hasMoreReplies = count($replyRows) > 20;
        if ($hasMoreReplies) array_pop($replyRows);
        $nextReplyOffset = count($replyRows);
        $lastReplyId = Issue::latestReplyId($id);
        return $this->view('issues/show', [
            'title' => $issue['title'], 'active' => 'home', 'issue' => $issue,
            'replies' => $replyRows, 'attachments' => Issue::attachments($id),
            'hasMoreReplies' => $hasMoreReplies, 'nextReplyOffset' => $nextReplyOffset, 'lastReplyId' => $lastReplyId,
            'search' => $search, 'engagement' => $engagement, 'statusHistory' => Issue::statusHistory($id),
            'sort' => $sort, 'isOwner' => $isOwner, 'currentUser' => $user,
        ]);
    }

    public function editForm(int $id): Response
    {
        $user = AuthService::user();
        if (!$user) return $this->redirect('/login');
        $issue = Issue::find($id);
        if (!$issue || (int) $issue['user_id'] !== (int) $user['id']) return $this->notFound();
        $steps = json_decode((string) ($issue['steps_json'] ?? ''), true);
        $steps = is_array($steps) ? array_values(array_filter($steps, 'is_string')) : [];
        return $this->view('issues/edit', ['title' => 'تعديل المنشور', 'active' => 'home', 'issue' => $issue, 'stepsText' => implode("\n", $steps), 'currentUser' => $user]);
    }

    public function report(int $id): Response
    {
        if (!Csrf::verify($this->request->input('_token'))) return $this->fail('/issues/' . $id, 'انتهت صلاحية الصفحة. أعد المحاولة.');
        $user = AuthService::user();
        if (!$user) return $this->redirect('/login');
        if (!RateLimiter::allowForUser('issues.report', (int) $user['id'], 5, 3600, 10)) return $this->fail('/issues/' . $id, 'وصلت للحد المسموح من البلاغات. حاول لاحقًا.');
        $issue = Issue::find($id);
        if (!$issue) return $this->notFound();
        if ((int) $issue['user_id'] === (int) $user['id']) return $this->fail('/issues/' . $id, 'لا يمكنك الإبلاغ عن منشورك.');
        $reason = trim($this->string('reason'));
        if (mb_strlen($reason) < 5 || mb_strlen($reason) > 1000) return $this->fail('/issues/' . $id, 'اكتب سبب البلاغ من 5 إلى 1000 حرف.');
        try {
            Issue::report($id, (int) $user['id'], (int) $issue['user_id'], $reason);
            $this->flash('success', 'تم إرسال البلاغ للمراجعة.');
        } catch (\DomainException) {
            $this->flash('error', 'المنشور غير متاح للإبلاغ.');
        }
        return $this->redirect('/issues/' . $id);
    }


    public function editReply(int $id, string $replyId): Response
    {
        if (!Csrf::verify($this->request->input('_token'))) return $this->fail('/issues/' . $id, 'انتهت صلاحية الصفحة. أعد المحاولة.');
        $user = AuthService::user();
        if (!$user) return $this->redirect('/login');
        $parsedReplyId = filter_var($replyId, FILTER_VALIDATE_INT);
        if (!$parsedReplyId || $parsedReplyId < 1 || Issue::replyIssueId((int) $parsedReplyId) !== $id) {
            return $this->fail('/issues/' . $id, 'التعليق غير صحيح أو لا يتبع هذا المنشور.');
        }
        if (!RateLimiter::allowForUser('issues.reply', (int) $user['id'], 15, 300, 60)) {
            return $this->fail('/issues/' . $id . '#discussion', 'عدد تعديلات الردود في فترة قصيرة تجاوز الحد المسموح. انتظر قليلًا ثم حاول مرة أخرى.');
        }
        $body = trim($this->string('body'));
        if (mb_strlen($body) < 2 || mb_strlen($body) > 5000) {
            return $this->fail('/issues/' . $id, 'راجع نص التعليق.');
        }
        try {
            $uploads = ContentEditorService::validateUploads($_FILES['attachments'] ?? null, $this->request->input('attachment_tokens', []));
        } catch (\DomainException) {
            return $this->fail('/issues/' . $id, 'المرفق غير صالح.');
        }
        if (count($uploads) > 1) return $this->fail('/issues/' . $id . '#discussion', 'مسموح بإرفاق ملف واحد فقط مع كل تعليق.');
        try {
            (new ContentWriteService(Database::connection()))->editReply(
                $id,
                (int) $parsedReplyId,
                (int) $user['id'],
                $body,
                $uploads
            );
            $this->flash('success', 'تم تعديل تعليقك وحفظ النسخة السابقة وجميع المرفقات.');
        } catch (\DomainException $error) {
            App::logException('WARNING', 'issue.reply_edit_failed', $error, [
                'issue_id' => $id,
                'reply_id' => (int) $parsedReplyId,
                'user_id' => (int) $user['id'],
            ]);
            $this->flash('error', 'يمكنك تعديل تعليقك فقط أثناء استمرار النقاش، وتم التراجع عن أي جزء غير مكتمل.');
        } catch (\Throwable $error) {
            App::logException('ERROR', 'issue.reply_edit_failed', $error, [
                'issue_id' => $id,
                'reply_id' => (int) $parsedReplyId,
                'user_id' => (int) $user['id'],
            ]);
            $this->flash('error', 'حدث خطأ داخلي. لم يتم اعتماد تعديل التعليق أو مرفقاته.');
        }
        return $this->redirect('/issues/' . $id . '#reply-' . (int) $parsedReplyId);
    }
    public function deleteReply(int $id, string $replyId): Response
    {
        if (!Csrf::verify($this->request->input('_token'))) return $this->fail('/issues/' . $id, 'انتهت صلاحية الصفحة. أعد المحاولة.');
        $user = AuthService::user();
        if (!$user) return $this->redirect('/login');
        $parsedReplyId = filter_var($replyId, FILTER_VALIDATE_INT);
        if (!$parsedReplyId || $parsedReplyId < 1 || Issue::replyIssueId((int) $parsedReplyId) !== $id) {
            return $this->fail('/issues/' . $id, 'التعليق غير صحيح.');
        }
        try {
            Issue::deleteReply((int) $parsedReplyId, (int) $user['id']);
            ContentEditorService::pruneUnusedInlineMedia($id);
            NotificationService::notifyIssueParticipants(
                $id, (int) $user['id'], 'status_changed', 'تم تحديث النقاش',
                'تم حذف تعليق بواسطة صاحبه. إذا كان هو الحل المعتمد، عاد الطلب إلى قيد التشخيص.',
                'reply-deleted:' . (int) $parsedReplyId
            );
            $this->flash('success', 'تم حذف التعليق من النقاش.');
        } catch (\DomainException) {
            $this->flash('error', 'يمكنك حذف تعليقك فقط أثناء استمرار النقاش.');
        }
        return $this->redirect('/issues/' . $id . '#discussion');
    }

    public function reply(int $id): Response
    {
        if (!Csrf::verify($this->request->input('_token'))) return $this->fail('/issues/' . $id, 'انتهت صلاحية الصفحة. أعد المحاولة.');
        $user = AuthService::user();
        if (!$user) return $this->redirect('/login');
        if (!RateLimiter::allowForUser('issues.reply', (int) $user['id'], 15, 300, 60)) return $this->fail('/issues/' . $id . '#discussion', 'عدد التعليقات في فترة قصيرة تجاوز الحد المسموح. انتظر قليلًا ثم حاول مرة أخرى.');
        $body = trim($this->string('body'));
        if (mb_strlen($body) < 2 || mb_strlen($body) > 5000) return $this->fail('/issues/' . $id, 'التعليق يجب أن يكون بين حرفين و5000 حرف.');
        $parentRaw = $this->string('parent_reply_id');
        $parentReplyId = $parentRaw === '' ? null : filter_var($parentRaw, FILTER_VALIDATE_INT);
        if ($parentRaw !== '' && (!$parentReplyId || $parentReplyId < 1 || Issue::replyIssueId((int) $parentReplyId) !== $id)) return $this->fail('/issues/' . $id, 'التعليق الذي ترد عليه غير صحيح.');
        try {
            $uploads = ContentEditorService::validateUploads($_FILES['attachments'] ?? null, $this->request->input('attachment_tokens', []));
        } catch (\DomainException) {
            return $this->fail('/issues/' . $id, 'المرفق غير صالح. استخدم صورة أو PDF حتى 8 ميجابايت.');
        }
        if (count($uploads) > 1) return $this->fail('/issues/' . $id . '#discussion', 'مسموح بإرفاق ملف واحد فقط مع كل تعليق.');
        try {
            $parentAuthorId = $parentReplyId ? Issue::replyAuthor((int) $parentReplyId) : null;
            $issue = Issue::find($id);
            if (!$issue) return $this->notFound();
            $replyTitle = $issue['content_type'] === 'help_request' ? 'تعليق جديد على طلب المساعدة' : 'تعليق جديد على مشاركتك';
            $created = (new ContentWriteService(Database::connection()))->createReply($id, (int) $user['id'], $body, $parentReplyId ? (int) $parentReplyId : null, $uploads);
            $replyId = $created['id'];
            $resolvedBody = $created['body'];
            if ($parentReplyId && $parentAuthorId) {
                NotificationService::notify($parentAuthorId, (int) $user['id'], $id, $replyId, 'reply_to_comment', 'رد جديد على تعليقك', $resolvedBody, '/issues/' . $id . '#reply-' . (int) $parentReplyId, 'reply-to-comment:' . $replyId);
                if ((int) $issue['user_id'] !== (int) $parentAuthorId) NotificationService::notify((int) $issue['user_id'], (int) $user['id'], $id, $replyId, 'new_reply', $replyTitle, $resolvedBody, '/issues/' . $id . '#discussion', 'new-reply:' . $replyId);
                foreach (Issue::followerIds($id) as $followerId) {
                    if ($followerId === (int) $user['id'] || $followerId === (int) $parentAuthorId || $followerId === (int) $issue['user_id']) continue;
                    NotificationService::notify(
                        $followerId, (int) $user['id'], $id, $replyId, 'followed_post_reply',
                        'رد جديد في منشور تتابعه', $resolvedBody,
                        '/issues/' . $id . '#reply-' . $replyId,
                        'followed-post-reply:' . $replyId . ':' . $followerId
                    );
                }
            } else {
                NotificationService::notifyIssueParticipants($id, (int) $user['id'], 'new_reply', $replyTitle, $resolvedBody, 'new-reply:' . $replyId);
            }
            $this->flash('success', 'تم نشر التعليق وحفظ المرفق.');
        } catch (\DomainException $error) {
            $message = $error->getMessage() === 'invalid_parent_reply' ? 'التعليق الذي ترد عليه لم يعد متاحًا.' : ($error->getMessage() === 'discussion_closed' ? 'المنشور غير متاح للتعليق.' : 'تعذر نشر التعليق أو حفظ المرفق.');
            $this->flash('error', $message);
        } catch (\Throwable $error) {
            App::logException('ERROR', 'issue.reply_publish_failed', $error, ['issue_id' => $id, 'user_id' => (int) $user['id']]);
            $this->flash('error', 'تعذر نشر التعليق بسبب خطأ داخلي.');
        }
        return $this->redirect('/issues/' . $id . '#discussion');
    }


    public function edit(int $id): Response
    {
        if (!Csrf::verify($this->request->input('_token'))) return $this->fail('/issues/' . $id . '/edit', 'انتهت صلاحية الصفحة. أعد المحاولة.');
        $user = AuthService::user();
        if (!$user) return $this->redirect('/login');
        if (!RateLimiter::allowForUser('issues.edit', (int) $user['id'], 10, 600, 30)) return $this->fail('/issues/' . $id . '/edit', 'عدد تعديلات المنشورات في فترة قصيرة تجاوز الحد المسموح.');
        $description = trim($this->string('description'));
        $measurements = trim($this->string('measurements'));
        $stepsText = trim($this->string('steps_text'));
        $steps = $stepsText === '' ? [] : (preg_split('/\R/u', $stepsText) ?: []);
        $steps = array_values(array_filter(array_map(static fn ($step): string => is_string($step) ? trim($step) : '', array_slice($steps, 0, 30)), static fn (string $step): bool => $step !== ''));
        if (mb_strlen($description) < 2 || mb_strlen($description) > 10000 || mb_strlen($measurements) > 5000) return $this->fail('/issues/' . $id . '/edit', 'اكتب وصفًا من حرفين إلى 10000 حرف.');
        foreach ($steps as $step) if (mb_strlen($step) > 100) return $this->fail('/issues/' . $id . '/edit', 'كل فحص يجب ألا يتجاوز 100 حرف.');
        try {
            $uploads = ContentEditorService::validateUploads($_FILES['attachments'] ?? null, $this->request->input('attachment_tokens', []));
            (new ContentWriteService(Database::connection()))->editIssue($id, (int) $user['id'], 'محتوى فني للمجتمع', $description, $measurements, $uploads, $steps);
            $this->flash('success', 'تم تحديث المنشور والفحوصات.');
        } catch (\DomainException) {
            $this->flash('error', 'لا تملك صلاحية تعديل المنشور أو أن أحد المرفقات غير صالح.');
        } catch (\Throwable $error) {
            App::logException('ERROR', 'issue.edit_failed', $error, ['issue_id' => $id, 'user_id' => (int) $user['id']]);
            $this->flash('error', 'تعذر حفظ التعديلات.');
        }
        return $this->redirect('/issues/' . $id);
    }


    public function vote(int $id): Response
    {
        $ajax = $this->string('_ajax') === '1';
        if (!Csrf::verify($this->request->input('_token'))) return $ajax ? Response::json(['ok' => false, 'message' => 'انتهت صلاحية الصفحة.'], 419) : $this->fail('/issues/' . $id, 'انتهت صلاحية الصفحة. أعد المحاولة.');
        $user = AuthService::user();
        if (!$user) return $ajax ? Response::json(['ok' => false, 'message' => 'سجل الدخول أولًا.'], 401) : $this->redirect('/login');
        if (!RateLimiter::allowForUser('issues.vote', (int) $user['id'], 40, 300, 120)) {
            return $ajax ? Response::json(['ok' => false, 'message' => 'وصلت للحد المسموح من الإعجابات.'], 429) : $this->fail('/issues/' . $id . '#discussion', 'وصلت للحد المسموح من الإعجابات في فترة قصيرة. حاول مرة أخرى لاحقًا.');
        }
        $replyId = filter_var($this->request->input('reply_id'), FILTER_VALIDATE_INT);
        if (!$replyId || $replyId < 1) return $ajax ? Response::json(['ok' => false, 'message' => 'الرد غير صحيح.'], 400) : $this->fail('/issues/' . $id, 'الرد غير صحيح.');
        try {
            $issue = Issue::find($id);
            if (!$issue) return $ajax ? Response::json(['ok' => false, 'message' => 'المنشور غير موجود.'], 404) : $this->notFound();
            if (Issue::replyIssueId((int) $replyId) !== $id) {
                return $ajax ? Response::json(['ok' => false, 'message' => 'الرد لا يتبع هذا المنشور.'], 404) : $this->fail('/issues/' . $id, 'الرد لا يتبع هذا المنشور.');
            }
            Issue::vote((int) $replyId, (int) $user['id']);
            if ($ajax) return Response::json(['ok' => true] + Issue::replyLikeState((int) $replyId, (int) $user['id']));
            $this->flash('success', 'تم تحديث الإعجاب.');
        } catch (\DomainException) {
            return $ajax ? Response::json(['ok' => false, 'message' => 'لا يمكنك الإعجاب بردك أو أن الرد غير متاح.'], 403) : $this->fail('/issues/' . $id, 'لا يمكنك الإعجاب بردك أو أن الرد غير متاح.');
        }
        return $this->redirect('/issues/' . $id . '#discussion');
    }

    public function setReplyOutcome(int $id, string $replyId): Response
    {
        if (!Csrf::verify($this->request->input('_token'))) return $this->fail('/issues/' . $id . '#discussion', 'انتهت صلاحية الصفحة. أعد المحاولة.');
        $user = AuthService::user();
        if (!$user) return $this->redirect('/login');
        $parsedReplyId = filter_var($replyId, FILTER_VALIDATE_INT);
        if (!$parsedReplyId || $parsedReplyId < 1 || Issue::replyIssueId((int) $parsedReplyId) !== $id) {
            return $this->fail('/issues/' . $id . '#discussion', 'التعليق غير صحيح أو لا يتبع هذا المنشور.');
        }
        $rawOutcome = $this->string('outcome');
        $outcome = $rawOutcome === '' ? null : $rawOutcome;
        if ($outcome !== null && !in_array($outcome, ['success', 'failed', 'irrelevant'], true)) {
            return $this->fail('/issues/' . $id . '#discussion', 'اختار حالة صحيحة للتعليق.');
        }
        try {
            Issue::setReplyOutcome($id, (int) $parsedReplyId, (int) $user['id'], $outcome);
            $this->flash('success', $outcome === null ? 'تم إلغاء تقييم التعليق.' : 'تم تحديث تقييم التعليق.');
        } catch (\DomainException) {
            $this->flash('error', 'تقييم التعليقات متاح لصاحب المنشور فقط.');
        }
        return $this->redirect('/issues/' . $id . '#reply-' . (int) $parsedReplyId);
    }

    public function accept(int $id): Response
    {
        if (!Csrf::verify($this->request->input('_token'))) return $this->fail('/issues/' . $id, 'انتهت صلاحية الصفحة. أعد المحاولة.');
        $user = AuthService::user();
        if (!$user) return $this->redirect('/login');
        $replyId = filter_var($this->request->input('reply_id'), FILTER_VALIDATE_INT);
        if (!$replyId || $replyId < 1) return $this->fail('/issues/' . $id, 'الرد غير صحيح.');
        try {
            Issue::accept($id, (int) $replyId, (int) $user['id']);
            $acceptedAuthorId = Issue::replyAuthor((int) $replyId);
            if ($acceptedAuthorId !== null) {
                NotificationService::notify(
                    $acceptedAuthorId, (int) $user['id'], $id, (int) $replyId,
                    'accepted_solution', 'تم اعتماد ردك كحل',
                    'اعتمد صاحب المنشور تعليقك كحل، وأصبح المنشور محلولًا.',
                    '/issues/' . $id . '#reply-' . (int) $replyId,
                    'accepted-solution:' . (int) $replyId . ':' . time()
                );
            }
            foreach (Issue::participantIds($id) as $recipientId) {
                if ($recipientId === (int) $user['id'] || $recipientId === $acceptedAuthorId) continue;
                NotificationService::notify(
                    $recipientId, (int) $user['id'], $id, (int) $replyId,
                    'status_changed', 'تم اعتماد الحل',
                    'اعتمد صاحب المنشور تعليقًا كحل نهائي.',
                    '/issues/' . $id,
                    'accepted-status:' . (int) $replyId . ':' . $recipientId . ':' . time()
                );
            }
            $this->flash('success', 'تم اعتماد التعليق كحل وأصبح المنشور محلولًا.');
        } catch (\DomainException) {
            $this->flash('error', 'اعتماد الحل متاح لصاحب المنشور فقط، ويجب أن يكون الرد تابعًا لنفس العطل.');
        }
        return $this->redirect('/issues/' . $id . '#discussion');
    }

    public function pinReply(int $id): Response
    {
        if (!Csrf::verify($this->request->input('_token'))) return $this->fail('/issues/' . $id . '#discussion', 'انتهت صلاحية الصفحة. أعد المحاولة.');
        $user = AuthService::user();
        if (!$user) return $this->redirect('/login');
        $rawReplyId = $this->string('reply_id');
        $replyId = $rawReplyId === '' ? null : filter_var($rawReplyId, FILTER_VALIDATE_INT);
        if ($rawReplyId !== '' && (!$replyId || $replyId < 1 || Issue::replyIssueId((int) $replyId) !== $id)) {
            return $this->fail('/issues/' . $id . '#discussion', 'التعليق المراد تثبيته غير صحيح.');
        }
        try {
            Issue::setPinnedReply($id, (int) $user['id'], $replyId ? (int) $replyId : null);
            $this->flash('success', $replyId ? 'تم تثبيت التعليق أعلى النقاش.' : 'تم إلغاء تثبيت التعليق.');
        } catch (\DomainException) {
            $this->flash('error', 'تثبيت التعليقات متاح لصاحب المنشور والإدارة فقط.');
        }
        return $this->redirect('/issues/' . $id . '#discussion');
    }

    public function reopen(int $id): Response
    {
        if (!Csrf::verify($this->request->input('_token'))) return $this->fail('/issues/' . $id, 'انتهت صلاحية الصفحة. أعد المحاولة.');
        $user = AuthService::user();
        if (!$user) return $this->redirect('/login');
        $reason = trim($this->string('reason'));
        if (mb_strlen($reason) > 1000) return $this->fail('/issues/' . $id, 'سبب إعادة الفتح طويل جدًا.');
        try {
            Issue::reopen($id, (int) $user['id'], $reason);
            NotificationService::notifyIssueParticipants(
                $id, (int) $user['id'], 'status_changed', 'تمت إعادة فتح المشكلة',
                $reason !== '' ? $reason : 'أعاد صاحب المنشور فتح المشكلة لمتابعة التشخيص.',
                'issue-reopened:' . $id . ':' . time()
            );
            $this->flash('success', 'تمت إعادة فتح المشكلة وأصبحت قيد المتابعة.');
        } catch (\DomainException) {
            $this->flash('error', 'إعادة الفتح متاحة لصاحب المنشور بعد اعتماد الحل فقط.');
        }
        return $this->redirect('/issues/' . $id);
    }

    public function close(int $id): Response
    {
        if (!Csrf::verify($this->request->input('_token'))) return $this->fail('/issues/' . $id, 'انتهت صلاحية الصفحة. أعد المحاولة.');
        $user = AuthService::user();
        if (!$user) return $this->redirect('/login');
        $outcome = $this->string('outcome');
        if (!in_array($outcome, ['success', 'failure'], true)) return $this->fail('/issues/' . $id, 'اختار نتيجة إنهاء النقاش.');
        $repaired = $outcome === 'success';
        $text = trim($this->string('outcome_text'));
        if ($text === '' || mb_strlen($text) > 5000) return $this->fail('/issues/' . $id, $repaired ? 'اكتب وصف الحل قبل إنهاء النقاش.' : 'اكتب سبب تعثر الإصلاح قبل أرشفة المنشور.');
        try {
            Issue::closeWithResult($id, (int) $user['id'], $repaired, $text, '', null);
            NotificationService::notifyIssueParticipants($id, (int) $user['id'], 'status_changed', $repaired ? 'تم حل المنشور' : 'تمت أرشفة المنشور', $repaired ? 'وثّق صاحب المنشور نجاح الإصلاح.' : 'وثّق صاحب المنشور تعثر الإصلاح وأرشف المنشور.', ($repaired ? 'issue-resolved:' : 'issue-archived:') . $id . ':' . time());
            $this->flash('success', $repaired ? 'تم حفظ الحل وإغلاق حالة المنشور كمحلول.' : 'تم حفظ سبب التعثر وأرشفة المنشور.');
        } catch (\DomainException) {
            $this->flash('error', 'لا يمكن إنهاء هذا المنشور. تأكد أنك صاحبه وأنه ما زال مفتوحًا.');
        }
        return $this->redirect('/issues/' . $id);
    }


    private function privateFileResponse(string $storedPath, string $filename, array $allowedMimes): Response
    {
        $privateRoot = realpath(App::root('storage/private'));
        if ($privateRoot === false) return $this->notFound();

        $storedPath = str_replace('\\', '/', $storedPath);
        $storedPath = ltrim($storedPath, '/');
        if (str_starts_with($storedPath, 'storage/private/')) {
            $storedPath = substr($storedPath, strlen('storage/private/'));
        }
        if ($storedPath === '' || str_contains($storedPath, '..')) return $this->notFound();

        $target = realpath($privateRoot . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $storedPath));
        if ($target === false || !str_starts_with($target, $privateRoot . DIRECTORY_SEPARATOR) || !is_file($target)) {
            return $this->notFound();
        }

        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($target) ?: 'application/octet-stream';
        if (!in_array($mime, $allowedMimes, true)) return $this->notFound();

        $size = (int) filesize($target);
        $start = 0;
        $end = max(0, $size - 1);
        $status = 200;
        $headers = [];
        $range = $_SERVER['HTTP_RANGE'] ?? '';
        if (is_string($range) && preg_match('/^bytes=(\\d*)-(\\d*)$/', trim($range), $match) && $size > 0) {
            if ($match[1] === '' && $match[2] !== '') {
                $suffix = (int) $match[2];
                $start = max(0, $size - $suffix);
            } else {
                $start = (int) $match[1];
                if ($match[2] !== '') $end = min($end, (int) $match[2]);
            }
            if ($start > $end || $start >= $size) {
                return new Response('', 416, [
                    'Content-Range' => 'bytes */' . $size,
                    'Cache-Control' => 'private, no-store',
                ]);
            }
            $status = 206;
            $headers['Content-Range'] = 'bytes ' . $start . '-' . $end . '/' . $size;
        }

        $length = $size > 0 ? $end - $start + 1 : 0;
        $headers += [
            'Content-Type' => $mime,
            'Content-Length' => (string) $length,
            'Content-Disposition' => 'inline; filename="' . preg_replace('/[^a-zA-Z0-9._-]/', '', $filename) . '"',
            'Cache-Control' => 'private, no-store, max-age=0',
            'X-Content-Type-Options' => 'nosniff',
            'Accept-Ranges' => 'bytes',
        ];
        return Response::streamFile($target, $start, $length, $status, $headers);
    }

    private function string(string $key): string
    {
        $value = $this->request->input($key);
        return is_string($value) ? $value : '';
    }

    private function fail(string $path, string $message): Response
    {
        $this->flash('error', $message);
        return $this->redirect($path);
    }
}
