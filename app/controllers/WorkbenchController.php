<?php
declare(strict_types=1);
namespace App\Controllers;
use App\Core\App;
use App\Core\Controller;
use App\Core\Csrf;
use App\Core\Response;
use App\Models\Issue;
use App\Models\WorkbenchItem;
use App\Services\AuthService;
use App\Services\ContentEditorService;
use App\Services\RateLimiter;
final class WorkbenchController extends Controller
{
    /** Existing help-request tracking dashboard; intentionally preserved. */
    public function index(): Response
    {
        $user = AuthService::user();
        if (!$user) return $this->redirect('/login');
        return $this->view('workbench/index', [
            'title' => 'طاولتي', 'active' => 'profile', 'currentUser' => $user,
            'items' => Issue::workbench((int) $user['id']),
        ]);
    }

    public function createItem(): Response
    {
        $user = AuthService::user();
        if (!$user) return $this->redirect('/login');
        $path = '/profile/' . rawurlencode((string) $user['username']) . '#workbench';
        if (!Csrf::verify($this->request->input('_token'))) return $this->fail($path, 'انتهت صلاحية الصفحة. أعد المحاولة.');
        if (!RateLimiter::allowForUser('workbench.create', (int) $user['id'], 5, 3600, 15)) return $this->fail($path, 'وصلت للحد المسموح لرفع الأعمال خلال ساعة. حاول لاحقًا.');
        $caption = trim($this->string('caption'));
        $description = trim($this->string('description'));
        if (mb_strlen($caption) > 180 || mb_strlen($description) > 2000) return $this->fail($path, 'راجع عنوان العمل ووصفه؛ الوصف اختياري.');
        try {
            $uploads = ContentEditorService::validateUploads($_FILES['images'] ?? null, []);
            if (count($uploads) !== 1 || !str_starts_with((string) ($uploads[0]['mime'] ?? ''), 'image/')) throw new \DomainException('workbench_image_required');
            $upload = $uploads[0];
            $storedPath = $this->storeImage((int) $user['id'], $upload);
            try {
                WorkbenchItem::create((int) $user['id'], $storedPath, (string) $upload['mime'], (int) $upload['size'], $caption, $description);
            } catch (\Throwable $error) {
                $this->removeStoredImage($storedPath);
                throw $error;
            }
            $this->flash('success', 'تمت إضافة العمل إلى طاولتك.');
        } catch (\DomainException $error) {
            $message = match ($error->getMessage()) {
                'workbench_image_required' => 'اختار صورة واحدة للعمل. الوصف اختياري.',
                'invalid_upload_size' => 'الصورة غير صالحة أو أكبر من 8 ميجابايت.',
                'invalid_image_dimensions' => 'أبعاد الصورة كبيرة جدًا.',
                'invalid_upload_type' => 'استخدم صورة JPG أو PNG أو WEBP أو GIF.',
                default => 'تعذر رفع الصورة. راجع نوعها وحجمها وحاول مرة أخرى.',
            };
            $this->flash('error', $message);
        } catch (\Throwable) {
            $this->flash('error', 'تعذر حفظ العمل. لم يتم اعتماد صورة غير مكتملة.');
        }
        return $this->redirect($path);
    }

    public function editItem(int $id): Response
    {
        $user = AuthService::user();
        if (!$user) return $this->redirect('/login');
        $path = $this->itemProfilePath($id);
        if (!Csrf::verify($this->request->input('_token'))) return $this->fail($path, 'انتهت صلاحية الصفحة. أعد المحاولة.');
        if (!RateLimiter::allowForUser('workbench.edit', (int) $user['id'], 12, 600, 30)) return $this->fail($path, 'عدد تعديلات الأعمال تجاوز الحد المسموح.');
        $caption = trim($this->string('caption'));
        $description = trim($this->string('description'));
        if (mb_strlen($caption) > 180 || mb_strlen($description) > 2000) return $this->fail($path, 'راجع عنوان العمل والوصف.');
        try {
            WorkbenchItem::updateDetails($id, (int) $user['id'], $caption, $description);
            $this->flash('success', 'تم تحديث بيانات العمل.');
        } catch (\DomainException) {
            $this->flash('error', 'لا يمكنك تعديل هذا العمل.');
        }
        return $this->redirect($path);
    }

