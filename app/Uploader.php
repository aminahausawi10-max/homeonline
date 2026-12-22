<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';

final class Uploader
{
    private const ALLOWED_MIME = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];

    private const MAX_BYTES = 5 * 1024 * 1024; // 5 MB

    public static function storeImage(array $file, string $subFolder = 'properties'): array
    {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            return ['ok' => false, 'error' => self::uploadErrorText((int)($file['error'] ?? UPLOAD_ERR_NO_FILE))];
        }

        $tmpPath = $file['tmp_name'] ?? '';
        if (!$tmpPath || !is_uploaded_file($tmpPath)) {
            return ['ok' => false, 'error' => 'Invalid file upload source.'];
        }

        $size = (int)($file['size'] ?? 0);
        if ($size <= 0 || $size > self::MAX_BYTES) {
            return ['ok' => false, 'error' => 'Image size must be between 1 byte and 5 MB.'];
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($tmpPath);
        if (!$mime || !isset(self::ALLOWED_MIME[$mime])) {
            return ['ok' => false, 'error' => 'Only JPEG, PNG, and WebP images are permitted.'];
        }

        // Verify it is actually a valid image header
        if (@getimagesize($tmpPath) === false) {
            return ['ok' => false, 'error' => 'Uploaded file failed image integrity check.'];
        }

        $safeFolder = preg_replace('/[^a-z0-9_-]/i', '', $subFolder) ?: 'misc';

        // Upload to Cloudinary when credentials are configured
        if (CLOUDINARY_CLOUD_NAME !== '' && CLOUDINARY_API_KEY !== '' && CLOUDINARY_API_SECRET !== '') {
            $timestamp = time();
            $folder = 'kano_homes_online/' . $safeFolder;
            $sigBase = "folder={$folder}&timestamp={$timestamp}" . CLOUDINARY_API_SECRET;
            $signature = sha1($sigBase);

            $ch = curl_init('https://api.cloudinary.com/v1_1/' . rawurlencode(CLOUDINARY_CLOUD_NAME) . '/image/upload');
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_POST           => true,
                CURLOPT_TIMEOUT        => 30,
                CURLOPT_POSTFIELDS     => [
                    'file'      => new CURLFile($tmpPath, $mime, $file['name'] ?? 'upload.jpg'),
                    'api_key'   => CLOUDINARY_API_KEY,
                    'timestamp' => $timestamp,
                    'folder'    => $folder,
                    'signature' => $signature,
                ],
            ]);
            $raw = curl_exec($ch);
            curl_close($ch);
            $res = json_decode((string)$raw, true);
            if (!empty($res['secure_url'])) {
                return ['ok' => true, 'path' => $res['secure_url']];
            }
            return ['ok' => false, 'error' => $res['error']['message'] ?? 'Cloudinary upload failed.'];
        }

        $targetDir = UPLOAD_PATH . '/' . $safeFolder;
        if (!is_dir($targetDir)) {
            mkdir($targetDir, 0775, true);
        }

        $ext = self::ALLOWED_MIME[$mime];
        $filename = date('Ymd_His') . '_' . bin2hex(random_bytes(8)) . '.' . $ext;
        $destPath = $targetDir . '/' . $filename;

        if (!move_uploaded_file($tmpPath, $destPath)) {
            return ['ok' => false, 'error' => 'Failed to save uploaded image to storage.'];
        }

        return [
            'ok'   => true,
            'path' => '/uploads/' . $safeFolder . '/' . $filename,
        ];
    }

    private static function uploadErrorText(int $code): string
    {
        return match ($code) {
            UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'Uploaded file exceeds the 5 MB limit.',
            UPLOAD_ERR_PARTIAL => 'File was only partially uploaded. Please try again.',
            UPLOAD_ERR_NO_FILE => 'No file was selected.',
            default => 'Upload failed due to a server storage error.',
        };
    }
}
