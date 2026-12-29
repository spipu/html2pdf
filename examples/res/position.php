<?php
$size = 'width: 25mm; height: 10mm; ';

$sections = [
    'Placer un bloc : left, right, top et bottom' => [
        $size . 'left: 5mm; top: 5mm' => 'Texte',
        $size . 'right: 0; top: 0' => 'Texte',
        $size . 'right: 5mm; bottom: 5mm' => 'Texte',
    ],
    'Étirer un bloc sans largeur ou sans hauteur entre deux côtés opposés' => [
        'left: 5mm; right: 5mm; top: 5mm' => 'Texte',
        'width: 25mm; left: 5mm; top: 3mm; bottom: 3mm' => 'Texte',
        'left: 0; right: 0; top: 0; bottom: 0' => 'Texte',
    ],
    'Côtés opposés avec une largeur et une hauteur : left et top sont utilisés' => [
        $size . 'left: 5mm; right: 5mm' => 'Texte',
        $size . 'top: 5mm; bottom: 5mm' => 'Texte',
        $size . 'left: 0; right: 0; top: 0; bottom: 0' => 'Texte',
    ],
    'Utilisations' => [
        'left: 0; right: 0; top: 0; bottom: 0; text-align: center; vertical-align: middle' => 'Texte centré',
        'left: 0; right: 0; bottom: 0; text-align: center' => 'Bandeau',
        'right: -3mm; top: -3mm; padding: 1mm 2mm; border-radius: 2mm; font-weight: bold' => 'Nouveau',
    ],
    'Décaler un bloc : position relative' => [
        'position: relative; width: 25mm; height: 10mm' => 'Texte',
        'position: relative; width: 25mm; height: 10mm; left: 10mm; top: 5mm' => 'Texte',
        'position: relative; width: 25mm; height: 10mm; left: -3mm' => 'Texte',
    ],
];
?>
<style type="text/css">
<!--
table.positions    { width: 100%; }
table.positions td { width: 33%; padding: 1mm; font-size: 7.5pt; color: #444444; vertical-align: top; }
div.parent         { position: relative; width: 56mm; height: 25mm; border: solid 1px #777777; }
div.child          { position: absolute; background: #AAAAFF; color: #000000; }
h1                 { font-size: 20pt; color: #770000; margin: 0; }
h2                 { font-size: 12pt; color: #000077; margin: 3mm 0 0 0; }
-->
</style>
<page style="font-size: 10pt">
    <h1>Les positions</h1>
<?php foreach ($sections as $title => $blocks) { ?>
    <h2><?php echo htmlspecialchars($title); ?></h2>
    <table class="positions" cellspacing="0">
        <tr>
<?php foreach ($blocks as $style => $text) { ?>
            <td>
                <div class="parent">
                    <div class="child" style="<?php echo $style; ?>"><?php echo htmlspecialchars($text); ?></div>
                </div>
                <?php echo htmlspecialchars($style); ?>

            </td>
<?php } ?>
        </tr>
    </table>
<?php } ?>
</page>
