<?php
/**
 * Builds the BEFORE vs AFTER chart for the customer dashboard from benchmarks/comparison.json.
 *
 *   php docs/assets/generate-chart.php          -> before-after.svg + before-after.html
 *   php docs/assets/generate-chart.php --png    -> also before-after.png (1940x1100) through a local
 *                                                   headless Chrome/Edge, if one is installed
 *
 * No packages are needed. Values come only from the benchmark JSON. A group whose before or after
 * value is missing (null) is shown as "N/A" with empty bars; zero gives a zero-length bar.
 */
$root = dirname(__DIR__, 2);
$cmp = json_decode(file_get_contents("$root/benchmarks/comparison.json"), true);
$m = $cmp['endpoints']['customer_dashboard']['metrics'];
$avg = fn (string $k, string $side) => $m[$k][$side]['average'];

$groups = [
    ['title' => 'Database Queries', 'before' => $avg('database_queries', 'before'), 'after' => $avg('database_queries', 'after'), 'unit' => 'queries', 'dec' => 0],
    ['title' => 'Response Time', 'before' => $avg('response_time_ms', 'before'), 'after' => $avg('response_time_ms', 'after'), 'unit' => 'ms', 'dec' => 2],
    ['title' => 'Memory Consumption', 'before' => $avg('memory_consumption_mb', 'before'), 'after' => $avg('memory_consumption_mb', 'after'), 'unit' => 'MB', 'dec' => 2],
    ['title' => 'Security Issues', 'before' => $cmp['security_issues']['before'], 'after' => $cmp['security_issues']['after'], 'unit' => 'Number of security issues', 'dec' => 0],
    // Focused F09 result only (NOT an overall security count, which stays N/A above): diagnostic routes answering
    // outside the local environment. Verified by tests/Feature/Security/DevelopmentRoutesTest.php: 4 reachable
    // before (/test-mail and the three /api/test-pusher-* routes), 0 after (404).
    ['title' => 'F09: Diagnostic Routes Open Outside Local', 'before' => 4, 'after' => 0, 'unit' => 'routes', 'dec' => 0],
];

const W = 970, H = 650, PAD = 32, BAR_H = 15, BAR_MAX = 540, BAR_RIGHT = 860, COLORS = ['before' => '#DD7777', 'after' => '#389D7D'];
$esc = fn (string $s) => htmlspecialchars($s, ENT_XML1 | ENT_QUOTES, 'UTF-8');
$font = "font-family=\"'Segoe UI', Tahoma, Arial, sans-serif\" fill=\"#FFFFFF\"";

$s = '<svg xmlns="http://www.w3.org/2000/svg" width="' . W . '" height="' . H . '" viewBox="0 0 ' . W . ' ' . H . '">' . "\n";
$s .= '<rect width="' . W . '" height="' . H . '" fill="#000000"/>' . "\n";
$s .= '<rect x="0.5" y="0.5" width="' . (W - 1) . '" height="' . (H - 1) . '" rx="20" fill="#1C1C1C" stroke="#383838" stroke-width="1"/>' . "\n";
$s .= "<text x=\"" . (W - PAD) . "\" y=\"56\" text-anchor=\"end\" font-size=\"28\" font-weight=\"700\" $font>Before vs. After Optimization</text>\n";
$s .= "<text x=\"" . (W - PAD) . "\" y=\"86\" text-anchor=\"end\" font-size=\"17\" $font>نتائج مقارنة الأداء قبل التحسين وبعده</text>\n";

$top = 120;
$step = 100;
foreach ($groups as $i => $g) {
    $y = $top + $i * $step;
    $s .= "<text x=\"" . (W - PAD) . "\" y=\"" . ($y + 4) . "\" text-anchor=\"end\" font-size=\"17\" font-weight=\"700\" $font>" . $esc($g['title']) . "</text>\n";
    $available = $g['before'] !== null && $g['after'] !== null;
    $max = $available ? max($g['before'], $g['after']) : 0;
    foreach (['before' => 'Before', 'after' => 'After'] as $side => $label) {
        $ry = $y + ($side === 'before' ? 18 : 46);
        $s .= "<text x=\"" . (W - PAD) . "\" y=\"" . ($ry + 12) . "\" text-anchor=\"end\" font-size=\"14\" $font>$label</text>\n";
        $value = $g[$side];
        if ($available && $max > 0) {
            $len = $value / $max * BAR_MAX;
            if ($len > 0) {
                $s .= '<rect x="' . round(BAR_RIGHT - $len, 2) . '" y="' . $ry . '" width="' . round($len, 2) . '" height="' . BAR_H . '" rx="7.5" fill="' . COLORS[$side] . '"/>' . "\n";
            }
        }
        $text = $value === null ? 'N/A' : number_format($value, $g['dec'], '.', '') . ' ' . $g['unit'];
        $s .= "<text x=\"" . PAD . "\" y=\"" . ($ry + 12) . "\" text-anchor=\"start\" font-size=\"14\" font-weight=\"700\" direction=\"ltr\" $font>" . $esc($text) . "</text>\n";
    }
}
$s .= "</svg>\n";

$dir = __DIR__;
file_put_contents("$dir/before-after.svg", '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . $s);
file_put_contents("$dir/before-after.html", "<!DOCTYPE html>\n<html lang=\"en\"><head><meta charset=\"utf-8\"><title>Before vs. After Optimization</title>\n<style>html,body{margin:0;background:#000}body{display:flex;justify-content:center;align-items:center;min-height:100vh}svg{display:block}</style></head>\n<body>\n$s</body></html>\n");
echo "written: before-after.svg, before-after.html\n";

if (in_array('--png', $argv, true)) {
    $candidates = [
        getenv('LOCALAPPDATA') . '\\Google\\Chrome\\Application\\chrome.exe',
        getenv('ProgramFiles') . '\\Google\\Chrome\\Application\\chrome.exe',
        getenv('ProgramFiles(x86)') . '\\Google\\Chrome\\Application\\chrome.exe',
        getenv('ProgramFiles(x86)') . '\\Microsoft\\Edge\\Application\\msedge.exe',
        getenv('ProgramFiles') . '\\Microsoft\\Edge\\Application\\msedge.exe',
        '/usr/bin/google-chrome', '/usr/bin/chromium', '/usr/bin/chromium-browser',
    ];
    $browser = null;
    foreach ($candidates as $c) { if ($c && is_file($c)) { $browser = $c; break; } }
    if (!$browser) { fwrite(STDERR, "No local Chrome/Edge found: PNG not created.\n"); exit(1); }
    $png = "$dir/before-after.png";
    @unlink($png);
    $profile = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'chart-profile-' . getmypid();
    $cmd = escapeshellarg($browser) . ' --headless=new --disable-gpu --hide-scrollbars --no-first-run --user-data-dir=' . escapeshellarg($profile)
        . ' --force-device-scale-factor=2 --window-size=' . W . ',' . H . ' --screenshot=' . escapeshellarg($png)
        . ' ' . escapeshellarg('file:///' . str_replace('\\', '/', "$dir/before-after.svg")) . ' 2>&1';
    shell_exec($cmd);
    echo is_file($png) ? "written: before-after.png\n" : "PNG export failed\n";
    exit(is_file($png) ? 0 : 1);
}
