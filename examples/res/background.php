<?php
$imageData = 'data:image/png;base64,' . base64_encode(file_get_contents(__DIR__ . '/off.png'));

$sections = [
    'Couleur et bords arrondis' => [
        'background-color: #DDDDAA',
        'background-color: #AAAAFF; border-radius: 5mm',
        'background: #DDDDAA url(./res/off.png) no-repeat center center',
    ],
    'Répétition de l\'image : background-repeat' => [
        'background-image: url(./res/off.png)',
        'background-image: url(./res/off.png); background-repeat: repeat-x',
        'background-image: url(./res/off.png); background-repeat: repeat-y',
    ],
    'Position de l\'image, sans répétition : background-position' => [
        'background: url(./res/off.png) no-repeat; background-position: left top',
        'background: url(./res/off.png) no-repeat; background-position: 20mm 5mm',
        'background: url(./res/off.png) no-repeat; background-position: right bottom',
    ],
    'Taille de l\'image : background-size contain et cover' => [
        'background: url(./res/tcpdf_logo.jpg) no-repeat',
        'background: url(./res/tcpdf_logo.jpg) no-repeat center center; background-size: contain',
        'background: url(./res/tcpdf_logo.jpg) no-repeat center center; background-size: cover',
    ],
    'Taille de l\'image : background-size avec une largeur et une hauteur' => [
        'background: url(./res/logo.gif) no-repeat center center; background-size: 50%',
        'background: url(./res/logo.gif) no-repeat center center; background-size: auto 8mm',
        'background-image: url(./res/logo.gif); background-size: 25% 5mm',
    ],
    'Adresse de l\'image : avec des guillemets, ou avec les données de l\'image' => [
        "background: url('./res/off.png') no-repeat center center",
        "background: url($imageData) no-repeat center center",
        "background-image: url('$imageData'); background-repeat: repeat-x",
    ],
];
?>
<style type="text/css">
<!--
table.backgrounds    { width: 100%; }
table.backgrounds td { width: 33%; padding: 1mm; font-size: 7.5pt; color: #444444; vertical-align: top; }
div.block            { width: 58mm; height: 25mm; border: solid 1px #777777; }
h1                   { font-size: 20pt; color: #770000; margin: 0; }
h2                   { font-size: 12pt; color: #000077; margin: 3mm 0 0 0; }
-->
</style>
<page style="font-size: 10pt">
    <h1>Les fonds</h1>
<?php foreach ($sections as $title => $styles) { ?>
    <h2><?php echo htmlspecialchars($title); ?></h2>
    <table class="backgrounds" cellspacing="0">
        <tr>
<?php foreach ($styles as $style) { ?>
            <td>
                <div class="block" style="<?php echo $style; ?>"></div>
                <?php echo str_replace(['./res/', $imageData, '; '], ['', 'data:image/png;base64,...', ';<br>'], htmlspecialchars($style)); ?>

            </td>
<?php } ?>
        </tr>
    </table>
<?php } ?>
</page>
