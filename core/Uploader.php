<?php
declare(strict_types=1);

final class Uploader
{
    private const IMAGE_EXTS = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
    private const DOC_EXTS   = ['pdf', 'doc', 'docx', 'jpg', 'jpeg', 'png', 'webp'];

    private const ALLOWED_MIMES = [
        'jpg'  => ['image/jpeg'],
        'jpeg' => ['image/jpeg'],
        'png'  => ['image/png'],
        'webp' => ['image/webp'],
        'gif'  => ['image/gif'],
        'pdf'  => ['application/pdf'],
        'doc'  => ['application/msword', 'application/octet-stream'],
        'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/zip'],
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
            'image' => self::IMAGE_EXTS,
            'doc'   => self::DOC_EXTS,
            default => array_merge(self::IMAGE_EXTS, self::DOC_EXTS),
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

    public static function uploadWebp(array $file, string $subDir = 'blog', int $maxMb = 10, int $quality = 90, int $maxWidth = 1920): ?string
    {
        $err = $file['error'] ?? UPLOAD_ERR_NO_FILE;
        if ($err === UPLOAD_ERR_NO_FILE) {
            return null;
        }
        if ($err !== UPLOAD_ERR_OK) {
            $msg = match ($err) {
                UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'File exceeds maximum allowed upload size.',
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
        if (!in_array($ext, self::IMAGE_EXTS, true)) {
            throw new RuntimeException('Unsupported image format: .' . $ext);
        }

        if (function_exists('finfo_open')) {
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mime = $finfo ? finfo_file($finfo, $file['tmp_name']) : false;
            if ($finfo) {
                finfo_close($finfo);
            }
            $expected = self::ALLOWED_MIMES[$ext] ?? [];
            if ($mime && $expected && !in_array($mime, $expected, true)) {
                throw new RuntimeException('File content does not match allowed image format (' . $mime . ').');
            }
        }

        $segments = array_values(array_filter(array_map(
            static fn(string $seg): string => trim((string)preg_replace('/[^a-zA-Z0-9_-]/', '', $seg), '-_'),
            explode('/', str_replace('\\', '/', $subDir))
        ), static fn(string $seg): bool => $seg !== '' && $seg !== '.' && $seg !== '..'));
        $cleanDir = $segments ? implode('/', $segments) : 'blog';

        $targetDir = UPLOAD_PATH . '/' . $cleanDir;
        if (!is_dir($targetDir) && !mkdir($targetDir, 0755, true) && !is_dir($targetDir)) {
            throw new RuntimeException('Failed to create upload directory.');
        }

        $baseName = date('Ymd_His') . '_' . bin2hex(random_bytes(5));

        if (function_exists('imagewebp') && function_exists('imagecreatefromstring')) {
            $raw = @file_get_contents($file['tmp_name']);
            $img = $raw !== false ? @imagecreatefromstring($raw) : false;
            if ($img !== false) {
                if (in_array($ext, ['jpg', 'jpeg'], true) && function_exists('exif_read_data')) {
                    $exif = @exif_read_data($file['tmp_name']);
                    $orientation = (int)($exif['Orientation'] ?? 1);
                    $angle = match ($orientation) {
                        3 => 180,
                        6 => -90,
                        8 => 90,
                        default => 0,
                    };
                    if ($angle !== 0) {
                        $rotated = @imagerotate($img, $angle, 0);
                        if ($rotated !== false) {
                            imagedestroy($img);
                            $img = $rotated;
                        }
                    }
                }

                $w = imagesx($img);
                if ($maxWidth > 0 && $w > $maxWidth) {
                    $scaled = @imagescale($img, $maxWidth, -1, IMG_BICUBIC);
                    if ($scaled !== false) {
                        imagedestroy($img);
                        $img = $scaled;
                    }
                }

                if (function_exists('imagepalettetotruecolor') && !imageistruecolor($img)) {
                    imagepalettetotruecolor($img);
                }
                imagealphablending($img, true);
                imagesavealpha($img, true);

                $destPath = $targetDir . '/' . $baseName . '.webp';
                $ok = @imagewebp($img, $destPath, max(1, min(100, $quality)));
                imagedestroy($img);
                if ($ok) {
                    return $cleanDir . '/' . $baseName . '.webp';
                }
            }
        }

        $fallbackDest = $targetDir . '/' . $baseName . '.' . $ext;
        if (!move_uploaded_file($file['tmp_name'], $fallbackDest)) {
            throw new RuntimeException('Failed to move uploaded file.');
        }
        return $cleanDir . '/' . $baseName . '.' . $ext;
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
