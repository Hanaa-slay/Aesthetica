<?php

declare(strict_types=1);

require dirname(__DIR__) . '/vendor/autoload.php';

foreach (glob(dirname(__DIR__) . '/app/helpers/*.php') ?: [] as $helperFile) {
    require_once $helperFile;
}
