<?php
/**
 * PhPIniSetter.
 *
 * @copyright Copyright (c) 2016 Felix Sandström
 * @license   MIT
 */

namespace PhpIniSetter;

use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Tester\CommandTester;

/**
 * @author Felix Sandström <http://github.com/felixsand>
 */
class PhPIniSetterTest extends TestCase
{
    /**
     * @var string
     */
    private string $phpIniTestFile;

    /**
     * @var string
     */
    private string $phpIniTestContent;

    protected function setUp(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'phpIniSetterTestFile');
        if ($path === false) {
            throw new \RuntimeException('Could not create temporary file.');
        }
        $this->phpIniTestFile = $path;
        $this->phpIniTestContent = <<<INI_EOF
[PHP]

bogus_config_one = On
; A comment that should not be changed
; bogus_config_in_comment = On

[Section]
; More comments that should not be changed
section.bogus_config = Off

INI_EOF;
        if (!file_put_contents($this->phpIniTestFile, $this->phpIniTestContent)) {
            throw new \RuntimeException('Could not write temporary file for Integration test');
        }
    }

    public function testPhpIniSetting(): void
    {
        $this->assertEquals($this->phpIniTestContent, file_get_contents($this->phpIniTestFile));

        $command = new PhpIniSetter();
        $commandTester = new CommandTester($command);

        $this->assertEquals(0, $commandTester->execute([
            'configKey' => 'bogus_config_one',
            'configValue' => 'Off',
            '--file' => $this->phpIniTestFile,
        ]));

        $this->assertEquals(0, $commandTester->execute([
            'configKey' => 'section.bogus_config',
            'configValue' => 'On',
            '--file' => $this->phpIniTestFile,
        ]));

        $this->assertEquals(0, $commandTester->execute([
            'configKey' => 'bogus_config_in_comment',
            'configValue' => 'Off',
            '--file' => $this->phpIniTestFile,
        ]));

        $expectedPhpIniContent = <<<INI_EOF
[PHP]

bogus_config_one = Off
; A comment that should not be changed
; bogus_config_in_comment = On

[Section]
; More comments that should not be changed
section.bogus_config = On
bogus_config_in_comment = Off

INI_EOF;

        $this->assertEquals($expectedPhpIniContent, file_get_contents($this->phpIniTestFile));
    }

    public function testNonExistingIniFile(): void
    {
        $command = new PhpIniSetter();
        $commandTester = new CommandTester($command);
        $this->assertEquals(1, $commandTester->execute([
            'configKey' => 'bogus_config_one',
            'configValue' => 'Off',
            '--file' => dirname(__FILE__) . '/thisFileShouldNotExist',
        ]));
    }

    public function testNonWriteableFile(): void
    {
        if (!file_exists('/dev/random')) {
            $this->markTestSkipped('Requires a Unix device file.');
        }
        $command = new PhpIniSetter();
        $commandTester = new CommandTester($command);
        $this->assertEquals(1, $commandTester->execute([
            'configKey' => 'bogus_config_one',
            'configValue' => 'Off',
            '--file' => '/dev/random',
        ]));
    }

    public function testNoContentWritten(): void
    {
        if (!file_exists('/dev/null')) {
            $this->markTestSkipped('Requires a Unix device file.');
        }
        $command = new PhpIniSetter();
        $commandTester = new CommandTester($command);
        $this->assertEquals(1, $commandTester->execute([
            'configKey' => 'bogus_config_one',
            'configValue' => 'Off',
            '--file' => '/dev/null',
        ]));
    }

    public function testInvalidDirectiveReturnsInvalid(): void
    {
        $tester = new CommandTester(new PhpIniSetter());
        $this->assertSame(2, $tester->execute([
            'configKey' => 'memory_limit',
            'configValue' => "128M\nother=1",
            '--file' => $this->phpIniTestFile,
        ]));
        $this->assertSame($this->phpIniTestContent, file_get_contents($this->phpIniTestFile));
    }

    protected function tearDown(): void
    {
        unlink($this->phpIniTestFile);
    }
}
