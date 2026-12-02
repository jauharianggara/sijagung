<?php
return [
    'adminEmail' => 'admin@example.com',
	'version' => '1.0.1',
	'versionDebug' => '1.0.2',
    'bsVersion' => '4',
    // Keep-alive sesi (auto-logout hanya saat tidak aktif): ping tiap pingMs bila ada aktivitas <= activeMs & tab terlihat.
    // 2 Des 2026 (ACC user "IDLE 1 JAM SEMUA ACC", pola SPORA): 5 menit (12 req/jam/user), diselaraskan dengan authTimeout 3600 dtk.
    'sessionKeepAlive' => ['pingMs' => 300000, 'activeMs' => 300000],
];
