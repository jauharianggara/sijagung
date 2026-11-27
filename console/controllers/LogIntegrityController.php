<?php

namespace console\controllers;

use yii\console\Controller;
use yii\console\ExitCode;
use common\components\LogIntegrity;

/**
 * SPBE F.5 — CLI penyegelan & verifikasi integritas berkas log (rantai SHA-256).
 *
 * Contoh penggunaan:
 *   php yii log-integrity/seal
 *   php yii log-integrity/verify
 *   php yii log-integrity/seal --manifest=/root/backup-sijagung/log-integrity/manifest.jsonl
 */
class LogIntegrityController extends Controller
{
    /** @var string|null Override path berkas manifes JSON-lines. */
    public $manifest = null;

    public function options($actionID)
    {
        return array_merge(parent::options($actionID), ['manifest']);
    }

    /**
     * Segel berkas log aktif ke dalam manifes rantai SHA-256.
     */
    public function actionSeal()
    {
        $manifestPath = $this->manifest ?: LogIntegrity::defaultManifestPath();
        $targets = LogIntegrity::defaultTargets();
        $sealed = LogIntegrity::sealFiles($targets, $manifestPath);

        $this->stdout("=== SPBE F.5 — Penyegelan Integritas Log (SHA-256 Chain) ===\n");
        $this->stdout('Manifes : ' . $manifestPath . "\n");
        $this->stdout('Disegel : ' . count($sealed) . " berkas\n");
        foreach ($sealed as $e) {
            $this->stdout(sprintf(
                "  [%s] %s | size=%d B | sha256=%s... | chain=%s...\n",
                $e['source_trust'],
                $e['path'],
                $e['size'],
                substr($e['file_sha256'], 0, 12),
                substr($e['chain_hash'], 0, 12)
            ));
        }

        return ExitCode::OK;
    }

    /**
     * Verifikasi keutuhan rantai hash manifes dan status terkini setiap berkas log.
     */
    public function actionVerify()
    {
        $manifestPath = $this->manifest ?: LogIntegrity::defaultManifestPath();
        $res = LogIntegrity::verifyManifest($manifestPath);

        $this->stdout("=== SPBE F.5 — Verifikasi Integritas Log (SHA-256 Chain) ===\n");
        $this->stdout('Manifes      : ' . $manifestPath . "\n");
        $this->stdout('Total entri  : ' . $res['entries'] . "\n");
        $this->stdout('Status rantai: ' . ($res['chain_valid'] ? 'VALID (UTUH)' : 'GAGAL (TAMPERED)') . "\n");

        if (!empty($res['errors'])) {
            foreach ($res['errors'] as $err) {
                $this->stderr('  [ERROR] ' . $err . "\n");
            }
        }

        foreach ($res['files'] as $path => $info) {
            $this->stdout(sprintf(
                "  [%-15s] [%-13s] %s | segel=%d B | kini=%s B | chain=%s...\n",
                $info['status'],
                $info['source_trust'],
                $path,
                $info['sealed_size'],
                $info['current_size'] === null ? '-' : (string) $info['current_size'],
                $info['chain_hash']
            ));
        }

        $tampered = !$res['chain_valid'];
        foreach ($res['files'] as $info) {
            if ($info['status'] === 'DIPOTONG/DIUBAH' || $info['status'] === 'HILANG') {
                $tampered = true;
            }
        }

        return $tampered ? ExitCode::DATAERR : ExitCode::OK;
    }
}