    public function setVisibility(int $id): Response
    {
        $user = AuthService::user();
        if (!$user) return $this->redirect('/login');
        $path = $this->itemProfilePath($id);
        if (!Csrf::verify($this->request->input('_token'))) return $this->fail($path, 'انتهت صلاحية الصفحة. أعد المحاولة.');
        if (!RateLimiter::allowForUser('workbench.visibility', (int) $user['id'], 20, 600, 40)) return $this->fail($path, 'عدد تغييرات الخصوصية تجاوز الحد المسموح.');
        try {
            $visibility = $this->string('visibility');
            WorkbenchItem::setVisibility($id, (int) $user['id'], $visibility);
            $this->flash('success', $visibility === 'public' ? 'أصبح العمل ظاهرًا للجميع.' : 'تم إخفاء العمل عن الزوار.');
        } catch (\DomainException) {
            $this->flash('error', 'تعذر تغيير ظهور هذا العمل.');
        }
        return $this->redirect($path);
    }

    public function deleteItem(int $id): Response
    {
        $user = AuthService::user();
        if (!$user) return $this->redirect('/login');
        $path = $this->itemProfilePath($id);
        if (!Csrf::verify($this->request->input('_token'))) return $this->fail($path, 'انتهت صلاحية الصفحة. أعد المحاولة.');
        if (!RateLimiter::allowForUser('workbench.delete', (int) $user['id'], 10, 600, 20)) return $this->fail($path, 'عدد عمليات الحذف تجاوز الحد المسموح.');
        try {
            WorkbenchItem::softDelete($id, (int) $user['id']);
            $this->flash('success', 'تم حذف العمل من معرضك.');
        } catch (\DomainException) {
            $this->flash('error', 'لا يمكنك حذف هذا العمل.');
        }
        return $this->redirect($path);
    }

    public function likeItem(int $id): Response
    {
        $user = AuthService::user();
        if (!$user) return $this->redirect('/login');
        $path = $this->itemProfilePath($id);
        if (!Csrf::verify($this->request->input('_token'))) return $this->fail($path, 'انتهت صلاحية الصفحة. أعد المحاولة.');
        if (!RateLimiter::allowForUser('workbench.like', (int) $user['id'], 30, 300, 100)) return $this->fail($path, 'عدد الإعجابات في فترة قصيرة تجاوز الحد المسموح.');
        try { WorkbenchItem::toggleLike($id, (int) $user['id']); }
        catch (\DomainException) { $this->flash('error', 'لا يمكن الإعجاب بهذا العمل.'); }
        return $this->redirect($path);
    }

    public function addComment(int $id): Response
    {
        $user = AuthService::user();
        if (!$user) return $this->redirect('/login');
        $path = $this->itemProfilePath($id);
        if (!Csrf::verify($this->request->input('_token'))) return $this->fail($path, 'انتهت صلاحية الصفحة. أعد المحاولة.');
        if (!RateLimiter::allowForUser('workbench.comment', (int) $user['id'], 12, 300, 40)) return $this->fail($path, 'عدد التعليقات في فترة قصيرة تجاوز الحد المسموح.');
        $body = trim($this->string('body'));
        if (mb_strlen($body) < 2 || mb_strlen($body) > 2000) return $this->fail($path, 'اكتب تعليقًا من حرفين إلى 2000 حرف.');
        try { WorkbenchItem::addComment($id, (int) $user['id'], $body); }
        catch (\DomainException) { $this->flash('error', 'هذا العمل غير متاح للتعليق.'); }
        return $this->redirect($path);
    }

