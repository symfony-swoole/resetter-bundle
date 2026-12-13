<?php

declare(strict_types=1);

namespace SwooleBundle\ResetterBundle\Tests\Functional;

use Exception;
use InvalidArgumentException;
use Override;
use RuntimeException;
use SwooleBundle\ResetterBundle\Tests\Functional\app\AppKernel;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Console\Input\StringInput;
use Symfony\Component\Console\Output\BufferedOutput;
use Symfony\Component\Filesystem\Exception\IOException;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpKernel\KernelInterface;

abstract class TestCase extends KernelTestCase
{
    private static ?Application $application = null;

    /**
     * @throws IOException
     */
    #[Override]
    public static function setUpBeforeClass(): void
    {
        static::deleteTmpDir();
    }

    /**
     * @throws IOException
     */
    #[Override]
    public static function tearDownAfterClass(): void
    {
        static::deleteTmpDir();
    }

    /**
     * @throws Exception
     */
    #[Override]
    protected function tearDown(): void
    {
        parent::tearDown();

        if (self::$application === null) {
            return;
        }

        self::$application = null;
    }

    /**
     * @throws IOException
     */
    protected static function deleteTmpDir(): void
    {
        $dir = sys_get_temp_dir() . '/' . static::getVarDir();

        if (!file_exists($dir)) {
            return;
        }

        $filesystem = new Filesystem();
        $filesystem->remove($dir);
    }

    #[Override]
    protected static function getKernelClass(): string
    {
        require_once __DIR__ . '/app/AppKernel.php';

        return AppKernel::class;
    }

    /**
     * @inheritdoc
     * @throws InvalidArgumentException
     */
    #[Override]
    protected static function createKernel(array $options = []): KernelInterface
    {
        $class = self::getKernelClass();

        if (!isset($options['test_case'])) {
            throw new InvalidArgumentException('The option "test_case" must be set.');
        }

        return new $class(
            static::getVarDir(),
            $options['test_case'],
            $options['root_config'] ?? 'configs/config.php',
            $options['environment'] ?? strtolower(static::getVarDir() . $options['test_case']),
            $options['debug'] ?? true
        );
    }

    /**
     * Creates a Client.
     *
     * @param array<string, string> $server An array of server parameters
     */
    protected static function createClient(
        array $server = [],
        string $rootConfig = 'configs/config.php',
    ): KernelBrowser {
        static::bootTestKernel($rootConfig);

        $client = self::getContainer()->get('test.client');
        $client->setServerParameters($server);

        return $client;
    }

    /**
     * @throws Exception
     */
    protected static function runConsoleCommand(string $command): void
    {
        $output = new BufferedOutput();
        $exitCode = self::getApplication()->run(new StringInput($command), $output);

        // Loud, because a setup command that fails quietly leaves a test to fail somewhere unrelated - a
        // schema that was never created shows up as a request counted twice.
        if ($exitCode !== 0) {
            throw new RuntimeException(
                sprintf(
                    'The command "%s" failed with exit code %d:%s%s',
                    $command,
                    $exitCode,
                    PHP_EOL,
                    $output->fetch()
                ),
            );
        }
    }

    protected static function bootTestKernel(string $rootConfig = 'configs/config.php'): void
    {
        self::bootKernel(['test_case' => static::getTestCase(), 'root_config' => $rootConfig]);
    }

    abstract protected static function getTestCase(): string;

    protected static function getApplication(): Application
    {
        if (self::$application === null) {
            self::$application = new Application(self::$kernel);
            self::$application->setAutoExit(false);
        }

        return self::$application;
    }

    protected static function getVarDir(): string
    {
        return 'PFCBB' . substr(strrchr(static::class, '\\'), 1);
    }
}
