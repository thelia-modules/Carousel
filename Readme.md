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

The module provides an accessible slideshow. Place it in the theme with one line, on the home page for instance:

```twig
{{ include('carousel/slideshow.html.twig', {carousel: {group: 'home'}}, ignore_missing: true) }}
```

It shows the slides of the group that are visible today, or nothing when there is none. `ignore_missing` keeps the page
working when the module is disabled.

When TheliaCMS provides the home page, `index.html.twig` is not used: put the line in the template of that page instead.

| Option | Description |
|---|---|
| group | Only the slides of this group (default: every slide). |
| width, height | Size of the images in pixels, cropped to fit (default: 1440 x 480). |
| autoplay | Seconds between two slides (default: 0, the slideshow never moves by itself). |
| label | Name of the slideshow for screen readers (default: "Slideshow", translated). |

Each slide shows its image, linked when it has a URL, then its title, summary and description. Fill in the alternative
text of each image: without it the image is decorative, and its link is named after the title of the slide.

With `autoplay`, a button stops the movement. The slideshow also waits while the pointer is over it, stops when the
visitor uses it, and does not start for a visitor who asked their system for less motion.

To adapt the look, set `--carousel-text`, `--carousel-accent`, `--carousel-surface` and `--carousel-radius` on
`.carousel-slideshow`. To change the markup, put your own `carousel/slideshow.html.twig` in the theme:
`carousel_slideshow(options)` gives it the slides and the labels.

When a proxy shares the pages of the shop, a change made on the configuration screen is shown at once. A scheduled slide
appears or leaves when the shared page expires.

A theme can also read the slides itself, with the loop below.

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
