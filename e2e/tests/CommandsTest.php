<?php

declare(strict_types=1);

namespace E2E\Tests;

use E2E\TestApplication;
use Symfony\Component\Console\Tester\ApplicationTester;
use Testo\Assert;
use Testo\Test;

#[Test]
final class CommandsTest
{
    public function registersAllCommands(): void
    {
        $app = TestApplication::start();

        try {
            foreach ([
                'doctrine:views:drop',
                'doctrine:views:info',
                'doctrine:views:list',
                'doctrine:views:sync',
                'doctrine:views:tree',
            ] as $name) {
                Assert::true($app->application->has($name));
                Assert::same($app->application->find($name)->getName(), $name);
            }
        } finally {
            $app->close();
        }
    }

    public function runsAllCommands(): void
    {
        $app = TestApplication::start();

        try {
            $exitCode = (new ApplicationTester($app->application))->run([
                'command' => 'doctrine:views:sync',
            ]);
            Assert::same($exitCode, 0);

            $exitCode = (new ApplicationTester($app->application))->run([
                'command' => 'doctrine:views:sync',
                '--conn' => TestApplication::SECONDARY_CONNECTION,
            ]);
            Assert::same($exitCode, 0);

            $tester = new ApplicationTester($app->application);
            $exitCode = $tester->run(['command' => 'doctrine:views:list', '--plain' => true]);
            Assert::same($exitCode, 0);
            Assert::string($tester->getDisplay())->contains('users_names')->contains('users_view');

            $tester = new ApplicationTester($app->application);
            $exitCode = $tester->run([
                'command' => 'doctrine:views:list',
                '--plain' => true,
                '--conn' => TestApplication::SECONDARY_CONNECTION,
            ]);
            Assert::same($exitCode, 0);
            Assert::string($tester->getDisplay())
                ->contains('secondary_users')
                ->contains('users_names')
                ->contains('users_view');

            $tester = new ApplicationTester($app->application);
            $exitCode = $tester->run([
                'command' => 'doctrine:views:info',
                'view' => 'users_view',
                '--sql' => true,
                '--plain' => true,
            ]);
            Assert::same($exitCode, 0);
            Assert::string($tester->getDisplay())->contains('SELECT id, username FROM users');

            $tester = new ApplicationTester($app->application);
            $exitCode = $tester->run([
                'command' => 'doctrine:views:info',
                'view' => 'users_names',
                '--dependencies' => true,
                '--plain' => true,
                '--conn' => TestApplication::SECONDARY_CONNECTION,
            ]);
            Assert::same($exitCode, 0);
            Assert::string($tester->getDisplay())->contains('users_view');

            $tester = new ApplicationTester($app->application);
            $exitCode = $tester->run([
                'command' => 'doctrine:views:tree',
                '--conn' => TestApplication::SECONDARY_CONNECTION,
            ]);
            Assert::same($exitCode, 0);
            Assert::string($tester->getDisplay())
                ->contains('secondary_users')
                ->contains('users_names')
                ->contains('users_view');

            $tester = new ApplicationTester($app->application);
            $exitCode = $tester->run([
                'command' => 'doctrine:views:drop',
                '--conn' => TestApplication::SECONDARY_CONNECTION,
            ]);
            Assert::same($exitCode, 0);
            Assert::same($app->viewNames(TestApplication::DEFAULT_CONNECTION), ['users_names', 'users_view']);
            Assert::same($app->viewNames(TestApplication::SECONDARY_CONNECTION), []);
            Assert::same($app->metadataViewNames(TestApplication::DEFAULT_CONNECTION), ['users_names', 'users_view']);
            Assert::same($app->metadataViewNames(TestApplication::SECONDARY_CONNECTION), []);
        } finally {
            $app->close();
        }
    }
}
