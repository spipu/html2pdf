# Html2Pdf

Html2Pdf is a HTML to PDF converter written in PHP, and compatible with PHP **8.3** to **8.6**.

It allows the conversion of valid HTML in PDF format, to generate documents like invoices, documentation, ...

You have to write specific cleaned HTML code for Html2Pdf.
Do not try to convert directly an already existing html page, or HTML code coming from WYSIWYG, no help will be provided in this case.

Specific tags have been implemented, to adapt the html standard to a PDF usage.

You must use Composer to install this library.

It uses TCPDF for the PDF part.

## Requirements

Html2Pdf works with PHP >=8.3 and Composer.

You will also need at least the following php extensions:

* gd
* mbstring

## Documentation

You will find the install documentation [here](./doc/install.md).

You will find all the documentation [here](./doc/README.md).

You will find lots of examples [here](./examples).

## Development

The library must be developed and tested with the [html2pdf-dev](https://github.com/spipu/html2pdf-dev) project:

* it tests the library with each supported version of PHP, in a fresh LXD container
* it runs the PHPUnit tests, generates the PDF of all the examples and of more than 100 comparison cases,
  and checks their signatures against the reference ones
* it compares the PDF of two versions of the library, to see what a change modifies

A pull request must pass all the tests of html2pdf-dev. If it changes a PDF on purpose, explain why.

## Change log

See the [./CHANGELOG.md](./CHANGELOG.md) file.

## Help & Support

For questions and bug reports, please use the GitHub issues page.

## License

This program is distributed under the OSL License. For more information see the [./LICENSE.md](./LICENSE.md) file.

Copyright 2008-2026 by Laurent Minguet
