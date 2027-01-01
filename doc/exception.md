# Exception

[back](./README.md)

## Exceptions

All the specific Html2Pdf exceptions are under the namespace `\Spipu\Html2Pdf\Exception`;

Exception|Additional Info|Description
---------|---------------|-----------
Html2PdfException | | Occurs for every generic error during the process, and for the errors of TCPDF (`TCPDF ERROR: ...`), like an unknown font or a file that can not be saved
HtmlParsingException | <ul><li>getInvalidTag</li><li>getHtmlLine</li></ul> | Occurs if the html is not valid: unknown tag, tag not closed or closed in a wrong order, tag not in its parent (like a `td` that is not in a `tr`, or a `li` that is not in a `ul` or an `ol`)
ImageException | <ul><li>getImage</li></ul> | Occurs if the asked image does not exist
LongSentenceException | <ul><li>getSentence</li><li>getWidthBox</li><li>getLength</li></ul> | Occurs is a sentence is too long and does not fit in the current box
TableException | | Occurs if the content of a TD does not fit on only one page
BlockException | | Occurs if a block (`div`, `blockquote`, `fieldset`, `legend`, `pre`) does not fit on only one page
RemoteFileException | <ul><li>getUrl</li></ul> | Occurs if a remote file (image, background image, stylesheet) can not be loaded, with the reason in the message: the HTTP status, like `HTTP status 404`, or the connection error given by PHP (DNS, refused connection, SSL certificate, timeout...)
SecurityException | <ul><li>getPath</li></ul> | Occurs if a file (image, background image, stylesheet, certificate) is refused by the security rules: scheme, host, port, folder or redirection that is not allowed, see [Security](./security.md)

All the exceptions have a `getAdditionalData` method, that returns these additional info in an array, by name: for example `['invalid_tag' => 'td', 'html_line' => 12]`. The array is empty if the exception has no additional info, and a value is null if it is not known. A path or an address of more than 200 characters, like a `data:` URI, is shortened.

## Handle the exceptions

Html2Pdf never displays the errors: it only throws exceptions. Never show their message to your users, it can contain some paths of your server: let your framework handle them, or write them in a log.

```php
use Spipu\Html2Pdf\Exception\Html2PdfException;
use Spipu\Html2Pdf\Html2PdfFactory;

try {
    $html2pdf = (new Html2PdfFactory())->create();
    $html2pdf->writeHTML($htmlContent);
    $html2pdf->output();
} catch (Html2PdfException $e) {
    $logger->error($e->getMessage(), ['exception' => $e] + $e->getAdditionalData());
}
```

[back](./README.md)
