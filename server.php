<?php

$publicPath = __DIR__ . '/public';

$uri = urldecode(
    parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?? ''
);

if ($uri !== '/') {
    $candidate = realpath($publicPath . $uri);
    $publicRoot = realpath($publicPath);

    if ($candidate && $publicRoot && str_starts_with($candidate, $publicRoot . DIRECTORY_SEPARATOR) && is_file($candidate)) {
        $ext = strtolower(pathinfo($candidate, PATHINFO_EXTENSION));
        $mimeMap = [
            'css' => 'text/css; charset=utf-8',
            'js' => 'application/javascript; charset=utf-8',
            'json' => 'application/json; charset=utf-8',
            'svg' => 'image/svg+xml',
            'png' => 'image/png',
            'jpg' => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'webp' => 'image/webp',
            'gif' => 'image/gif',
            'ico' => 'image/x-icon',
            'woff' => 'font/woff',
            'woff2' => 'font/woff2',
            'ttf' => 'font/ttf',
            'pdf' => 'application/pdf',
            'txt' => 'text/plain; charset=utf-8',
            'xml' => 'application/xml; charset=utf-8',
            'mp4' => 'video/mp4',
            'm4v' => 'video/x-m4v',
            'webm' => 'video/webm',
            'mov' => 'video/quicktime',
            'ogv' => 'video/ogg',
        ];

        if (isset($mimeMap[$ext])) {
            $mtime = filemtime($candidate);
            $size = filesize($candidate);
            $etag = '"' . dechex($mtime) . '-' . dechex($size) . '"';

            header('Content-Type: ' . $mimeMap[$ext]);
            header('Cache-Control: public, max-age=86400');
            header('ETag: ' . $etag);
            header('Last-Modified: ' . gmdate('D, d M Y H:i:s', $mtime) . ' GMT');
            header('Accept-Ranges: bytes');

            $ifNoneMatch = $_SERVER['HTTP_IF_NONE_MATCH'] ?? '';
            $ifModifiedSince = isset($_SERVER['HTTP_IF_MODIFIED_SINCE']) ? strtotime($_SERVER['HTTP_IF_MODIFIED_SINCE']) : false;

            if ($ifNoneMatch === $etag || ($ifModifiedSince !== false && $ifModifiedSince >= $mtime)) {
                http_response_code(304);
                exit;
            }

            if ($size > 0 && !empty($_SERVER['HTTP_RANGE']) && preg_match('/bytes=(\d*)-(\d*)/i', $_SERVER['HTTP_RANGE'], $m)) {
                $start = $m[1] !== '' ? (int) $m[1] : 0;
                $end = $m[2] !== '' ? (int) $m[2] : ($size - 1);
                if ($m[1] === '' && $m[2] !== '') {
                    $suffix = (int) $m[2];
                    $start = max(0, $size - $suffix);
                    $end = $size - 1;
                }
                if ($start > $end || $start >= $size) {
                    http_response_code(416);
                    header("Content-Range: bytes */{$size}");
                    exit;
                }
                $end = min($end, $size - 1);
                $length = $end - $start + 1;

                http_response_code(206);
                header("Content-Range: bytes {$start}-{$end}/{$size}");
                header("Content-Length: {$length}");

                $fp = fopen($candidate, 'rb');
                if ($fp) {
                    fseek($fp, $start);
                    $remaining = $length;
                    while ($remaining > 0 && !feof($fp)) {
                        $chunk = fread($fp, min(65536, $remaining));
                        if ($chunk === false) break;
                        echo $chunk;
                        $remaining -= strlen($chunk);
                    }
                    fclose($fp);
                }
                exit;
            }

            header('Content-Length: ' . $size);
            readfile($candidate);
            exit;
        }
    }
}

require_once $publicPath . '/index.php';
