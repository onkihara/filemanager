<?php

$out = [];
$artisan = dirname(__FILE__).'/../artisan';

exec("php $artisan cache:clear", $out);
exec("php $artisan config:clear", $out);
exec("php $artisan config:cache", $out);
// omit the routes cache

foreach ($out as $o) {
    if (! empty($o)) {
        echo $o.'<br>';
    }
}
