<?php

declare(strict_types=1);

/*
 * This file is part of the Thelia package.
 * http://www.thelia.net
 *
 * (c) OpenStudio <info@thelia.net>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Carousel;

use Propel\Runtime\Connection\ConnectionInterface;
use Symfony\Component\DependencyInjection\Loader\Configurator\ServicesConfigurator;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\Finder\Finder;
use Symfony\Component\Finder\SplFileInfo;
use Thelia\Core\Install\Database;
use Thelia\Core\Template\TemplateDefinition;
use Thelia\Model\ConfigQuery;
use Thelia\Module\BaseModule;

/**
 * Class Carousel.
 *
 * @author Franck Allimant <franck@cqfdev.fr>
 */
class Carousel extends BaseModule
{
    public const DOMAIN_NAME = 'carousel';

    /** Carried by the shared pages that show slides, and purged when a slide changes. */
    public const SHARED_CACHE_KEY = 'carousel';

    /**
     * @return bool true to continue module activation, false to prevent it
     */
    public function preActivation(?ConnectionInterface $con = null): bool
    {
        if (!self::getConfigValue('is_initialized', '')) {
            $database = new Database($con);

            $database->insertSql(null, [__DIR__.'/Config/TheliaMain.sql']);

            self::setConfigValue('is_initialized', '1');
        }

        return true;
    }

    public function destroy(?ConnectionInterface $con = null, $deleteModuleData = false): void
    {
        // The slides are shop content: they go only when the admin asks to delete the module data.
        if (!$deleteModuleData) {
            return;
        }

        $database = new Database($con);

        // The images go with their slides: a file left behind makes the next upload of the same name fail,
        // the identifiers starting again from 1.
        if (0 !== $database->execute("SHOW TABLES LIKE 'carousel'")->rowCount()) {
            $fileSystem = new Filesystem();

            foreach ($database->execute('SELECT `file` FROM `carousel`')->fetchAll(\PDO::FETCH_COLUMN) as $file) {
                if ('' !== (string) $file) {
                    $fileSystem->remove($this->getUploadDir().DS.$file);
                }
            }
        }

        $database->insertSql(null, [__DIR__.'/Config/sql/destroy.sql']);
    }

    public function getHooks(): array
    {
        // Emitted by the configuration screen; a hook point nobody declares has no listener.
        return [
            [
                'type' => TemplateDefinition::BACK_OFFICE,
                'code' => 'carousel-config.image-bottom',
                'title' => [
                    'en_US' => 'Carousel configuration, below each image',
                    'fr_FR' => 'Configuration du carrousel, sous chaque image',
                ],
                'active' => true,
            ],
        ];
    }

    public function getUploadDir(): string
    {
        $uploadDir = ConfigQuery::read('images_library_path');

        if (null === $uploadDir) {
            $uploadDir = THELIA_LOCAL_DIR.'media'.DS.'images';
        } else {
            $uploadDir = THELIA_ROOT.$uploadDir;
        }

        return $uploadDir.DS.self::DOMAIN_NAME;
    }

    /**
     * @param string $currentVersion
     * @param string $newVersion
     *
     * @author Thomas Arnaud <tarnaud@openstudio.fr>
     */
    public function update($currentVersion, $newVersion, ?ConnectionInterface $con = null): void
    {
        $uploadDir = $this->getUploadDir();
        $fileSystem = new Filesystem();

        if (!$fileSystem->exists($uploadDir) && $fileSystem->exists(__DIR__.DS.'media'.DS.'carousel')) {
            $finder = new Finder();
            $finder->files()->in(__DIR__.DS.'media'.DS.'carousel');

            $fileSystem->mkdir($uploadDir);

            /** @var SplFileInfo $file */
            foreach ($finder as $file) {
                copy($file->getPathname(), $uploadDir.DS.$file->getRelativePathname());
            }
            $fileSystem->remove(__DIR__.DS.'media');
        }

        $finder = (new Finder())->files()->name('#.*?\.sql#')->sortByName()->in(__DIR__.DS.'Config'.DS.'update');

        if (0 === $finder->count()) {
            return;
        }

        $database = new Database($con);

        // apply update only if table exists
        if (0 === $database->execute("SHOW TABLES LIKE 'carousel'")->rowCount()) {
            return;
        }

        /** @var SplFileInfo $updateSQLFile */
        foreach ($finder as $updateSQLFile) {
            if (version_compare($currentVersion, str_replace('.sql', '', $updateSQLFile->getFilename()), '<')) {
                $database->insertSql(null, [$updateSQLFile->getPathname()]);
            }
        }
    }

    /**
     * Defines how services are loaded in your modules.
     */
    public static function configureServices(ServicesConfigurator $servicesConfigurator): void
    {
        $servicesConfigurator->load(self::getModuleCode().'\\', __DIR__)
            ->exclude([
                __DIR__.'/I18n',
                __DIR__.'/Config',
                __DIR__.'/Tests',
                __FILE__,
            ])
            ->autowire(true)
            ->autoconfigure(true);
    }
}
