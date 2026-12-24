# Security

[back](./README.md)

Html2Pdf is using the default [Security](../src/Security/Security.php) service to protect the external included files (CSS, images, ...).

It allows : 

 * HTTP/HTTPS external files, on the allowed hosts and ports only
 * Local Files

You can add a specific host to be allowed for http/https scheme. By default, the whitelist is empty.

Only the ports 80 and 443 of an allowed host are allowed by default. If the host uses other ports, give the full list of its allowed ports:

```php
$html2pdf->getSecurityService()->addAllowedHost('www.html2pdf.fr');
$html2pdf->getSecurityService()->addAllowedHost('intranet.example', [8080]);
```

The list of ports is closed: a port that is not in the list is refused, even if the host is allowed.
Adding a host again replaces its allowed ports.

The external files are loaded by Html2Pdf itself, once, and the HTTP redirections are never followed:
a redirection raises an `HtmlParsingException`, so that an allowed host can not redirect to a host or a port that is not allowed.

A remote file that can not be loaded raises a `RemoteFileException`, with the reason in its message: the HTTP status, like `HTTP status 404`, or the connection error given by PHP (DNS, refused connection, SSL certificate, timeout...), see [doc/exception.md](./exception.md).
If the test of the images is disabled (`setTestIsImage(false)`, see [doc/methods.md](./methods.md)), a remote `img` tag or `background-image` CSS property that can not be loaded is replaced like a missing local image.

You can reset the list of allowed hosts for http/https scheme.

```php
$html2pdf->getSecurityService()->resetAllowedHosts();
```

You can disable the check on the allowed hosts and ports for http/https scheme. The redirections are still refused.

```php
$html2pdf->getSecurityService()->disableCheckAllowedHosts();
```

By default, all the local files are allowed. You can allow only the local files of some folders (and of their sub folders):
the real path of the file is checked, so that `../` and symbolic links can not go out of the allowed folders.

```php
$html2pdf->getSecurityService()->addAllowedDirectory('/var/www/my-project/public/images');
```

You can reset the list of allowed folders, or refuse all the local files.

```php
$html2pdf->getSecurityService()->resetAllowedDirectories();
$html2pdf->getSecurityService()->disableLocalFiles();
```

You must ensure that the HTML you want to convert is secure, **especially if it is generated from uncontrolled data contributed by users**.
In such cases, an attacker could send requests to both external servers and restricted-access servers (e.g., within a local network) on the hosts and ports that you have added to the whitelist.

If you need additional security, you can implement the [SecurityInterface](../src/Security/SecurityInterface.php),
and call the method `setSecurityService` on the Html2Pdf object to use it.
