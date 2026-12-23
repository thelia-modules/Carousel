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

namespace Carousel\Tests\Integration;

use Carousel\Form\CarouselUpdateForm;
use Carousel\Model\Carousel;
use Carousel\Model\CarouselQuery;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\Form\Extension\Core\Type\FormType;
use Thelia\Core\Form\TheliaFormFactory;
use Thelia\Test\IntegrationTestCase;

/**
 * The dates of a scheduled slide: each may be left empty, and the end does not come before the start.
 */
final class SlidePeriodFormTest extends IntegrationTestCase
{
    /**
     * @return iterable<string, array{string, string, int}>
     */
    public static function periods(): iterable
    {
        yield 'no end' => ['2027-01-10T00:00', '', 0];
        yield 'no start' => ['', '2027-01-10T00:00', 0];
        yield 'neither' => ['', '', 0];
        yield 'both' => ['2027-01-10T00:00', '2027-01-11T00:00', 0];
        yield 'ends before it starts' => ['2027-01-10T00:00', '2027-01-09T00:00', 1];
    }

    #[DataProvider('periods')]
    public function testThePeriodOfASlide(string $start, string $end, int $errors): void
    {
        $this->createFixtureFactory();
        CarouselQuery::create()->deleteAll();
        $slide = new Carousel();
        $slide->setFile('slide.png')->save();
        $id = $slide->getId();

        $form = $this->getService(TheliaFormFactory::class)
            ->createForm(CarouselUpdateForm::class, FormType::class, [], ['csrf_protection' => false])
            ->getForm();
        $form->submit(['limited'.$id => '1', 'start_date'.$id => $start, 'end_date'.$id => $end]);

        self::assertCount($errors, $form->get('end_date'.$id)->getErrors());
        self::assertSame(0 === $errors, $form->isValid());
    }
}
