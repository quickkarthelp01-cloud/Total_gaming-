<?php
// admin/api/upload.php – Shared File Upload & Optimization Engine

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../admin/includes/auth.php';
require_once __DIR__ . '/../config/site.php';

// Authenticate session
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'error' => 'Unauthenticated access.']);
    exit;
}

/**
 * Handle image compression, WebP conversion, and thumbnail generation.
 * @param array $file The $_FILES element
 * @param string $module The directory subdirectory (e.g. 'players')
 * @param bool $gen_thumb Whether to generate a 300px thumbnail
 * @return array Result status, file_url, and optional thumbnail_url
 */
function handle_file_upload(array $file, string $module = 'general', bool $gen_thumb = true): array {
    $max_size = 5 * 1024 * 1024; // 5MB limit
    $allowed_exts = ['jpg', 'jpeg', 'png', 'webp'];
    
    // Check file errors
    if ($file['error'] !== UPLOAD_ERR_OK) {
        if ($file['error'] === UPLOAD_ERR_INI_SIZE) {
            return ['success' => false, 'error' => 'The uploaded file exceeds the upload_max_filesize directive in php.ini.'];
        }
        return ['success' => false, 'error' => 'File upload error: code ' . $file['error']];
    }
    
    // Check size limit
    if ($file['size'] > $max_size) {
        return ['success' => false, 'error' => 'File size exceeds the 5MB limit. Please upload a smaller image.'];
    }
    
    // Validate extension
    $orig_name = $file['name'];
    $ext = strtolower(pathinfo($orig_name, PATHINFO_EXTENSION));
    if (!in_array($ext, $allowed_exts)) {
        return ['success' => false, 'error' => 'Invalid file extension (.' . $ext . '). Only jpg, jpeg, png, and webp are allowed.'];
    }

    // Validate MIME type and file integrity (Check corruption)
    $img_info = @getimagesize($file['tmp_name']);
    if ($img_info === false) {
        return ['success' => false, 'error' => 'The uploaded file is corrupted or not a valid image.'];
    }

    $allowed_mimes = ['image/jpeg', 'image/png', 'image/webp'];
    if (!in_array($img_info['mime'], $allowed_mimes)) {
        return ['success' => false, 'error' => 'Invalid image format. Detected type: ' . $img_info['mime']];
    }

    // Check GD image loading to ensure image data is not corrupted
    if (extension_loaded('gd')) {
        $test_img = null;
        switch ($ext) {
            case 'jpg':
            case 'jpeg':
                $test_img = @imagecreatefromjpeg($file['tmp_name']);
                break;
            case 'png':
                $test_img = @imagecreatefrompng($file['tmp_name']);
                break;
            case 'webp':
                $test_img = @imagecreatefromwebp($file['tmp_name']);
                break;
        }
        if (!$test_img) {
            return ['success' => false, 'error' => 'The uploaded image appears to be corrupted and cannot be parsed.'];
        }
        imagedestroy($test_img);
    }
    
    // Define base directories relative to website root
    $base_upload_dir = __DIR__ . '/../uploads/' . $module;
    $web_upload_path = 'uploads/' . $module;
    
    if (!is_dir($base_upload_dir)) {
        mkdir($base_upload_dir, 0755, true);
    }
    
    $unique_id = uniqid('tg_', true);
    
    // SVG, ICO, and MP4 bypass image processing
    if ($ext === 'svg' || $ext === 'mp4' || $ext === 'ico') {
        $filename = $unique_id . '.' . $ext;
        $dest_path = $base_upload_dir . '/' . $filename;
        if (move_uploaded_file($file['tmp_name'], $dest_path)) {
            $saved_path = $web_upload_path . '/' . $filename;
            if (function_exists('log_image_debug')) {
                log_image_debug("Upload success: module=$module, original_name={$file['name']}, saved_path=$saved_path");
            }
            return [
                'success' => true,
                'file_url' => $saved_path,
                'thumbnail_url' => $saved_path
            ];
        }
        return ['success' => false, 'error' => 'Failed to save file.'];
    }
    
    $filename = $unique_id . '.webp';
    $dest_path = $base_upload_dir . '/' . $filename;
    
    // Image processing (WebP conversion + Compression)
    $img = null;
    if (extension_loaded('gd')) {
        switch ($ext) {
            case 'jpg':
            case 'jpeg':
                if (function_exists('imagecreatefromjpeg')) {
                    $img = @imagecreatefromjpeg($file['tmp_name']);
                }
                break;
            case 'png':
                if (function_exists('imagecreatefrompng')) {
                    $img = @imagecreatefrompng($file['tmp_name']);
                }
                break;
            case 'webp':
                if (function_exists('imagecreatefromwebp')) {
                    $img = @imagecreatefromwebp($file['tmp_name']);
                }
                break;
        }
    }
    
    if (!$img) {
        // Fallback: If GD loading fails or GD is not loaded, just upload raw file
        $fallback_filename = $unique_id . '.' . $ext;
        $fallback_dest = $base_upload_dir . '/' . $fallback_filename;
        if (move_uploaded_file($file['tmp_name'], $fallback_dest)) {
            $saved_path = $web_upload_path . '/' . $fallback_filename;
            if (function_exists('log_image_debug')) {
                log_image_debug("Upload success (fallback GD): module=$module, original_name={$file['name']}, saved_path=$saved_path");
            }
            return [
                'success' => true,
                'file_url' => $saved_path,
                'thumbnail_url' => $saved_path
            ];
        }
        return ['success' => false, 'error' => 'GD conversion failed and file move failed.'];
    }
    
    // Convert to WebP and save compressed (Quality 80)
    if (!function_exists('imagewebp') || !@imagewebp($img, $dest_path, 80)) {
        // Fallback
        imagedestroy($img);
        $fallback_filename = $unique_id . '.' . $ext;
        if (move_uploaded_file($file['tmp_name'], $base_upload_dir . '/' . $fallback_filename)) {
            $saved_path = $web_upload_path . '/' . $fallback_filename;
            if (function_exists('log_image_debug')) {
                log_image_debug("Upload success (fallback WebP): module=$module, original_name={$file['name']}, saved_path=$saved_path");
            }
            return [
                'success' => true,
                'file_url' => $saved_path,
                'thumbnail_url' => $saved_path
            ];
        }
        return ['success' => false, 'error' => 'Failed to output WebP image file.'];
    }
    
    $thumb_url = $web_upload_path . '/' . $filename; // Default to main file if no thumbnail created
    
    // Create 300px thumbnail
    if ($gen_thumb && extension_loaded('gd') && function_exists('imagecreatetruecolor') && function_exists('imagecopyresampled')) {
        $thumb_dir = $base_upload_dir . '/thumbnails';
        if (!is_dir($thumb_dir)) {
            mkdir($thumb_dir, 0755, true);
        }
        
        $width = imagesx($img);
        $height = imagesy($img);
        
        $thumb_width = 300;
        $thumb_height = floor($height * ($thumb_width / $width));
        
        $thumb_img = imagecreatetruecolor($thumb_width, $thumb_height);
        
        // Handle transparency for WebP/PNG to WebP
        imagealphablending($thumb_img, false);
        imagesavealpha($thumb_img, true);
        
        imagecopyresampled($thumb_img, $img, 0, 0, 0, 0, $thumb_width, $thumb_height, $width, $height);
        
        $thumb_dest_path = $thumb_dir . '/' . $filename;
        if (function_exists('imagewebp') && @imagewebp($thumb_img, $thumb_dest_path, 75)) {
            $thumb_url = $web_upload_path . '/thumbnails/' . $filename;
        }
        imagedestroy($thumb_img);
    }
    
    imagedestroy($img);
    
    if (function_exists('log_image_debug')) {
        log_image_debug("Upload success: module=$module, original_name={$file['name']}, saved_path=" . ($web_upload_path . '/' . $filename));
    }
    return [
        'success' => true,
        'file_url' => $web_upload_path . '/' . $filename,
        'thumbnail_url' => $thumb_url
    ];
}

/**
 * Delete a local file by web path (relative to root)
 * @param string|null $web_path The relative database stored path (e.g. 'uploads/players/tg_abc.webp')
 */
function delete_uploaded_file(?string $web_path): void {
    if (empty($web_path)) {
        return;
    }
    
    // Protect from directory traversal
    if (strpos($web_path, '..') !== false) {
        return;
    }
    
    $full_path = __DIR__ . '/../' . $web_path;
    if (is_file($full_path)) {
        @unlink($full_path);
    }
    
    // Try to delete thumbnail counterpart if exists
    $path_parts = explode('/', $web_path);
    if (count($path_parts) > 1) {
        $filename = array_pop($path_parts);
        $path_parts[] = 'thumbnails';
        $path_parts[] = $filename;
        $thumb_path = implode('/', $path_parts);
        $full_thumb_path = __DIR__ . '/../' . $thumb_path;
        if (is_file($full_thumb_path)) {
            @unlink($full_thumb_path);
        }
    }
}
