# Migration from 5.x to 6.0

[back](./README.md)

This page helps you to update your code from Html2Pdf 5.4 to 6.0. The full list of the changes is in the [change log](../CHANGELOG.md).

The versions of PHP and of TCPDF are the same as with 5.4.

There are three things to do:

1. [Change the PHP code](#change-the-php-code) that creates the documents: it is always needed
2. [Check your HTML](#check-your-html): some mistakes that were ignored now throw an exception, and some PDF change a little
3. [Update your custom tags](#update-your-custom-tags), if you have some

## Change the PHP code

A document is no longer created with `new Html2Pdf()`, but with a factory. Its settings are in a `Config` object.

Before:

```php
use Spipu\Html2Pdf\Exception\ExceptionFormatter;
use Spipu\Html2Pdf\Exception\Html2PdfException;
use Spipu\Html2Pdf\Html2Pdf;

try {
    $html2pdf = new Html2Pdf('L', 'A5', 'fr', true, 'UTF-8', [15, 5, 15, 5]);
    $html2pdf->setDefaultFont('courier');
    $html2pdf->setTestIsImage(false);
    $html2pdf->pdf->SetDisplayMode('fullpage');
    $html2pdf->writeHTML($html);
    $html2pdf->output('invoice.pdf');
} catch (Html2PdfException $e) {
    $html2pdf->clean();

    $formatter = new ExceptionFormatter($e);
    echo $formatter->getHtmlMessage();
}
```

After:

```php
use Spipu\Html2Pdf\Exception\Html2PdfException;
use Spipu\Html2Pdf\Html2PdfFactory;
use Spipu\Html2Pdf\Model\Config;

try {
    $config = (new Config())
        ->setOrientation('L')
        ->setFormat('A5')
        ->setMargins([15, 5, 15, 5])
        ->setDefaultFont('courier')
        ->setImageRequired(false);

    $html2pdf = (new Html2PdfFactory())->create($config);
    $html2pdf->getTcpdf()->SetDisplayMode('fullpage');
    $html2pdf->writeHTML($html);
    $html2pdf->output('invoice.pdf');
} catch (Html2PdfException $e) {
    $logger->error($e->getMessage(), ['exception' => $e] + $e->getAdditionalData());
}
```

With Symfony, the factory can be a service, see [Basic Usage](./basic.md#with-symfony).

### Parameters of the constructor

Before | After
-------|------
`$orientation` | `$config->setOrientation('L')`
`$format` | `$config->setFormat('A5')`
`$lang` | removed, the library has no text to translate
`$unicode` | removed, use the encoding
`$encoding` | `$config->setEncoding('ISO-8859-15')`
`$margins` | `$config->setMargins([5, 5, 5, 8])`, always with 4 numbers in mm: a single number like `0` becomes `[0, 0, 0, 0]`
`$pdfa` | `$config->setPdfa(1)`, with the version of PDF/A (1 or 3): `true` becomes `1`, and `false` becomes `null`

Do not write the settings that keep their default value: `new Html2Pdf('P', 'A4', 'en')` becomes `(new Html2PdfFactory())->create()`.

### Methods

Before | After
-------|------
`$html2pdf->pdf` | `$html2pdf->getTcpdf()`
`$html2pdf->setDefaultFont('courier')` | `$config->setDefaultFont('courier')`
`$html2pdf->setFallbackImage($image)` | `$config->setFallbackImage($image)`
`$html2pdf->setGenerationDateTime($date)` | `$config->setGenerationDateTime($date)`
`$html2pdf->setSentenceMaxLines(100)` | `$config->setSentenceMaxLines(100)`
`$html2pdf->setTestIsImage(false)` | `$config->setImageRequired(false)`
`$html2pdf->setTestTdInOnePage(false)` | `$config->setCellOnOnePageRequired(false)`
`$html2pdf->addExtension($extension)` | `$html2PdfFactory->addExtension($extension)`
`$html2pdf->getSecurityService()` | `$html2PdfFactory->getSecurityService()`
`$html2pdf->setSecurityService($security)` | `new Html2PdfFactory($security)`
`$html2pdf->setModeDebug()` | `new Html2PdfFactory(null, [], new Debug())`
`$html2pdf->clean()` | removed, there is nothing to clean
`$html2pdf->getVersion()` | `Html2Pdf::VERSION`
`$html2pdf->previewHTML($html)` | removed, generate the PDF to see the result

The other methods do not change: `writeHTML()`, `output()`, `createIndex()`, `addFont()`, `getMarker()` and `getNbPages()`.

### One document, one output

A document is closed by its output: after it, all its methods throw an `Html2PdfException`.

  * to save the PDF and to display it, replace the two calls to `output()` by one, with the `FI` destination (or `FD` to download it), see [Output](./output.md)
  * call `getNbPages()` before `output()`
  * create a new document for each PDF. The factory can be used several times

### The security rules are shared

In 5.4, `getSecurityService()` changed the rules of one document. Now it changes the rules of all the documents of the factory: a host allowed for a document is also allowed for the next ones. If a document needs its own rules, create a factory for it, see [Security](./security.md).

### The exceptions

A file refused by the security rules throws a `SecurityException`, and no longer an `HtmlParsingException`. Nothing changes if you catch `Html2PdfException`, the parent of all the exceptions.

The `ExceptionFormatter` class is removed: Html2Pdf no longer displays the errors, because their details must not be shown to the users. Let your framework handle the exception, or write it in a log. `$e->getAdditionalData()` gives the details that it displayed.

The `ERROR_CODE` constants are removed, and `getCode()` always returns 0: use the class of the exception, like `catch (ImageException $e)`.

If you have your own security service, throw a `SecurityException` in its `checkValidPath()` method, with the refused path: `new SecurityException('Unauthorized path', $path)`.

If your code creates exceptions, in a custom tag for example, give their details to the constructor, the `set...()` methods are removed:

```php
// before
$e = new HtmlParsingException('The attribute is missing');
$e->setInvalidTag('example');
throw $e;

// after
throw new HtmlParsingException('The attribute is missing', 'example');
```

See [Exceptions](./exception.md).

## Check your HTML

### What throws an exception

These mistakes were ignored, gave a wrong PDF without any message, or raised a PHP error:

  * a tag that is not in its parent, like a `td` out of a `tr` or a `li` out of a `ul`, see [Strict HTML](./html.md)
  * the `html`, `head` and `body` tags: give only the content of the body, in `page` tags
  * a `div`, `blockquote`, `fieldset`, `legend` or `pre` that is higher than a page: put its content directly in the `page` tag
  * a background image of a page, or a remote stylesheet, that can not be loaded
  * a text that is not valid in the given encoding

### What changes in the PDF

Compare some of your documents before and after, above all the precise ones, like labels or pre-printed forms:

  * a `td` or `th` with a `width` or a `height` in a fixed unit is smaller: its padding and its borders are counted once, and no longer twice
  * a `div` after a text starts on a new line. Add `display: inline` to keep it on the line
  * the CSS rules have the priority of HTML: an id over the classes, and a class over the tags. Before, the last rule was always used
  * the numbers of `rgb()` are always from 0 to 255: `rgb(0.2, 0.4, 0.6)` becomes `rgb(20%, 40%, 60%)`
  * the rules in `@media` are ignored: write them outside of it
  * the "Powered by TCPDF" link at the bottom of the last page is no longer added
  * the `footer` attribute of the `page` tag is removed: write your own footer

```html
<page>
    <page_footer>[[date_d]]/[[date_m]]/[[date_y]] - Page [[page_cu]]/[[page_nb]]</page_footer>
    Content of the page
</page>
```

### Forms

A field without `name` is named `pdf_field_1` instead of `champs_pdf_1`. If you read the data of the forms, give a `name` to each field.

## Update your custom tags

A tag that extends `AbstractTag` must declare the types of its methods:

```php
class Example extends \Spipu\Html2Pdf\Tag\AbstractTag
{
    public function getName(): string
    {
        return 'example';
    }

    public function open(array $properties): bool
    {
        return true;
    }

    public function close(array $properties): bool
    {
        return true;
    }
}
```

In the code of the tag:

Before | After
-------|------
`$this->parsingCss->value` | `$this->parsingCss->style`
`$this->parsingCss->table` | `$this->parsingCss->parentStyles`
`$this->parsingCss->getOldValues()` | `$this->parsingCss->getParentStyle()`
`$this->svgDrawer` | `$this->renderers->getSvg()`, and `$this->getDrawer()` to draw
`$properties['num']` | `$properties['#num']`
`Spipu\Html2Pdf\CssConverter` | `Spipu\Html2Pdf\Parsing\CssConverter`
`Spipu\Html2Pdf\MyPdf` | `Spipu\Html2Pdf\Pdf\TcpdfProxy`

Then:

  * an extension declares `getName(): string` and `getTags(): array`
  * a class that extends `Html2Pdf` to change a tag, with a `_tag_open_*` method, no longer works: write an [extension](./extension.md)

[back](./README.md)
