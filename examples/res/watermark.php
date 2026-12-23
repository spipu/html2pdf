<?php
$products = [
    ['REF-001', 'Câble réseau Cat. 6 - 2 m', 12, 4.90],
    ['REF-002', 'Clavier sans fil', 3, 29.90],
    ['REF-003', 'Souris optique', 5, 14.50],
    ['REF-004', 'Écran 24 pouces', 2, 149.00],
    ['REF-005', 'Station d\'accueil USB-C', 1, 89.90],
    ['REF-006', 'Casque audio', 4, 39.90],
    ['REF-007', 'Disque SSD 1 To', 2, 79.00],
    ['REF-008', 'Clé USB 64 Go', 10, 9.90],
];
$lines = [];
for ($k = 0; $k < 40; $k++) {
    $lines[] = $products[$k % count($products)];
}
$total = 0.;
?>
<style type="text/css">
<!--
table.lines { width: 100%; border-collapse: collapse; font-size: 10pt; }
table.lines th { background: #3366AA; color: #FFFFFF; padding: 2mm; }
table.lines td { border-bottom: solid 0.2mm #CCCCCC; padding: 1.5mm 2mm; }
-->
</style>
<page backtop="30mm" backbottom="15mm" backleft="10mm" backright="10mm" style="font-size: 11pt">
    <page_header>
        <table style="width: 100%; border-bottom: solid 0.5mm #3366AA;">
            <tr>
                <td style="width: 50%;"><img src="./res/logo.gif" alt="Logo" style="width: 40mm"></td>
                <td style="width: 50%; text-align: right; font-size: 16pt; color: #3366AA;"><b>FACTURE N° 2027-0042</b></td>
            </tr>
        </table>
    </page_header>
    <page_footer>
        <table style="width: 100%; border-top: solid 0.2mm #999999; font-size: 9pt; color: #666666;">
            <tr>
                <td style="width: 50%;">Spipu Informatique - 1, rue sans nom - 00 000 Pas de Ville</td>
                <td style="width: 50%; text-align: right;">Page [[page_cu]]/[[page_nb]]</td>
            </tr>
        </table>
    </page_footer>
    <page_watermark>FACTURE DE DÉMONSTRATION</page_watermark>
    <table style="width: 100%;">
        <tr>
            <td style="width: 55%;">
                <b>Spipu Informatique</b><br>
                1, rue sans nom<br>
                00 000 Pas de Ville
            </td>
            <td style="width: 45%;">
                <b>Client :</b> M. Albert Dupont<br>
                Résidence perdue<br>
                00 000 Pas de Ville
            </td>
        </tr>
    </table>
    <br>
    Date de la facture : 14/07/2027<br>
    <br>
    <table class="lines">
        <thead>
            <tr>
                <th style="width: 15%; text-align: left;">Référence</th>
                <th style="width: 45%; text-align: left;">Désignation</th>
                <th style="width: 10%; text-align: right;">Qté</th>
                <th style="width: 15%; text-align: right;">Prix unitaire</th>
                <th style="width: 15%; text-align: right;">Total</th>
            </tr>
        </thead>
<?php foreach ($lines as $line) { ?>
<?php $lineTotal = $line[2] * $line[3]; $total += $lineTotal; ?>
        <tr>
            <td style="width: 15%;"><?php echo $line[0]; ?></td>
            <td style="width: 45%;"><?php echo $line[1]; ?></td>
            <td style="width: 10%; text-align: right;"><?php echo $line[2]; ?></td>
            <td style="width: 15%; text-align: right;"><?php echo number_format($line[3], 2, ',', ' '); ?> €</td>
            <td style="width: 15%; text-align: right;"><?php echo number_format($lineTotal, 2, ',', ' '); ?> €</td>
        </tr>
<?php } ?>
        <tr>
            <td colspan="4" style="text-align: right;"><b>Total HT</b></td>
            <td style="text-align: right;"><b><?php echo number_format($total, 2, ',', ' '); ?> €</b></td>
        </tr>
        <tr>
            <td colspan="4" style="text-align: right;">TVA 20 %</td>
            <td style="text-align: right;"><?php echo number_format($total * 0.2, 2, ',', ' '); ?> €</td>
        </tr>
        <tr>
            <td colspan="4" style="text-align: right;"><b>Total TTC</b></td>
            <td style="text-align: right;"><b><?php echo number_format($total * 1.2, 2, ',', ' '); ?> €</b></td>
        </tr>
    </table>
</page>
