<?php
// Minimal dependency-free tests for backend/helpers.php.   Run: php tests/run.php
require_once __DIR__ . '/../backend/helpers.php';

$failures = 0;
function check(string $name, bool $ok): void
{
    global $failures;
    echo ($ok ? "PASS " : "FAIL ") . $name . PHP_EOL;
    if (!$ok) {
        $failures++;
    }
}

$parsed = parse_env_lines(['# comment', '', 'DB_HOST=db.local', 'GEMINI_API_KEY="abc123"', "DB_PASS = 'p w'", 'broken line']);
check('parses plain values', $parsed['DB_HOST'] === 'db.local');
check('strips quotes', $parsed['GEMINI_API_KEY'] === 'abc123');
check('trims spaces around = and quotes', $parsed['DB_PASS'] === 'p w');
check('ignores comments and malformed lines', count($parsed) === 3);

check('falls back to default', setting('SMARTSTUDY_UNSET_KEY', [], 'fallback') === 'fallback');
check('uses env.local value', setting('SMARTSTUDY_UNSET_KEY', ['SMARTSTUDY_UNSET_KEY' => 'file'], 'x') === 'file');
putenv('SMARTSTUDY_TEST_KEY=fromenv');
check('real environment wins over env.local', setting('SMARTSTUDY_TEST_KEY', ['SMARTSTUDY_TEST_KEY' => 'file'], 'x') === 'fromenv');
check('missing env file gives empty settings', load_env_file('/nonexistent/env.local') === []);

check('rejects short password', validate_password('short') !== null);
check('accepts 8+ characters', validate_password('longenough') === null);
check('counts Arabic characters correctly', validate_password('كلمةمرور') === null);

$ch = row_to_client('chapters', ['id' => 'h1', 'course_id' => 'c1']);
check('chapter rows get courseId', $ch['courseId'] === 'c1');
$sc = row_to_client('schedule', ['course_id' => 'c1', 'start_time' => '09:00', 'end_time' => '10:00']);
check('schedule rows get courseId/start/end', $sc['courseId'] === 'c1' && $sc['start'] === '09:00' && $sc['end'] === '10:00');
check('course rows are unchanged', row_to_client('courses', ['id' => 'c1', 'name' => 'x']) === ['id' => 'c1', 'name' => 'x']);

// Round trip: the field names row_to_client() sends to the browser are the ones api.php reads back on save.
$dbSchedule = ['id' => 's1', 'user_id' => 7, 'type' => 'class', 'course_id' => 'c9', 'title' => null, 'day' => 'Sun', 'start_time' => '08:00', 'end_time' => '09:30', 'place' => 'B2', 'note' => ''];
$clientSchedule = row_to_client('schedule', $dbSchedule);
check('schedule keeps the original snake_case columns', $clientSchedule['course_id'] === 'c9' && $clientSchedule['start_time'] === '08:00' && $clientSchedule['end_time'] === '09:30');
check('schedule round trip: save reads courseId/start/end', ($clientSchedule['courseId'] ?? null) === 'c9' && ($clientSchedule['start'] ?? null) === '08:00' && ($clientSchedule['end'] ?? null) === '09:30');
check('schedule fields without a mapping pass through', $clientSchedule['day'] === 'Sun' && $clientSchedule['place'] === 'B2' && $clientSchedule['type'] === 'class');
$noCourse = row_to_client('schedule', ['id' => 's2', 'course_id' => null, 'start_time' => '10:00', 'end_time' => '11:00']);
check('a NULL course_id (personal event) stays NULL, not dropped', array_key_exists('courseId', $noCourse) && $noCourse['courseId'] === null);
$partial = row_to_client('schedule', ['id' => 's3']);
check('missing columns are not invented', $partial === ['id' => 's3']);
$chapter = row_to_client('chapters', ['id' => 'h2', 'course_id' => 'c9', 'title' => 'مقدمة', 'points' => ['نقطة ١', 'نقطة ٢']]);
check('chapter keeps Arabic title and decoded points', $chapter['title'] === 'مقدمة' && $chapter['points'] === ['نقطة ١', 'نقطة ٢'] && $chapter['courseId'] === 'c9');
check('chapters never get start/end fields', !array_key_exists('start', $chapter) && !array_key_exists('end', $chapter));
check('unknown tables are left alone', row_to_client('settings', ['course_id' => 'c1', 'start_time' => 'x']) === ['course_id' => 'c1', 'start_time' => 'x']);

$okImg = ['mime' => 'image/jpeg', 'data' => base64_encode('fake-jpeg-bytes')];
check('accepts a small JPEG', validate_summarize_image($okImg) === null);
check('rejects non-array image', validate_summarize_image('x') !== null);
check('rejects missing data', validate_summarize_image(['mime' => 'image/png']) !== null);
check('rejects SVG/other types', validate_summarize_image(['mime' => 'image/svg+xml', 'data' => 'AAAA']) !== null);
check('rejects invalid base64', validate_summarize_image(['mime' => 'image/png', 'data' => 'not base64!!']) !== null);
check('rejects empty data', validate_summarize_image(['mime' => 'image/png', 'data' => '']) !== null);
$big = ['mime' => 'image/png', 'data' => str_repeat('A', (SUMMARIZE_MAX_IMAGE_BYTES / 3 * 4) + 8)];
check('rejects photos over 4 MB', validate_summarize_image($big) !== null);

$textReq = build_gemini_request('hello');
check('text request has one text part', count($textReq['contents'][0]['parts']) === 1 && strpos($textReq['contents'][0]['parts'][0]['text'], 'hello') !== false);
$imgReq = build_gemini_request('', $okImg);
$parts = $imgReq['contents'][0]['parts'];
check('image request adds inline_data', count($parts) === 2 && $parts[1]['inline_data']['mime_type'] === 'image/jpeg' && $parts[1]['inline_data']['data'] === $okImg['data']);
check('demo sample is clearly labelled', strpos(demo_photo_summary(), 'DEMO SAMPLE') !== false);

$gemini = json_decode('{"candidates":[{"content":{"parts":[{"text":"Part one. "},{"text":"Part two."}]}}]}', true);
check('joins all Gemini text parts', extract_gemini_text($gemini) === 'Part one. Part two.');
$arabic = json_decode('{"candidates":[{"content":{"parts":[{"text":"ملخص الفصل"}]}}]}', true);
check('keeps Arabic text from Gemini', extract_gemini_text($arabic) === 'ملخص الفصل');
$mixed = json_decode('{"candidates":[{"content":{"parts":[{"inlineData":{}},{"text":"ok"},{"text":5}]}}]}', true);
check('skips parts without string text', extract_gemini_text($mixed) === 'ok');
check('empty parts give empty text', extract_gemini_text(['candidates' => [['content' => ['parts' => []]]]]) === '');
check('missing candidates is rejected', extract_gemini_text(json_decode('{"error":{"code":400}}', true)) === null);
check('missing parts is rejected', extract_gemini_text(['candidates' => [['finishReason' => 'SAFETY']]]) === null);
check('non-JSON response is rejected', extract_gemini_text(json_decode('<html>', true)) === null);

exit($failures ? 1 : 0);
