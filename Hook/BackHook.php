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

namespace Carousel\Hook;

use Carousel\Carousel;
use Carousel\Model\Carousel as CarouselModel;
use Carousel\Model\CarouselQuery;
use Symfony\Component\HttpFoundation\RequestStack;
use Thelia\Action\Image as ImageAction;
use Thelia\Core\Event\Hook\HookRenderBlockEvent;
use Thelia\Core\Event\Hook\HookRenderEvent;
use Thelia\Core\Event\Image\ImageEvent;
use Thelia\Core\Event\TheliaEvents;
use Thelia\Core\Hook\BaseHook;
use Thelia\Log\Tlog;
use Thelia\Model\Lang;
use Thelia\Model\LangQuery;
use Thelia\Tools\TokenProvider;
use Thelia\Tools\URL;

/**
 * Class BackHook.
 *
 * @author Emmanuel Nurit <enurit@openstudio.fr>
 */
class BackHook extends BaseHook
{
    public function __construct(
        private readonly TokenProvider $tokenProvider,
        private readonly RequestStack $requestStack,
        ?\Symfony\Component\EventDispatcher\EventDispatcherInterface $dispatcher = null,
        ?\Thelia\Core\Template\Parser\ParserResolver $parserResolver = null,
    ) {
        parent::__construct($dispatcher, $parserResolver);
    }

    /**
     * Add a new entry in the admin tools menu.
     *
     * should add to event a fragment with fields : id,class,url,title
     */
    public function onMainTopMenuTools(HookRenderBlockEvent $event): void
    {
        $event->add(
            [
                'id' => 'tools_menu_carousel',
                'class' => '',
                'url' => URL::getInstance()->absoluteUrl('/admin/module/Carousel'),
                'title' => $this->trans('Edit your carousel', [], Carousel::DOMAIN_NAME),
            ]
        );
    }

    /**
     * Migration Thelia 3 : les hooks `module.configuration` et `module.config-js` de ce module
     * sont declares dans Config/config.xml (hors perimetre) sur `<hook id="carousel.hook">`,
     * sans attribut "class" : ils tombent donc sur `Thelia\Core\Hook\DefaultHook`, avec la
     * methode heritee `insertTemplate()` et un rendu declaratif fige en base (table
     * `module_hook`, colonne `templates`) sur ".html"/".js" Smarty, qui ne peut jamais basculer
     * sur Twig. On ne peut pas non plus ajouter de nouveau parametre de constructeur ici : ce
     * service (et celui-ci, carousel.hook.back) est instancie par le chargeur XML de Thelia
     * sans autowiring, avec la liste d'arguments exacte declaree en XML (ici : aucune).
     *
     * On reprend donc directement la main sur ces deux hooks en surchargeant `insertTemplate()`
     * sur BackHook (deja cablee, zero argument) et en l'enregistrant via `getSubscribedHooks()`
     * avec le MEME nom de methode ("insertTemplate") que l'ancienne association. Le compilateur
     * de hooks (RegisterHookListenersPass::registerHook()) recherche une ligne module_hook
     * existante par (module, hook, methode) : le nom de methode etant identique, il retrouve
     * les lignes deja existantes (classname="carousel.hook") et se contente de mettre a jour
     * leur classname vers "carousel.hook.back", sans creer de doublon actif. Aucune ecriture
     * manuelle en base n'est necessaire ; c'est le comportement natif du framework quand
     * l'implementation d'un hook change de classe.
     */
    public function insertTemplate(HookRenderEvent $event, string $code): void
    {
        if (str_contains($code, 'module.config-js')) {
            $event->add($this->addJS('assets/js/module-configuration.js'));

            return;
        }

        if (!str_contains($code, 'module.configuration')) {
            parent::insertTemplate($event, $code);

            return;
        }

        $this->renderConfigurationScreen($event);
    }

