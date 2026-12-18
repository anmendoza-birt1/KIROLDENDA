<?php

spl_autoload_register(function (string $class): void {

    $prefixes = [
        'App\\'  => __DIR__ . '/app/',
        'Core\\' => __DIR__ . '/core/',
    ];

    foreach ($prefixes as $prefix => $directory) {

        if (str_starts_with($class, $prefix)) {

            $relativeClass = substr($class, strlen($prefix));

            $parts = explode('\\', $relativeClass);
            $className = array_pop($parts);

            $directories = array_map('strtolower', $parts);

            $file = $directory
                . implode('/', $directories)
                . (count($directories) ? '/' : '')
                . $className
                . '.php';

            if (file_exists($file)) {
                require_once $file;
            }

            return;
        }
    }
});