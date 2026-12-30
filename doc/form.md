# Form

[back](./README.md)

Html2Pdf creates PDF forms: their fields can be filled in, checked or selected in the PDF viewer.
See the example [forms](../examples/forms.php).

The behaviour of the fields depends on the PDF viewer: some viewers do not support the forms, or only some fields.
The `form` value of the `footer` attribute of the `page` tag displays a disclaimer about it, see [Page](./page.md).

## Tags

Tag | Field in the PDF
----|-----------------
`<input type="text">` | text field. The `readonly` attribute makes it read only
`<input type="checkbox">` | check box. The `checked` attribute checks it
`<input type="radio">` | radio button. The radio buttons with the same `name` are a group. The `checked` attribute selects one
`<input type="hidden">` | hidden field, sent with the form
`<input type="submit">` | button that sends the form to the `action` url of the `form` tag
`<input type="reset">` | button that resets the fields of the form
`<input type="button">` | button, that executes the JavaScript of its `onclick` attribute
`<select>` with `<option>` | drop-down list, or list with a `size` greater than 1. The `multiple` attribute allows several values
`<option>` | option of a `select`. Without `value`, its label is its value. The `selected` attribute selects it: a drop-down list selects its first option by default
`<textarea>` | text field on several lines, with its `rows` and `cols` attributes, or its CSS `width` and `height`. The `readonly` attribute makes it read only

An `input` without `type`, or with another type, is a text field.

The `name` attribute identifies the field: give a different name to each field, except to the radio buttons of a group. A field without `name` is named by its number in the document, like `pdf_field_3` for the third field

## Example

```html
<page>
    <form action="https://www.example.com/answer">
        Name: <input type="text" name="name" value="" style="width: 60mm"><br>
        <input type="checkbox" name="newsletter" checked="checked"> I want the newsletter<br>
        <input type="radio" name="answer" value="yes" checked="checked"> yes
        <input type="radio" name="answer" value="no"> no<br>
        <select name="age">
            <option value="1">less than 20 years</option>
            <option value="2">20 years or more</option>
        </select><br>
        <textarea name="comment" rows="3" cols="30"></textarea><br>
        <input type="submit" value="Send">
    </form>
</page>
```

The fields can be styled with the CSS: `border`, `background`, `color`, `font-size`, `text-align`, `width` and `height`.
The boolean attributes `checked`, `multiple`, `readonly` and `selected` can be written without value, and any value
except `false` and `0` enables them.

## Alignment

Like in HTML, the fields are aligned on the text of their line: a field on one line (text field, drop-down list,
check box, button) has its text on the baseline of the line, and a list or a textarea has its bottom on it.

The `vertical-align` CSS property moves a field in its line:

Value | Position of the field
------|----------------------
`baseline` | default, see above
`middle` | the middle of the field on the middle of the text
`top`, `text-top` | the top of the field on the top of the text
`bottom`, `text-bottom` | the bottom of the field on the bottom of the text

See the example [forms](../examples/forms.php).

[back](./README.md)
