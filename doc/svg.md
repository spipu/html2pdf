# SVG tags

[back](./README.md)

## Tag draw

A new html tag `<draw>` has been implemented.

It allows to insert a SVG image in your PDF.

The only allowed attributes are `style` and `class`.

Example:

```html
<page>
    <draw style="margin: auto; width:150mm; height:100mm; background: #000000; border: solid 0.5mm #777777;">
        <line    style="stroke:#FF0000; stroke-width:1mm" x1="10mm" y1="10mm" x2="140mm" y2="10mm" >
        <rect    style="stroke:#770077; stroke-width:1mm; fill:#008888" x="15%" y="15%"  w="70%" h="70%">
        <ellipse style="stroke:#000077; stroke-width:1mm; fill:#888800" cx="50%" cy="50%" rx="30%" ry="30%">
        <circle  style="stroke:#0000AA; stroke-width:1mm; fill:#AAAA00" cx="50%" cy="50%" r="15%">
    </draw><br>
    <draw style="margin: auto; width:150mm; height:100mm; background: #000000; border: solid 0.5mm #777777;">
        <path style="fill:#AAAA00; stroke:#0000AA; stroke-width:1mm" d="M20mm,10mm H130mm A10mm,10mm 0,0,0 140mm,20mm V80mm A10mm,10mm 0,0,0 130mm,90mm H20mm A10mm,10mm 0,0,0 10mm,80mm V20mm A10mm,10mm 0,0,0 20mm,10mm">
        <path style="fill:#770000; stroke:#AA0033; stroke-width:0.5mm" d="M 20mm,40mm a16mm,8mm 0,0,0 16mm,8mm" />
        <path style="fill:#770000; stroke:#00AA33; stroke-width:0.5mm" d="M 20mm,40mm l16mm,8mm" />
        <path style="fill:#770000; stroke:#AA0033; stroke-width:0.5mm" d="M 40mm,40mm a16mm,8mm 0,0,1 16mm,8mm" />
        <path style="fill:#770000; stroke:#00AA33; stroke-width:0.5mm" d="M 40mm,40mm l16mm,8mm" />
        <path style="fill:#770000; stroke:#AA0033; stroke-width:0.5mm" d="M 80mm,40mm a16mm,8mm 0,1,0 16mm,8mm" />
        <path style="fill:#770000; stroke:#00AA33; stroke-width:0.5mm" d="M 80mm,40mm l16mm,8mm" />
        <path style="fill:#770000; stroke:#AA0033; stroke-width:0.5mm" d="M100mm,40mm a16mm,8mm 0,1,1 16mm,8mm" />
        <path style="fill:#770000; stroke:#00AA33; stroke-width:0.5mm" d="M100mm,40mm l16mm,8mm" />
    </draw><br>
    <br>
</page>
```

## Allowed SVG tags

  * LINE
  * RECT
  * CIRCLE
  * ELLIPSE
  * PATH
  * POLYGON
  * POLYLINE
  * G

## Drawing

  * the distances are in `px` by default, and can have a unit: `mm`, `in`, `pt`, `px`, or `%` of the size of the `draw` tag
  * all the actions of the `d` attribute of the `path` tag can be used: `M`, `L`, `H`, `V`, `C`, `S`, `Q`, `T`, `A`, `Z`, and the same in lower case for the relative positions
  * the `transform` attribute accepts `translate`, `scale`, `rotate`, `skewX`, `skewY` and `matrix`
  * the following CSS properties are used: `fill`, `fill-opacity`, `stroke` and `stroke-width`. Use `none` for a shape without fill or without stroke

## SVG Documentation

See http://www.w3.org/TR/SVG11/expanded-toc.html

[back](./README.md)
