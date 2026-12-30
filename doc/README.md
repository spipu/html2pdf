# Html2Pdf Documentation


## Documentation

  * [How to Install Html2Pdf](./install.md)
  * [Migration from 5.x to 6.0](./migration.md)
  * [Basic Usage](./basic.md)
  * [Strict HTML](./html.md)
  * [Page and Margin](./page.md)
  * [Output](./output.md)
  * [Barcode](./barcode.md)
  * [Bookmark](./bookmark.md)
  * [Font](./font.md)
  * [Form](./form.md)
  * [SVG](./svg.md)
  * [Electronic Signature](./cert.md)
  * [Extensions](./extension.md)
  * [Exceptions](./exception.md)
  * [Useful Methods](./methods.md)
  * [Tcpdf Methods](./tcpdf_methods.md)
  * [Security / Blind SSRF](./security.md)
  * [Architecture](./architecture.md)

## Strict HTML

Html2Pdf reads a strict HTML, and never repairs it like a browser: every tag must be closed in the right order, and some tags must be directly in their parent tag (a `td` in a `tr`, a `li` in a `ul` or an `ol`...). An invalid HTML throws an `HtmlParsingException`. See [Strict HTML](./html.md).

## Recommendations
   
  * The `width` and `height` attributes of the tags only accept a number of pixels, without unit, like `width="200"`. For any other value, use the CSS: `style="width: 50%"`.
  * You have to write specific cleaned HTML code for Html2Pdf. Do not try to convert directly an already existing html page, or HTML code coming from WYSIWYG, no help will be provided in this case.
  * Always put the content in `<page>` tags. The `<html>`, `<head>` and `<body>` tags throw an `HtmlParsingException`: give only the content of the body.
  * The JavaScript is not executed, and a `<script>` tag raises an `HtmlParsingException`. A content drawn by JavaScript, like a map or a chart, must be given as an image: export it in the browser (as a PNG file or a `data:image/png;base64,...` URI), then use it in an `<img>` tag.
  * for the colors, use a name (`red`), `#FF0000`, `#F00`, `rgb(255, 0, 0)`, `rgba(255, 0, 0, 0.5)` or `cmyk(0%, 100%, 100%, 0%)`:

     * a color that is not valid is ignored, like in HTML
     * the opacity of `rgba` mixes the color with white: what is under it is not visible

  * for the CSS selectors, use the tags, the classes and the ids:

     * they can be combined, like `td.total`, `.price.total`, `table.list td` (a `td` anywhere in the table) and `table.list > tr > td` (without the tables inside it)
     * the other selectors are ignored, like `a + b`, `a[href]` and `tr:first-child`: add a class to the tag
     * like in HTML, an id has priority over the classes, and a class over the tags. With the same priority, the last rule is used

  * the CSS rules that start with `@`, like `@media`, `@import` or `@charset`, are ignored with their content
  * to load a CSS file, use a `<link>` tag: `<link rel="stylesheet" href="./main.css">`

     * the images of a remote file are relative to this file, like in HTML
     * the images of a local file are relative to the current folder of PHP, like the ones of the HTML

  * `!important` is accepted, but it does not change the priority of the CSS rules
  * for borders: it is advised that they are like `solid 1mm #000000`
  * for rounded corners, use the `border-radius` CSS property, with a distance or a percentage: `<img src="photo.jpg" style="width: 30mm; height: 30mm; border-radius: 50%">` draws a round image
  * for padding, they are applicable only on tags `table`, `th`, `td`, `div`, `blockquote`, `fieldset`, `legend`, `pre`, `p`, `li` and `img` (not on the headings `h1` to `h6`)
  * for background images, use the `background-image`, `background-repeat`, `background-position` and `background-size` CSS properties (see the example `background`):

     * `background-size` accepts `auto` (default), `contain`, `cover`, or a width and an optional height, like `50mm`, `50%`, `30mm 20mm` or `auto 20mm`
     * the image is repeated by default: add `background-repeat: no-repeat` to use `background-position`
     * the size can not be given in the `background` property
     * example: `<div style="width: 80mm; height: 40mm; background: url(photo.jpg) no-repeat center center; background-size: cover">`

  * for the positions, use the `position` (`absolute` or `relative`), `left`, `right`, `top` and `bottom` CSS properties (see the example `position`):

     * an `absolute` block is placed in its nearest parent that has a `position`: add `position: relative` to the parent to use
     * without width, it is stretched between `left` and `right`, and without height between `top` and `bottom`
     * with a width, `left` is used and not `right`, and with a height, `top` is used and not `bottom`

  * A default font can be specified, if the requested font does not exist or if no font is specified: `$config->setDefaultFont('Arial');`, see [Basic Usage](./basic.md#settings)
  * The possibility to protect your PDF is present, see [Tcpdf Methods](./tcpdf_methods.md).
  * Some tests can be enabled (true) or disabled (false):
  
     * `setImageRequired` setting: test that images must exist
     * `setCellOnOnePageRequired` setting: test that the contents of TDs fit on one page

  * A DEBUG mode to know the resources used is present. It is activated by giving a debugger to the factory, see [Useful Methods](./methods.md).
  * Some specific tags have been introduced:
  
     * `<page></page>`  (CF Example 7)
    
        * Determines the orientation, margins left, right, top and bottom, the background image and the background color of a page, its size and position, the footer.
        * It is also possible to keep the header and footer of the previous pages, through the attribute `pageset="old"` (see Example 3)

     * `<page_header></page_header>` (CF Example 3)
     * `<page_footer></page_footer>` (CF Example 3)
     * `<page_watermark></page_watermark>` (see the example `watermark` and [Page](./page.md))
     * `<nobreak></nobreak>`
    
        * Used to force the display of a section on the same page.
        * If this section does not fit into the rest of the page, a page break is done before.

     * `<barcode></barcode>`  (CF Examples 0 & 9)
    
        * Can insert barcodes in pdfs, CF Examples 0 and 9.
        * the possible types of codebar are alls of TCPDF.

     * `<qrcode></qrcode>` (see the examples `qrcode` and `ticket`)
    
        * can insert QRcode 2D barcodes
        * (QR Code is registered trademark of DENSO WAVE INCORPORATED)

     * `<bookmark></bookmark>` (CF Examples 7 & About)
    
        * Can insert bookmark in pdfs, CF Example 7 and About.
        * It is also possible to automatically create an index at the end of document (CF Example About)

     * `<end_last_page end_height="30mm"></end_last_page>` (CF Example 5)

     * css property `rotate`:
    
        * Values : 0, 90, 180, 270
        * Works only on the `div`, `blockquote`, `fieldset` and `pre` tags (cf example 8)
