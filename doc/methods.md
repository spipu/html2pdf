# Useful Methods

[back](./README.md)

The settings of a document are in the `\Spipu\Html2Pdf\Model\Config` object, given when the document is created. See [Basic Usage](./basic.md#settings) for the full list.

## Image Must Exist

By default, if you try to use an image that Html2Pdf can not read, it will throw an `ImageException`,
or a `RemoteFileException` with the reason if a remote image can not be loaded (see [doc/exception.md](./exception.md)).

You can disable this test with the following setting:

```php
$config->setImageRequired(false);
```

If you disable the test, and if an image does not exist or can not be loaded, it will display a 16x16 grey square instead,
and a background image (`background-image` CSS property, `backimg` attribute of the `page` tag) is not drawn.

## FallBack Image

If you disable the "Image Must Exist" test, you can specify a fallback image with the following setting:

```php
$config->setFallbackImage($imageFilename);
```

## Can not split TD content

By default, the content of a TD should not exceed one page.

You can disable this protection with the following setting:

```php
$config->setCellOnOnePageRequired(false);
```

**WARNING**:
If you disable this test, you may have big layouts problems on tables in multiple columns.

Rather than disabling this test it is better to break the TD content in smaller ones.

**We do not support the consequencies of disable this test.**

## Can not split a block

A `div`, `blockquote`, `fieldset`, `legend` or `pre` tag must fit on one page: if it does not, a `BlockException` is thrown.
This protection can not be disabled.

Put the long contents directly in the `page` tag, or in `p`, `ul`, `ol` or `table` tags: they are split on several pages.

A `div` with a fixed height and `overflow: hidden` can have a longer content: the end of the content is not displayed.

## Debug Mode

The debug mode displays the time and the memory used by each step of a document, instead of creating the PDF. Give a debugger to the factory, as its third parameter:

```php
$html2PdfFactory = new \Spipu\Html2Pdf\Html2PdfFactory(null, [], new \Spipu\Html2Pdf\Debug\Debug());
$html2pdf = $html2PdfFactory->create();
```

The debugger is used by all the documents of the factory: finish a document before starting the next one, otherwise their measures are mixed.

You can use your own debugger. It must implement `\Spipu\Html2Pdf\Debug\DebugInterface`.

## Generation Date and Time

The generation date and time is used by:

  * the date markers `[[date_y]]`, `[[date_m]]`, `[[date_d]]`, `[[date_h]]`, `[[date_i]]`, `[[date_s]]` (see [Markers](#markers))
  * the creation and modification dates of the PDF metadata

By default, it is the date and time of the creation of the `Config` object. You can use a fixed date and time with the following setting:

```php
$config->setGenerationDateTime(new \DateTimeImmutable('2027-07-14 12:45:30'));
```

Like the other settings, it can not be changed once the document is created. Create a new `Config` object for each document: the documents that share the same one have the same date.

The markers display the date and time in the timezone of the given object. The PDF metadata use the default timezone of PHP: it is the same moment, possibly written with another offset.

It can be read with `$config->getGenerationDateTime()`.

## Markers

Markers `[[code]]` are replaced in the HTML:

  * `[[date_y]]`, `[[date_m]]`, `[[date_d]]`, `[[date_h]]`, `[[date_i]]`, `[[date_s]]`: the generation date and time
  * `[[page_cu]]`, `[[page_nb]]`: the current page and the number of pages. In a text split on several pages, `[[page_cu]]` is always the page on which the text starts

You can add your own markers with the following method, before calling `writeHTML()`:

```php
$html2pdf->getMarker()->addMarker('client', 'Dupont');
```

The HTML `Client: [[client]]` is then written `Client: Dupont`.

## Version

The version of the library is in a constant:

```php
echo \Spipu\Html2Pdf\Html2Pdf::VERSION;
```

[back](./README.md)
