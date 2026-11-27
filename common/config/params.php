<?php
return [
    'adminEmail' => 'jauhari.anggara@gmail.com',
    'supportEmail' => 'jauhari.anggara@gmail.com',
    'user.passwordResetTokenExpire' => 3600,
	// SPBE E.3 — kunci mati keyH/keyD/keyU/keyP dihapus dari source code (tidak dipakai
	// di mana pun; penanganan kunci kini lewat common/components/KeyManager.php).
	'recaptchaV3' => [
		// Kunci uji Google — siteverify selalu lulus saat pengujian. GANTI dengan
		// pasangan kunci domain asli sebelum produksi (https://www.google.com/recaptcha/admin).
		'siteKey' => '6LeIxAcTAAAAAJcZVRqyHh71UMIEGNQ_MXjiZKhI',
		'secret' => '6LeIxAcTAAAAAGG-vFI1TnRWxMZNFuojJ4WifJWe',
	],
];
