# Strict HTML

[back](./README.md)

Html2Pdf reads a strict HTML. Unlike a browser, it never repairs the HTML code: a browser closes a `li` or a `p` that is not closed, adds a missing `tr`, or accepts a `td` directly in a `table`, but Html2Pdf throws an `HtmlParsingException` (see [Exceptions](./exception.md)). The exception gives the invalid tag (`getInvalidTag`) and the line of the HTML code (`getHtmlLine`).

## Content

Give only the content of the `<body>`, in `<page>` tags. The `<html>`, `<head>` and `<body>` tags throw an `HtmlParsingException`: a full HTML page is never converted. The `<style>` and `<link>` tags can be written before the first `<page>` tag.

## Closing tags

Close every tag, in the right order: `<b><i>text</i></b>`, not `<b><i>text</b></i>`.

Only the following tags can be written without closing tag: `br`, `hr`, `img`, `col`, `input`, `link`, `option`, and the SVG tags `circle`, `ellipse`, `path`, `rect`, `line`, `polygon` and `polyline`.

## Parent tags

The following tags must be directly in one of their parent tags:

Tag | Parent tag
----|-----------
`td`, `th` | `tr`
`tr` | `table`, `thead`, `tbody`, `tfoot`
`thead`, `tbody`, `tfoot`, `colgroup` | `table`
`col` | `table`, `colgroup`
`li` | `ul`, `ol`
`option` | `select`
`legend` | `fieldset`
`page_header`, `page_footer`, `page_watermark` | `page`, just after its opening

For example, `<table><td>text</td></table>` throws `The tag [td] must be in a [tr] tag`: write `<table><tr><td>text</td></tr></table>`.

## Attributes

Write the attributes without spaces around the `=`: `rowspan="2"`. An attribute written `rowspan = 2` is not read.

Like in HTML, when an attribute is written twice in a tag, only its first value is kept: `<td width="20" width="80">` is 20 pixels wide.

## JavaScript

The JavaScript is not executed, and a `<script>` tag throws an `HtmlParsingException`. A content drawn by JavaScript, like a map or a chart, must be given as an image.

[back](./README.md)
