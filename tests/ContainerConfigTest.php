<?php

declare(strict_types=1);

namespace SineFine\PromImport\Tests;

use DI\ContainerBuilder;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use SineFine\PromImport\Application\Import\ImportBatchService;
use SineFine\PromImport\Application\Import\ImportService;
use SineFine\PromImport\Application\Import\ProductManager;
use SineFine\PromImport\Application\Import\XmlParser;
use SineFine\PromImport\Application\Import\XmlService;
use SineFine\PromImport\Application\Sync\SyncPriceService;
use SineFine\PromImport\Domain\Category\CategoryRepositoryInterface;
use SineFine\PromImport\Domain\Common\FileServiceInterface;
use SineFine\PromImport\Domain\Common\ImportProgressRepositoryInterface;
use SineFine\PromImport\Domain\Common\OptionRepositoryInterface;
use SineFine\PromImport\Domain\Common\XmlParserInterface;
use SineFine\PromImport\Domain\Feed\FeedRepositoryInterface;
use SineFine\PromImport\Domain\Import\ImportRepositoryInterface;
use SineFine\PromImport\Domain\Product\ImageAttachable;
use SineFine\PromImport\Domain\Product\ProductManagerInterface;
use SineFine\PromImport\Domain\Product\ProductRepositoryInterface;
use SineFine\PromImport\Domain\Queue\TaskQueueInterface;
use SineFine\PromImport\Infrastructure\Admin\Assets;
use SineFine\PromImport\Infrastructure\Admin\MenuPage;
use SineFine\PromImport\Infrastructure\Container\ContainerConfig;
use SineFine\PromImport\Infrastructure\Cron\ImportChecker;
use SineFine\PromImport\Infrastructure\File\FileService;
use SineFine\PromImport\Infrastructure\Hooks\HookRegistrar;
use SineFine\PromImport\Infrastructure\Http\WpHttpClient;
use SineFine\PromImport\Infrastructure\Logging\FileHandler;
use SineFine\PromImport\Infrastructure\Logging\HandlerInterface;
use SineFine\PromImport\Infrastructure\Logging\WpLogger;
use SineFine\PromImport\Infrastructure\Persistence\CategoryRepository;
use SineFine\PromImport\Infrastructure\Persistence\FeedRepository;
use SineFine\PromImport\Infrastructure\Persistence\ImageProductService;
use SineFine\PromImport\Infrastructure\Persistence\ImportProgressRepository;
use SineFine\PromImport\Infrastructure\Persistence\ImportRepository;
use SineFine\PromImport\Infrastructure\Persistence\OptionRepository;
use SineFine\PromImport\Infrastructure\Persistence\ProductRepository;
use SineFine\PromImport\Infrastructure\Queue\ActionSchedulerTaskQueue;
use SineFine\PromImport\Infrastructure\Queue\QueueManager;
use SineFine\PromImport\Presentation\AdminController;
use SineFine\PromImport\Presentation\Middleware\AuthMiddleware;
use SineFine\PromImport\Presentation\Middleware\NonceMiddleware;
use SineFine\PromImport\Presentation\Rest\ImportRestController;
use SineFine\PromImport\Presentation\Rest\ImportRestV2Controller;

class ContainerConfigTest extends TestCase
{
    /**
     * @return array<class-string, class-string|null>
     */
    private static function definitions(): array
    {
        return [
            ImportRepositoryInterface::class => ImportRepository::class,
            ProductRepositoryInterface::class => ProductRepository::class,
            FeedRepositoryInterface::class => FeedRepository::class,
            OptionRepositoryInterface::class => OptionRepository::class,
            CategoryRepositoryInterface::class => CategoryRepository::class,
            ImportProgressRepositoryInterface::class => ImportProgressRepository::class,
            LoggerInterface::class => WpLogger::class,
            HandlerInterface::class => FileHandler::class,
            XmlParserInterface::class => XmlParser::class,
            ImageAttachable::class => ImageProductService::class,
            HookRegistrar::class => HookRegistrar::class,
            MenuPage::class => MenuPage::class,
            Assets::class => Assets::class,
            WpHttpClient::class => WpHttpClient::class,
            XmlService::class => XmlService::class,
            ProductManagerInterface::class => ProductManager::class,
            TaskQueueInterface::class => ActionSchedulerTaskQueue::class,
            ImportBatchService::class => ImportBatchService::class,
            QueueManager::class => QueueManager::class,
            ImportService::class => ImportService::class,
            ImportChecker::class => ImportChecker::class,
            SyncPriceService::class => SyncPriceService::class,
            FileServiceInterface::class => FileService::class,
            AuthMiddleware::class => AuthMiddleware::class,
            NonceMiddleware::class => NonceMiddleware::class,
            AdminController::class => AdminController::class,
            ImportRestController::class => ImportRestController::class,
            ImportRestV2Controller::class => ImportRestV2Controller::class,
        ];
    }

    public function test_all_definitions_resolve_to_expected_instances(): void
    {
        $builder = new ContainerBuilder();
        $builder->addDefinitions(ContainerConfig::getConfig());
        $container = $builder->build();

        foreach (self::definitions() as $key => $expected) {
            $this->assertTrue($container->has($key), "Container has no definition for {$key}");

            $instance = $container->get($key);
            $this->assertInstanceOf($expected, $instance, "Wrong instance resolved for {$key}");
        }
    }

    public function test_import_batch_service_resolves_with_default_batch_size(): void
    {
        $builder = new ContainerBuilder();
        $builder->addDefinitions(ContainerConfig::getConfig());
        $container = $builder->build();

        $service = $container->get(ImportBatchService::class);

        $this->assertSame(20, $service->getBatchSize());
        $this->assertSame(0, $service->getDelayBetweenBatches());
    }

    public function test_scalar_parameters_are_defined(): void
    {
        $builder = new ContainerBuilder();
        $builder->addDefinitions(ContainerConfig::getConfig());
        $container = $builder->build();

        $this->assertNotEmpty($container->get('logger.file'));
        $this->assertNotEmpty($container->get('nonce.action'));
    }
}
