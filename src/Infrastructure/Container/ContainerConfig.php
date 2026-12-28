<?php

namespace SineFine\PromImport\Infrastructure\Container;

use Psr\Log\LoggerInterface;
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
use SineFine\PromImport\Domain\Feed\Feed;
use SineFine\PromImport\Domain\Feed\FeedRepositoryInterface;
use SineFine\PromImport\Domain\Import\ImportRepositoryInterface;
use SineFine\PromImport\Domain\Product\ImageAttachable;
use SineFine\PromImport\Domain\Product\ProductManagerInterface;
use SineFine\PromImport\Domain\Product\ProductRepositoryInterface;
use SineFine\PromImport\Infrastructure\Admin\Assets;
use SineFine\PromImport\Infrastructure\Admin\MenuPage;
use SineFine\PromImport\Infrastructure\File\FileService;
use SineFine\PromImport\Infrastructure\Hooks\HookRegistrar;
use SineFine\PromImport\Infrastructure\Http\WpHttpClient;
use SineFine\PromImport\Infrastructure\Logging\FileHandler;
use SineFine\PromImport\Infrastructure\Logging\HandlerInterface;
use SineFine\PromImport\Infrastructure\Logging\WpLogger;
use SineFine\PromImport\Infrastructure\Persistence\CategoryRepository;
use SineFine\PromImport\Infrastructure\Persistence\FeedRepository;
use SineFine\PromImport\Infrastructure\Persistence\ImageProductService;
use SineFine\PromImport\Infrastructure\Persistence\ImportRepository;
use SineFine\PromImport\Infrastructure\Persistence\OptionRepository;
use SineFine\PromImport\Infrastructure\Persistence\ProductRepository;
use SineFine\PromImport\Application\Import\ImportBatchService;
use SineFine\PromImport\Domain\Queue\TaskQueueInterface;
use SineFine\PromImport\Infrastructure\Cron\ImportChecker;
use SineFine\PromImport\Infrastructure\Persistence\ImportProgressRepository;
use SineFine\PromImport\Infrastructure\Queue\ActionSchedulerTaskQueue;
use SineFine\PromImport\Infrastructure\Queue\QueueManager;
use SineFine\PromImport\Presentation\AdminController;
use SineFine\PromImport\Presentation\Middleware\AuthMiddleware;
use SineFine\PromImport\Presentation\Middleware\NonceMiddleware;
use SineFine\PromImport\Presentation\Rest\ImportRestController;
use SineFine\PromImport\Presentation\Rest\ImportRestV2Controller;
use function DI\autowire;
use function DI\create;
use function DI\get;
use function DI\string;

class ContainerConfig
{

    private const CACHE_DIRECTORY = 'cache';
    private const LOG_DIRECTORY = 'log';
    /**
     * @return array<string, mixed>
     */
    public static function getConfig(): array
    {
        return [
        //Repositories
            ImportRepositoryInterface::class          => create( ImportRepository::class ),
            ProductRepositoryInterface::class         => autowire( ProductRepository::class ),
            FeedRepositoryInterface::class            => autowire( FeedRepository::class ),
            OptionRepositoryInterface::class          => create( OptionRepository::class ),
            CategoryRepositoryInterface::class        => create( CategoryRepository::class ),
            ImportProgressRepositoryInterface::class  => create( ImportProgressRepository::class ),

        //Services
            LoggerInterface::class                    => autowire( WpLogger::class ),
            HandlerInterface::class                   => create( FileHandler::class )
                ->constructor(
                    get( 'logger.file' ),
                ),
            XmlParserInterface::class                 => create( XmlParser::class ),
            ImageAttachable::class                    => autowire( ImageProductService::class ),
            HookRegistrar::class                      => create( HookRegistrar::class ),
            MenuPage::class                           => autowire( MenuPage::class ),
            Assets::class                             => autowire( Assets::class ),
            WpHttpClient::class                       => create( WpHttpClient::class ),
            XmlService::class                         => autowire( XmlService::class ),
            ProductManagerInterface::class            => autowire( ProductManager::class ),
            TaskQueueInterface::class                 => create( ActionSchedulerTaskQueue::class ),
            ImportBatchService::class                 => autowire( ImportBatchService::class ),
            QueueManager::class                       => autowire( QueueManager::class ),
            ImportService::class                      => autowire( ImportService::class ),
            ImportChecker::class                      => autowire( ImportChecker::class ),
            SyncPriceService::class                   => autowire( SyncPriceService::class ),
            FileServiceInterface::class               => create( FileService::class ),

        // Middlewares
            AuthMiddleware::class                     => create( AuthMiddleware::class ),
            NonceMiddleware::class                    => create( NonceMiddleware::class )
                ->constructor( get( 'nonce.action' ) ),

        // Controllers
            AdminController::class                    => autowire( AdminController::class )
                ->method(
                    'setMiddlewares',
                    [get( AuthMiddleware::class )]
                ),
            ImportRestController::class               => autowire( ImportRestController::class ),
            ImportRestV2Controller::class             => autowire( ImportRestV2Controller::class ),

            'logger.filepath'     => DIRECTORY_SEPARATOR . SINEFINE_PROMIMPORT_PLUGIN_DIR . DIRECTORY_SEPARATOR . self::LOG_DIRECTORY,
            'logger.file'     => string('{logger.filepath}/import-plugin.log'),
            'nonce.action' => 'sinefine_promimport_nonce',
        ];
    }

    public static function getCommonDir(): string
    {
        return wp_upload_dir()['basedir'] . DIRECTORY_SEPARATOR . SINEFINE_PROMIMPORT_PLUGIN_DIR;
    }

    public static function getCacheDir(): string
    {
        return self::getCommonDir() . DIRECTORY_SEPARATOR . self::CACHE_DIRECTORY;
    }

    public static function getLogDir(): string
    {
        return self::getCommonDir() . DIRECTORY_SEPARATOR . self::LOG_DIRECTORY;
    }

    public static function getFeedDir(): string
    {
        return self::getCommonDir() . DIRECTORY_SEPARATOR . Feed::XML_FEEDS_DIRECTORY;
    }
}
