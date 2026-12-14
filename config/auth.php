<?php

return [
    'defaults' => ['guard' => 'web', 'passwords' => 'users'],
    'guards' => ['web' => ['driver' => 'session', 'provider' => 'users']],
    'providers' => ['users' => ['driver' => 'eloquent', 'model' => Modules\Auth\Models\User::class]],
    'passwords' => [],
    'password_timeout' => 10800,
];
