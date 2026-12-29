<?php

declare(strict_types=1);

namespace E2E\Tests;

use E2E\TestApplication;
use Symfony\Component\Console\Tester\ApplicationTester;
use Testo\Assert;
use Testo\Test;

#[Test]
final class ViewsSyncTest
{
    public function createsAndSynchronizesViews(): void
    {
        $app = TestApplication::start();

        try {
            $defaultConnection = $app->connection(TestApplication::DEFAULT_CONNECTION);

            Assert::same($app->viewNames(TestApplication::DEFAULT_CONNECTION), []);
            Assert::same($app->viewNames(TestApplication::SECONDARY_CONNECTION), []);

            $tester = new ApplicationTester($app->application);
            $exitCode = $tester->run(['command' => 'doctrine:views:sync']);

            Assert::same($exitCode, 0);
            Assert::same($app->viewNames(TestApplication::DEFAULT_CONNECTION), ['users_names', 'users_view']);
            Assert::same($app->viewNames(TestApplication::SECONDARY_CONNECTION), []);
            Assert::same($app->metadataViewNames(TestApplication::DEFAULT_CONNECTION), ['users_names', 'users_view']);
            Assert::same(
                $defaultConnection->executeQuery('SELECT username FROM users_names ORDER BY username')->fetchFirstColumn(),
                ['bar', 'foo'],
            );

            $tester = new ApplicationTester($app->application);
            $exitCode = $tester->run(['command' => 'doctrine:views:sync']);

            Assert::same($exitCode, 0);
            Assert::string($tester->getDisplay())->contains('Drop view "users_names"')->contains('Create view "users_names"');
            Assert::same($app->viewNames(TestApplication::DEFAULT_CONNECTION), ['users_names', 'users_view']);
            Assert::same($app->metadataViewNames(TestApplication::DEFAULT_CONNECTION), ['users_names', 'users_view']);

            $tester = new ApplicationTester($app->application);
            $exitCode = $tester->run([
                'command' => 'doctrine:views:sync',
                '--conn' => TestApplication::SECONDARY_CONNECTION,
            ]);

            Assert::same($exitCode, 0);
            Assert::same($app->viewNames(TestApplication::DEFAULT_CONNECTION), ['users_names', 'users_view']);
            Assert::same(
                $app->viewNames(TestApplication::SECONDARY_CONNECTION),
                ['secondary_users', 'users_names', 'users_view'],
            );
            Assert::same(
                $app->metadataViewNames(TestApplication::SECONDARY_CONNECTION),
                ['secondary_users', 'users_names', 'users_view'],
            );
        } finally {
            $app->close();
        }
    }
}
