
<?php
function thumbnailProfileUrl(string $picturePath): string
{
    if ($picturePath === '') {
        return '';
    }

    return str_replace('/optimized/', '/thumbnails/', $picturePath);
}

// Creates optimized profile and thumbnail WebP files from an uploaded image.
function optimizeProfileImage($file, $userId, $role) {

    if (!extension_loaded('gd')) {
        throw new RuntimeException("Server image processing support is unavailable.");
    }

    $uploadDirectory = __DIR__ . '/../Images/pic_upload/';

    $optimizedDirectory = $uploadDirectory . 'optimized/';
    $thumbnailDirectory = $uploadDirectory . 'thumbnails/';

    // Check upload errors
    if ($file['error'] !== UPLOAD_ERR_OK) {
        throw new Exception("Image upload failed.");
    }

    // Maximum upload size: 5 MB
    if ($file['size'] > 5 * 1024 * 1024) {
        throw new Exception("Image must be under 5 MB.");
    }

    // Verify image MIME type
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);

    $allowedTypes = [
        'image/jpeg',
        'image/png',
        'image/webp'
    ];

    if (!in_array($mime, $allowedTypes, true)) {
        throw new Exception("Unsupported image format.");
    }

    // Verify image integrity and dimensions
    $info = getimagesize($file['tmp_name']);

    if (!$info ||
        $info[0] * $info[1] > 25000000) {
        throw new Exception("Invalid or excessively large image.");
    }

    // Load original image
    switch ($mime) {
        case 'image/jpeg':
            $source = imagecreatefromjpeg($file['tmp_name']);
            break;

        case 'image/png':
            $source = imagecreatefrompng($file['tmp_name']);
            break;

        case 'image/webp':
            $source = imagecreatefromwebp($file['tmp_name']);
            break;
    }

    if (!$source) {
        throw new Exception("Unable to process image.");
    }

    // Create unique filename
    $filename = bin2hex(random_bytes(16)) . '.webp';

    // Create directories
    foreach ([$optimizedDirectory, $thumbnailDirectory] as $directory) {
        if (!is_dir($directory) &&
            !mkdir($directory, 0755, true) &&
            !is_dir($directory)) {
            imagedestroy($source);
            throw new Exception("Unable to create upload directory.");
        }
    }

    // Generate profile and thumbnail versions
    $sizes = [
        'optimized' => 500,
        'thumbnail' => 150
    ];

    $createdFiles = [];

    try {

        foreach ($sizes as $type => $maxSize) {

            $width = imagesx($source);
            $height = imagesy($source);

            // Maintain original aspect ratio
            $scale = min(
                1,
                $maxSize / max($width, $height)
            );

            $newWidth = max(1, (int) round($width * $scale));
            $newHeight = max(1, (int) round($height * $scale));

            $output = imagecreatetruecolor(
                $newWidth,
                $newHeight
            );

            // Preserve transparency
            imagealphablending($output, false);
            imagesavealpha($output, true);

            imagecopyresampled(
                $output,
                $source,
                0, 0, 0, 0,
                $newWidth,
                $newHeight,
                $width,
                $height
            );

            $directory = $type === 'optimized'
                ? $optimizedDirectory
                : $thumbnailDirectory;

            $destination = $directory . $filename;

            $success = imagewebp(
                $output,
                $destination,
                80
            );

            imagedestroy($output);

            if (!$success) {
                throw new Exception("Image conversion failed.");
            }

            $createdFiles[] = $destination;
        }

    } catch (Throwable $e) {

        foreach ($createdFiles as $createdFile) {
            if (file_exists($createdFile)) {
                unlink($createdFile);
            }
        }

        imagedestroy($source);
        throw $e;
    }

    imagedestroy($source);

    return [
        'optimized' => '../Images/pic_upload/optimized/' . $filename,
        'thumbnail' => '../Images/pic_upload/thumbnails/' . $filename
    ];
}
