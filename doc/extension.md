# Extensions and Tags

[back](./README.md)

## Html Tags

All the existing tags are under the namespace `\Spipu\Html2Pdf\Tag`.

A tag must implement the interface `\Spipu\Html2Pdf\Tag\TagInterface`.

A tag can extends the abstract class `\Spipu\Html2Pdf\Tag\AbstractTag` to implement some generic methods.

Here is a tag example that will do nothing:

```php
<?php
namespace Example\Html2Pdf\Tag;

use \Spipu\Html2Pdf\Tag\AbstractTag;

/**
 * Tag Example
 */
class Example extends AbstractTag
{
    /**
     * get the name of the tag
     */
    public function getName(): string
    {
        return 'example';
    }

    /**
     * Open the HTML tag
     */
    public function open(array $properties): bool
    {
        // there is nothing to do here

        return true;
    }

    /**
     * Close the HTML tag
     */
    public function close(array $properties): bool
    {
        // there is nothing to do here

        return true;
    }
}
```

Then, you will be able to use the `<example>` html tag.

Look at all the existing tags in the `/src/Tag` folder to see examples.

### Use the renderers

To draw a tag like an existing one, extend the abstract class `\Spipu\Html2Pdf\Tag\AbstractRendererTag`
(or implement the interface `\Spipu\Html2Pdf\Tag\RendererAwareInterface`).

You can then use all the renderers of the document: `getBarcode`, `getBlock`, `getCert`, `getForm`, `getImage`, `getIndex`, `getLink`, `getList`, `getPage`, `getParagraph`, `getRectangle`, `getSvg`, `getTable` and `getText`.

Here is a tag example that is displayed like a `div`, with the CSS rules of the `div`.
To use the CSS rules of `section`, give this name to `open` and `close`:

```php
<?php
namespace Example\Html2Pdf\Tag;

use \Spipu\Html2Pdf\Tag\AbstractRendererTag;

/**
 * Tag Section
 */
class Section extends AbstractRendererTag
{
    /**
     * get the name of the tag
     */
    public function getName(): string
    {
        return 'section';
    }

    /**
     * Open the HTML tag
     */
    public function open(array $properties): bool
    {
        return $this->renderers->getBlock()->open($properties);
    }

    /**
     * Close the HTML tag
     */
    public function close(array $properties): bool
    {
        return $this->renderers->getBlock()->close();
    }
}
```

## Extensions

In order to add your new tags to Html2Pdf, you must a extension.

An extension must implement the interface `\Spipu\Html2Pdf\Extension\ExtensionInterface`.

You must implement the `getTags` method that will return a list of tag objects.

```php
<?php
/**
 * Extension Example
 */
namespace Example\Html2Pdf\Extension;

use \Spipu\Html2Pdf\Extension\ExtensionInterface;

/**
 * Class MyExtension
 */
class MyExtension implements ExtensionInterface
{
    private array $tagDefinitions = [];

    /**
     * {@inheritDoc}
     */
    public function getName(): string
    {
        return 'example_extension';
    }

    /**
     * {@inheritDoc}
     */
    public function getTags(): array
    {
        if (empty($this->tagDefinitions)) {
            $this->tagDefinitions = [
                new \Example\Html2Pdf\Tag\Example(),
                new \Example\Html2Pdf\Tag\Other(),
            ];
        }

        return $this->tagDefinitions;
    }
}
```

Then, give your extensions to the factory. They are used by all the documents that it creates:

```php
$html2PdfFactory = new \Spipu\Html2Pdf\Html2PdfFactory(null, [new \Example\Html2Pdf\Extension\MyExtension()]);
$html2pdf = $html2PdfFactory->create();
```

The first parameter is the [security](./security.md) service, `null` for the default one.

You can also add an extension later. It is used by the documents created after it:

```php
$html2PdfFactory->addExtension(new \Example\Html2Pdf\Extension\MyExtension());
```

With Symfony, the extensions can be tagged services:

```yaml
# config/services.yaml
services:
    _instanceof:
        Spipu\Html2Pdf\Extension\ExtensionInterface:
            tags: ['html2pdf.extension']

    Spipu\Html2Pdf\Html2PdfFactory:
        arguments:
            $extensions: !tagged_iterator html2pdf.extension
```

Each document uses its own copy (`clone`) of the tags, and so does each sub document that measures a content before drawing it. So a value kept by a tag while it measures its content is not the one of the main document.

The following core extensions are automatically added to Html2pdf:

  * `\Spipu\Html2Pdf\Extension\Core\HtmlExtension`
  * `\Spipu\Html2Pdf\Extension\Core\SvgExtension` (`draw`, and the SVG tags)
  * `\Spipu\Html2Pdf\Extension\Core\PageExtension` (`page`, `page_header`, `page_footer`, `page_watermark`, `nobreak`, `end_last_page`)
  * `\Spipu\Html2Pdf\Extension\Core\FormExtension` (`form`, `input`, `select`, `option`, `textarea`)
  * `\Spipu\Html2Pdf\Extension\Core\BlockExtension` (`div`, `blockquote`, `fieldset`, `legend`, `pre`)
  * `\Spipu\Html2Pdf\Extension\Core\CertExtension` (`cert`)
  * `\Spipu\Html2Pdf\Extension\Core\BarcodeExtension` (`barcode`, `qrcode`)
  * `\Spipu\Html2Pdf\Extension\Core\ImageExtension` (`img`)
  * `\Spipu\Html2Pdf\Extension\Core\ParagraphExtension` (`h1` to `h6`, `p`, `br`, `hr`)
  * `\Spipu\Html2Pdf\Extension\Core\TableExtension` (`table`, `thead`, `tbody`, `tfoot`, `tr`, `th`, `td`, `colgroup`, `col`)
  * `\Spipu\Html2Pdf\Extension\Core\ListExtension` (`ul`, `ol`, `li`)

It contains all the native tags.

## Overriding

If an extension has the same name that an already added extension, it will replace the first one.

If tag has the same name that an already added tag throw an extension, it will replace the first one.

[back](./README.md)
