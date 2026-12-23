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

namespace Carousel\Form;

use Carousel\Carousel;
use Carousel\Model\CarouselQuery;
use Symfony\Component\Form\CallbackTransformer;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\DateTimeType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Validator\Constraints\Callback;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\Regex;
use Symfony\Component\Validator\Context\ExecutionContextInterface;
use Thelia\Form\BaseForm;

/**
 * Class CarouselUpdateForm.
 *
 * @author manuel raynaud <mraynaud@openstudio.fr>
 */
class CarouselUpdateForm extends BaseForm
{
    protected function buildForm(): void
    {
        $formBuilder = $this->formBuilder;

        $carousels = CarouselQuery::create()->orderByPosition()->find();

        /** @var \Carousel\Model\Carousel $carousel */
        foreach ($carousels as $carousel) {
            $id = $carousel->getId();

            $formBuilder->add(
                'position'.$id,
                TextType::class,
                [
                    'constraints' => $this->positionConstraints(),
                    'label' => $this->translator->trans('Image position in carousel', [], Carousel::DOMAIN_NAME),
                    'label_attr' => [
                        'for' => 'position'.$id,
                    ],
                    'required' => false,
                    'attr' => [
                        'placeholder' => $this->translator->trans(
                            'Image position in carousel',
                            [],
                            Carousel::DOMAIN_NAME
                        ),
                    ],
                ]
            )->add(
                'alt'.$id,
                TextType::class,
                [
                    'constraints' => $this->lengthConstraints(),
                    'label' => $this->translator->trans('Alternative image text', [], Carousel::DOMAIN_NAME),
                    'label_attr' => [
                        'for' => 'alt'.$id,
                    ],
                    'required' => false,
                    'attr' => [
                        'placeholder' => $this->translator->trans(
                            'Displayed when image is not visible',
                            [],
                            Carousel::DOMAIN_NAME
                        ),
                    ],
                ]
            )->add(
                'group'.$id,
                TextType::class,
                [
                    'constraints' => $this->lengthConstraints(),
                    'label' => $this->translator->trans('Group image', [], Carousel::DOMAIN_NAME),
                    'label_attr' => [
                        'for' => 'group'.$id,
                    ],
                    'required' => false,
                    'attr' => [
                        'placeholder' => $this->translator->trans(
                            'Group of images',
                            [],
                            Carousel::DOMAIN_NAME
                        ),
                    ],
                ]
            )->add(
                'url'.$id,
                TextType::class,
                [
                    'constraints' => $this->urlConstraints(),
                    'label' => $this->translator->trans('Image URL', [], Carousel::DOMAIN_NAME),
                    'label_attr' => [
                        'for' => 'url'.$id,
                    ],
                    'required' => false,
                    'attr' => [
                        'inputmode' => 'url',
                        'placeholder' => $this->translator->trans(
                            'Please enter a valid URL',
                            [],
                            Carousel::DOMAIN_NAME
                        ),
                    ],
                ]
            )->add(
                'title'.$id,
                TextType::class,
                [
                    'constraints' => $this->lengthConstraints(),
                    'required' => false,
                    'label' => $this->translator->trans('Title', [], Carousel::DOMAIN_NAME),
                    'label_attr' => [
                        'for' => 'title_field'.$id,
                    ],
                    'attr' => [
                        'placeholder' => $this->translator->trans('A descriptive title', [], Carousel::DOMAIN_NAME),
                    ],
                ]
            )->add(
                'chapo'.$id,
                TextareaType::class,
                [
                    'constraints' => [new Length(max: 65535, countUnit: Length::COUNT_BYTES)],
                    'required' => false,
                    'label' => $this->translator->trans('Summary', [], Carousel::DOMAIN_NAME),
                    'label_attr' => [
                        'for' => 'summary_field'.$id,
                        'help' => $this->translator->trans(
                            'A short description, used when a summary or an introduction is required',
                            [],
                            Carousel::DOMAIN_NAME
                        ),
                    ],
                    'attr' => [
                        'rows' => 3,
                        'placeholder' => $this->translator->trans('Short description text', [], Carousel::DOMAIN_NAME),
                    ],
                ]
            )->add(
                'description'.$id,
                TextareaType::class,
                [
                    'constraints' => [],
                    'required' => false,
                    'label' => $this->translator->trans('Detailed description', [], Carousel::DOMAIN_NAME),
                    'label_attr' => [
                        'for' => 'detailed_description_field'.$id,
                        'help' => $this->translator->trans('The detailed description.', [], Carousel::DOMAIN_NAME),
                    ],
                    'attr' => [
                        'rows' => 5,
                    ],
                ]
            )->add(
                'disable'.$id,
                CheckboxType::class,
                [
                    'required' => false,
                    'label' => $this->translator->trans('Disable image', [], Carousel::DOMAIN_NAME),
                    'label_attr' => [
                        'for' => 'enable'.$id,
                    ],
                ]
            )->add(
                'limited'.$id,
                CheckboxType::class,
                [
                    'required' => false,
                    'label' => $this->translator->trans('Limited', [], Carousel::DOMAIN_NAME),
                    'label_attr' => [
                        'for' => 'limited'.$id,
                    ],
                ]
            )->add(
                'start_date'.$id,
                DateTimeType::class,
                [
                    'label' => $this->translator->trans('Start date', [], Carousel::DOMAIN_NAME),
                    'widget' => 'single_text',
                    'input' => 'string',
                    'required' => false,
                ]
            )->add(
                'end_date'.$id,
                DateTimeType::class,
                [
                    'label' => $this->translator->trans('End date', [], Carousel::DOMAIN_NAME),
                    'constraints' => $this->periodConstraints($id),
                    'widget' => 'single_text',
                    'input' => 'string',
                    'required' => false,
                ]
            )->add(
                'postscriptum'.$id,
                TextareaType::class,
                [
                    'constraints' => [new Length(max: 65535, countUnit: Length::COUNT_BYTES)],
                    'required' => false,
                    'label' => $this->translator->trans('Conclusion', [], Carousel::DOMAIN_NAME),
                    'label_attr' => [
                        'for' => 'conclusion_field'.$id,
                        'help' => $this->translator->trans(
                            'A short text, used when an additional or supplemental information is required.',
                            [],
                            Carousel::DOMAIN_NAME
                        ),
                    ],
                    'attr' => [
                        'placeholder' => $this->translator->trans('Short additional text', [], Carousel::DOMAIN_NAME),
                        'rows' => 3,
                    ],
                ]
            );

            $formBuilder->get('url'.$id)->addModelTransformer(new CallbackTransformer(
                static fn (mixed $url): mixed => $url,
                self::completeUrl(...),
            ));
        }
    }

