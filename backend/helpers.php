<?php
/**
 * Small, dependency-free helpers shared by the backend scripts.
 * Kept free of side effects so they can be tested with `php tests/run.php`.
 */

/** Parse KEY=value lines (like env.local). Ignores blank lines and # comments. */
function parse_env_lines(array $lines): array
{
    $values = [];
    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '' || $line[0] === '#' || strpos($line, '=') === false) {
            continue;
        }
        [$key, $val] = explode('=', $line, 2);
        $values[trim($key)] = trim(trim($val), "\"'");
    }
    return $values;
}

/** Load env.local from the project root (if present). */
function load_env_file(string $path): array
{
    if (!is_readable($path)) {
        return [];
    }
    return parse_env_lines(file($path, FILE_IGNORE_NEW_LINES) ?: []);
}

/**
 * Read a setting: real environment variable first, then env.local, then default.
 * The defaults match the previous hard-coded XAMPP/MAMP values, so existing
 * local setups keep working without any change.
 */
function setting(string $key, array $fileValues, string $default = ''): string
{
    $fromEnv = getenv($key);
    if ($fromEnv !== false && $fromEnv !== '') {
        return $fromEnv;
    }
    return $fileValues[$key] ?? $default;
}

/** Returns an error message, or null when the password is acceptable. */
function validate_password(string $password): ?string
{
    if (mb_strlen($password) < 8) {
        return 'Password must be at least 8 characters';
    }
    return null;
}

/** Log the real error on the server; give the browser a generic message. */
function log_server_error(Throwable $e): void
{
    error_log('[SmartStudy] ' . $e->getMessage());
}

/**
 * Convert a database row to the field names the browser code uses.
 * The tables use snake_case (course_id, start_time, end_time) but the JavaScript
 * reads courseId / start / end. Without this, saved chapters and schedule items
 * lose their course after a reload, so the quiz finds no chapters.
 */
function row_to_client(string $table, array $row): array
{
    if ($table === 'chapters' || $table === 'schedule') {
        if (array_key_exists('course_id', $row)) {
            $row['courseId'] = $row['course_id'];
        }
    }
    if ($table === 'schedule') {
        if (array_key_exists('start_time', $row)) {
            $row['start'] = $row['start_time'];
        }
        if (array_key_exists('end_time', $row)) {
            $row['end'] = $row['end_time'];
        }
    }
    return $row;
}

/** Largest photo (after base64 decoding) the summarizer accepts. */
const SUMMARIZE_MAX_IMAGE_BYTES = 4 * 1024 * 1024;

/**
 * Check the optional "image" field of a summarize request.
 * Expected shape: ['mime' => 'image/jpeg', 'data' => '<base64 without the data: prefix>'].
 * Returns an error message, or null when the image is acceptable.
 */
function validate_summarize_image($image): ?string
{
    if (!is_array($image) || !isset($image['mime'], $image['data']) || !is_string($image['mime']) || !is_string($image['data'])) {
        return 'Image must contain "mime" and "data"';
    }
    if (!in_array($image['mime'], ['image/jpeg', 'image/png', 'image/webp'], true)) {
        return 'Only JPEG, PNG or WebP photos are accepted';
    }
    if ($image['data'] === '' || !preg_match('/^[A-Za-z0-9+\/]+={0,2}$/', $image['data'])) {
        return 'Image data is not valid base64';
    }
    // Decoded size without decoding the whole string: 3 bytes per 4 characters minus padding.
    $padding = substr_count(substr($image['data'], -2), '=');
    $bytes = intdiv(strlen($image['data']) * 3, 4) - $padding;
    if ($bytes > SUMMARIZE_MAX_IMAGE_BYTES) {
        return 'Photo is too large (maximum 4 MB)';
    }
    return null;
}

/**
 * Build the Gemini generateContent body. Text-only requests keep the original prompt;
 * with an image, Gemini is asked to read the photographed notes and list the key points.
 */
function build_gemini_request(string $text, ?array $image = null): array
{
    if ($image === null) {
        return ['contents' => [['parts' => [[
            'text' => "Summarize the following chapter clearly, highlight definitions, rules, examples:\n\n" . $text,
        ]]]]];
    }
    return ['contents' => [['parts' => [
        ['text' => "This is a photo of study notes or a textbook page. Read it and list the key points as short bullet points "
            . "(definitions, rules, examples). Answer in the same language as the page. If the photo is unreadable, say so.\n\n"
            . $text],
        ['inline_data' => ['mime_type' => $image['mime'], 'data' => $image['data']]],
    ]]]];
}

/** Clearly labelled sample returned when a photo is sent but no GEMINI_API_KEY is configured. */
function demo_photo_summary(): string
{
    return "[DEMO SAMPLE - no GEMINI_API_KEY is configured, so your photo was NOT read]\n"
        . "- Definition: the derivative measures the rate of change of a function.\n"
        . "- Rule: d/dx (x^n) = n * x^(n-1).\n"
        . "- Example: d/dx (x^3) = 3x^2.\n"
        . "Add a key to env.local to get real key points from your photo.";
}

/**
 * Join the text parts of a decoded Gemini generateContent response.
 * Returns null when the response does not have the expected candidates/content/parts shape.
 */
function extract_gemini_text($result): ?string
{
    if (
        !is_array($result) ||
        !isset($result['candidates'][0]['content']['parts']) ||
        !is_array($result['candidates'][0]['content']['parts'])
    ) {
        return null;
    }
    $text = '';
    foreach ($result['candidates'][0]['content']['parts'] as $part) {
        if (is_array($part) && isset($part['text']) && is_string($part['text'])) {
            $text .= $part['text'];
        }
    }
    return $text;
}
