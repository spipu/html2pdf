# Change Log

All notable changes to this project will be documented in this file.

## [6.0.0](https://github.com/spipu/html2pdf/compare/v5.4.0...v6.0.0) - 2027-xx-xx

### Updates

  * add the `background-size` CSS property: `contain`, `cover`, or a width and a height (`50mm`, `50%`, `auto 20mm`...), see [doc/README.md](doc/README.md) ([#716](https://github.com/spipu/html2pdf/issues/716), [#793](https://github.com/spipu/html2pdf/pull/793)) - thanks to @kevinglier
  * add the `page_watermark` tag: a text written on each page, centered and rotated, over or under the content, with the `opacity` CSS property, see [doc/page.md](doc/page.md) ([#476](https://github.com/spipu/html2pdf/issues/476)) - thanks to @yamcomnet
  * add the `RemoteFileException` exception, raised when a remote file can not be loaded, with the reason in its message: the HTTP status, like `HTTP status 404`, or the connection error (DNS, refused connection, SSL certificate, timeout...), see [doc/exception.md](doc/exception.md) ([#484](https://github.com/spipu/html2pdf/issues/484)) - thanks to @joostdevries112
  * the `border-radius` CSS properties are used on the `img` tags, and accept percentages on all the tags: `border-radius: 50%` draws a round image ([#491](https://github.com/spipu/html2pdf/issues/491)) - thanks to @Dsimon24
  * the colors can be given with `rgba()`: the opacity mixes the color with white, and `!important` is accepted on all the CSS properties, without changing their priority, see [doc/README.md](doc/README.md)
  * the CSS selectors accept several classes, like `.price.total`, the direct parent, like `table.list > tr > td`, and the `page_header` and `page_footer` tags, see [doc/README.md](doc/README.md)
  * the HTML is converted into UTF-8 from the encoding given to `Config::setEncoding()`, and the document is always in UTF-8
  * add the example `background`, with the background CSS properties
  * add the example `position`, with the absolute and relative positions
  * add the example `watermark`, an invoice on two pages with a header, a footer and a watermark
  * the "Powered by TCPDF" link that TCPDF writes at the bottom of the last page is no longer added
  * the documentation and the examples always put the content in `page` tags
  * the examples, the tests and the development files are no longer in the archive installed by Composer: see them on GitHub, or install with `composer require --prefer-source`
  * update the lists of the tags, of the CSS properties and of the limitations in the example `about`
  * the closing tags `</br>`, `</hr>` and `</img>` are ignored, instead of raising an `HtmlParsingException`
  * use `declare(strict_types=1)` in all the classes, and add native types on the class constants
  * add native return types and parameter types on the methods, when the type is always the same
  * add native types on the properties, on their getters and setters, and on the parameters of the constructor that initialize them
  * add the `Html2PdfFactory` class, that creates the documents, and the `Model\Config` class, that contains their settings. The factory can be a service of an application, for example with Symfony, see [doc/basic.md](doc/basic.md)
  * add the `Html2PdfFactoryInterface` and `Html2PdfInterface` interfaces
  * add the `getAdditionalData()` method on all the exceptions: it returns the details of the error, like the invalid tag and its line, see [doc/exception.md](doc/exception.md)
  * add the `Document\Document` class (execution of the tags, measure of the lines and of the contents) and the `Document\DocumentFactory` class, extracted from `Html2Pdf`
  * add the `Layout\Layout` class (used area, margins, line breaks, page breaks and measure of a content), extracted from `Html2Pdf`
  * add the `BarcodeRenderer`, `BlockRenderer`, `CertRenderer`, `FormRenderer`, `ImageRenderer`, `IndexRenderer`, `LinkRenderer`, `ListRenderer`, `PageRenderer`, `ParagraphRenderer`, `RectangleRenderer`, `TableRenderer` and `TextRenderer` classes in the `Renderer` namespace, and the `Layout\TableCellSizeCalculator` class, extracted from `Html2Pdf`
  * add the `Document\TagProcessor` class, that finds and executes the tags of the extensions, extracted from `Html2Pdf`
  * add the `Parsing\HtmlParser`, `Parsing\HtmlValidator` and `Parsing\SpaceCleaner` classes, extracted from `Parsing\Html`, renamed `Model\HtmlContent`, which keeps only the content being drawn
  * add the `Parsing\Stylesheet` class (rules of the `style` and `link` tags) and the `Parsing\CssBorderConverter` class (borders and rounded corners), extracted from `Parsing\Css`
  * add the `Renderer\ImageLoader` class, shared by a document and its sub documents, with the rule of the images that can not be loaded, for the `img` tags and the background images of the blocks and of the pages
  * add the `RendererAwareInterface` interface and the `AbstractRendererTag` class, for the tags that use the renderers of the document, see [doc/extension.md](doc/extension.md)
  * add the extension `Core\PageExtension`, for the `page`, `page_header`, `page_footer`, `nobreak` and `end_last_page` tags
  * add the extension `Core\BlockExtension`, for the `div`, `blockquote`, `fieldset`, `legend` and `pre` tags
  * add the extension `Core\TableExtension`, for the `table`, `thead`, `tbody`, `tfoot`, `tr`, `th`, `td`, `colgroup` and `col` tags
  * add the extension `Core\ListExtension`, for the `ul`, `ol` and `li` tags
  * add the extension `Core\ParagraphExtension`, for the `h1` to `h6`, `p`, `br` and `hr` tags
  * add the extension `Core\ImageExtension`, for the `img` tag
  * add the extension `Core\FormExtension`, for the `form`, `input`, `select`, `option` and `textarea` tags
  * add the extension `Core\BarcodeExtension`, for the `barcode` and `qrcode` tags
  * add the extension `Core\CertExtension`, for the `cert` tag
  * the `a` and `code` tags are in the extension `Core\HtmlExtension`, with the other inline tags
  * the `draw` tag is in the extension `Core\SvgExtension`, with the other SVG tags
  * remove the unused `_isInDraw` property

### Bug fixes

  * a word written in several inline tags, like `C<sub>2</sub>SO<sub>4</sub>`, is no longer cut on two lines: like in HTML, a line is cut only on a space ([#447](https://github.com/spipu/html2pdf/issues/447))
  * the generation time of the long documents, like big tables, grows linearly with their size, instead of growing much faster ([#230](https://github.com/spipu/html2pdf/issues/230))
  * the justified texts are justified with the Unicode fonts too, like `dejavusans` ([#801](https://github.com/spipu/html2pdf/issues/801), [#802](https://github.com/spipu/html2pdf/pull/802)) - thanks to @eremem
  * the texts with accents, and the `&euro;` entity, are right with an `$encoding` other than UTF-8 (they disappeared from the PDF or were wrong)
  * a block with a padding or a border, that contains a tag with a `width` in percent, a list or another block, is no longer wider than its own `width` or than the page
  * a block (`div`, `blockquote`, `fieldset`, `pre`...) in a cell or in a block with `text-align: right` or `center` stays in its parent, instead of being moved out of it
  * a table with a `thead` in the `thead` of another table no longer loses its rows, and is no longer covered by the next rows (the same for `tfoot`)
  * the `thead` and the `tfoot` of a table without any other row are displayed, and the text after the table is no longer written over them
  * the `thead` and the `tfoot` of a table no longer have the style of the `tr` and of the `tbody` next to them on the page: they are the same on all the pages
  * the border and the background of a table are around all its cells when its first row has fewer cells than the other ones: some cells were outside
  * a `colspan` larger than the number of columns ends at the last column, like in HTML, instead of raising PHP warnings or enlarging the table
  * the `colspan` and `rowspan` attributes are limited to 1000: a huge value used all the memory
  * a table row that contains only cells with a `rowspan` has a height: its texts were written over the next ones
  * a table that starts at the end of a page goes to the next page if its `thead` and its first row do not fit, instead of displaying its `tfoot` alone and its `thead` twice
  * a list that ends at the bottom of a page no longer creates an empty page before the next `page` tag or at the end of the document
  * a call to `writeHTML()` with only a `style` or `link` tag followed by a line break no longer creates an empty page before the next `page` tag
  * the first line of a content without `page` tag no longer starts with a space when there is a line break before it, for example after a `style` tag
  * a text after a `<blockquote>`, `</blockquote>` or `</pre>` tag no longer starts with a space when there is a line break between them
  * the float of an image is no longer used on the next page by a paragraph that ends there ([#477](https://github.com/spipu/html2pdf/issues/477)) - thanks to @Bruno93160
  * a paragraph just after a floating image placed after a line break is no longer written over the image
  * the lines of a paragraph that starts next to a floating image go back to the left under the image, instead of keeping the margin of the image
  * a `draw` tag in a table, a `div`, a list or a `nobreak`, or that starts a new line or a new page, no longer raises an `HtmlParsingException` on its SVG tags
  * an empty `textarea` or `option` tag no longer raises a fatal error ([#454](https://github.com/spipu/html2pdf/issues/454)) - thanks to @arnoschaefer and @master-23
  * a font added by `addFont()` with a file, but without its bold or italic style, no longer raises a TCPDF error in a `b` or `i` tag: its regular style is used, see [doc/font.md](doc/font.md) ([#457](https://github.com/spipu/html2pdf/issues/457)) - thanks to @Sivanime
  * a bookmark title with accents that is too long for its line is shortened in the index of `createIndex()`, instead of disappearing from it ([#490](https://github.com/spipu/html2pdf/issues/490)) - thanks to @maurice-f2p
  * two documents created at the same time are no longer mixed: the tables, the blocks and the lines of the first one were measured with the styles, the fonts and the security service of the second one
  * a color that is not valid, like `inherit` or a wrong name, is ignored like in HTML, instead of being black, and a `border` with a color like `rgb(255, 0, 0)`, with spaces, is no longer black
  * a `background-position` that is not valid, like `top 5mm`, is ignored like in HTML, instead of being partly used
  * the `top`, `bottom`, `top center`, `bottom center`, `center left` and `center right` values of the `background-position` CSS property are right: the image was not centered
  * a `border` with a negative width is ignored like in HTML, instead of being drawn next to the block and moving its text
  * the value `1` in a `rgb()` color is no longer read as 100%: `rgb(1, 1, 1)` was white, and `rgb(1, 2, 3)` was red
  * the images of the `background`, `background-image` and `list-style-image` CSS properties can be `data:` URIs, like `url(data:image/png;base64,...)` (they were ignored), and their address can be written with quotes or spaces, like `url('photo.jpg')`, instead of throwing an `ImageException`
  * the CSS rule that follows a `@charset` or `@import` rule is no longer lost
  * the `left` CSS property is used when `right` is given too, and the `top` one when `bottom` is given too, even with a value of `0`: the block was on the right or on the bottom
  * a `div`, `blockquote`, `fieldset` or `pre` tag with `position: absolute` and without width is stretched between its `left` and `right` CSS properties, like in HTML, and between `top` and `bottom` without height
  * the size in percent and the `right` and `bottom` CSS properties of a `position: absolute` tag depend on its nearest parent that has a `position`, like `left` and `top`, instead of depending on its direct parent
  * an `ol` tag can start at `0` or at a negative number, with its `start` attribute, instead of starting at 1
  * a `bookmark` tag with the title `0` is no longer ignored
  * a `link` tag with `rel="stylesheet"` and without `type` is no longer ignored
  * the images of a remote stylesheet are loaded from its folder with `https://` too, and their full addresses, their addresses that start with `/` and their `data:` URIs are right with `http://`
  * a SVG shape with `fill: none` or `stroke: none` is no longer filled or outlined, even in a `g` tag that has a color
  * the `fill-opacity` CSS property is only applied to the inside of its shape, and no longer to its outline and to the next shapes, and `0` is transparent
  * the SVG `path` tag accepts the `Q`, `S` and `T` actions, the lines given without letter after a `M` action, and the values without separator like `M10-5.5.5zm5 5`
  * the points of the SVG `polygon` and `polyline` tags can also be written without separator, like `10-5.5.5`
  * the arcs of the SVG `path` tag are right when their ellipse is turned (their angle was read in radians, and the ellipse was not turned) or too small, and the `z` action goes back to the right point after a relative `m` action
  * the values of the SVG `transform` attribute can be separated by spaces, or written without separator like `translate(10-5)`, and `rotate(angle, x, y)` turns the shape around the given point, instead of the opposite one
  * the `border-width`, `border-style`, `border-top-width`, `border-top-style`... CSS properties accept a width of `0` and the styles `none`, `hidden` and `double`: they were ignored, so a border could not be removed on one side
  * the `font-weight` CSS property accepts the numbers (bold from `600`) and `bolder`, and the `font-style` CSS property accepts `oblique`: they removed the bold and the italic, like `inherit` and the values that are not valid, which are now ignored
  * the `text-align`, `text-decoration` and `text-transform` CSS properties ignore `inherit` and the values that are not valid, instead of removing the style of the parent, and `text-align` accepts `start` and `end`
  * the keywords of all the CSS properties can be written in upper case, like `border: 1px DASHED red` (a plain line was drawn) or `border: NONE` (a border was drawn)
  * the `opacity` and `fill-opacity` CSS properties accept percentages, like `50%`
  * the first line of a page after a `page_header`, `page_footer` or `page_watermark` tag has the right alignment and the right height: it was not justified, moved to the next line when it was aligned on the right, and lower when the text of the header was big
  * the default font given by `setDefaultFont()` is also used in the `page_header` and the `page_footer` tags, instead of Arial ([#474](https://github.com/spipu/html2pdf/issues/474)) - thanks to @wuliaomumulin
  * a regular expression that fails on the HTML code (for example the PCRE backtrack limit on a huge `<style>` tag) raises an `HtmlParsingException` instead of producing an empty document
  * an invalid `span` attribute on a `col` tag no longer causes an endless loop
  * the `option` tags without `value` are all kept in the `select`, instead of only the last one
  * a justified line that is cut just before or after an inline tag, like `<b>` or `<a>`, or that contains a `&nbsp;`, ends exactly on the margin
  * in a justified text, a line followed by an image, a `draw` or an inline `div` that does not fit on it is justified, and a line that contains an image or an inline `div` ends exactly on the margin
  * the spaces of a justified line have all the same width, even around the inline tags
  * in a justified text, the underline, the line through and the clickable area of a link have the width of the text
  * the last line of a justified text is no longer stretched when it is followed by an `end_last_page` tag
  * the lines next to a floating image, and the next ones of the same text, are aligned on the margin when `text-align` is `right`, `center` or `justify`
  * when `text-align` is `right` or `center`, a line that starts with an inline tag like `<a>` is aligned: its first letter was not used to calculate its position
  * an image that starts a new line is aligned with the text that follows it, when `text-align` is `right` or `center`, and this text is at the bottom of the image like on the other lines
  * the text after a table is aligned like the other texts of its parent, when `text-align` is `right`, `center` or `justify`
  * a `draw`, a `nobreak` or a tag with `position: absolute` in a text aligned on the right or centered no longer moves this text, or itself, out of its parent
  * a `div` or a `draw` tag with `display: inline` is aligned with the text of its line when `text-align` is `right` or `center`, instead of going out of its parent
  * an image with `float: left` is on the left of its parent when `text-align` is `right` or `center`
  * a space at the end of a line, before an image that starts the next line or before a closing tag like `</a>`, no longer moves this line when `text-align` is `right` or `center`
  * the spaces around the inline tags, like `<b>` or `<u>`, follow the rules of HTML:
    * the space before a tag stays before it: in `a <u>word</u>`, it is no longer underlined, and it has the size of its own font
    * several spaces separated by tags are only one: in `a <u> word</u>`, only the first one is kept
    * the spaces at the start and at the end of a line are removed, even with inline tags between them and the start or the end, like in `<br> <i> <b>text</b></i>`
  * a word written in several inline tags and larger than its block is no longer cut: it goes over the margin, like in HTML
  * a text that follows an element that takes all the line goes to the next line: it was written out of the page
  * a text next to an image with `float` that leaves no space, or a word too large for this space, starts under the image, instead of going over the margin
  * the text of a block without width, in a table cell without width, uses the width of the page, instead of one word per line, or of one line that goes out of the page: `<td><div>two words</div>text</td>`
  * the spaces around a `nobreak` or a `bookmark` tag are the ones of HTML, and a word glued to a `bookmark` is no longer cut
  * a block in a `nobreak` tag, or just after it, is no longer written over the text of the line before it: `text<nobreak><div>block</div></nobreak>`
  * a space after a word larger than its block no longer adds an empty line
  * an image with `position: absolute` is no longer on the line of its text, like the other absolute tags: it moved the text that followed it, and could go to the next line
  * an image with `position: absolute` or `relative`, and `right` or `bottom`, is placed with its real size, instead of going out of its parent when its `width` or its `height` is not given, or is limited by `max-width` or `max-height`
  * the borders and the paddings of an image are around it: the borders were not drawn, and both enlarged the image instead
  * the content of a block with `overflow: hidden` and a `border-radius`, or of a `draw` tag with a `border-radius`, is cut on the rounded corners, instead of going out of them
  * a `border-radius` with two values, like `8mm 0`, uses the first one for the top left and bottom right corners like in CSS, instead of the two top corners
  * a `border-radius` too big for its block is reduced like in CSS, instead of giving distorted corners
  * an image that starts a new line no longer gives to this line the height of the previous one
  * a list has the width of its parent, or its own `width`, with its borders and its paddings and the ones of its `li` tags: it was up to several millimeters too wide or too narrow, and could enlarge its parent
  * a cell with a `width` in percent and a padding, or a `li` tag with a padding, is no longer higher than its content: its text was measured in a narrower width
  * the `width` in percent of a `li` tag is applied only once
  * the `width` of a `p` tag is used, and `margin: auto` centers it (it always had the full width)
  * the `width` of a `hr` tag is used, and `margin: auto` centers it (it always had the full width)
  * a `hr` tag next to a floating image, or with a left margin, no longer goes out of its parent
  * the content of a block with a rotation of 90 or 270 degrees has the right width with `overflow: hidden`, and the right position with `vertical-align: middle` or `bottom`
  * a `div` or a `draw` tag with `position: absolute` and `margin: auto` no longer moves the text that follows it
  * a `double` border is no longer distorted on the sides with only one rounded corner, and its rounded corners have two curves instead of a full one
  * the top margin of a `pre` tag, and its font size in percent, are no longer applied twice
  * an attribute is no longer read inside the value of another attribute: `<a href="page.php?width=300">` no longer gets a width, `data-height="40"` no longer gives a height, and a `data:` URI ending with `=` no longer adds an attribute ([#857](https://github.com/spipu/html2pdf/pull/857)) - thanks to @basil-k-aji-dev
  * a `<` or a `>` in the value of an attribute between quotes, like `<bookmark title="a > b">`, no longer cuts the tag: the bookmark disappeared, the end of the tag was written in the document, or an `HtmlParsingException` was raised. Like in HTML, a value whose quote is not closed now goes up to the next quote
  * like in HTML, the first value of a repeated attribute is kept (the last one between quotes was kept, even after a value without quotes)
  * the `checked`, `multiple` and `readonly` attributes can be used without value, like `<input checked>` (they were ignored)
  * the `readonly` attribute of the `input` and `textarea` tags is used whatever its value (only `readonly="true"` was), except `false` and `0`
  * the `start` attribute of the `ol` tag is used (only the `start` CSS property was)
  * the `start` CSS property of a list is no longer inherited by its sub lists
  * the alphabetic numbers of the lists are right for the multiples of 26, from 52 (`az` instead of `` b` ``)
  * a link to an anchor that contains a `#` works, instead of giving a PDF with a syntax error
  * the CSS and SVG distances accept any number valid for PHP, like `+5mm`, `1e-5` or `2E1mm` (they were ignored before), and the units are no longer case sensitive
  * a `line-height` with a unit that is not supported (like `1.5em` or `inherit`) gives the normal line height (108% of the font size), instead of a null line height
  * two CSS selectors that are equal as numbers, like `.5` and `.50`, are no longer mixed up
  * a relative file name given to the `output` method is saved in the current folder, instead of raising an error
  * an invalid number no longer raises a PHP error in the `cols`, `rows`, `size` and `level` attributes, the `line-height` and `fill-opacity` CSS properties, the angles of the SVG `transform` attribute and the SVG arcs
  * an empty `top`, `right`, `bottom` or `left` CSS property no longer raises a PHP error on a `position: absolute` or `relative` tag
  * an empty `margin` or `padding` CSS property is ignored, instead of raising warnings
  * a form field (`input`, `select` or `textarea`) with a `width` or a `height` CSS property no longer raises PHP warnings
  * a `select` tag selects its first option, or the one with the `selected` attribute (it was ignored), and keeps the `value` of its options (only their labels were kept): an `option` without `value` has its label as value
  * the CSS border of the form fields is displayed (its width was rounded to 0), and the text fields and the lists are drawn with their border and their background, their text centered on one line: a drop-down list displays only its selected option (all of them were drawn), and a list highlights its selected options
  * the `checked` attribute is used whatever its value, except `false` and `0` (only `checked="checked"` was)
  * the `width` and `height` CSS properties of a `textarea` are used instead of its `cols` and `rows` attributes, like the `height` of an `input` and of a `select` (they were ignored)
  * a button with a CSS background or border is drawn with them (it was always grey), and a dashed CSS border is dashed
  * the form fields are aligned on the text of their line like in HTML: a field on one line has its text on the baseline of the line, a list or a textarea has its bottom on it, and the `vertical-align` CSS property (`baseline`, `middle`, `top`, `text-top`, `bottom`, `text-bottom`) is used (the fields were at the top of the line)
  * a SVG `polygon` or `polyline` with a lone last coordinate is drawn without it, and a SVG `path` is drawn up to its first incomplete command, instead of raising warnings
  * the internal tags `write`, `page_header_sub`, `page_footer_sub`, `thead_sub` and `tfoot_sub` can no longer be used in the HTML: they raise an `HtmlParsingException` like any unknown tag, instead of a PHP error for `write`
  * the attributes `num`, `sub_li` and `allwidth` of the HTML are ignored like any unknown attribute, instead of raising a PHP error or changing the display
  * the sub Html2Pdf objects used to measure the tables and the blocks are released after use
  * a `0` in the position of the `background` CSS property is kept: `url(a.png) no-repeat 0 10px` placed the image at 10px and centered it, and `0 0`, `10px 0` or a position written before the image were ignored ([#856](https://github.com/spipu/html2pdf/pull/856)) - thanks to @basil-k-aji-dev
  * a background position with a single `0`, like `background-position: 0`, or with several spaces between its values, is no longer ignored
  * a background image with a width or a height of 0 is ignored, instead of raising a PHP error with `background-size` or repeating the image endlessly
  * an infinite `background-size`, like `1e999%`, is ignored like any invalid value

### Breaking changes

To update your code, see [doc/migration.md](doc/migration.md).

  * a document is created by `Html2PdfFactory`, and no longer by the constructor of `Html2Pdf`. Its settings are in a `Config` object, see [doc/basic.md](doc/basic.md):
    * `new Html2Pdf()` becomes `(new Html2PdfFactory())->create()`
    * `new Html2Pdf('L', 'A5', 'fr', true, 'UTF-8', $margins, 3)` becomes `(new Html2PdfFactory())->create((new Config())->setOrientation('L')->setFormat('A5')->setMargins($margins)->setPdfa(3))`
    * `$html2pdf->setDefaultFont()`, `setFallbackImage()`, `setGenerationDateTime()` and `setSentenceMaxLines()` become the same methods of `Config`
    * `$html2pdf->setTestIsImage()` becomes `$config->setImageRequired()`, and `$html2pdf->setTestTdInOnePage()` becomes `$config->setCellOnOnePageRequired()`
    * `$html2pdf->setModeDebug($debug)` becomes `new Html2PdfFactory(null, [], $debug)`, with `new Debug()` for the default debugger
    * `$html2pdf->setSecurityService($security)` becomes `new Html2PdfFactory($security)`, and `$html2pdf->getSecurityService()` becomes `$factory->getSecurityService()`
    * `$html2pdf->addExtension($extension)` becomes `new Html2PdfFactory(null, [$extension])` or `$factory->addExtension($extension)`
    * `$html2pdf->clean()` is removed: a document is released with its variable, even after an error
  * the errors of TCPDF, like an unknown font or a file that can not be saved, throw an `Html2PdfException`, and no longer an `Exception`. The document is no longer emptied by the error: it can be sent somewhere else
  * a document is closed by its output: after it, the methods of `Html2Pdf` throw an `Html2PdfException`. Call `getNbPages()` before `output()`, and no longer after it. To send the PDF several times, use the `FI` or `FD` destination, or keep the content given by the `S` one, see [doc/basic.md](doc/basic.md)
  * the `$lang` and `$unicode` parameters of the `Html2Pdf` constructor are removed, without replacement
  * the `getVersion` and `getVersionAsArray` methods of `Html2Pdf` are removed: use the constant `Html2Pdf::VERSION`
  * the `$pdf` property of `Html2Pdf` is now protected: use `$html2pdf->getTcpdf()` to call the TCPDF methods, see [doc/tcpdf_methods.md](doc/tcpdf_methods.md)
  * the `footer` attribute of the `page` tag is removed, with the translated texts of its automatic footer, the `Locale` class and the `LocaleException` exception: write your own text in a `page_footer` tag, like `<page_footer>[[date_d]]/[[date_m]]/[[date_y]] - Page [[page_cu]]/[[page_nb]]</page_footer>`, see [doc/page.md](doc/page.md)
  * `Config::setMargins()` only accepts an array of exactly 4 numbers in mm (left, top, right, bottom): replace a single number like `0` by `[0, 0, 0, 0]`, and give the 4 values (the right and bottom margins are no longer completed); a missing value or a value that is not a number (like `'1cm'` or `'10'`) now throws an `Html2PdfException` instead of giving a null margin
  * a `td` or `th` tag with a fixed `width` or `height` is smaller: its padding and its borders are added once, like for a `div`, instead of twice. `<td style="width: 20mm; padding: 5mm">` is 30 mm wide instead of 40 mm, and each column without padding in its style loses 0.5 mm, because of the default padding of 1px. The widths in percent do not change: check the documents that must be precise, like labels or pre-printed forms
  * a `div`, `blockquote`, `fieldset`, `legend` or `pre` tag that does not fit on one page now throws a `BlockException`, like a `td` tag, instead of being displayed with a wrong width, border and margin: put the long contents directly in the `page` tag, or in `p`, `ul`, `ol` or `table` tags
  * a tag used only in some parent tags now throws an `HtmlParsingException` like `The tag [td] must be in a [tr] tag` when its direct parent is another tag: `td` and `th` in `tr`, `tr` in `table`, `thead`, `tbody` or `tfoot`, `thead`, `tbody`, `tfoot` and `colgroup` in `table`, `col` in `table` or `colgroup`, `li` in `ul` or `ol`, `option` in `select`, `legend` in `fieldset`, `page_header`, `page_footer` and `page_watermark` in `page`. Before, some of them raised a PHP `TypeError`, and the others were displayed or ignored without any message
  * a `div`, `blockquote`, `fieldset` or `cert` tag after a text now starts on a new line, instead of staying on the line of the text and going out of the page: add `display: inline` to its style to keep it on the line
  * a text that is not valid in UTF-8 now throws an `HtmlParsingException`, instead of disappearing from the PDF: give the right encoding to `Config::setEncoding()`
  * an unknown encoding now throws an `Html2PdfException`, like the formats that are not text encodings and could create tags that were escaped: `7bit`, `8bit`, `BASE64`, `HTML-ENTITIES`, `Quoted-Printable`, `UTF-7` and `UUENCODE`
  * a file name with a scheme, like `phar://` or `php://`, given to the `output` method with a `F` destination now throws an `Html2PdfException`: give a local path
  * a remote file that can not be loaded now throws a `RemoteFileException` with the reason: before, an image raised an `ImageException` without the reason, and the background image of a `page` tag and the stylesheet of a `link` tag were ignored. With `Config::setImageRequired(false)`, a remote image that can not be loaded is still replaced like a missing local file
  * a file refused by the security service (scheme, host, port, folder or redirection that is not allowed) now throws a `SecurityException`, and no longer an `HtmlParsingException`: update the `catch` that handle this case, and your own security service if you have one, see [doc/exception.md](doc/exception.md)
  * the `ExceptionFormatter` class is removed: Html2Pdf no longer displays the errors, because their details must not be shown to the users. Let your framework handle the exceptions, or write them in a log with `$e->getMessage()` and `$e->getAdditionalData()`, see [doc/exception.md](doc/exception.md)
  * the exceptions no longer have a code: the `ERROR_CODE` constants are removed, and `getCode()` always returns 0. Use the class of the exception, like `catch (ImageException $e)`
  * the details of the exceptions are given to their constructor, and their `set...()` methods are removed: `(new HtmlParsingException($message))->setInvalidTag('td')->setHtmlLine(12)` becomes `new HtmlParsingException($message, 'td', 12)`
  * a background image of a `page` tag (`backimg`) that can not be loaded now throws an `ImageException`, like the other images, instead of being ignored: fix its path, or use `Config::setImageRequired(false)` to ignore it
  * a full HTML page now throws an `HtmlParsingException` on its `html`, `head` or `body` tag, instead of being converted (the `body` became a `page` tag, with the `style` and `link` tags of the page before it, in the reverse order): give only the content of the body, in `page` tags, see [doc/html.md](doc/html.md)
  * each call to `writeHTML()` must contain full pages, in `page` tags: the spaces at the start of its content are removed, so a text split between two calls, like `Hello` then ` World`, is written `HelloWorld`. Give the whole content of a page in one call
  * the CSS rules have the same priority as in HTML: an id over the classes, and a class over the tags, whatever their order. Before, the last rule was always used: `.total {color: red} td {color: blue}` gave a blue `<td class="total">`, and now gives a red one
  * the CSS rules that start with `@`, like `@media`, are ignored with their content, instead of being read without their first rule: write the rules of the PDF outside of `@media`
  * the numbers of a `rgb()` color are always from 0 to 255, like in HTML, and no longer from 0 to 1: replace `rgb(0.2, 0.4, 0.6)` by `rgb(20%, 40%, 60%)`
  * a background image that needs more than 10000 repeated images in its block is no longer drawn, to keep the PDF small and fast to generate: use a bigger image or a bigger `background-size`
  * the texts given to the TCPDF methods (`getTcpdf()`) and to the markers must be in UTF-8, whatever the encoding of the HTML is
  * the PDF/A version is `null` for a standard PDF, and no longer `false`
  * the left padding of a `li` tag moves only its text, once, and no longer its bullet: with `padding-left: 2mm`, the text is moved by 2 mm instead of 6 mm, and the other `li` tags of the list are not moved
  * the methods of `TagInterface`, `ExtensionInterface` and `DebugInterface` now declare native parameter and return types (for example `open(array $properties): bool`, `getTags(): array`, `start(): self`): custom tags, extensions and debuggers must declare the same types, and `setDebugObject()` accepts `null`, see [doc/extension.md](doc/extension.md)
  * the methods of the abstract classes of the tags and of the extensions now declare native parameter and return types (for example `AbstractExtension::initTags(): array`, `AbstractSvgTag::drawSvg(array $properties): void`): custom tags and extensions that override these methods must declare compatible types
  * the `$titre`, `$sizeTitle` and `$sizeBookmark` parameters of the `createIndex` method are renamed `$title`, `$titleSize` and `$bookmarkSize`: update the calls that use named arguments
  * the form fields without `name` are named `pdf_field_1`, `pdf_field_2`..., instead of `champs_pdf_1`: give a `name` to the fields that you read
  * the `Node` and `Token` classes are moved from `Spipu\Html2Pdf\Parsing` to `Spipu\Html2Pdf\Model`, with the other classes that only contain data
  * the `Spipu\Html2Pdf\CssConverter` class is moved to `Spipu\Html2Pdf\Parsing\CssConverter`: custom tags that implement `TagInterface` directly must use the new name of `CssConverter`
  * the `Spipu\Html2Pdf\MyPdf` class is renamed `Spipu\Html2Pdf\Pdf\TcpdfProxy`
  * the custom SVG tags draw with `$this->renderers->getSvg()` instead of `$this->svgDrawer`
  * the SVG methods of the PDF object (`svgSetStyle`, `svgRect`, `svgLine`, `svgEllipse`, `svgPolygon`, `doTransform`, `undoTransform`) are moved into the `SvgDrawer` and `SvgPathDrawer` classes: a custom SVG tag uses `$this->getDrawer()`
  * the custom tags use `$this->parsingCss->style` instead of `$this->parsingCss->value`, `$this->parsingCss->parentStyles` instead of `$this->parsingCss->table`, and `$this->parsingCss->getParentStyle()` instead of `$this->parsingCss->getOldValues()`
  * `CssConverter::convertToColor()` no longer has its second parameter, that told if the color was valid: it returns `null` if it is not
  * the `_tag_open_*` and `_tag_close_*` methods of `Html2Pdf` no longer exist: a class that extends `Html2Pdf` and defines them to change a tag or to add one is no longer called, use an extension instead, see [doc/extension.md](doc/extension.md)
  * an `Html2Pdf` object can no longer be cloned, and its `initSubHtml` method is removed: they were only used internally to measure a content. Create a new object for each document
  * the internal properties given to the tags start with `#`: a custom tag that reads `$properties['num']` must read `$properties['#num']`
  * the `previewHTML` method of `Html2Pdf` is removed: it displayed the HTML without the pages and the layout of the PDF, and without any security check. Generate the PDF to see the result

## [5.4.0](https://github.com/spipu/html2pdf/compare/v5.3.3...v5.4.0) - 2026-12-13

### Updates

  * bump supported php version from **7.2 -> 8.4** to **8.3 -> 8.6**
  * bump tecnickcom/tcpdf from ^6.8 to ^6.11, for PHP 8.5 compatibility
  * bump phpunit/phpunit from ^5.0 || ^9.0 to ^12.0, and remove the PHPUnit compatibility layers of the tests
  * remove an old workaround for PHP 5.1.6
  * add `setGenerationDateTime` method, to fix the date and time used by the automatic footer, the `[[date_*]]` markers and the PDF metadata
  * add `getMarker` method, to add custom `[[code]]` markers to the HTML
  * add `addAllowedDirectory`, `resetAllowedDirectories` and `disableLocalFiles` methods to the security service, to restrict the local files
  * use fixed data in the examples 07 and ticket, remove the version and the copyright year from the example about, the date from the example 03 and the copyright year from the example 10, to get the same result at each generation

### Bug fixes

  * fix security issue on the allowed hosts: the external files are loaded by Html2Pdf itself, without following any redirection, a redirection raising an exception ([GHSA-mv8f-vg3x-v88p](https://github.com/spipu/html2pdf/security/advisories/GHSA-mv8f-vg3x-v88p)) - thanks to @kta1kri
  * fix PHP 8.6 deprecation: the Html2Pdf constructor no longer returns a value
  * fix PHP 8.6 ValueError on a path containing a null byte (image, stylesheet, certificate): the security service refuses it
  * the security service refuses the local paths starting with `@` or `*`, special prefixes of TCPDF
  * use an empty escape character to read the locale CSV files
  * fix memory exhaustion on a local special file (like `/dev/zero`) given as an image or a stylesheet: only the regular files are read

### Breaking changes

  * the allowed hosts of the security service only allow the ports 80 and 443 by default, the other ports must be given to `addAllowedHost`
  * the external files that answer with an HTTP redirection now raise an exception: use their final URL
  * classes extending `Security` must be updated: new signature of `addAllowedHost`, new format of `$allowedHosts`
  * add parameter types on some public methods (`writeHTML`, `previewHTML`)

## [5.3.3](https://github.com/spipu/html2pdf/compare/v5.3.2...v5.3.3) - 2025-06-08

  * improve the security service

## [5.3.2](https://github.com/spipu/html2pdf/compare/v5.3.1...v5.3.2) - 2025-04-25

  * add readonly attribute support for input and textarea - thanks to @kkevinchoo
  * improve Security service to be able to allow specific hosts
  * update doc about Security service
  * fix security issue on css background-image validation - thanks to Nikita Sveshnikov ([Positive Technologies](https://www.ptsecurity.com))
  * fix security issue on image src validation - thanks to Nikita Sveshnikov ([Positive Technologies](https://www.ptsecurity.com))
  * fix on Index creation if no bookmark - thanks to @rhulha
  * fix tables getting moved to other pages and breaking styles by using specific class `html2pdf-same-page` on div container - thanks to @macr1408
 
## [5.3.1](https://github.com/spipu/html2pdf/compare/v5.3.0...v5.3.1) - 2025-02-26

  * add new Security service, that can be overridden
  * add some doc about new Security service
  * fix security issue on scheme for cert html tag attributes - thanks to Aleksey Solovev ([Positive Technologies](https://www.ptsecurity.com))
  * fix UTF8 example

## [5.3.0](https://github.com/spipu/html2pdf/compare/v5.2.8...v5.3.0) - 2025-01-08

  * bump supported phpversion from **5.6 -> 8.2** to **7.2 -> 8.4**
  * add html tag "strike" - thanks to @milan-ghevariya
  * add html tag "figure" - thanks to @fredmatrack
  * replace Travis with Github actions for CI - thanks to @W0rma
  * fix casing of parameter type - thanks to @W0rma 
  * fix bad type hint on setModeDebug function - thanks to @W0rma
  * fix fgetcsv usage for php 8.4 compatibility - thanks to @W0rma
  * fix TCPDF::$pdfa argument type as per upstream - thanks to @jankal

## [5.2.8](https://github.com/spipu/html2pdf/compare/v5.2.7...v5.2.8) - 2023-07-18

  * fix XSS vulnerabilities in examples `example9.php` and `forms.php` - thanks to Michał Majchrowicz, Livio Victoriano and Zbigniew Piotrak  from [AFINE  Team](https://www.afine.pl/)

## [5.2.7](https://github.com/spipu/html2pdf/compare/v5.2.6...v5.2.7) - 2023-02-02

  * fix phpunit compatibility

## [5.2.6](https://github.com/spipu/html2pdf/compare/v5.2.5...v5.2.6) - 2023-01-28

  * add support of PHP 8.1 and PHP 8.2
  * add phpunit 9 compatibility - thanks to @jausions
  * remove useless files

## [5.2.5](https://github.com/spipu/html2pdf/compare/v5.2.4...v5.2.5) - 2022-04-04

  * fix security on scheme of css and image paths for windows paths

## [5.2.4](https://github.com/spipu/html2pdf/compare/v5.2.3...v5.2.4) - 2021-12-16

  * revert fix multibyte aware substr when setting newline position - it causes pbs on some specific cases
  * security #CVE-2021-45394 - add security on scheme of css and image paths - thanks to Clément Amic and Antoine Gicquel from [Synacktiv](https://www.synacktiv.com/)

## [5.2.3](https://github.com/spipu/html2pdf/compare/v5.2.2...v5.2.3) - 2021-10-19

  * add support for BASE64 encoded images also for backimg tag in page - thanks to @berengan
  * fix issue on write2DBarcode parameters - thanks to @Sarigue
  * fix svg path parser - thanks to @CWBudde - issue #618
  * fix html attribute parser - thanks to @Tofandel
  * fix multibyte aware substr when setting newline position - thanks to @AndyTWF
  * add php8 compatibility and fix tcpdf compatibilty - thanks to @humancopy

## [5.2.2](https://github.com/spipu/html2pdf/compare/v5.2.1...v5.2.2) - 2020-03-22

  * allow usage of [[page_cu]] in css class names - thanks to @marbetschar - see example 15
  * add support for BASE64 encoded images - thanks to @darius-heavy
  * add Chinese local file - thanks to @Jaggle
  * add powershell test script
  * bump supported version from 5.4-7.2 to 5.6-7.4 - thanks to @coffeemedia
  * fix issue on \_drawRectangle where array offset was being accessed on value of type null - thanks to @coffeemedia
  * fix issue on lower-roman style - thanks to @jigneshsolanki
  * fix issue on composer autoload warning - thanks to @adrienfr

## [5.2.1](https://github.com/spipu/html2pdf/compare/v5.2.0...v5.2.1) - 2018-10-26

  * add `cert` tag - thanks to @LittleBigFox
  * add `balloon` example - issue #385
  * change the name of all the examples from `exemple` to `example`
  * fix tag parser - css style corruption
  * fix issue on relative margin calculation
  * fix issue on border radius calculation
  * fix issue on page background image width - issue #394
  * fix issue on qrcode value with multi lines - issue #390
  * fix issue on colspan usage when all the columns don't really exist - issue #360
  * fix documentation - thanks to @noxlux and @tpohchai

## [5.2.0](https://github.com/spipu/html2pdf/compare/v5.1.0...v5.2.0) - 2018-07-31

  * change the name of `CoreExtension` to `Core\HtmlExtension`
  * change the namespace of all the html tags from `Tag\` to `Tag\Html`
  * change all the svg tag from internal methods to new external tags
  * add the extension `Core\SvgExtension`
  * add locale fi - thanks to @RWAP
  * add `$marginTop` parameter on the `createIndex` method - issue #333
  * add `xx-large` to `xx-small` font-size management - issue #320
  * add `colgoup` html tag - issue #306
  * fix locale pt - thanks to @marcoshenzel
  * fix issue on testing the filename when asking for string output
  * fix issue - clean locale before PDF generation - thanks to @quimcalpe
  * fix issue on radio/checkbow width - thanks to @Ohda
  * fix issue on line number when using style tag - issue #338
  * fix issue on svg draw path - relative move was not implemented
  * fix issue on svg draw path when Z directive is not separate from the next directive - issue #308
  * fix issue on justify text with an inline html tag at the end of a line - issue #258
  * fix better doc

## [5.1.0](https://github.com/spipu/html2pdf/compare/v5.0.1...v5.1.0) - 2018-01-23

  * add support of css `page-break-before:always` and `page-break-after:always` on `DIV` tag, based on PR #190 and PR #204
  * add no-html mode for debug output
  * add php 7.2 compatibility
  * add some unit tests, better coverage
  * fix lots of bad method names and minor improvements, from PR #147
  * fix bad cleaning after output or exception
  * fix bad format detecting on `page` tag - issue #260
  * fix changelog file
  
## [5.0.1](https://github.com/spipu/html2pdf/compare/v5.0.0...v5.0.1) - 2017-06-15

  * fix issue #200 pb with absolute path when saving the pdf file on server 

## [5.0.0](https://github.com/spipu/html2pdf/compare/v4.6.1...v5.0.0) - 2017-06-15

**BREAK COMPATIBILITY**

This new version is not compatible with the 4.x.x version.

Lots of classes / methods have been renamed, moved, deleted, exploded.

  * change licence to OSL-3.0
  * change PHP minimum compatibility to 5.4
  * change Using Namespaces
  * change all the classes have moved
  * change all the classes have been renamed
  * change new tag structure : one class per tag
  * change output method does not allow bool value on `$dest` parameter anymore
  * change output method has been renamed from `Output` to `output`
  * change values for the footer`attribute` of the `page` tag
  * add PHP 7.0 and 7.1 compatibility
  * add improve string handling for UTF8
  * add better exception management
  * add unit testing
  * add support 'start' attribute for ordered list
  * add russian language https://github.com/spipu/html2pdf/pull/131
  * add Dimension-Parameter on barcode (for PDF417, Datamatrix = 2D) https://github.com/spipu/html2pdf/pull/127
  * add `pdfa` parameter on Html2Pdf constructor https://github.com/spipu/html2pdf/pull/122
  * add new documentation folder `./doc/`
  * add new attribute to page tag `hidefooter` which accepts a list of pages that gonna skip footer https://github.com/spipu/html2pdf/issues/162
  * add protection on the fallback image if it does not exist
  * add protection on thead and tfoot tags: they must contain at least one tr tag
  * add norwegian locale 
  * fix a infinite loop case when reading a svg path
  * fix issue from https://github.com/spipu/html2pdf/pull/177
  * fix issue from https://github.com/spipu/html2pdf/pull/163
  * fix bug on div position https://github.com/spipu/html2pdf/issues/73
  * fix margin-bottom on table https://github.com/spipu/html2pdf/issues/108
  * fix position of fallback image
  * fix li bullet points altered by uppercase styles
  * fix save PDF file on server https://github.com/spipu/html2pdf/issues/164
  * remove old barcode type compatibility

## [4.6.1](https://github.com/spipu/html2pdf/compare/v4.6.0...v4.6.1) - 2016-04-05

  * fix css font-family lowercase check on inherit value

## [4.6.0](https://github.com/spipu/html2pdf/compare/v4.5.1...v4.6.0) - 2016-03-30

  * add Support 'start' attribute for ordered list
  * add Enable RTL languages support
  * add fallback support for images

## [4.5.1](https://github.com/spipu/html2pdf/compare/v4.5.0...v4.5.1) - 2016-03-03

  * Support the "inherit" value for font-family
  * Allow the HTML font tag to define a color attribute
  * Support for max-width and max-height attributes for images
  * Fix "border: 0" being displayed

## [4.5.0](https://github.com/spipu/html2pdf/compare/v4.4.0...v4.5.0) - 2015-12-18

  * add tag 'end_last_page' with property 'end_height'. Update example 5 to use it
  * better composer.json file
  * update TCPDF from 5.0.002 to v6.2.12 => important changes. See the TCPDF changelogs

## [4.4.0](https://github.com/spipu/html2pdf/compare/v4.03...v4.4.0) - 2015-12-11

  * includes a new attribute to page tag 'hideheader' which accepts a list of pages that gonna skip header.
  * some doc fixes, rephrasing and removing french words
  * add composer management
  * Update autoload type
  * README more readable
  * add automatic generation of pdf test files

    * script ./test/generate.sh
    * You must have the html2pdf folder in http:/localhost/html2pdf/

  * fix: Set default font from PDF_FONT_NAME_MAIN constant from TCPDF, if available
  * fix: Make space-collapsing regexp Unicode-aware
  * fix: some pbs on examples to generate them automatically

## 4.03 - 2011-05-27

  * fix the example "form.php": cross-site scripting vulnerability fixed
  * fix the automatic line breaks
  * fix the height computation of the tags H1->H6
  * improve the exception handling

## 4.02 - 2011-04-29

  * WARNING: many changes in the structure of the project. Version 3.xx is abandoned
  * standardize the files of the project (Zend standard)
  * convert the language files to CSV, and move them to the "locale" folder. Create a dedicated class to manage the locales
  * improve the handling of some errors
  * rename all the sub classes
  * move all the sub classes
  * rename all the protected methods
  * fix the handling of the tables
  * fix the reading of the SVG paths
  * first version of text-align:justify
  * fix the handling of the BLOCKQUOTE tag
  * fix the handling of the P tag
  * handle the CSS styles for the TEXTAREA, SELECT and INPUT tags
  * add the property pagegroup="new" on the PAGE tag
  * fix the INPUT tag of type radio: checked instead of selected

## 3.30 / 4.01 - 2010-05-07

  * fix the handling of the texts
  * fix the HTML parser
  * fix the handling of border-collapse
  * fix the handling of the TDs, H1->H6
  * add the fieldset and legend tags (see example 4)
  * add the CS language
  * many improvements
  * v4.01 only: use TCPDF 5.0.002
  * v4.01 only: use the QR codes of TCPDF, an external library is no longer needed
  * v4.01 only: use the PHP exceptions for the errors. All the examples have been updated accordingly
  * (thanks to Pavel Kochman for his suggestions and his additions)

## 4.00 - 2010-03-17

  * change the barcodes. WARNING: bar_w and bar_h no longer exist!
  * fix the handling of page_footer
  * fix the handling of the html entities
  * fix the positioning of the texts
  * fix the positioning of the tables
  * many fixes on the positioning, the colors, ...
  * improve the SVG part (G tag, ...)
  * improve createIndex
  * harmonize the names of the methods
  * fix the handling of the texts
  * v4.00 only: Html2Pdf is now written in PHP5 and based on TCPDF (=> unicode, utf8, ...)
  * v4.00 only: use TCPDF for the forms and the barcodes
  * v4.00 only: improve the SVG part (alpha)

## 3.28 - 2010-01-18

  * add the handling of the label tag
  * fix for PHP4 compatibility

## 3.27 - 2010-01-11

  * fix page_header and page_footer
  * add the possibility to put the automatic index on any page
  * fix the handling of the alpha channel for the PNGs
  * fix the handling of border-radius (see example radius), compliant with CSS3
  * fix the handling of background-color
  * fix the handling of thead, tfoot and tbody
  * add the vector drawing (see examples draw, tiger, tree)
  * add the property label="none/label" for the barcode tag
  * many small fixes

## 3.26 - 2009-11-16

  * fix the support of the images generated by CGI
  * add the handling of the alpha channel for the PNGs (requires GD2)
  * add the setDefaultFont method, to set a default font
  * add the format property for the page tag (see example 4)
  * improve the handling of the RGB CSS colors (see example 2)
  * add the handling of the CMYK CSS colors (see example 2)
  * add the CSS property overflow:hidden for the div tag (see example 2)
  * fix page_header and page_footer
  * add the possibility to directly convert the result of a real HTML page
  * many small fixes on the styles

## 3.25 - 2009-10-07

  * fix the computation of the tables in the page_footer
  * fix the interpretation of the spaces between some tags
  * fix the handling of the H1, H2, H3, H4, H5 and H6 tags
  * fix the handling of the table tag
  * support the xhtml tags like span
  * add the COL (see example 5), DEL, INS and QRCODE (see example 13) tags
  * add the CSS property text-transform
  * add the CSS property rotate (only on the DIVs, see example 8)
  * an image no longer has to exist (new method setTestIsImage)
  * add a DEBUG mode - the old functions analysing the resources have been removed
  * add the setEncoding method
  * add the Danish language DA (thanks to Daniel K.)

## 3.24 - 2009-08-05

  * fix the computation of the width of the divs
  * change for compatibility with the PHP localization
  * change for compatibility with PHP 5.3.0

## 3.23 - 2009-07-30

  * fix the computation of the DIVs
  * fix the interpretation of some CSS styles
  * fix the function creating the automatic index, CreateIndex
  * WARNING: the way to call CreateIndex has changed. Look at the example About!!!!

## 3.22a - 2009-06-16

  * Html2Pdf is now distributed under the LGPL license!!! (instead of GPL)

## 3.22 - 2009-06-08

  * fix the background-color
  * complete rewrite of the handling of text-align. The center and right values now work even with a rich content

## 3.21 - 2009-05-05

  * add the CSS property FLOAT for the IMG tag
  * fix the handling of the TFOOTs
  * fix the positioning of the images

## 3.20 - 2009-04-06

  * add the handling of the margins for the DIV tag
  * add the handling of the CSS property LINE-HEIGHT
  * fix the interpretation of the value of some CSS styles (background-image, background-position, ...)
  * fix the recognition of the thead and tfoot tags
  * fix the select tag
  * fix the language files (thanks to Sinan)

## 3.19 - 2009-03-11

  * optimize the HTML parser - thanks to Jezelinside
  * add the TFOOT tag
  * improve the handling of the tables: the contents of the THEAD and TFOOT tags are now repeated on each page.
  * add the specific BOOKMARK tag, to create bookmarks
  * possibility to add an automatic index at the end of the file
  * add the Turkish language TR (thanks to Hidayet)
  * improve the Output method. It can now also be used like the one of FPDF

## 3.18 - 2009-02-22

  * fix the automatic page breaks for the TABLE, UL and OL tags
  * fix the interpretation of the styles for the HR tag
  * fix the interpretation of the border-collapse style for the TABLE tag
  * handle margin:auto for the tables and the divs
  * the comments in the CSS are accepted

## 3.17 - 2008-12-30

  * add the handling of the INPUT (text, radio, checkbox, button, hidden, ...), SELECT, OPTION and TEXTAREA tags (see example 14)
  * add the possibility to put scripts in the pdf (see examples JS)
  * fix the automatic page break for the images
  * fix the automatic line breaks for some tags (UL, P, ...)
  * add the NL language (thanks to Roland)

## 3.16 - 2008-12-09

  * add the handling of list-style: none (see example 13)
  * fix the handling of the fonts added to fpdf (with the AddFont method)
  * many fixes on the computation of the widths of the table, div, hr, td and th elements
  * add the example about.php
  * (for information, the PDF generated from the examples are now in the /exemples/pdf/ folder, and can be deleted)

## 3.15 - 2008-12-01

  * fix the identification of the styles with several values in the class property
  * handle border-radius for the limit of the backgrounds (color and image)
  * add the CSS properties border-top-*, border-right-*, border-bottom-*, border-left-*
  * add the CSS property list-style-image (see example 12)
  * for the table tag, handle align="center" and align="right" (see example 1)
  * fix the positioning of the images
  * fix some bugs
  * add a function analysing the resources, getTimerDebug (see the beginning of the file html2pdf.class.php)

## 3.14 - 2008-11-17

  * add a language (pt: Brazilian Portuguese language) and improve the vueHTML method (thanks to Rodrigo)
  * fix the positioning of the content of the DIVs. Handle the valign and align properties
  * add the CSS property border-collapse (see example 0)
  * add the CSS property border-radius (see example 1)
  * fix some bugs

## 3.13 - 2008-09-24

  * rewrite the hr tag, with the handling of the styles (see example 0)
  * add the backcolor property for the page tag (see example 9)
  * add the backleft and backright properties for the page tag, to change the margins of the pages (see example 8)
  * many fixes on the tags and the styles

## 3.12 - 2008-09-16

  * add the ol, ul and li tags (see example 12)
  * fix the computation of the size of the td with colspan and rowspan
  * add the setTestTdInOnePage method, to disable the test on the size of the TD (see example 11)
  * fix some bugs

## 3.11 - 2008-08-29

  * add the div, p, pre and s tags
  * handle the CSS styles position (relative, absolute), left, top, right, bottom (see example 10)
  * better handling of the borders: border-style, border-color, border-width (see example 10)
  * possibility to give the default margins, with the constructor (see example 2)

## 3.10a - 2008-08-26

  * fix for php4 / php5 compatibility

## 3.10 - 2008-08-25

  * add the internal links (see example 7)
  * full handling of the backgrounds: image, repeat, position, color (see example 1)
  * handle underline, overline, linethrough (see example 2)
  * fix some bugs

## 3.09

  * update to fpdf version 1.6, add barcode, fix the display of some special characters
  * fix the computation of the line height of the br tag
  * detect a content too large in a TD
  * improve the page tag (add the pageset attribute, with the values new and old)
  * add FPDF_PROTECTION, available with $pdf->pdf->SetProtection(...)

## 3.08

  * working version of page_header
  * add page_footer
  * fix the borders of the tables

## 3.07

  * fix the interpretation of cellspacing
  * improve the page_header tag

## 3.06

  * first handling of the page_header tag
  * fix the dimensions of the tables

## 3.05

  * add the vertical-align property
  * add the handling of the language files

## 3.04

  * fix the automatic page break for the tables
  * add properties to the PAGE tag

## 3.03

  * fix some bugs on the handling of the PHP images by FPDF
  * better error handling

## 3.02

  * add the handling of the color names
  * fix the handling of the images generated by php
  * fix some bugs

## 3.01

  * fix some bugs
  * add a protection for the tags that do not exist

## 3.00

  * complete rewrite of the computation of the tables
  * handle colspan and rowspan

## 2.85

  * add the cellspacing property
  * new handling of the padding of the tables

## 2.80

  * add the border types dotted and dashed

## 2.75

  * add top, left, right, bottom for padding and border

## 2.70

  * fix the HR tag, add the padding property for table, th, td
  * fix the dimensions, the units px, mm, in, pt are now really reproduced, fix font-size, border, ...
  * add a property to the page tag: footer
  * fix the display and the computation of the tables

## 2.55

  * check the validity of the code (opening / closing)
  * add the units mm, in, pt

## 2.50

  * fix nobreak
  * fix the margins
  * add many tags

## 2.40

  * complete rewrite of the identification of the CSS styles (the inheritance works)

## 2.39

  * various fixes
  * add some properties (bgcolor, ...)

## 2.38

  * better identification of the border and color properties

## 2.37

  * many fixes:

    * A tag
    * background color
    * line break
    * handling of the images in a text

## 2.36

  * add the STRONG tag
  * add the EM tag

## 2.35

  * improve the handling of the stylesheets

## 2.31

  * fix some bugs

## 2.30

  * first working version of the stylesheets

## 2.25

  * add the LINK tag for the type text/css

## 2.20

  * first draft of the handling of the stylesheets, add the STYLE tag

## 2.15

  * no longer interpret the HTML in comments

## 2.10

  * add the H1 -> H6 tags

## 2.01

  * fix some bugs

## 2.00

  * first released version
