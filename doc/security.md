# Security

[back](./README.md)

Html2Pdf is using the default [Security](../src/Security/Security.php) service to protect the external included files (CSS, images, ...).

It allows : 

 * HTTP/HTTPS external files, on the allowed hosts and ports only
 * Local Files

You can add a specific host to be allowed for http/https scheme. By default, the whitelist is empty.

Only the ports 80 and 443 of an allowed host are allowed by default. If the host uses other ports, give the full list of its allowed ports:

```php
$security = new \Spipu\Html2Pdf\Security\Security();
$security->addAllowedHost('www.html2pdf.fr');
$security->addAllowedHost('intranet.example', [8080]);

$html2PdfFactory = new \Spipu\Html2Pdf\Html2PdfFactory($security);
$html2pdf = $html2PdfFactory->create();
```

The security service is given to the factory: its rules are used by all the documents that it creates. You can also change the rules of the default one:

```php
$html2PdfFactory = new \Spipu\Html2Pdf\Html2PdfFactory();
$html2PdfFactory->getSecurityService()->addAllowedHost('www.html2pdf.fr');
```

A rule added for a document stays for the next ones, for example when the factory is a service of Symfony. If a document needs its own rules, use another factory for it, with its own `Security` object.

The list of ports is closed: a port that is not in the list is refused, even if the host is allowed.
Adding a host again replaces its allowed ports.

The external files are loaded by Html2Pdf itself, once, and the HTTP redirections are never followed:
a redirection raises an `HtmlParsingException`, so that an allowed host can not redirect to a host or a port that is not allowed.

A remote file that can not be loaded raises a `RemoteFileException`, with the reason in its message: the HTTP status, like `HTTP status 404`, or the connection error given by PHP (DNS, refused connection, SSL certificate, timeout...), see [doc/exception.md](./exception.md).
If the test of the images is disabled (`setImageRequired(false)`, see [doc/methods.md](./methods.md)), a remote image that can not be loaded is replaced like a missing local image.

You can reset the list of allowed hosts for http/https scheme.

```php
$security->resetAllowedHosts();
```

You can disable the check on the allowed hosts and ports for http/https scheme. The redirections are still refused.

```php
$security->disableCheckAllowedHosts();
```

By default, all the local files are allowed. You can allow only the local files of some folders (and of their sub folders):
the real path of the file is checked, so that `../` and symbolic links can not go out of the allowed folders.

```php
$security->addAllowedDirectory('/var/www/my-project/public/images');
```

You can reset the list of allowed folders, or refuse all the local files.

```php
$security->resetAllowedDirectories();
$security->disableLocalFiles();
```

You must ensure that the HTML you want to convert is secure, **especially if it is generated from uncontrolled data contributed by users**.
In such cases, an attacker could send requests to both external servers and restricted-access servers (e.g., within a local network) on the hosts and ports that you have added to the whitelist.

If you need additional security, you can implement the [SecurityInterface](../src/Security/SecurityInterface.php),
and give your service to the factory.
