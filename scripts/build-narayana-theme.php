<?php

$base = dirname(__DIR__);
$source = $base.'/theme-packages/narayana-consulting';
$target = $base.'/theme-packages/narayana-consulting.zip';

if (! is_dir($source)) {
    fwrite(STDERR, "Source theme directory not found.\n");
    exit(1);
}

@unlink($target);

$zip = new ZipArchive;

if ($zip->open($target, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
    fwrite(STDERR, "Unable to create ZIP archive.\n");
    exit(1);
}

$files = new RecursiveIteratorIterator(
    new RecursiveDirectoryIterator($source, RecursiveDirectoryIterator::SKIP_DOTS)
);

foreach ($files as $file) {
    if (! $file->isFile() || $file->isLink()) {
        continue;
    }

    $path = $file->getPathname();
    $relative = 'narayana-consulting/'.ltrim(substr($path, strlen($source)), '/\\');
    $zip->addFile($path, $relative);
}

$zip->close();
echo "Built: theme-packages/narayana-consulting.zip\n";