    public function deleteComment(int $commentId): Response
    {
        $user = AuthService::user();
        if (!$user) return $this->redirect('/login');
        if (!Csrf::verify($this->request->input('_token'))) return $this->fail('/feed', 'انتهت صلاحية الصفحة. أعد المحاولة.');
        if (!RateLimiter::allowForUser('workbench.comment-delete', (int) $user['id'], 20, 300, 60)) return $this->fail('/profile/' . rawurlencode((string) ($user['username'] ?? '')), 'عدد عمليات حذف التعليقات تجاوز الحد المسموح.');
        $ownerUsername = WorkbenchItem::commentOwnerUsername($commentId);
        try { WorkbenchItem::deleteComment($commentId, (int) $user['id']); $this->flash('success', 'تم إخفاء التعليق.'); }
        catch (\DomainException) { $this->flash('error', 'لا تملك صلاحية حذف هذا التعليق.'); }
        return $this->redirect($ownerUsername !== null ? '/profile/' . rawurlencode($ownerUsername) . '#workbench' : '/profile/' . rawurlencode((string) ($user['username'] ?? '')));
    }

    public function image(int $id): Response
    {
        $user = AuthService::user();
        $item = WorkbenchItem::imageForViewer($id, $user ? (int) $user['id'] : null);
        if (!$item) return $this->notFound();
        $stored = (string) $item['image_path'];
        if (!str_starts_with($stored, 'workbench/' . (int) $item['user_id'] . '/')
            || preg_match('~^workbench/[1-9][0-9]*/[a-f0-9]{32}\.(?:jpg|png|webp|gif)$~D', $stored) !== 1) return $this->notFound();
        return $this->privateImageResponse($stored, 'work-' . $id);
    }

    private function storeImage(int $userId, array $upload): string
    {
        $extension = (string) ($upload['ext'] ?? '');
        if (!in_array($extension, ['jpg', 'png', 'webp', 'gif'], true)) throw new \DomainException('invalid_upload_type');
        $directory = App::root('storage/private/workbench/' . $userId);
        if (!is_dir($directory) && !mkdir($directory, 0750, true) && !is_dir($directory)) throw new \DomainException('workbench_storage_unavailable');
        $filename = bin2hex(random_bytes(16)) . '.' . $extension;
        $target = $directory . DIRECTORY_SEPARATOR . $filename;
        if (!move_uploaded_file((string) $upload['tmp'], $target)) throw new \DomainException('workbench_storage_unavailable');
        @chmod($target, 0640);
        return 'workbench/' . $userId . '/' . $filename;
    }

    private function removeStoredImage(string $relative): void
    {
        if (preg_match('~^workbench/[1-9][0-9]*/[a-f0-9]{32}\.(?:jpg|png|webp|gif)$~D', $relative) !== 1) return;
        $root = realpath(App::root('storage/private'));
        if ($root === false) return;
        $path = $root . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relative);
        if (is_file($path)) @unlink($path);
    }

    private function privateImageResponse(string $relative, string $filename): Response
    {
        $root = realpath(App::root('storage/private'));
        if ($root === false) return $this->notFound();
        $target = realpath($root . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relative));
        if ($target === false || !str_starts_with($target, $root . DIRECTORY_SEPARATOR) || !is_file($target)) return $this->notFound();
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($target) ?: '';
        $extensions = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'];
        if (!isset($extensions[$mime]) || pathinfo($target, PATHINFO_EXTENSION) !== $extensions[$mime]) return $this->notFound();
        $size = (int) filesize($target);
        return Response::streamFile($target, 0, $size, 200, [
            'Content-Type' => $mime, 'Content-Length' => (string) $size,
            'Content-Disposition' => 'inline; filename="' . preg_replace('/[^a-zA-Z0-9_-]/', '', $filename) . '"',
            'Cache-Control' => 'private, no-store, max-age=0',
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'; sandbox",
        ]);
    }

    private function itemProfilePath(int $id): string
    {
        $username = WorkbenchItem::ownerUsername($id);
        return $username !== null ? '/profile/' . rawurlencode($username) . '#workbench' : '/feed';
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
