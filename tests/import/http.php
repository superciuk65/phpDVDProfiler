<?php
if (PHP_SAPI !== 'cli') exit;

// Read headers from the same stream as the body on every supported PHP version.
function testHttpResponse(string $url, $context): array {
    $stream = fopen($url, 'rb', false, $context);
    if (!$stream) throw new RuntimeException('Cannot open test response');
    try {
        $headers = stream_get_meta_data($stream)['wrapper_data'] ?? [];
        $body = stream_get_contents($stream);
        if (!$headers || $body === false) throw new RuntimeException('Invalid test response');
        return [$body, $headers];
    } finally {
        fclose($stream);
    }
}
