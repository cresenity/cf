<?php

return [
    'sse' => [
        // Demo SSE (demo/module/broadcast/sse) memakai driver sse tanpa mengubah broadcast.default.
        'enabled' => true,
        'max_lifetime' => 300,
        'resume_lifetime' => 60,
        'ping' => [
            'enable' => true,
            'frequency' => 30,
            'eager_env' => 'local',
        ],
    ],
];