    /**
     * A bare host name gets the protocol it lacks; a scheme, a path, a query or an anchor is left as typed.
     */
    private static function completeUrl(?string $url): ?string
    {
        // "localhost:8000" reads like a scheme and is a host with its port.
        $isHostWithPort = null !== $url && preg_match('~^(?!tel:)[a-z0-9-]+:\d+(?:[/?#]|$)~i', $url);

        if (null === $url || (!$isHostWithPort && preg_match('~^(?:[/#?.]|[a-z][a-z0-9+-]*:|[^:/?#@]++@)~i', $url))) {
            return $url;
        }

        return 'http://'.$url;
    }

    private function lengthConstraints(): array
    {
        return [new Length(max: 255)];
    }

    private function positionConstraints(): array
    {
        return [new Regex(
            pattern: '/^-?\d{1,9}$/',
            message: $this->translator->trans('The position must be a whole number.', [], Carousel::DOMAIN_NAME),
        )];
    }

    /**
     * A scheduled slide that ends before it starts would never be shown.
     */
    private function periodConstraints(int $id): array
    {
        $message = $this->translator->trans('The end date must not be before the start date.', [], Carousel::DOMAIN_NAME);

        return [new Callback(static function (?string $end, ExecutionContextInterface $context) use ($id, $message): void {
            $form = $context->getRoot();
            $start = $form->get('start_date'.$id)->getData();

            if ($form->get('limited'.$id)->getData() && '' !== (string) $start && '' !== (string) $end && $end < $start) {
                $context->addViolation($message);
            }
        })];
    }

    /**
     * A theme prints the URL as a link: only web, mail, phone and relative addresses are kept.
     */
    private function urlConstraints(): array
    {
        return [
            new Length(max: 255),
            new Regex(
                pattern: '~^(?:(?:https?|ftps?|mailto|tel):|[^:]*(?:[/?#]|$))~i',
                message: $this->translator->trans('This address is not allowed.', [], Carousel::DOMAIN_NAME),
            ),
        ];
    }

    public static function getName(): string
    {
        return 'carousel_update';
    }
}
