<?php

return [
    'paths' => [
        base_path('web/views'),
    ],
    'compiled' => env(
        'VIEW_COMPILED_PATH',
        base_path('system/runtime/framework/views'),
    ),
];
