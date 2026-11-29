<?php

namespace App\Tests\Unit;

use App\Domain\Images\LocalStorage;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\File\File;
use Symfony\Component\Uid\UuidV4;

class LocalStorageTest extends TestCase
{
    public function testRoundTripAndDelete(): void
    {
        $dir = sys_get_temp_dir().'/lrp-'.UuidV4::v4();
        $storage = new LocalStorage($dir);
        $src = tempnam(sys_get_temp_dir(), 'src');
        file_put_contents($src, 'hello');
        $key = UuidV4::v4()->toString();

        $this->assertSame($key, $storage->put(new File($src), $key));
        $this->assertSame('hello', file_get_contents($storage->path($key)));

        $storage->delete($key);
        $this->assertFileDoesNotExist($storage->path($key));
        unlink($src);
        rmdir($dir);
    }

    public function testRefusesNonUuidKeys(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new LocalStorage('/tmp/x')->path('../../etc/passwd');
    }
}
