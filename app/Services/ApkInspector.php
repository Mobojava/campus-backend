<?php

namespace App\Services;

use Illuminate\Support\Facades\Process;
use Throwable;

class ApkInspector
{
    /**
     * @return array{version_code: int|null, version_name: string|null, package: string|null}
     */
    public function inspect(string $absolutePath): array
    {
        $badging = $this->run([
            (string) config('app_releases.aapt2_path', 'aapt2'),
            'dump',
            'badging',
            $absolutePath,
        ]);

        if ($badging !== null) {
            $versionCode = preg_match("/versionCode='(\\d+)'/", $badging, $codeMatch) ? (int) $codeMatch[1] : null;
            $versionName = preg_match("/versionName='([^']+)'/", $badging, $nameMatch) ? $nameMatch[1] : null;
            $package = preg_match("/package: name='([^']+)'/", $badging, $packageMatch) ? $packageMatch[1] : null;

            if ($versionCode !== null || $versionName !== null || $package !== null) {
                return ['version_code' => $versionCode, 'version_name' => $versionName, 'package' => $package];
            }
        }

        $analyzer = (string) config('app_releases.apkanalyzer_path', 'apkanalyzer');
        $versionOutput = $this->run([$analyzer, 'manifest', 'version-code', $absolutePath]);

        if ($versionOutput !== null && is_numeric(trim($versionOutput))) {
            $packageOutput = $this->run([$analyzer, 'manifest', 'application-id', $absolutePath]);
            $nameOutput = $this->run([$analyzer, 'manifest', 'version-name', $absolutePath]);

            return [
                'version_code' => (int) trim($versionOutput),
                'version_name' => $nameOutput !== null ? trim($nameOutput) : null,
                'package' => $packageOutput !== null ? trim($packageOutput) : null,
            ];
        }

        return ['version_code' => null, 'version_name' => null, 'package' => null];
    }

    /**
     * @param  array<int, string>  $command
     */
    private function run(array $command): ?string
    {
        try {
            $result = Process::timeout(15)->run($command);

            return $result->successful() ? $result->output() : null;
        } catch (Throwable) {
            return null;
        }
    }
}
