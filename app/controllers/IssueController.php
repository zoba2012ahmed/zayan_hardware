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
    public function toggleWorkshopLike(int $id): Response
    {
        $user = AuthService::user();
        if (!$user) return $this->redirect('/login');
        if (!Csrf::verify($this->request->input('_token'))) {
            return $this->fail('/issues/' . $id, 'انتهت صلاحية الصفحة. أعد المحاولة.');
        }
        if (!RateLimiter::allowForUser('workshop.like', (int) $user['id'], 30, 600, 60)) {
            return $this->fail('/issues/' . $id, 'تفاعلات كثيرة في وقت قصير. انتظر قليلًا ثم حاول مرة أخرى.');
        }
        try {
            Issue::toggleWorkshopLike($id, (int) $user['id']);
            $issue = Issue::find($id);
            $this->flash('success', 'تم تحديث إعجابك.');
            if ($issue && !empty($issue['username'])) {
                return $this->redirect('/profile/' . rawurlencode((string) $issue['username']) . '#workshop');
            }
            return $this->redirect('/issues/' . $id);
        } catch (\DomainException $error) {
            $message = $error->getMessage() === 'cannot_like_own_work'
                ? 'لا يمكنك الإعجاب بعملك أنت.'
                : 'العمل غير متاح أو لم يعد موجودًا.';
            return $this->fail('/issues/' . $id, $message);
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
            'title' => $issue['title'], 'active' => 'home', 'issue' => $issue,
            'replies' => Issue::replies($id, $sort), 'attachments' => Issue::attachments($id),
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
        return $this->view('issues/edit', [
            'title' => 'تعديل المنشور', 'active' => 'home', 'issue' => $issue,
            'stepsText' => implode("\n", $steps), 'currentUser' => $user,
        ]);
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
        } catch (\\DomainException) {
            $this->flash('error', 'المنشور غير متاح للإبلاغ.');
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
            $this->flash('success', 'تم اعتماد الرد. الطلب الآن بانتظار تأكيد نجاح الإصلاح.');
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
        $outcome = $this->string('outcome');
        $repaired = $outcome === 'success';
        if (!in_array($outcome, ['success', 'failure'], true)) return $this->fail('/issues/' . $id, 'اختار نتيجة إنهاء النقاش.');
        $cause = trim($this->string('outcome_text'));
        if ($cause === '' || mb_strlen($cause) > 5000) return $this->fail('/issues/' . $id, $repaired ? 'اكتب وصف الحل قبل إنهاء النقاش.' : 'اكتب سبب تعثر الإصلاح قبل أرشفة المنشور.');
        $replyId = null;
        try {
            Issue::closeWithResult($id, (int) $user['id'], $repaired, $cause, '', $replyId);
            NotificationService::notifyIssueParticipants(
                $id, (int) $user['id'], 'status_changed',
                $repaired ? 'تم حل المنشور' : 'تمت أرشفة المنشور',
                $repaired ? 'وثّق صاحب المنشور نجاح الإصلاح.' : 'وثّق صاحب المنشور تعثر الإصلاح وأرشف المنشور.',
                ($repaired ? 'issue-resolved:' : 'issue-archived:') . $id . ':' . time()
            );
            $this->flash('success', $repaired ? 'تم حفظ الحل وإغلاق حالة المنشور كمحلول.' : 'تم حفظ سبب التعثر وأرشفة المنشور.');
        } catch (\DomainException) {
            $this->flash('error', 'لا يمكن إغلاق هذا النقاش. تأكد أنك صاحبه وأنه ما زال مفتوحًا.');
        } catch (\PDOException $e) {
            $this->flash('error', 'تم إرسال نتيجة لهذا العطل من قبل، أو تعذر حفظ النتيجة.');
        }
        return $this->redirect('/issues/' . $id);
    }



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

    private function fail(string $path, string $message): Response
    {
        $this->flash('error', $message);
        return $this->redirect($path);
    }
}
