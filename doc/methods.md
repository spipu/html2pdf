# Useful Methods

[back](./README.md)

## Settings

The settings are used by the whole document. These methods must be called before the first call to `writeHTML()`, otherwise they throw an `AlreadyStartedException`:

  * `addExtension()`
  * `setDefaultFont()`
  * `setFallbackImage()`
  * `setGenerationDateTime()`
  * `setModeDebug()`
  * `setSecurityService()`
  * `setSentenceMaxLines()`
  * `setTestIsImage()`
  * `setTestTdInOnePage()`

## Image Must Exist

By default, if you try to use an image that Html2Pdf can not read, it will throw an `ImageException`,
or a `RemoteFileException` with the reason if a remote image can not be loaded (see [doc/exception.md](./exception.md)).

You can disable this test with the following method:

```php
$html2pdf->setTestIsImage(false);
```

If you disable the test, and if an image does not exist or can not be loaded, it will display a 16x16 grey square instead,
and a background image (`background-image` CSS property, `backimg` attribute of the `page` tag) is not drawn.

## FallBack Image

If you disable the "Image Must Exist" test, you can specify a fallback image with the following method: 

```php
$html2pdf->setFallbackImage($imageFilename);
```

## Can not split TD content

By default, the content of a TD should not exceed one page.

You can disable this protection with the following method:

```php
$html2pdf->setTestTdInOnePage(false);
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

You can enable a debug mode by using the following method:

```php
$html2pdf->setModeDebug();
```

You can specify your own debugger. It must implement `\Spipu\Html2Pdf\Debug\DebugInterface`.

```php
$debug = new \Spipu\Html2Pdf\Debug\Debug();
$html2pdf->setModeDebug($debug);
```

## Generation Date and Time

The generation date and time is used by:

  * the automatic footer of the pages (attribute `footer` of the `page` tag)
  * the date markers `[[date_y]]`, `[[date_m]]`, `[[date_d]]`, `[[date_h]]`, `[[date_i]]`, `[[date_s]]` (see [Markers](#markers))
  * the creation and modification dates of the PDF metadata

By default, it is the date and time of the creation of the Html2Pdf object. You can use a fixed date and time with the following method:

```php
$html2pdf->setGenerationDateTime(new \DateTimeImmutable('2027-07-14 12:45:30'));
```

The footer and the markers display the date and time in the timezone of the given object. The PDF metadata use the default timezone of PHP: it is the same moment, possibly written with another offset.

The current value can be read with `getGenerationDateTime()`.

## Markers

Markers `[[code]]` are replaced in the HTML and in the automatic footer:

  * `[[date_y]]`, `[[date_m]]`, `[[date_d]]`, `[[date_h]]`, `[[date_i]]`, `[[date_s]]`: the generation date and time
  * `[[page_cu]]`, `[[page_nb]]`: the current page and the number of pages. In a text split on several pages, `[[page_cu]]` is always the page on which the text starts

You can add your own markers with the following method, before calling `writeHTML()`:

```php
$html2pdf->getMarker()->addMarker('client', 'Dupont');
```

The HTML `Client: [[client]]` is then written `Client: Dupont`.

## Version

You can get the current Html2Pdf version with the following methods:

```php
$html2pdf->getVersion();
$html2pdf->getVersionAsArray();
```

[back](./README.md)