    private function renderConfigurationScreen(HookRenderEvent $event): void
    {
        $language = $this->editionLanguage();
        $locale = $language->getLocale();

        $carousels = CarouselQuery::create()->orderByPosition()->find();

        $slides = [];
        $formData = [];

        /** @var CarouselModel $carousel */
        foreach ($carousels as $carousel) {
            $carousel->setLocale($locale);
            $id = $carousel->getId();

            $imageUrl = null;
            $originalImageUrl = null;

            $sourceFilepath = $carousel->getUploadDir().DS.$carousel->getFile();

            if (is_file($sourceFilepath)) {
                $imageEvent = new ImageEvent();
                $imageEvent
                    ->setSourceFilepath($sourceFilepath)
                    ->setCacheSubdirectory('carousel')
                    ->setWidth(550)
                    ->setHeight(200)
                    ->setResizeMode((string) ImageAction::EXACT_RATIO_WITH_BORDERS)
                ;

                try {
                    $this->dispatcher->dispatch($imageEvent, TheliaEvents::IMAGE_PROCESS);

                    $imageUrl = $imageEvent->getFileUrl();
                    $originalImageUrl = $imageEvent->getOriginalFileUrl();
                } catch (\Exception $exception) {
                    // One unreadable image must not take the whole screen away, with its delete buttons.
                    Tlog::getInstance()->error(sprintf('Carousel image %s cannot be processed: %s', $sourceFilepath, $exception->getMessage()));
                }
            }

            $startDate = $carousel->getStartDate();
            $endDate = $carousel->getEndDate();

            $slides[] = [
                'id' => $id,
                'image_url' => $imageUrl,
                'original_image_url' => $originalImageUrl,
                'title' => $carousel->getTitle(),
            ];

            $formData['position'.$id] = $carousel->getPosition();
            $formData['alt'.$id] = $carousel->getAlt();
            $formData['group'.$id] = $carousel->getGroup();
            $formData['url'.$id] = $carousel->getUrl();
            $formData['title'.$id] = $carousel->getTitle();
            $formData['chapo'.$id] = $carousel->getChapo();
            $formData['description'.$id] = $carousel->getDescription();
            $formData['postscriptum'.$id] = $carousel->getPostscriptum();
            $formData['disable'.$id] = (bool) $carousel->getDisable();
            $formData['limited'.$id] = (bool) $carousel->getLimited();
            $formData['start_date'.$id] = $startDate?->format('Y-m-d H:i:s');
            $formData['end_date'.$id] = $endDate?->format('Y-m-d H:i:s');
        }

        $event->add($this->render('carousel/module-configuration.html.twig', [
            'slides' => $slides,
            'form_data' => $formData,
            'edit_language_id' => $language->getId(),
            'upload_url' => URL::getInstance()->absoluteUrl('/admin/module/carousel/upload'),
            'update_url' => URL::getInstance()->absoluteUrl('/admin/module/carousel/update', ['edit_language_id' => $language->getId()]),
            'delete_url' => URL::getInstance()->absoluteUrl('/admin/module/carousel/delete'),
            'delete_token' => $this->tokenProvider->assignToken(),
        ]));
    }

    /**
     * Same choice as the other screens of the back-office: the language asked for, else the last one used,
     * else the one of the interface.
     */
    private function editionLanguage(): Lang
    {
        // Not getRequest(): the hook keeps the first request it has read.
        $request = $this->requestStack->getCurrentRequest();
        $session = $request->getSession();
        $languageId = (int) $request->query->get('edit_language_id');

        $language = ($languageId > 0 ? LangQuery::create()->findPk($languageId) : null)
            ?? $session->get('thelia.admin.edition.lang')
            ?? LangQuery::create()->findOneByLocale($request->getLocale())
            ?? Lang::getDefaultLanguage();

        $session->setAdminEditionLang($language);

        return $language;
    }

    /**
     * @return array<string, array<string, string>>
     */
    public static function getSubscribedHooks(): array
    {
        return [
            'main.top-menu-tools' => [
                'type' => 'back',
                'method' => 'onMainTopMenuTools',
            ],
            'module.configuration' => [
                'type' => 'back',
                'method' => 'insertTemplate',
            ],
            'module.config-js' => [
                'type' => 'back',
                'method' => 'insertTemplate',
            ],
        ];
    }
}
