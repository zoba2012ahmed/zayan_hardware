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
        if (!AuthService::user()) return $this->redirect('/login');
        $attachment = Issue::attachmentById($id);
        if (!$attachment) return $this->notFound();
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
        if (!$this->request->isPost()) return $this->renderComposer($user);
        if (!Csrf::verify($this->request->input('_token'))) return $this->fail('/issues/create', 'انتهت صلاحية الصفحة. حدّث الصفحة وحاول مرة أخرى.', false);
        if (!$this->consumeComposerToken()) return $this->fail('/issues/create', 'تم استلام طلب النشر بالفعل أو انتهت صلاحيته. راجع المنشورات قبل إعادة المحاولة.');
        if (!RateLimiter::allowForUser('issues.create', (int) $user['id'], 5, 600, 25)) return $this->fail('/issues/create', 'عدد المنشورات في فترة قصيرة تجاوز الحد المسموح. انتظر قليلًا ثم حاول مرة أخرى.');

        $type = $this->string('content_type');
        $description = trim($this->string('description'));
        $deviceModel = trim($this->string('device_model'));
        if (!in_array($type, ['help_request', 'knowledge_share'], true)) return $this->fail('/issues/create', 'اختار نوع المنشور.');
        if (mb_strlen($description) < 10 || mb_strlen($description) > 10000 || mb_strlen($deviceModel) > 120) return $this->fail('/issues/create', 'اكتب شرحًا من 10 إلى 10000 حرف، وتأكد أن بيانات الجهاز لا تتجاوز 120 حرفًا.');

        $steps = $this->request->input('steps', []);
        if (!is_array($steps)) return $this->fail('/issues/create', 'بيانات الخطوات غير صحيحة. حدّث الصفحة وحاول مرة أخرى.');
        if (count($steps) > 30) return $this->fail('/issues/create', 'الحد الأقصى 30 خطوة أو فحصًا.');
        $steps = array_values(array_filter(array_map(static fn ($step): string => is_string($step) ? trim($step) : '', $steps), static fn (string $step): bool => $step !== ''));
        foreach ($steps as $step) if (mb_strlen($step) > 2000) return $this->fail('/issues/create', 'كل خطوة يجب ألا تتجاوز 2000 حرفًا.');
        if ($type === 'knowledge_share') { $deviceModel = ''; $steps = []; }

        try {
            $uploads = ContentEditorService::validateUploads($_FILES['attachments'] ?? null, []);
            foreach ($uploads as $upload) if (!str_starts_with((string) ($upload['mime'] ?? ''), 'image/')) throw new \DomainException('image_only');
        } catch (\DomainException $error) {
            $message = match ($error->getMessage()) {
                'too_many_uploads' => 'الحد الأقصى 8 صور للمنشور الواحد.',
                'invalid_upload_size' => 'إحدى الصور غير صالحة أو أكبر من 8 ميجابايت.',
                'invalid_image_dimensions' => 'أبعاد إحدى الصور كبيرة جدًا.',
                'duplicate_upload' => 'لا يمكن إرفاق الصورة نفسها أكثر من مرة.',
                'image_only', 'invalid_upload_type' => 'المسموح به صور JPG أو PNG أو WEBP أو GIF فقط.',
                default => 'تعذر قراءة الصور. اختار الصور مرة أخرى.',
            };
            return $this->fail('/issues/create', $message);
        }

        $firstSentence = preg_split('/[.!?؟\n]+/u', $description, 2)[0] ?? $description;
        $title = trim(mb_substr($firstSentence, 0, 180));
        if (mb_strlen($title) < 5) $title = trim(mb_substr($description, 0, 180));

        try {
            $issueId = (new ContentWriteService(Database::connection()))->createIssue(
                (int) $user['id'], $type, $title, $deviceModel !== '' ? $deviceModel : null,
                null, $description, '', $uploads, $steps
            );
            $this->flash('success', 'تم نشر المنشور وحفظ الصور بنجاح.');
            return $this->redirect('/issues/' . $issueId);
        } catch (\DomainException $error) {
            App::logException('ERROR', 'issue.publish_failed', $error, ['user_id' => (int) $user['id']]);
            return $this->fail('/issues/create', 'تعذر حفظ المنشور أو إحدى الصور. لم يتم اعتماد العملية؛ حاول مرة أخرى.');
        } catch (\Throwable $error) {
            App::logException('ERROR', 'issue.publish_failed', $error, ['user_id' => (int) $user['id']]);
            return $this->fail('/issues/create', 'تعذر نشر المنشور بسبب خطأ داخلي.');
        }
    }

    private function renderComposer(array $user, ?array $issue = null): Response
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            $_SESSION['post_composer_token'] = bin2hex(random_bytes(32));
            $oldInput = $_SESSION['_old_post_composer'] ?? [];
            unset($_SESSION['_old_post_composer']);
        } else {
            $oldInput = [];
        }
        if (!is_array($oldInput)) $oldInput = [];
        if ($issue !== null) { $oldInput = []; unset($_SESSION['_old_post_composer']); }

        return $this->view('issues/create', [
            'title' => $issue ? 'تعديل المنشور' : 'إنشاء منشور',
            'active' => $issue ? 'home' : 'add',
            'currentUser' => $user,
            'oldInput' => $oldInput,
            'composerToken' => (string) ($_SESSION['post_composer_token'] ?? ''),
            'isEditing' => $issue !== null,
            'issue' => $issue,
            'likeState' => Issue::likeState($id, (int) $user['id']),
            'attachments' => $issue ? Issue::attachments((int) $issue['id']) : [],
        ]);
    }

    private function consumeComposerToken(): bool
    {
        if (session_status() !== PHP_SESSION_ACTIVE) return false;
        $expected = $_SESSION['post_composer_token'] ?? '';
        $provided = $this->string('composer_token');
        unset($_SESSION['post_composer_token']);

        return is_string($expected) && $expected !== ''
            && $provided !== ''
            && hash_equals($expected, $provided);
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

    public function show(int $id): Response
    {
        $user = AuthService::user();
        if (!$user) return $this->redirect('/login');

        $issue = Issue::find($id);
        if (!$issue) return $this->notFound();
        $sort = $this->request->query['sort'] ?? 'relevant';
        $sort = is_string($sort) && in_array($sort, ['relevant', 'experts', 'reputation', 'helpful', 'newest'], true) ? $sort : 'relevant';
        $isOwner = (int) $user['id'] === (int) $issue['user_id'];

        return $this->view('issues/show', [
            'title' => $issue['title'],
            'active' => 'home',
            'issue' => $issue,
            'replies' => Issue::replies($id, $sort),
            'attachments' => Issue::attachments($id),
            'diagnosticUpdates' => Issue::diagnosticUpdates($id),
            'history' => $isOwner ? Issue::history($id) : [],
            'sort' => $sort,
            'isOwner' => $isOwner,
            'currentUser' => $user,
        ]);
    }

    public function diagnosticUpdate(int $id): Response
    {
        if (!Csrf::verify($this->request->input('_token'))) return $this->fail('/issues/' . $id, 'انتهت صلاحية الصفحة. أعد المحاولة.');
        $user = AuthService::user();
        if (!$user) return $this->redirect('/login');
        if (!RateLimiter::allowForUser('issues.diagnostic', (int) $user['id'], 8, 600, 30)) {
            return $this->fail('/issues/' . $id, 'أضفت تحديثات تشخيص كثيرة في وقت قصير. انتظر قليلًا ثم حاول مرة أخرى.');
        }
        $body = trim($this->string('body'));
        if (mb_strlen($body) < 3 || mb_strlen($body) > 5000) {
            return $this->fail('/issues/' . $id, 'تحديث التشخيص يجب أن يكون بين 3 و5000 حرف.');
        }
        try {
            $uploads = ContentEditorService::validateUploads($_FILES['attachments'] ?? null, $this->request->input('attachment_tokens', []));
        } catch (\DomainException $e) {
            return $this->fail('/issues/' . $id, 'راجع المرفقات: الحد الأقصى 8 ملفات صور أو PDF، كل ملف حتى 8 ميجابايت.');
        }
        try {
            $created = (new ContentWriteService(Database::connection()))->createDiagnosticUpdate(
                $id,
                (int) $user['id'],
                $body,
                $uploads
            );
            $updateId = $created['id'];
            $resolvedBody = $created['body'];
            NotificationService::notifyIssueParticipants(
                $id, (int) $user['id'], 'diagnostic_update', 'تحديث جديد للتشخيص',
                $resolvedBody, 'diagnostic-update:' . $updateId
            );
            $this->flash('success', 'تمت إضافة تحديث التشخيص وحفظ جميع مرفقاته.');
        } catch (\DomainException $error) {
            $message = match ($error->getMessage()) {
                'not_owner_or_closed' => 'تحديث التشخيص متاح لصاحب طلب المساعدة فقط ما دام الطلب غير مغلق.',
                'diagnostic_only_for_help_request' => 'تحديثات التشخيص مخصصة لطلبات المساعدة الفنية فقط.',
                'media_move_failed', 'storage_unavailable' => 'تعذر حفظ أحد المرفقات؛ لم يتم نشر التحديث حتى لا يظهر ناقصًا.',
                default => 'تعذر حفظ تحديث التشخيص. لم يتم اعتماد أي جزء من العملية.',
            };
            App::logException('WARNING', 'issue.diagnostic_publish_failed', $error, [
                'issue_id' => $id,
                'user_id' => (int) $user['id'],
            ]);
            $this->flash('error', $message);
        } catch (\Throwable $error) {
            App::logException('ERROR', 'issue.diagnostic_publish_failed', $error, [
                'issue_id' => $id,
                'user_id' => (int) $user['id'],
            ]);
            $this->flash('error', 'حدث خطأ داخلي. لم يتم اعتماد تحديث التشخيص أو مرفقاته.');
        }
        return $this->redirect('/issues/' . $id . '#diagnostic-updates');
    }

    public function editDiagnosticUpdate(int $id, string $updateId): Response
    {
        if (!Csrf::verify($this->request->input('_token'))) return $this->fail('/issues/' . $id, 'انتهت صلاحية الصفحة. أعد المحاولة.');
        $user = AuthService::user();
        if (!$user) return $this->redirect('/login');
        $parsedId = filter_var($updateId, FILTER_VALIDATE_INT);
        if (!$parsedId || $parsedId < 1) return $this->fail('/issues/' . $id . '#diagnostic-updates', 'تحديث التشخيص غير صحيح.');
        if (!RateLimiter::allowForUser('issues.diagnostic', (int) $user['id'], 8, 600, 30)) {
            return $this->fail('/issues/' . $id . '#diagnostic-updates', 'أضفت تحديثات تشخيص كثيرة في وقت قصير. انتظر قليلًا ثم حاول مرة أخرى.');
        }
        $body = trim($this->string('body'));
        if (mb_strlen($body) < 3 || mb_strlen($body) > 5000) {
            return $this->fail('/issues/' . $id . '#diagnostic-updates', 'راجع نص تحديث التشخيص.');
        }
        try {
            $uploads = ContentEditorService::validateUploads($_FILES['attachments'] ?? null, $this->request->input('attachment_tokens', []));
        } catch (\DomainException) {
            return $this->fail('/issues/' . $id . '#diagnostic-updates', 'راجع المرفقات وحاول مرة أخرى.');
        }
        try {
            $updated = (new ContentWriteService(Database::connection()))->editDiagnosticUpdate(
                $id,
                (int) $parsedId,
                (int) $user['id'],
                $body,
                $uploads
            );
            NotificationService::notifyIssueParticipants(
                $id, (int) $user['id'], 'diagnostic_update', 'تم تعديل تحديث التشخيص',
                $updated['body'], 'diagnostic-update-edited:' . (int) $parsedId . ':' . time()
            );
            $this->flash('success', 'تم تعديل التحديث وحفظ النسخة السابقة وجميع المرفقات.');
        } catch (\DomainException $error) {
            $message = match ($error->getMessage()) {
                'diagnostic_update_not_editable' => 'يمكن لصاحب طلب المساعدة تعديل تحديثاته فقط أثناء استمرار الطلب.',
                'media_move_failed', 'storage_unavailable' => 'تعذر حفظ أحد المرفقات؛ لم يتم اعتماد التعديل.',
                default => 'تعذر تعديل تحديث التشخيص. لم يتم اعتماد أي جزء من العملية.',
            };
            App::logException('WARNING', 'issue.diagnostic_edit_failed', $error, [
                'issue_id' => $id,
                'diagnostic_update_id' => (int) $parsedId,
                'user_id' => (int) $user['id'],
            ]);
            $this->flash('error', $message);
        } catch (\Throwable $error) {
            App::logException('ERROR', 'issue.diagnostic_edit_failed', $error, [
                'issue_id' => $id,
                'diagnostic_update_id' => (int) $parsedId,
                'user_id' => (int) $user['id'],
            ]);
            $this->flash('error', 'حدث خطأ داخلي. لم يتم اعتماد تعديل التشخيص أو مرفقاته.');
        }
        return $this->redirect('/issues/' . $id . '#diagnostic-updates');
    }
    public function deleteDiagnosticUpdate(int $id, string $updateId): Response
    {
        if (!Csrf::verify($this->request->input('_token'))) return $this->fail('/issues/' . $id, 'انتهت صلاحية الصفحة. أعد المحاولة.');
        $user = AuthService::user();
        if (!$user) return $this->redirect('/login');
        $parsedId = filter_var($updateId, FILTER_VALIDATE_INT);
        if (!$parsedId || $parsedId < 1) return $this->fail('/issues/' . $id, 'تحديث التشخيص غير صحيح.');
        try {
            Issue::deleteDiagnosticUpdate($id, (int) $parsedId, (int) $user['id']);
            ContentEditorService::pruneUnusedInlineMedia($id);
            NotificationService::notifyIssueParticipants(
                $id, (int) $user['id'], 'diagnostic_update', 'تم تحديث سجل التشخيص',
                'حذف صاحب الطلب أحد تحديثات التشخيص.', 'diagnostic-update-deleted:' . (int) $parsedId
            );
            $this->flash('success', 'تم حذف تحديث التشخيص من العرض مع الاحتفاظ بسجل التعديلات.');
        } catch (\DomainException) {
            $this->flash('error', 'يمكن لصاحب طلب المساعدة حذف تحديثاته فقط أثناء استمرار الطلب.');
        }
        return $this->redirect('/issues/' . $id . '#diagnostic-updates');
    }

    public function confirmRepair(int $id): Response
    {
        if (!Csrf::verify($this->request->input('_token'))) return $this->fail('/issues/' . $id, 'انتهت صلاحية الصفحة. أعد المحاولة.');
        $user = AuthService::user();
        if (!$user) return $this->redirect('/login');
        $cause = trim($this->string('final_cause'));
        $action = trim($this->string('repair_action'));
        if (mb_strlen($cause) < 10 || mb_strlen($cause) > 5000 || mb_strlen($action) < 5 || mb_strlen($action) > 5000) {
            return $this->fail('/issues/' . $id, 'اكتب السبب النهائي للعطل وإجراء الإصلاح قبل تأكيد نجاحه.');
        }
        try {
            Issue::confirmRepair($id, (int) $user['id'], $cause, $action);
            NotificationService::notifyIssueParticipants(
                $id, (int) $user['id'], 'repair_confirmed', 'تم تأكيد نجاح الإصلاح',
                'أكد صاحب الطلب نجاح الإصلاح، وأُغلق طلب المساعدة.', 'repair-confirmed:' . $id . ':' . time()
            );
            $this->flash('success', 'أكدت نجاح الإصلاح. أُغلق الطلب بعد اعتماد الرد وتسجيل النتيجة للمراجعة.');
        } catch (\DomainException) {
            $this->flash('error', 'لا يمكن تأكيد الإصلاح إلا لصاحب الطلب بعد اعتماد رد صالح.');
        }
        return $this->redirect('/issues/' . $id);
    }

    public function rejectRepairConfirmation(int $id): Response
    {
        if (!Csrf::verify($this->request->input('_token'))) return $this->fail('/issues/' . $id, 'انتهت صلاحية الصفحة. أعد المحاولة.');
        $user = AuthService::user();
        if (!$user) return $this->redirect('/login');
        $reason = trim($this->string('reason'));
        if (mb_strlen($reason) > 2000) return $this->fail('/issues/' . $id, 'سبب عدم نجاح الإصلاح أطول من المسموح.');
        try {
            Issue::rejectRepairConfirmation($id, (int) $user['id'], $reason);
            NotificationService::notifyIssueParticipants(
                $id, (int) $user['id'], 'status_changed', 'الطلب رجع للتشخيص',
                $reason !== '' ? $reason : 'صاحب الطلب أكد أن الإصلاح لم ينجح بعد.', 'repair-rejected:' . $id . ':' . time()
            );
            $this->flash('info', 'رجع الطلب إلى قيد التشخيص، ويمكنك إضافة قياسات وتجارب جديدة.');
        } catch (\DomainException) {
            $this->flash('error', 'لا يمكن رفض التأكيد إلا لصاحب الطلب عندما يكون بانتظار تأكيد الإصلاح.');
        }
        return $this->redirect('/issues/' . $id . '#diagnostic-updates');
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
            return $this->fail('/issues/' . $id, 'راجع المرفقات وحاول مرة أخرى.');
        }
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
        if (!RateLimiter::allowForUser('issues.reply', (int) $user['id'], 15, 300, 60)) {
            return $this->fail('/issues/' . $id . '#discussion', 'عدد الردود في فترة قصيرة تجاوز الحد المسموح. انتظر قليلًا ثم حاول مرة أخرى.');
        }
        $body = trim($this->string('body'));
        if (mb_strlen($body) < 2 || mb_strlen($body) > 5000) return $this->fail('/issues/' . $id, 'الرد يجب أن يكون بين حرفين و5000 حرف.');
        $parentRaw = $this->string('parent_reply_id');
        $parentReplyId = $parentRaw === '' ? null : filter_var($parentRaw, FILTER_VALIDATE_INT);
        if ($parentRaw !== '' && (!$parentReplyId || $parentReplyId < 1 || Issue::replyIssueId((int) $parentReplyId) !== $id)) {
            return $this->fail('/issues/' . $id, 'التعليق الذي تحاول الرد عليه غير صحيح.');
        }
        try {
            $uploads = ContentEditorService::validateUploads($_FILES['attachments'] ?? null, $this->request->input('attachment_tokens', []));
        } catch (\DomainException) {
            return $this->fail('/issues/' . $id, 'راجع المرفقات وحاول مرة أخرى.');
        }
        try {
            $parentAuthorId = $parentReplyId ? Issue::replyAuthor((int) $parentReplyId) : null;
            // Resolve notification context before the content transaction commits;
            // a later read failure must not make a saved reply look unpublished.
            $issue = Issue::find($id);
            $replyTitle = $issue && $issue['content_type'] === 'help_request' ? 'رد جديد على طلب المساعدة' : 'تعليق جديد على مشاركتك';
            $outcomeStatus = $this->string('outcome_status');
            $allowedOutcomes = ['error_found', 'not_solved', 'solution_worked', 'not_tested'];
            if (!$issue || $issue['content_type'] !== 'help_request' || !in_array($outcomeStatus, $allowedOutcomes, true)) {
                $outcomeStatus = 'not_tested';
            }
            $created = (new ContentWriteService(Database::connection()))->createReply(
                $id,
                (int) $user['id'],
                $body,
                $parentReplyId ? (int) $parentReplyId : null,
                $uploads,
                $outcomeStatus
            );
            $replyId = $created['id'];
            $resolvedBody = $created['body'];

            if ($parentReplyId && $parentAuthorId) {
                NotificationService::notify(
                    $parentAuthorId, (int) $user['id'], $id, $replyId, 'reply_to_comment',
                    'رد جديد على تعليقك', $resolvedBody,
                    '/issues/' . $id . '#reply-' . (int) $parentReplyId,
                    'reply-to-comment:' . $replyId
                );
                if ($issue && (int) $issue['user_id'] !== (int) $parentAuthorId) NotificationService::notify(
                    (int) $issue['user_id'], (int) $user['id'], $id, $replyId, 'new_reply',
                    $replyTitle, $resolvedBody, '/issues/' . $id . '#discussion',
                    'new-reply:' . $replyId
                );
            } else {
                NotificationService::notifyIssueParticipants(
                    $id, (int) $user['id'], 'new_reply', $replyTitle,
                    $resolvedBody, 'new-reply:' . $replyId
                );
            }
            $this->flash('success', 'تم نشر ردك الفني وحفظ جميع مرفقاته بنجاح.');
        } catch (\DomainException $error) {
            $message = match ($error->getMessage()) {
                'invalid_parent_reply' => 'التعليق الذي ترد عليه لم يعد متاحًا.',
                'discussion_closed' => 'النقاش مغلق أو لم يعد متاحًا للرد.',
                'media_move_failed', 'storage_unavailable' => 'تعذر حفظ أحد المرفقات؛ لم يتم نشر الرد حتى لا يظهر ناقصًا. حاول رفع الملفات مرة أخرى.',
                default => 'تعذر نشر الرد. لم يتم اعتماد أي جزء من العملية.',
            };
            App::logException('WARNING', 'issue.reply_publish_failed', $error, [
                'issue_id' => $id,
                'user_id' => (int) $user['id'],
            ]);
            $this->flash('error', $message);
        } catch (\Throwable $error) {
            App::logException('ERROR', 'issue.reply_publish_failed', $error, [
                'issue_id' => $id,
                'user_id' => (int) $user['id'],
            ]);
            $this->flash('error', 'تعذر نشر الرد بسبب خطأ داخلي. لم يتم اعتماد أي جزء من العملية.');
        }
        return $this->redirect('/issues/' . $id . '#discussion');
    }

    public function edit(int $id): Response
    {
        $user = AuthService::user();
        if (!$user) return $this->redirect('/login');
        $issue = Issue::find($id);
        if (!$issue || (int) $issue['user_id'] !== (int) $user['id'] || !empty($issue['paused_at'])
            || !in_array($issue['status'], ['open', 'in_progress'], true)) {
            return $this->fail('/issues/' . $id, 'لا تملك صلاحية تعديل هذا المنشور أو أن النقاش مغلق.');
        }
        if (!$this->request->isPost()) return $this->renderComposer($user, $issue);
        if (!Csrf::verify($this->request->input('_token'))) return $this->fail('/issues/' . $id, 'انتهت صلاحية الصفحة. أعد المحاولة.');
        if (!RateLimiter::allowForUser('issues.edit', (int) $user['id'], 10, 600, 30)) {
            return $this->fail('/issues/' . $id, 'عدد تعديلات المنشورات في فترة قصيرة تجاوز الحد المسموح. انتظر قليلًا ثم حاول مرة أخرى.');
        }

        $type = $this->string('content_type');
        $description = trim($this->string('description'));
        $deviceModel = trim($this->string('device_model'));
        $steps = $this->request->input('steps', []);
        if (!in_array($type, ['help_request', 'knowledge_share'], true)
            || mb_strlen($description) < 10 || mb_strlen($description) > 10000
            || mb_strlen($deviceModel) > 120 || !is_array($steps) || count($steps) > 30) {
            return $this->fail('/issues/' . $id, 'راجع نوع المنشور والنص وبيانات الجهاز والخطوات.');
        }
        $steps = array_values(array_filter(
            array_map(static fn ($step): string => is_string($step) ? trim($step) : '', $steps),
            static fn (string $step): bool => $step !== ''
        ));
        foreach ($steps as $step) {
            if (mb_strlen($step) > 2000) return $this->fail('/issues/' . $id, 'كل خطوة يجب ألا تتجاوز 2000 حرف.');
        }
        if ($type === 'knowledge_share') { $deviceModel = ''; $steps = []; }

        try {
            $uploads = ContentEditorService::validateUploads($_FILES['attachments'] ?? null, []);
            foreach ($uploads as $upload) {
                if (!str_starts_with((string) ($upload['mime'] ?? ''), 'image/')) throw new \DomainException('image_only');
            }
            if (count(Issue::attachments($id)) + count($uploads) > 8) throw new \DomainException('too_many_uploads');
        } catch (\DomainException) {
            return $this->fail('/issues/' . $id, 'الحد الأقصى 8 مرفقات إجمالًا. المرفقات الحالية محفوظة.');
        }

        $firstSentence = preg_split('/[.!?؟\n]+/u', $description, 2)[0] ?? $description;
        $title = trim(mb_substr($firstSentence, 0, 180));
        if (mb_strlen($title) < 5) $title = trim(mb_substr($description, 0, 180));
        try {
            (new ContentWriteService(Database::connection()))->editIssue(
                $id, (int) $user['id'], $type, $title, $description, $deviceModel, $steps, $uploads
            );
            $this->flash('success', 'تم تحديث المنشور وحفظ النسخة السابقة والمرفقات الحالية والجديدة.');
            return $this->redirect('/issues/' . $id);
        } catch (\DomainException $error) {
            App::logException('WARNING', 'issue.edit_failed', $error, ['issue_id' => $id, 'user_id' => (int) $user['id']]);
            $this->flash('error', 'تعذر تعديل المنشور. لم يتم اعتماد أي جزء من العملية.');
        } catch (\Throwable $error) {
            App::logException('ERROR', 'issue.edit_failed', $error, ['issue_id' => $id, 'user_id' => (int) $user['id']]);
            $this->flash('error', 'حدث خطأ داخلي. لم يتم اعتماد التعديل أو مرفقاته.');
        }
        return $this->redirect('/issues/' . $id . '/edit');
    }
    public function setReplyOutcome(int $id, int $replyId): Response
    {
        $user = AuthService::user();
        if (!$user) return $this->redirect('/login');
        if (!Csrf::verify($this->request->input('_token'))) return $this->fail('/issues/' . $id, 'انتهت صلاحية الصفحة. أعد المحاولة.');
        if (!RateLimiter::allowForUser('issues.reply-outcome', (int) $user['id'], 20, 600, 40)) return $this->fail('/issues/' . $id, 'حاول مرة أخرى بعد قليل.');
        $outcome = $this->string('outcome_status');
        try {
            Issue::setReplyOutcome($id, $replyId, (int) $user['id'], $outcome);
            $this->flash('success', 'تم تحديث نتيجة تجربة الرد. تأكيد نجاح الإصلاح يظل إجراءً منفصلًا لصاحب المنشور.');
        } catch (\DomainException $error) {
            $message = $error->getMessage() === 'solution_must_be_accepted_first'
                ? 'اعتمد الرد كحل أولًا قبل تسجيل نجاح التجربة.'
                : 'لا يمكنك تغيير نتيجة هذا الرد.';
            $this->flash('error', $message);
        }
        return $this->redirect('/issues/' . $id . '#reply-' . $replyId);
    }

    public function like(int $id): Response
    {
        $user = AuthService::user();
        if (!$user) return $this->redirect('/login');
        if (!Csrf::verify($this->request->input('_token'))) return $this->fail('/issues/' . $id, 'انتهت صلاحية الصفحة. أعد المحاولة.');
        if (!RateLimiter::allowForUser('issues.like', (int) $user['id'], 30, 300, 100)) return $this->fail('/issues/' . $id, 'عدد الإعجابات في فترة قصيرة تجاوز الحد المسموح.');
        try {
            Issue::toggleLike($id, (int) $user['id']);
        } catch (\DomainException) {
            $this->flash('error', 'لا يمكن الإعجاب بهذا المنشور.');
        }
        return $this->redirect('/issues/' . $id);
    }

    public function vote(int $id): Response
    {
        if (!Csrf::verify($this->request->input('_token'))) return $this->fail('/issues/' . $id, 'انتهت صلاحية الصفحة. أعد المحاولة.');
        $user = AuthService::user();
        if (!$user) return $this->redirect('/login');
        if (!RateLimiter::allowForUser('issues.vote', (int) $user['id'], 40, 300, 120)) {
            return $this->fail('/issues/' . $id . '#discussion', 'وصلت للحد المسموح من تقييم الردود في فترة قصيرة. حاول مرة أخرى لاحقًا.');
        }
        $replyId = filter_var($this->request->input('reply_id'), FILTER_VALIDATE_INT);
        if (!$replyId || $replyId < 1) return $this->fail('/issues/' . $id, 'الرد غير صحيح.');
        try {
            $issue = Issue::find($id);
            if (!$issue) return $this->notFound();
            if (Issue::replyIssueId((int) $replyId) !== $id) {
                return $this->fail('/issues/' . $id, 'الرد لا يتبع هذا المنشور.');
            }
            Issue::vote((int) $replyId, (int) $user['id']);
            $this->flash('success', 'تم تحديث تقييم الإفادة.');
        } catch (\DomainException) {
            $this->flash('error', 'لا يمكنك تقييم ردك أو أن الرد غير متاح.');
        }
        return $this->redirect('/issues/' . $id . '#discussion');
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
                    'اعتمد صاحب طلب المساعدة ردك كحل مقترح، والطلب بانتظار تأكيد نجاح الإصلاح.',
                    '/issues/' . $id . '#reply-' . (int) $replyId,
                    'accepted-solution:' . (int) $replyId . ':' . time()
                );
            }
            foreach (Issue::participantIds($id) as $recipientId) {
                if ($recipientId === (int) $user['id'] || $recipientId === $acceptedAuthorId) continue;
                NotificationService::notify(
                    $recipientId, (int) $user['id'], $id, (int) $replyId,
                    'status_changed', 'تم اعتماد حل مقترح',
                    'اختار صاحب الطلب ردًا كحل مقترح. الطلب الآن بانتظار تأكيد نجاح الإصلاح.',
                    '/issues/' . $id,
                    'accepted-status:' . (int) $replyId . ':' . $recipientId . ':' . time()
                );
            }
            $this->flash('success', 'تم اعتماد الحل نهائيًا وإضافة نقطة لصاحب الرد. تأكيد نجاح الإصلاح خطوة منفصلة.');
        } catch (\DomainException) {
            $this->flash('error', 'اعتماد الحل متاح لصاحب المنشور فقط، ويجب أن يكون الرد تابعًا لنفس العطل.');
        }
        return $this->redirect('/issues/' . $id . '#discussion');
    }

    public function close(int $id): Response
    {
        if (!Csrf::verify($this->request->input('_token'))) return $this->fail('/issues/' . $id, 'انتهت صلاحية الصفحة. أعد المحاولة.');
        $user = AuthService::user();
        if (!$user) return $this->redirect('/login');
        $repaired = $this->string('was_repaired') === '1';
        if ($repaired) return $this->fail('/issues/' . $id, 'لا يمكن تسجيل الإصلاح كمنتهٍ إلا بعد اعتماد رد فني وتأكيد نجاح الإصلاح.');
        $cause = trim($this->string('final_cause'));
        $action = trim($this->string('repair_action'));
        $replyRaw = $this->string('helpful_reply_id');
        $replyId = $replyRaw === '' ? null : filter_var($replyRaw, FILTER_VALIDATE_INT);
        if (mb_strlen($cause) < 10 || mb_strlen($cause) > 5000 || ($repaired && (mb_strlen($action) < 5 || mb_strlen($action) > 5000)) || ($replyRaw !== '' && (!$replyId || $replyId < 1))) {
            return $this->fail('/issues/' . $id, 'اكتب سبب العطل النهائي، وأضف إجراء الإصلاح إذا تم إصلاحه.');
        }
        try {
            Issue::closeWithResult($id, (int) $user['id'], $repaired, $cause, $action, $replyId ? (int) $replyId : null);
            NotificationService::notifyIssueParticipants(
                $id, (int) $user['id'], 'status_changed', 'أُغلق طلب المساعدة دون حل',
                'سجّل صاحب الطلب أن العطل لم يُحل بعد.', 'closed-unresolved:' . $id . ':' . time()
            );
            $this->flash('success', 'تم تسجيل أن العطل لم يُحل وإرسال النتيجة للمراجعة.');
        } catch (\DomainException) {
            $this->flash('error', 'لا يمكن إغلاق هذا النقاش. تأكد أنك صاحبه وأنه ما زال مفتوحًا.');
        } catch (\PDOException $e) {
            $this->flash('error', 'تم إرسال نتيجة لهذا العطل من قبل، أو تعذر حفظ النتيجة.');
        }
        return $this->redirect('/issues/' . $id);
    }



    public function reviewResult(int $id): Response
    {
        if (!Csrf::verify($this->request->input('_token'))) return $this->fail('/issues/' . $id, 'انتهت صلاحية الصفحة. أعد المحاولة.');
        $user = AuthService::user();
        if (!$user) return $this->redirect('/login');
        if (!in_array($user['role'] ?? '', ['admin', 'moderator'], true)) {
            return $this->fail('/issues/' . $id, 'هذه العملية متاحة للإدارة والمشرفين فقط.');
        }
        $resultId = filter_var($this->request->input('result_id'), FILTER_VALIDATE_INT);
        $decision = $this->string('decision');
        if (!$resultId || $resultId < 1 || !in_array($decision, ['approve', 'reject'], true)) {
            return $this->fail('/issues/' . $id, 'بيانات المراجعة غير صحيحة.');
        }
        $issue = Issue::find($id);
        if (!$issue) return $this->notFound();
        try {
            Issue::reviewResult($id, (int) $resultId, (int) $user['id'], $decision === 'approve');
            NotificationService::notify(
                (int) $issue['user_id'], (int) $user['id'], $id, null, 'result_reviewed',
                $decision === 'approve' ? 'تم اعتماد نتيجة الإصلاح' : 'لم يتم اعتماد نتيجة الإصلاح',
                $decision === 'approve' ? 'راجعت الإدارة النتيجة واعتمدتها.' : 'راجعت الإدارة النتيجة ولم تعتمدها.',
                '/issues/' . $id, 'result-reviewed:' . (int) $resultId . ':' . $decision
            );
            $this->flash('success', $decision === 'approve' ? ((int) ($issue['latest_was_repaired'] ?? 0) === 1 ? 'تم اعتماد النتيجة وإضافة نقاط السمعة مرة واحدة.' : 'تم اعتماد النتيجة دون إضافة نقاط سمعة لأن العطل لم يُحل.') : 'تم رفض النتيجة. لم تُضف نقاط سمعة.');
        } catch (\DomainException) {
            $this->flash('error', 'النتيجة غير موجودة أو تمت مراجعتها من قبل.');
        }
        return $this->redirect('/issues/' . $id);
    }

    public function pause(int $id): Response
    {
        $user = AuthService::user();
        if (!$user) return $this->redirect('/login');
        if (!Csrf::verify($this->request->input('_token'))) return $this->fail('/issues/' . $id, 'انتهت صلاحية الصفحة. أعد المحاولة.');
        if (!RateLimiter::allowForUser('issues.pause', (int) $user['id'], 10, 600, 20)) return $this->fail('/issues/' . $id, 'حاول مرة أخرى بعد قليل.');
        try {
            Issue::pause($id, (int) $user['id']);
            $this->flash('success', 'تم إيقاف المنشور مؤقتًا. لن تُقبل تفاعلات جديدة حتى إعادة تنشيطه.');
        } catch (\DomainException) {
            $this->flash('error', 'لا يمكن إيقاف هذا المنشور.');
        }
        return $this->redirect('/issues/' . $id);
    }

    public function resume(int $id): Response
    {
        $user = AuthService::user();
        if (!$user) return $this->redirect('/login');
        if (!Csrf::verify($this->request->input('_token'))) return $this->fail('/issues/' . $id, 'انتهت صلاحية الصفحة. أعد المحاولة.');
        if (!RateLimiter::allowForUser('issues.resume', (int) $user['id'], 10, 600, 20)) return $this->fail('/issues/' . $id, 'حاول مرة أخرى بعد قليل.');
        try {
            Issue::resume($id, (int) $user['id']);
            $this->flash('success', 'تمت إعادة تنشيط المنشور.');
        } catch (\DomainException) {
            $this->flash('error', 'لا يمكن إعادة تنشيط هذا المنشور.');
        }
        return $this->redirect('/issues/' . $id);
    }

    public function reopen(int $id): Response
    {
        if (!Csrf::verify($this->request->input('_token'))) return $this->fail('/issues/' . $id, 'انتهت صلاحية الصفحة. أعد المحاولة.');
        $user = AuthService::user();
        if (!$user) return $this->redirect('/login');
        try {
            Issue::reopen($id, (int) $user['id']);
            NotificationService::notifyIssueParticipants(
                $id, (int) $user['id'], 'status_changed', 'أُعيد فتح طلب المساعدة',
                'أعاد صاحب الطلب فتح النقاش لمتابعة التشخيص.', 'reopened:' . $id . ':' . time()
            );
            $this->flash('success', 'تم فتح النقاش من جديد. يمكنك إضافة آخر تحديث واستقبال ردود جديدة.');
        } catch (\DomainException) {
            $this->flash('error', 'يمكن إعادة فتح النقاش لصاحبه فقط بعد مراجعة النتيجة السابقة من الإدارة.');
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

    private function fail(string $path, string $message, bool $preserveComposerInput = true): Response
    {
        if ($preserveComposerInput && $path === '/issues/create' && session_status() === PHP_SESSION_ACTIVE) {
            $type = $this->string('content_type');
            $description = $this->string('description');
            $deviceModel = $this->string('device_model');
            $steps = $this->request->input('steps', []);
            $_SESSION['_old_post_composer'] = [
                'content_type' => in_array($type, ['help_request', 'knowledge_share'], true) ? $type : 'help_request',
                'description' => mb_substr($description, 0, 10000),
                'device_model' => mb_substr($deviceModel, 0, 120),
                'steps' => is_array($steps)
                    ? array_slice(array_values(array_map(static fn ($step): string => is_string($step) ? mb_substr($step, 0, 2000) : '', $steps)), 0, 30)
                    : [],
            ];
        }
        $this->flash('error', $message);
        return $this->redirect($path);
    }
}
