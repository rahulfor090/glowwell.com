<?php
/**
 * Glowwell.com — Global Admin File Upload Handler
 */

/**
 * Handle a file upload securely.
 * 
 * @param array $file The $_FILES element
 * @param string $target_subfolder Target directory relative to uploads folder
 * @param array $allowed_exts Allowed file extensions
 * @param array $allowed_mimes Allowed file MIME types
 * @return array Array containing 'success' (bool), 'filename' (string) or 'error' (string)
 */
function handle_admin_upload(
    array $file, 
    string $target_subfolder = 'images/', 
    array $allowed_exts = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg', 'pdf'],
    array $allowed_mimes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp', 'image/svg+xml', 'application/pdf']
): array {
    if (empty($file['name'])) {
        return ['success' => false, 'error' => 'No file selected for upload.'];
    }

    $filename = $file['name'];
    $filetmp = $file['tmp_name'];
    $filesize = $file['size'];
    $fileerr = $file['error'];

    // Check PHP upload errors
    if ($fileerr !== UPLOAD_ERR_OK) {
        return ['success' => false, 'error' => 'Upload failed. PHP Error code: ' . $fileerr];
    }

    // Verify extension
    $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
    if (!in_array($ext, $allowed_exts)) {
        return ['success' => false, 'error' => 'Extension not allowed: .' . $ext];
    }

    // Verify size (5MB limit)
    if ($filesize > 5 * 1024 * 1024) {
        return ['success' => false, 'error' => 'File exceeds maximum upload size (5MB).'];
    }

    // Verify actual MIME type
    if (function_exists('finfo_open')) {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $detected_mime = finfo_file($finfo, $filetmp);
        finfo_close($finfo);
        if (!in_array($detected_mime, $allowed_mimes)) {
            return ['success' => false, 'error' => 'MIME type verification failed: ' . $detected_mime];
        }
    }

    // Setup folder paths
    $base_upload_dir = __DIR__ . '/../uploads/';
    $target_dir = $base_upload_dir . rtrim($target_subfolder, '/') . '/';

    // Create folder structure if missing
    if (!is_dir($target_dir)) {
        mkdir($target_dir, 0755, true);
    }

    // Generate secure randomized unique file name
    $secure_name = bin2hex(random_bytes(12)) . '_' . time() . '.' . $ext;
    $destination = $target_dir . $secure_name;

    // Move file
    if (move_uploaded_file($filetmp, $destination)) {
        return [
            'success' => true, 
            'filename' => $secure_name, 
            'filepath' => 'admin/uploads/' . rtrim($target_subfolder, '/') . '/' . $secure_name
        ];
    } else {
        return ['success' => false, 'error' => 'Could not write file to target directory.'];
    }
}
