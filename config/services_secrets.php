<?php

return collect(config('providers.allowed_env_keys', []))
    ->mapWithKeys(fn ($k) => [$k => env($k)])
    ->all();
    