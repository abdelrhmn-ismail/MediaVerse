<?php

declare(strict_types=1);

use Modules\Sites\Services\PlatformHealthService;

/** Phase 13: Platform health checks Cloudflare R2 only when it is in use or set up (never calls R2 here). */
it('skips the R2 check when R2 is not used', function () {
    config(['media.disk' => 'public', 'filesystems.disks.r2.key' => null, 'filesystems.disks.r2.secret' => null]);

    expect(app(PlatformHealthService::class)->r2())->toBeNull();
});

it('explains what is missing before it tries R2', function () {
    config([
        'media.disk' => 'r2',
        'filesystems.disks.r2.key' => null,
        'filesystems.disks.r2.secret' => null,
        'filesystems.disks.r2.bucket' => 'media-verse',
        'filesystems.disks.r2.url' => null,
    ]);

    $r2 = app(PlatformHealthService::class)->r2();

    expect($r2['active'])->toBeTrue()
        ->and($r2['ok'])->toBeFalse()
        ->and($r2['steps'])->toBe(['write' => false, 'read' => false, 'delete' => false])
        ->and($r2['message'])->toContain('R2_ACCESS_KEY_ID')
        ->and($r2['warning'])->toContain('R2_PUBLIC_URL');
});
