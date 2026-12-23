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

namespace Carousel\Model;

use Carousel\Model\Base\Carousel as BaseCarousel;
use Propel\Runtime\ActiveQuery\ModelCriteria;
use Propel\Runtime\Connection\ConnectionInterface;
use Symfony\Component\Filesystem\Exception\IOException;
use Symfony\Component\Filesystem\Filesystem;
use Thelia\Core\File\FileModelInterface;
use Thelia\Core\File\FileModelParentInterface;

class Carousel extends BaseCarousel implements FileModelInterface, FileModelParentInterface
{
    /**
     * Migration Thelia 3 : FileModelInterface::getFile() est desormais typee
     * `string`, alors que la colonne `file` est nullable — Propel genere donc
     * `?string` dans la classe de base et l'implementation devient incompatible.
     * On restreint le type de retour ici (covariance legale) plutot que de rendre
     * la colonne obligatoire, ce qui modifierait le schema de la table.
     */
    public function getFile(): string
    {
        return (string) parent::getFile();
    }

    /**
     * A disabled slide is never shown; a scheduled one only between its dates, each of them optional.
     */
    public function isHiddenAt(\DateTimeInterface $moment): bool
    {
        if ($this->getDisable()) {
            return true;
        }

        if (!$this->getLimited()) {
            return false;
        }

        $startDate = $this->getStartDate();
        $endDate = $this->getEndDate();

        return (null !== $startDate && $moment < $startDate) || (null !== $endDate && $moment > $endDate);
    }

    public function preDelete(?ConnectionInterface $con = null): bool
    {
        $carousel = new \Carousel\Carousel();

        $fs = new Filesystem();

        try {
            $fs->remove($carousel->getUploadDir().DS.$this->getFile());

            return true;
        } catch (IOException $e) {
            return false;
        }
    }

    /**
     * Set file parent id.
     *
     * @param int $parentId parent id
     *
     * @return $this
     */
    public function setParentId($parentId): static
    {
        return $this;
    }

    /**
     * Get file parent id.
     *
     * @return int parent id
     */
    public function getParentId(): int
    {
        return $this->getId();
    }

    /**
     * A slide is its own parent: the image belongs to it, its title names it.
     */
    public function getParentFileModel(): FileModelParentInterface
    {
        return $this;
    }

    /**
     * Get the ID of the form used to change this object information.
     */
    public function getUpdateFormId(): string
    {
        return 'carousel.image';
    }

    /**
     * @return string the path to the upload directory where files are stored, without final slash
     */
    public function getUploadDir(): string
    {
        $carousel = new \Carousel\Carousel();

        return $carousel->getUploadDir();
    }

    /**
     * @return string the URL to redirect to after update from the back-office
     */
    public function getRedirectionUrl(): string
    {
        return '/admin/module/Carousel';
    }

    /**
     * Get the Query instance for this object.
     */
    public function getQueryInstance(): ModelCriteria
    {
        return CarouselQuery::create();
    }

    public function setVisible(?int $visible = null): static
    {
        // Not implemented

        return $this;
    }
}
