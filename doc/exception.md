# Exception

[back](./README.md)

## Exceptions

All the specific Html2Pdf exceptions are under the namespace `\Spipu\Html2Pdf\Exception`;

Exception|Error Code|Additional Info|Description
---------|----------|---------------|-----------
Html2PdfException | 0 | | Occurs for every generic error during the process
HtmlParsingException | 1 | <ul><li>getInvalidTag</li><li>getHtmlLine</li></ul> | Occurs if the html is not valid: unknown tag, tag not closed or closed in a wrong order, tag not in its parent (like a `td` that is not in a `tr`, or a `li` that is not in a `ul` or an `ol`)
ImageException | 2 | <ul><li>getImage</li></ul> | Occurs if the asked image does not exist
LongSentenceException | 3 | <ul><li>getSentence</li><li>getWidthBox</li><li>getLength</li></ul> | Occurs is a sentence is too long and does not fit in the current box
TableException | 4 | | Occurs if the content of a TD does not fit on only one page
LocaleException | 5 | <ul><li>getLocalCode</li></ul> | Occurs if the asked language does not exist, or if its file can not be read
BlockException | 6 | | Occurs if a block (`div`, `blockquote`, `fieldset`, `legend`, `pre`) does not fit on only one page
RemoteFileException | 7 | <ul><li>getUrl</li></ul> | Occurs if a remote file (image, background image, stylesheet) can not be loaded, with the reason in the message: the HTTP status, like `HTTP status 404`, or the connection error given by PHP (DNS, refused connection, SSL certificate, timeout...)
AlreadyStartedException | 8 | | Occurs if a setting is changed after the first call to `writeHTML()`, see [Useful Methods](./methods.md)

## Exception Format

An exception formatter can be used to display the exceptions: `\Spipu\Html2Pdf\Exception\ExceptionFormatter`.

It takes the current exception as a parameter of the constructor.

It provides 2 methods

  * getMessage()
  * getHtmlMessage();

Usage example:

```php
try {
    use Spipu\Html2Pdf\Html2Pdf;
    use Spipu\Html2Pdf\Exception\Html2PdfException;
    use Spipu\Html2Pdf\Exception\ExceptionFormatter;

    $html2pdf = new Html2Pdf('P', 'A4', 'fr');
    $html2pdf->setDefaultFont('Arial');
    $html2pdf->writeHTML($htmlContent);
    $html2pdf->output();
} catch (Html2PdfException $e) {
    $html2pdf->clean();

    $formatter = new ExceptionFormatter($e);
    echo $formatter->getHtmlMessage();
}
```

[back](./README.md)
