<?php

/*
 * Runs PictureMaker in a process of its own, so that a test can give it a real memory_limit instead of the test run's:
 * a picture that is too large for PHP's memory ends the process, and only a process of its own can show that.
 *
 *     php -d memory_limit=256M tests/Support/picture-probe.php <picture> <folder for the WebP files>
 *
 * Prints one line of JSON: {"status": "made", "peak": <MiB>, ...} or {"status": "refused", "message": "...", "peak": ...}.
 * Nothing is printed when PHP runs out of memory, which is what the test looks for.
 */

use App\Media\FileKind;
use App\Media\PictureMaker;
use App\Media\RefusedFile;
use Illuminate\Contracts\Console\Kernel;

require dirname(__DIR__, 2).'/vendor/autoload.php';

$app = require dirname(__DIR__, 2).'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

[, $path, $folder] = $argv;

try {
    $made = PictureMaker::make($path, FileKind::detect($path), $folder, 'probe');
    $answer = ['status' => 'made', 'width' => $made['width'], 'height' => $made['height'], 'widths' => $made['widths']];
} catch (RefusedFile $refused) {
    $answer = ['status' => 'refused', 'message' => $refused->getMessage()];
}

echo json_encode([...$answer, 'peak' => round(memory_get_peak_usage(true) / 1048576, 1)]), "\n";
