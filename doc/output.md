# Output

[back](./README.md)

The main method to use is `output`.
 
It takes two not required parameters.

The document is closed by its output: after it, all its methods throw an `Html2PdfException`. If the output fails, because the name is refused or the file can not be saved, the document stays open: you can call `output` again.

## Parameters

Parameter| Default | Description
---------|---------|-------------
$name | document.pdf | The name of the file, that must end with `.pdf` (except for the `S` destination). For the `F`, `FI` and `FD` destinations, it is the path of the file on the server: absolute, or relative to the current folder. A name with a scheme, like `phar://` or `php://`, is refused.
$dest | I | Destination where to send the document. It can take one of the following values:<ul><li>I: send the file inline to the browser (default). The plug-in is used if available. The name given by name is used when one selects the "Save as" option on the link generating the PDF.</li><li>D: send to the browser and force a file download with the name given by name.</li><li>F: save to a local server file with the name given by name.</li><li>S: return the document as a string (name is ignored).</li><li>FI: equivalent to F + I option</li><li>FD: equivalent to F + D option</li><li>E: return the document as base64 mime multi-part email attachment (RFC 2045)</li></ul>

## Examples

### Send PDF to browser without specifying a name

```php
$html2pdf->output(); 
```

### Send the PDF document in browser with a specific name

```php
$html2pdf->output('my_doc.pdf'); 
```

### Forcing the download of PDF via web browser, with a specific name

```php
$html2pdf->output('my_doc.pdf', 'D'); 
```

### Write the contents of a PDF file on the server

```php
$html2pdf->output('/absolute/path/file_xxxx.pdf', 'F');
```

### Retrieve the contents of the PDF and then do whatever you want

```php
$pdfContent = $html2pdf->output('my_doc.pdf', 'S');
```

Then, you can send it by email, using a Bin Attachment document.

### Save the PDF on the server, and send it to the browser

```php
$html2pdf->output('/absolute/path/file_xxxx.pdf', 'FI');
```

### Get the number of pages

Read it before the output, because the document is closed after it:

```php
$nbPages = $html2pdf->getNbPages();
$html2pdf->output('my_doc.pdf');
```

[back](./README.md)
