<?php
/**
 * Simple static builder for this PHP site.
 *
 * Usage: php build.php
 * It will render each top-level .php file (except header.php and footer.php)
 * and write the output to public/<name>.html. It also copies the assets/ folder.
 */

ini_set('display_errors', 1);
error_reporting(E_ALL);

$root = __DIR__;
$outDir = $root . DIRECTORY_SEPARATOR . 'public';

if (!is_dir($outDir)) {
    mkdir($outDir, 0755, true);
}

$exclude = [
    'header.php',
    'footer.php',
    'build.php',
    'README.md',
    'composer.json',
    'composer.lock',
    '.git',
];

$phpFiles = glob($root . DIRECTORY_SEPARATOR . '*.php');

foreach ($phpFiles as $file) {
    $name = basename($file);
    if (in_array($name, $exclude, true)) {
        continue;
    }

    // Render the page by including it and capturing output
    ob_start();
    // Make sure includes inside pages resolve relative to project root
    chdir($root);
    include $file;
    $html = ob_get_clean();

    // Rewrite internal links from .php to .html (href and form actions)
    $html = preg_replace('#(href|action)=("|\')([^"\']+)\.php(\2)#i', '$1=$2$3.html$4', $html);

    // Write output file
    $base = pathinfo($name, PATHINFO_FILENAME);
    $outPath = $outDir . DIRECTORY_SEPARATOR . ($base === 'index' ? 'index.html' : $base . '.html');
    file_put_contents($outPath, $html);
    echo "Wrote: " . str_replace($root . DIRECTORY_SEPARATOR, '', $outPath) . PHP_EOL;
}

// Recursively copy assets directory if present
function rr_copy($src, $dst) {
    $dir = opendir($src);
    @mkdir($dst, 0755, true);
    while(false !== ( $file = readdir($dir)) ) {
        if (( $file != '.' ) && ( $file != '..' )) {
            $srcPath = $src . DIRECTORY_SEPARATOR . $file;
            $dstPath = $dst . DIRECTORY_SEPARATOR . $file;
            if ( is_dir($srcPath) ) {
                rr_copy($srcPath, $dstPath);
            }
            else {
                copy($srcPath, $dstPath);
            }
        }
    }
    closedir($dir);
}

$assetsSrc = $root . DIRECTORY_SEPARATOR . 'assets';
$assetsDst = $outDir . DIRECTORY_SEPARATOR . 'assets';
if (is_dir($assetsSrc)) {
    echo "Copying assets...\n";
    rr_copy($assetsSrc, $assetsDst);
    echo "Assets copied to public/assets/\n";
} else {
    echo "No assets/ directory found, skipping copy.\n";
}

echo "Build complete. Output directory: public/\n";
