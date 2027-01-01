# Architecture

[back](./README.md)

This page explains how Html2Pdf works internally. You do not need it to create a PDF: it is useful to read, fix or extend the code.

All the classes are under the namespace `\Spipu\Html2Pdf`, in the `/src` folder.

## Overview

`Html2PdfFactory` creates the documents, from their settings (`Model\Config`). `Html2Pdf` is one document: `writeHTML()` and `output()`. It works in two steps: it converts the HTML into a flat list of nodes, then `Document\Document` executes these nodes one by one.

```
HTML
 |  Parsing\Stylesheet::extract    reads and removes the <style> and <link> tags
 |  Parsing\HtmlLexer             cuts the HTML into tokens: tags and texts
 |  Parsing\HtmlParser            converts the tokens into nodes, checks the structure, cleans the spaces
 v
list of Model\Node, kept in Model\HtmlContent
 |  Document\Document::execute    main loop, for each node:
 |      a text  ->  Renderer\TextRenderer
 |      a tag   ->  Document\TagProcessor  ->  Tag\*  ->  Renderer\*
 v
Pdf\TcpdfProxy                    TCPDF, with the drawing methods added by Html2Pdf
 |  Html2Pdf::output
 v
PDF
```

There is no tree: a tag is an opening node and a closing node, with its content between them. `<div>Hello <b>you</b></div>` gives:

```
open div, text "Hello ", open b, text "you", close b, close div
```

`HtmlContent::$position` is the position of the current node. A tag can read the nodes that follow it, or skip them by moving this position.

## Where to find what

| Folder | Role |
|---|---|
| `Document` | executes the nodes with the tags of the extensions, and creates the sub documents that measure them |
| `Parsing` | reads the HTML and the CSS |
| `Tag` | one small class for each tag: `open()` and `close()` call a renderer |
| `Extension` | gives the list of the available tags, see [Extensions](./extension.md) |
| `Renderer` | draws the content: this is where most of the code is |
| `Layout` | knows where the next element goes: margins, lines, pages |
| `Model` | the data that these classes give to each other: settings, nodes, tables, sizes, matrices. A model never uses a class of the other folders, except the exceptions |
| `Pdf` | extends TCPDF |
| `Security` | checks and loads the images, the stylesheets and the certificates |

| To change... | Read first |
|---|---|
| the cut of the lines, the justification | `TextRenderer::write()`, `Document::startLine()` |
| the spaces between the words and the tags | `SpaceCleaner` |
| a `div`, a `fieldset`, a `pre` | `BlockRenderer` |
| the tables | `TableRenderer`, `Table` (state of a table), `TableGrid` (place of the cells), `TableCellSizeCalculator` |
| the lists | `ListRenderer`: a list is drawn as a table with two columns, the bullet and the content |
| the borders and the backgrounds | `RectangleRenderer`, `BorderRenderer` (sides and corners, described by `BorderSide`), `BorderCalculator` (radius), `BackgroundRenderer` |
| the SVG drawings | `SvgRenderer` (the `draw` tag), `SvgDrawer` (style, transformations and simple shapes), `SvgPathDrawer` (lines, curves and arcs of a path), `SvgTransform` (reads the `transform` attribute), `SvgMatrix`, `SvgValueParser` (lists of values of the attributes), `Tag\Svg` |
| the pages, the headers, the footers | `PageRenderer` |
| the floating images | `ImageRenderer`, `Layout::addFloatMargins()` |
| a CSS property | `Css::readProperty()`, `CssConverter`, `CssBorderConverter` (borders and rounded corners) |
| the CSS selectors and the priority of the rules | `Stylesheet`, `CssSelectorParser`, `CssSelector` |

## Where the services are created

A class never creates the services it needs: it receives them in its constructor. They are assembled in only two places:

  * `Html2PdfFactory` creates the ones that read the HTML and the CSS, and that load the files
  * `DocumentFactory` creates a document with its renderers, for the main document and for each sub document. It shares the services without state, like `CssConverter` or `BorderCalculator`

The settings of the document are in `Model\Config`. The factory makes a copy of them, then the main document and its sub documents share the same object: each class reads its values when it needs them.

The factory can be used for several documents: it shares only the security service, the extensions and the debugger between them. Each document, and each sub document, has its own copy of the tags that it uses (`TagProcessor::getTag()`), because a tag keeps the document that it draws and can contain itself.

The classes of `Model` are only data: they are created where they are needed.

## The shared state

The tags and the renderers do not give values to each other: they read and change the same objects.

### The style: `Parsing\Css`

`Css::$style` is the style of the current tag, with its distances in mm. Each tag that has a style follows the same steps:

1. `save()` puts the style of the parent on a stack, `Css::$parentStyles`
2. `analyse()` changes the current style with the CSS rules, kept in `Stylesheet`, and the `style` attribute of the tag: it reads each property in the order of the CSS, then it computes the final size and the distances from the sides
3. `setPosition()` moves to the position of the tag, with its margins
4. `fontSet()` gives the font and the colors to TCPDF
5. when the tag is closed, `load()` takes back the style of the parent, then `fontSet()` applies it

