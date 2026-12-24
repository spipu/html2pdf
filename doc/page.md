# Page Management

[back](./README.md)

To facilitate the layout, three specific tags have been added:
 
  * `<page>`
  * `<page_header>`
  * `<page_footer>`
  
They must be used as follow:

```html
 <page> 
    <page_header> 
       ...              
    </page_header> 
    <page_footer> 
       ...
    </page_footer> 
    ...
 </page> 
```

Always put the content in `<page>` tags. You **must not** use the `<html>`, `<head>` and `<body>` tags: they throw an `HtmlParsingException`.

## Page tag

### Attributes

You can use the main following attributes:

Attribute| Default | Description
---------|---------|-------------
pageset | new | Specify if we want to use the previous page definition (old) or a new one (new)
pagegroup | old | Specify if we are in the same page group (old) or in a new one (new)
hideheader | | comma-separate page numbers on which we want to hide the header
hidefooter | | comma-separate page numbers on which we want to hide the footer
hidewatermark | | comma-separate page numbers on which we want to hide the watermark
orientation | | Portrait (`P` or `portrait`) or Landscape (`L`, `landscape` or `paysage`). By default, the orientation specified in the Html2Pdf constructor
format | | Format to use. The list of the available values are [here](https://github.com/tecnickcom/TCPDF/blob/485956db63b5a225760e80fa2278bdb22eca4650/include/tcpdf_static.php#L2129). You can also give the width and the height in mm, like `100x150`. By default, the format specified in the Html2Pdf constructor
style | | css style
class | | css class

You can use the following attributes to manage page margin:

Attribute| Default | Description
---------|---------|-------------
backtop | 0 | value with unit (mm, px, pt, % )
backbottom | 0 | value with unit (mm, px, pt, % )
backleft | 0 | value with unit (mm, px, pt, % )
backright | 0 | value with unit (mm, px, pt, % )

You can use the following attributes to manage page background:

Attribute| Default | Description
---------|---------|-------------
backcolor | transparent | css color value
backimg | | url of the image to use
backimgx | center | x position of the image on the page background: left / center / right / value with unit (mm, px, pt, % )
backimgy | middle | y position of the image on the page background: top / middle / bottom / value with unit (mm, px, pt, % )
backimgw | 100% | width on the image on the page background: value with unit (mm, px, pt, % )

You can add a light footer by using the attribute footer. It takes semicolon-separated values, for example `footer="date;time;page"`:

Value| Description
-----|-------------
page | display the current page
date | display the generation date
time | display the generation time
form | display a disclamer about form compatibility

The date and time can be fixed with the `setGenerationDateTime` method (see [Useful Methods](./methods.md)).

### explanation

It allows to define, for the entire html code included within the layout :

  * margins left, right, top, bottom (backleft, backright, backtop, backbottom)
  * background image, with its position and size (backimg, backimgx, backimgy, backimgw)
  * the background color (backcolor)
  * orientation (orientation) and format (format)
  * simple automatic footer (footer)
  * a header and a footer complex HTML (using tags page_header and page_footer).

It does not limit it-self to one final page of the PDF, but to a set of pages.

Any HTML code will be included automatically within the same layout.

It is possible to reuse the layout of the previous tag page using property pageset = “old.” This also automatically resume the header and the footer. 

## Page Header tag

It allows you to use complex HTML as the header of the current page.

Its definition must necessarily be located just after the opening of the `<page>` tag.

It can contain any valid HTML.

It is **REQUIRED** to specify the top margin, using the `backtop` attribute on the `<page>` tag. 

You can use `css` and `class` attribute on this specific tag.

## Page Footer tag

It allows you to use complex HTML as the footer of the current page.

Its definition must necessarily be located just after the opening of the `<page>` tag.

It can contain any valid HTML.

It is **REQUIRED** to specify the bottom margin, using the `backbottom` attribute on the `<page>` tag.

You can use `css` and `class` attribute on this specific tag.

## Page Watermark tag

It allows you to write a text as a watermark on each page, like `CONFIDENTIAL` or `COPY`.

Its definition must necessarily be located just after the opening of the `<page>` tag, with the `<page_header>` and `<page_footer>` tags.

It can only contain a text on one line, without any tag. The text is always centered on the page.

```html
<page>
    <page_watermark>CONFIDENTIAL</page_watermark>
    ...
</page>
```

Attribute| Default | Description
---------|---------|-------------
layer | over | over: the watermark is drawn over the content of the page. under: it is drawn under the content, and hidden by its backgrounds
rotate | | angle in degrees, counterclockwise. By default, the angle of the diagonal of the page, from the bottom left corner to the top right corner
style | | css style
class | | css class

The following CSS properties are used: `font-family`, `font-size`, `font-weight`, `font-style`, `text-decoration`, `color` and `opacity` (from 0 to 1). By default, the font of the document is used, with a size of 40pt, the color red and an opacity of 0.3.

The watermark is kept with `pageset="old"`, and it can be hidden on some pages with the `hidewatermark` attribute of the `<page>` tag.

See the example [watermark](../examples/watermark.php).

## Page Breaks

The content is split automatically on several pages. To choose where a page ends:

  * a new `<page>` tag starts a new page. Use `pageset="old"` to keep the layout of the previous page, with its header and its footer
  * the `page-break-before: always` and `page-break-after: always` CSS properties start a new page before or after a `div`, `blockquote`, `fieldset` or `pre` tag

To keep some contents together, like an image and its explanation, or a title and its first paragraph, use the `<nobreak>` tag:
its content stays on the same page, and a page break is done before it if it does not fit at the end of the current page.
A content higher than a page can not stay on one page: it is split.

```html
<page>
    ...
    <nobreak>
        <h2>The title</h2>
        <img src="image.png" alt="">
        <p>The explanation of the image</p>
    </nobreak>
    <div style="page-break-before: always">This text starts a new page</div>
</page>
```

A cell of a table, and a `div`, `blockquote`, `fieldset` or `pre` tag, can not be split on several pages:
put a long content in several rows of a table, or directly in the page.

## Margin Explanation

Here's a little explanation of different margins:

```html
<page backtop="7mm" backbottom="7mm" backleft="10mm" backright="10mm"> 
    <page_header> 
         Page Header 
    </page_header> 
    <page_footer> 
         Page Footer 
    </page_footer> 

    Page Content 
</page> 
```

```php
$pdf = new \Spipu\Html2Pdf\Html2Pdf('P', 'A4', 'en', 'UTF-8', [mL, mT, mR, mB]); 
$pdf->writeHTML($htmlContent); 
$pdf->output(); 
```

![Margins](res/margins.jpg "Margins")

[back](./README.md)
