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

namespace Carousel\Twig;

use Carousel\Carousel;
use Symfony\Contracts\Translation\TranslatorInterface;
use Thelia\Api\Service\DataAccess\LoopDataAccessService;
use Thelia\Core\SharedCache\SharedCacheKeyCollector;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

/**
 * What the `carousel/slideshow.html.twig` template shows: the slides of a group, each in two
 * sizes, and the labels of its controls in the language of the page.
 */
final class SlideshowExtension extends AbstractExtension
{
    private const DEFAULT_WIDTH = 1440;
    private const DEFAULT_HEIGHT = 480;

    public function __construct(
        private readonly LoopDataAccessService $loops,
        private readonly SharedCacheKeyCollector $sharedCacheKeys,
        private readonly TranslatorInterface $translator,
    ) {
    }

    public function getFunctions(): array
    {
        return [
            new TwigFunction('carousel_slideshow', $this->slideshow(...)),
        ];
    }

    /**
     * @param array{group?: ?string, width?: int, height?: int, autoplay?: int, label?: ?string} $options
     *
     * @return array{slides: list<array<string, mixed>>, width: int, height: int, autoplay: int, label: string, labels: array<string, string>}
     */
    public function slideshow(array $options = []): array
    {
        // Also without any slide: the page has to change when the first one is added.
        $this->sharedCacheKeys->tag(Carousel::SHARED_CACHE_KEY);

        $width = max(2, (int) ($options['width'] ?? self::DEFAULT_WIDTH));
        $height = max(2, (int) ($options['height'] ?? self::DEFAULT_HEIGHT));
        $group = (string) ($options['group'] ?? '');
        $label = (string) ($options['label'] ?? '');

        return [
            'slides' => $this->slides($group, $width, $height),
            'width' => $width,
            'height' => $height,
            'autoplay' => max(0, (int) ($options['autoplay'] ?? 0)),
            'label' => '' !== $label ? $label : $this->trans('Slideshow'),
            'labels' => [
                'carousel' => $this->trans('carousel'),
                'slide' => $this->trans('slide'),
                'previous' => $this->trans('Previous slide'),
                'next' => $this->trans('Next slide'),
                'choose' => $this->trans('Choose a slide'),
                'start' => $this->trans('Start the slideshow'),
                'stop' => $this->trans('Stop the slideshow'),
            ],
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function slides(string $group, int $width, int $height): array
    {
        $small = array_column($this->rows($group, intdiv($width, 2), intdiv($height, 2)), 'IMAGE_URL', 'ID');
        $rows = $this->rows($group, $width, $height);
        $slides = [];

        foreach ($rows as $index => $row) {
            $slides[] = [
                'image' => $row['IMAGE_URL'],
                'small_image' => $small[$row['ID']] ?? null,
                'alt' => (string) $row['ALT'],
                'title' => (string) $row['TITLE'],
                'summary' => (string) $row['CHAPO'],
                'description' => (string) $row['DESCRIPTION'],
                'url' => (string) $row['URL'],
                'label' => $this->trans('Slide %number of %total', ['%number' => $index + 1, '%total' => \count($rows)]),
            ];
        }

        return $slides;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function rows(string $group, int $width, int $height): array
    {
        $arguments = ['width' => $width, 'height' => $height, 'resize_mode' => 'crop'];

        if ('' !== $group) {
            $arguments['group'] = $group;
        }

        return $this->loops->theliaLoop('carousel.slideshow', 'carousel', $arguments);
    }

    /**
     * @param array<string, int> $parameters
     */
    private function trans(string $message, array $parameters = []): string
    {
        return $this->translator->trans($message, $parameters, Carousel::DOMAIN_NAME);
    }
}
