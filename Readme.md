# Carousel

Manage the images of a carousel from the Thelia back office: upload, order, texts, link, group and display period.

This version requires Thelia 3 and the Twig back office (`active-admin-template = default-twig`).

## Installation

```
composer require thelia/carousel-module
```

Activate the module in the back office.

## Usage

Upload and edit the images from the configuration screen of the module. Other modules can complete the screen of
each image with the `carousel-config.image-bottom` hook point.

The slides are kept when the module is deleted, unless you ask to delete its data.

A scheduled slide (limited) is shown between its two dates; either date may be left empty. A disabled slide is
never shown.

Updating from 2.x enables every scheduled slide again: the previous versions stored the result of the schedule in the
disabled flag.

## Front office

The module shows nothing on the front office for now: the theme has to read the slides itself. It can use the
`carousel` loop from Twig:

```twig
{% for slide in loop('carousel.front', 'carousel', { width: 1200, height: 390, resize_mode: 'crop' }) %}
    <a href="{{ slide.URL }}">
        <img src="{{ slide.IMAGE_URL }}" alt="{{ slide.ALT }}">
    </a>
{% endfor %}
```

## The `carousel` loop

### Arguments

| Argument | Description |
|---|---|
| width, height | Size in pixels of the resized image. With only one of them, the ratio is kept. |
| resize_mode | `crop`, `borders` or `none` (default: keep the ratio). |
| rotation | Rotation angle in degrees. |
| background_color | Color of the empty areas, `$rgb` or `$rrggbb`. |
| quality | Quality of the generated image, from 0 to 100. |
| effects | Comma separated list: `gamma:value`, `grayscale`, `colorize:color`, `negative`, `vflip`, `hflip`. |
| format | Format of the generated image. |
| allow_zoom | Allow enlarging an image smaller than the requested size (default: false). |
| order | `manual` (default), `manual-reverse`, `alpha`, `alpha-reverse` or `random`. |
| group | Only return the images of this group. |
| filter_disable_slides | Hide the disabled slides (default: true). |

### Outputs

`ID`, `IMAGE_URL`, `ORIGINAL_IMAGE_URL`, `IMAGE_PATH`, `ORIGINAL_IMAGE_PATH`, `ALT`, `TITLE`, `CHAPO`, `DESCRIPTION`,
`POSTSCRIPTUM`, `LOCALE`, `POSITION`, `URL`, `GROUP`, `DISABLE`, `LIMITED`, `START_DATE`, `END_DATE`.
