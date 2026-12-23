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

use Carousel\Carousel as CarouselModule;
use Carousel\Model\Carousel;
use Carousel\Model\CarouselQuery;
use Carousel\Twig\SlideshowExtension;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\Component\Filesystem\Filesystem;
use Thelia\Core\SharedCache\SharedCacheKeyCollector;
use Thelia\Core\Template\Parser\ParserResolver;
use Thelia\Core\Template\TemplateHelperInterface;
use Thelia\Test\IntegrationTestCase;

/**
 * The slideshow a theme places with one line: which slides it shows, and what its markup says
 * to someone who does not see it.
 */
final class SlideshowTest extends IntegrationTestCase
{
    /** @var list<string> */
    private array $files = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->createFixtureFactory();
        CarouselQuery::create()->deleteAll();
    }

    protected function tearDown(): void
    {
        (new Filesystem())->remove($this->files);
        parent::tearDown();
    }

    public function testOnlyTheVisibleSlidesOfTheGroupAreShownInTheirOrder(): void
    {
        $this->slide('second', ['position' => 2]);
        $this->slide('first', ['position' => 1]);
        $this->slide('disabled', ['disable' => 1]);
        $this->slide('later', ['limited' => 1, 'start' => '+1 day']);
        $this->slide('over', ['limited' => 1, 'end' => '-1 day']);
        $this->slide('running', ['position' => 3, 'limited' => 1, 'start' => '-1 day', 'end' => '+1 day']);
        $this->slide('elsewhere', ['group' => 'other']);

        self::assertSame(['first', 'second', 'running'], $this->titles(['group' => 'home']));
        self::assertSame(['elsewhere'], $this->titles(['group' => 'other']));
        self::assertCount(4, $this->titles());
    }

    public function testEachSlideComesInTwoSizes(): void
    {
        $this->slide('sized');

        $slide = $this->extension()->slideshow(['width' => 60, 'height' => 20])['slides'][0];

        self::assertNotSame($slide['image'], $slide['small_image']);
        self::assertStringContainsString('/carousel/', $slide['small_image']);
    }

    public function testAPageIsTaggedEvenWithoutAnySlide(): void
    {
        $this->extension()->slideshow();

        self::assertContains(CarouselModule::SHARED_CACHE_KEY, $this->getService(SharedCacheKeyCollector::class)->keys());
    }

    public function testNothingIsRenderedWithoutASlide(): void
    {
        self::assertSame('', trim($this->render()));
    }

    public function testASingleSlideHasNoControl(): void
    {
        $this->slide('alone');

        $page = new Crawler($this->render(['autoplay' => 5]));

        self::assertCount(1, $page->filter('[data-carousel-slide]'));
        self::assertCount(0, $page->filter('button'));
    }

    public function testTheSlidesAndTheControlsAreNamed(): void
    {
        $this->slide('Chairs <b>', ['position' => 1, 'url' => '/chairs.html']);
        $this->slide('Sofas', ['position' => 2, 'url' => '/sofas.html', 'alt' => 'A red sofa']);

        $page = new Crawler($this->render(['label' => 'Our "news"']));

        self::assertSame('Our "news"', $page->filter('carousel-slideshow')->attr('aria-label'));
        self::assertSame(['Slide 1 of 2', 'Slide 2 of 2'], $page->filter('[data-carousel-slide]')->extract(['aria-label']));
        self::assertSame(['Previous slide', 'Slide 1 of 2', 'Slide 2 of 2', 'Next slide'], $page->filter('button')->extract(['aria-label']));
        self::assertSame(['', 'A red sofa'], $page->filter('img')->extract(['alt']));
        self::assertSame(['Chairs <b>', ''], $page->filter('a')->extract(['aria-label']), 'Without an alternative text the title names the link.');
        self::assertCount(0, $page->filter('.carousel-slideshow__title b'), 'A title is text.');
    }

    public function testAMovingSlideshowCanBeStopped(): void
    {
        $this->slide('one');
        $this->slide('two');

        self::assertCount(0, (new Crawler($this->render()))->filter('[data-carousel-toggle]'), 'It does not move by default.');
        self::assertSame('Stop the slideshow', (new Crawler($this->render(['autoplay' => 5])))->filter('[data-carousel-toggle]')->attr('aria-label'));
    }

    /**
     * @param array{group?: string, position?: int, disable?: int, limited?: int, start?: string, end?: string, url?: string, alt?: string} $values
     */
    private function slide(string $title, array $values = []): void
    {
        $directory = (new CarouselModule())->getUploadDir();
        $file = uniqid('slideshow-test-', false).'.png';
        $path = $directory.\DIRECTORY_SEPARATOR.$file;

        (new Filesystem())->mkdir($directory);
        $image = imagecreatetruecolor(120, 40);
        self::assertNotFalse($image);
        imagepng($image, $path);
        $this->files[] = $path;

        (new Carousel())
            ->setFile($file)
            ->setGroup($values['group'] ?? 'home')
            ->setPosition($values['position'] ?? 9)
            ->setDisable($values['disable'] ?? 0)
            ->setLimited($values['limited'] ?? 0)
            ->setStartDate(isset($values['start']) ? new \DateTime($values['start']) : null)
            ->setEndDate(isset($values['end']) ? new \DateTime($values['end']) : null)
            ->setUrl($values['url'] ?? null)
            ->setLocale('en_US')
            ->setTitle($title)
            ->setAlt($values['alt'] ?? null)
            ->save();
    }

    /**
     * @param array<string, mixed> $options
     *
     * @return list<string>
     */
    private function titles(array $options = []): array
    {
        return array_column($this->extension()->slideshow($options)['slides'], 'title');
    }

    /**
     * @param array<string, mixed> $options
     */
    private function render(array $options = []): string
    {
        // Found where a theme finds it: among the front office templates of the active modules.
        $parser = $this->getService(ParserResolver::class)->getParserByCurrentRequest() ?? $this->getService(ParserResolver::class)->getDefaultParser();
        $parser->setTemplateDefinition($this->getService(TemplateHelperInterface::class)->getActiveFrontTemplate(), true);

        return $parser->render('carousel/slideshow.html.twig', ['carousel' => $options]);
    }

    private function extension(): SlideshowExtension
    {
        return $this->getService(SlideshowExtension::class);
    }
}
