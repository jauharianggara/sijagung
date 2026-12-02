<?php
return [
    'adminEmail' => 'admin@example.com',
	'version' => '1.0.1',
	'versionDebug' => '1.0.2',
    'bsVersion' => '4',
    // Keep-alive sesi (auto-logout hanya saat tidak aktif): ping tiap pingMs bila ada aktivitas <= activeMs & tab terlihat.
    // 2 Des 2026 (pola SPORA): 5 dtk, diselaraskan dengan authTimeout 60 dtk (idle 1 menit).
    'sessionKeepAlive' => ['pingMs' => 5000, 'activeMs' => 5000],
];
