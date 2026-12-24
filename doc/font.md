# Font

[back](./README.md)

## Available fonts

The fonts of TCPDF can be used directly, with the `font-family` CSS property.

The core fonts of the PDF, `courier`, `helvetica` and `times`, only contain the latin characters: any other character,
like `❏` or a Greek, Cyrillic, Chinese, Japanese or Korean letter, is displayed as a `?`.

To display these characters, use a Unicode font that contains them, like `dejavusans`, `dejavuserif`, `dejavusansmono`,
`freesans`, `freeserif` or `freemono`. Each font contains only some characters: if a character is displayed as an empty
square, the font does not contain it, use another one.

```html
<p style="font-family: dejavusans">&#10063; Option 1 &#9745; Option 2</p>
```

The Unicode fonts make the PDF bigger, because the characters that are used are included in it.

### Chinese, Japanese and Korean

The Unicode fonts above do not contain these characters. Use one of these fonts:

Font | Language
-----|---------
`cid0cs` | Chinese (simplified)
`cid0ct` | Chinese (traditional)
`cid0jp` | Japanese
`cid0kr` | Korean

```html
<p style="font-family: cid0jp">日本語のテキスト</p>
```

These fonts are not included in the PDF: the PDF stays small, and the PDF reader displays the characters with its own
Asian fonts.

## Creating new Font

To create new font, you should use this tutorial from TCPDF: 

https://tcpdf.org/docs/fonts/

## Adding new font

To use this new font, you must add it to Html2Pdf, by using the following method:

```php
$html2pdf->addFont($family, $style, $file);
```

The parameters are:

Parameter| Default | Description
---------|---------|-------------
$family | | Font family. The name can be chosen arbitrarily. If it is a standard family name, it will override the corresponding font.
$style  | | Font style. Possible values are (case insensitive):<ul><li>empty string: regular (default)</li><li>B: bold</li><li>I: italic</li><li>BI or IB: bold italic</li></ul>
$file   | | The font definition file. By default, the name is built from the family and style, in lower case with no spaces.

If you want to add font for normal and for bold style, you must call the `addFont` method twice, one for each font file. 

## Using new font

You have just to use the new font family name in your css.

If the bold or the italic style of a font added with a file has not been added, the regular style is used instead (for example in a `b` or an `i` tag). It is not drawn in bold or in italic.

## Icon fonts

An icon font, like Font Awesome, is used like any other font: convert it, add it, and write the code of each icon directly in the HTML.

```php
$fontName = TCPDF_FONTS::addTTFfont('/path/to/fontawesome-webfont.ttf', 'TrueTypeUnicode', '', 96, '/path/to/fonts/');
$html2pdf->addFont($fontName, '', '/path/to/fonts/' . $fontName . '.php');
$html2pdf->writeHTML('<page><p><span style="font-family: ' . $fontName . '">&#xf0e0;</span> my@email.com</p></page>');
```

The CSS classes of the icon fonts (`<i class="fa fa-envelope"></i>`) do not work: they use the `:before` pseudo-element and the `content` CSS property, that are not handled by Html2Pdf.

## Setting the default font

You can set the default font to use with the following method:

```php
$html2pdf->setDefaultFont($default);
```

[back](./README.md)
