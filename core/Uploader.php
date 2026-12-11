<?php
declare(strict_types=1);

final class Uploader
{
    private const IMAGE_EXTS = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
    private const DOC_EXTS   = ['pdf', 'doc', 'docx', 'jpg', 'jpeg', 'png'];
    private const VIDEO_EXTS = ['mp4', 'webm', 'ogg'];

    private const ALLOWED_MIMES = [
        'jpg'  => ['image/jpeg'],
        'jpeg' => ['image/jpeg'],
        'png'  => ['image/png'],
        'webp' => ['image/webp'],
        'gif'  => ['image/gif'],
        'pdf'  => ['application/pdf'],
        'doc'  => ['application/msword', 'application/octet-stream'],
        'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/zip'],
        'mp4'  => ['video/mp4'],
        'webm' => ['video/webm'],
        'ogg'  => ['video/ogg', 'application/ogg'],
    ];

    public static function upload(array $file, string $subDir = 'misc', string $type = 'image', int $maxMb = 10): ?string
    {
        $err = $file['error'] ?? UPLOAD_ERR_NO_FILE;
        if ($err === UPLOAD_ERR_NO_FILE) {
            return null;
        }
        if ($err !== UPLOAD_ERR_OK) {
            $msg = match ($err) {
                UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => "File exceeds maximum allowed upload size.",
                UPLOAD_ERR_PARTIAL => 'File was only partially uploaded. Please try again.',
                default => 'File upload failed (error code ' . (int)$err . ').',
            };
            throw new RuntimeException($msg);
        }
        if (empty($file['tmp_name'])) {
            return null;
        }

        if ($file['size'] > $maxMb * 1024 * 1024) {
            throw new RuntimeException("File exceeds maximum allowed size of {$maxMb}MB.");
        }

        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $allowed = match ($type) {
            'image'        => self::IMAGE_EXTS,
            'doc'          => self::DOC_EXTS,
            'video_or_doc' => array_merge(self::VIDEO_EXTS, self::DOC_EXTS),
            default        => array_merge(self::IMAGE_EXTS, self::DOC_EXTS, self::VIDEO_EXTS),
        };

        if (!in_array($ext, $allowed, true)) {
            throw new RuntimeException('Unsupported file format: .' . $ext);
        }

        if (function_exists('finfo_open')) {
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mime = $finfo ? finfo_file($finfo, $file['tmp_name']) : false;
            if ($finfo) {
                finfo_close($finfo);
            }
            $expected = self::ALLOWED_MIMES[$ext] ?? [];
            if ($mime && $expected && !in_array($mime, $expected, true)) {
                throw new RuntimeException('File content does not match allowed format (' . $mime . ').');
            }
        }

        $subDir = trim(preg_replace('/[^a-zA-Z0-9_-]/', '', $subDir) ?? 'misc', '/');
        $targetDir = UPLOAD_PATH . '/' . $subDir;
        if (!is_dir($targetDir) && !mkdir($targetDir, 0755, true) && !is_dir($targetDir)) {
            throw new RuntimeException('Failed to create upload directory.');
        }

        $filename = date('Ymd_His') . '_' . bin2hex(random_bytes(5)) . '.' . $ext;
        $destPath = $targetDir . '/' . $filename;

        if (!move_uploaded_file($file['tmp_name'], $destPath)) {
            throw new RuntimeException('Failed to move uploaded file.');
        }

        return $subDir . '/' . $filename;
    }

    public static function delete(?string $relativePath): void
    {
        if (!$relativePath || str_starts_with($relativePath, 'http')) {
            return;
        }
        $fullPath = UPLOAD_PATH . '/' . ltrim($relativePath, '/');
        if (is_file($fullPath)) {
            @unlink($fullPath);
        }
    }
}