The properties that `resetStyle()` does not reset are inherited from the parent, like the font or the text alignment.

### The position: `Layout\Layout`

The current position is the one of TCPDF (`GetX()`, `GetY()`). `Layout` adds what TCPDF does not know:

| Property | Meaning |
|---|---|
| `maxX`, `maxY` | right and bottom ends of what is already placed: this is how the size of a content is measured |
| `maxH` | height of the elements already placed on the current line, 0 at the start of a line |
| `maxE` | number of elements already placed on the current line |
| `currentH` | full height of the current line, measured before drawing it |
| `pageMargins` | left and right limits of the lines, for each Y: a floating image changes them |

`saveMargins()` and `loadMargins()` work like `save()` and `load()` for the style: a block sets its own margins when it opens, and gives back the ones of its parent when it closes.

## Measure, then draw

This is the main difficulty of the code. An element must often be placed before its content is read: the border of a `div` is drawn before its text, but its height depends on this text. So the same nodes are executed several times, and only the last time draws them.

There are three kinds of measure:

| Measure | Question | Executed by | Flag |
|---|---|---|---|
| a content | which size does it take? | a sub document | `Layout::$isSubDocument` |
| a line | where does it start, and what is its height? | a sub document, that stops at the end of the line | `Layout::$isForOneLine` |
| a table | which size does each cell have? | the document itself, that reads the table a first time without drawing it | `Layout::$isTableMeasure` |

A **sub document** is another `Document` object, with its own TCPDF object, that is never output. `DocumentFactory::createSubDocument()` gives it the style of its parent, and its own copy of the tags. It uses the same settings (`Model\Config`). Its TCPDF object is a clone of an empty one, because creating it each time would be slow.

Each `Html2Pdf` object has its own `DocumentFactory`, shared by its main document and all its sub documents: two PDF can be created at the same time.

`Layout::isMeasuring()` is true for a content and for a table: nothing must be drawn.

### Example: a block

For `<page><div>Hello <b>you</b></div></page>`, the nodes of the `div` are executed in this order:

```
open div
    measure of the content:  "Hello ", open b, "you", close b
    (the size is known: the background and the borders are drawn)
    measure of the line:     "Hello ", open b, "you", close b, close div
draw "Hello "
open b
draw "you"
close b
close div
```

### Example: a table

For `<table><tr><td>A</td><td>B</td></tr></table>`:

```
first reading, to measure the table
    open table, open tr
    open td    measure of the content: "A"    close td
    open td    measure of the content: "B"    close td
    close tr
    close table: TableCellSizeCalculator gives the final size of each cell
second reading, to draw the table
    open table: the background and the borders of the table are drawn
    open tr: a new page is added before the row if it does not fit
    open td: the background and the borders of the cell are drawn
        measure of the line: "A"
    draw "A"
    close td
    ... same for "B"
    close tr, close table
```

### Measure of a line

`Document::startLine()` is called at the start of each line. It executes the next nodes in a sub document, until a tag or a text does not fit on the line. The result gives:

  * the start of the line, for a `center` or `right` text alignment
  * the height of the line, to align its elements vertically
  * the space to add between the words, for a `justify` text alignment

The measure and the drawing must cut the line at the same place: they use the same code, with the flag `isForOneLine`.

## The return value of a tag

`open()` and `close()` return a boolean. It is only used when a line is measured:

  * `true`: the tag is on the line, or does not change it: the measure continues
  * `false`: the tag ends the line: the measure stops

That is why many methods of the renderers start like this:

```php
if ($this->layout->isForOneLine) {
    return false;
}
```

`TextRenderer::write()` can also return `null`: the text continues on the next line.

## The links between Document and Layout

The renderers do not know the `Document` object. When they need it, they call `Layout`, that calls back `Document` with the four functions given by `Document::initLayout()`:

| Method of `Layout` | Action |
|---|---|
| `newPage()` | adds a page, with its background, its header and its footer |
| `startLine()` | measures the next line, and moves to its start |
| `measure()` | gives the size of some nodes, without drawing them |
| `execute()` | draws some nodes outside of the current content: a header, a footer, the `thead` repeated on each page, a bullet |

## Internal names

The names that start with `#` can not be written in the HTML:

  * the nodes `#text`, `#thead`, `#tfoot`, `#page_header` and `#page_footer`. For example, `thead` saves its rows under the name `#thead`, and `#thead` draws them on each page
  * the attributes added by the code, like `#txt` (content of a text) or `#num` (number of the table that contains the tag)

## Add a tag

1. Create its class in `Tag`, that calls a renderer
2. Add it to an extension of `Extension\Core`
3. If it is written inside a line of text, like `b`, add it to `HtmlContent::INLINE_TAGS`. If it starts a new line, like `div`, add it to `SpaceCleaner::TRIMMED_TAGS`

[back](./README.md)
