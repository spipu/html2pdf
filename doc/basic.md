# Basic Usage

[back](./README.md)

## Create a document

The documents are created by the factory `\Spipu\Html2Pdf\Html2PdfFactory`:

```php
$html2pdf = (new \Spipu\Html2Pdf\Html2PdfFactory())->create();
```

The factory gives an object `\Spipu\Html2Pdf\Html2PdfInterface`, that is only one document. Call `create` again for each document: the factory can be used as many times as you want.

## Settings

The settings of a document are given to the `create` method, in a `\Spipu\Html2Pdf\Model\Config` object:

```php
use Spipu\Html2Pdf\Html2PdfFactory;
use Spipu\Html2Pdf\Model\Config;

$config = (new Config())
    ->setOrientation('L')
    ->setMargins([10, 10, 10, 10])
    ->setDefaultFont('dejavusans');

$html2pdf = (new Html2PdfFactory())->create($config);
```

Method | Default value |Description
---------|---------------|--------------
setOrientation | P | The default page orientation, can be P (portrait) or L (landscape)
setFormat | A4 | The default page format used for pages. The list of the available value are [here](https://github.com/tecnickcom/TCPDF/blob/485956db63b5a225760e80fa2278bdb22eca4650/include/tcpdf_static.php#L2129). You can also give a array with 2 values the width and the height in mm.
setMargins | [5, 5, 5, 8] | Main margins of the page: exactly 4 numbers (int or float) in mm, in this order: left, top, right, bottom
setEncoding |UTF-8 | Charset encoding of the input HTML string, for example `ISO-8859-15`. It is converted into UTF-8. The other texts (markers, TCPDF methods) must be in UTF-8
setPdfa | null | PDF/A version (1 or 3), null for a standard PDF
setDefaultFont | null | Font to use if no font is asked, or if the asked font does not exist, see [Fonts](./font.md)
setImageRequired | true | Test that the images exist, see [Useful Methods](./methods.md)
setFallbackImage | null | Image that replaces the missing ones, see [Useful Methods](./methods.md)
setCellOnOnePageRequired | true | Test that the content of each TD fits on one page, see [Useful Methods](./methods.md)
setSentenceMaxLines | 1000 | Maximum number of lines of a text without tag: a longer one throws a `LongSentenceException`
setGenerationDateTime | now | Date of the document, see [Generation Date and Time](./methods.md#generation-date-and-time)

The settings are copied by `create`: changing the `Config` object later has no effect on the document.

## With Symfony

The factory can be a service, used by all the documents of your application. Its parameters are optional: your [security rules](./security.md), your [extensions](./extension.md), and a [debugger](./methods.md#debug-mode).

```yaml
# config/services.yaml
services:
    Spipu\Html2Pdf\Html2PdfFactory: ~
    Spipu\Html2Pdf\Html2PdfFactoryInterface: '@Spipu\Html2Pdf\Html2PdfFactory'
```

```php
use Spipu\Html2Pdf\Html2PdfFactoryInterface;
use Spipu\Html2Pdf\Model\Config;

class InvoicePdf
{
    public function __construct(private Html2PdfFactoryInterface $html2PdfFactory)
    {
    }

    public function create(string $html): string
    {
        $html2pdf = $this->html2PdfFactory->create((new Config())->setDefaultFont('dejavusans'));

        return $html2pdf->writeHTML($html)->output('invoice.pdf', 'S');
    }
}
```

`Config` must not be a service: create a new one for each document.

## Convert the HTML

The main method to use is `writeHTML`. 

It takes one parameter : the HTML in string format that you want to convert into PDF, in the specific HTML tag `page`.

```php
$html2pdf->writeHTML('<page><h1>HelloWorld</h1>This is my first test</page>');
```

You can call it more than one time, if you want to split the conversion in order to use less memory. Each call must contain full pages, in `page` tags: do not split the content of a page between several calls. Use `pageset="old"` to keep the layout of the previous page, with its header and its footer.

```php
$html2pdf->writeHTML('<page backtop="10mm"><h1>HelloWorld</h1>This is my first page</page>');
$html2pdf->writeHTML('<page pageset="old"><h1>HelloWorld</h1>This is my second page</page>');
```

You can find more information about this specific tag on the [page](page.md) documentation.

## Get the PDF

The main method to use is `output`.
 
It takes two not required parameters. You can find more information on the [output](output.md) documentation.

If you do not give any parameters, it will send the PDF file to the browser, to display it.

```php
$html2pdf->output();
```

A document is closed by its output: its memory and its temporary files are released, and its methods throw an `Html2PdfException`. Create a new document for each PDF:

```php
$html2PdfFactory = new \Spipu\Html2Pdf\Html2PdfFactory();
foreach ($contents as $name => $html) {
    $html2pdf = $html2PdfFactory->create();
    $html2pdf->writeHTML($html);
    $html2pdf->output('/absolute/path/' . $name . '.pdf', 'F');
}
```

To save the PDF and to display it, use the `FI` destination, or get the content of the PDF with the `S` destination: see [output](output.md).

There is nothing to clean after an error: the document is released with its variable.

## Full Example

Here is the full code for a helloworld example:

```php
$html2pdf = (new \Spipu\Html2Pdf\Html2PdfFactory())->create();
$html2pdf->writeHTML('<page><h1>HelloWorld</h1>This is my first page</page>');
$html2pdf->output();
```

[back](./README.md)
