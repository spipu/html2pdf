<style type="text/css">
<!--
table { vertical-align: top; }
tr    { vertical-align: top; }
td    { vertical-align: top; }
-->
</style>
<page backcolor="#FEFEFE" backimg="./res/bas_page.png" backimgx="center" backimgy="bottom" backimgw="100%" backtop="0" backbottom="34mm" style="font-size: 12pt">
    <page_footer>
        <div style="width: 100%; text-align: right; font-size: 8pt; font-style: italic">
            Document généré le [[date_d]]/[[date_m]]/[[date_y]] à [[date_h]]:[[date_i]] - Page [[page_cu]]/[[page_nb]]
        </div>
    </page_footer>
    <bookmark title="Lettre" level="0" ></bookmark>
    <table cellspacing="0" style="width: 100%; text-align: center; font-size: 14px">
        <tr>
            <td style="width: 75%;">
            </td>
            <td style="width: 25%; color: #444444;">
                <img style="width: 100%;" src="./res/logo.gif" alt="Logo"><br>
                RELATION CLIENT
            </td>
        </tr>
    </table>
    <br>
    <br>
    <table cellspacing="0" style="width: 100%; text-align: left; font-size: 11pt;">
        <tr>
            <td style="width:50%;"></td>
            <td style="width:14%; ">Client :</td>
            <td style="width:36%">M. Albert Dupont</td>
        </tr>
        <tr>
            <td style="width:50%;"></td>
            <td style="width:14%; ">Adresse :</td>
            <td style="width:36%">
                Résidence perdue<br>
                1, rue sans nom<br>
                00 000 - Pas de Ville<br>
            </td>
        </tr>
        <tr>
            <td style="width:50%;"></td>
            <td style="width:14%; ">Email :</td>
            <td style="width:36%">nomail@domain.com</td>
        </tr>
        <tr>
            <td style="width:50%;"></td>
            <td style="width:14%; ">Tel :</td>
            <td style="width:36%">33 (0) 1 00 00 00 00</td>
        </tr>
    </table>
    <br>
    <br>
    <table cellspacing="0" style="width: 100%; text-align: left;font-size: 10pt">
        <tr>
            <td style="width:50%;"></td>
            <td style="width:50%; ">Spipu Ville, le <?php echo $documentDate->format('d/m/Y'); ?></td>
        </tr>
    </table>
    <br>
    <i>
        <b><u>Objet </u>: &laquo; Bon de Retour &raquo;</b><br>
        Compte client : 00C4520100A<br>
        Référence du Dossier : 71326<br>
    </i>
    <br>
    <br>
    Madame, Monsieur, Cher Client,<br>
    <br>
    <br>
    Nous souhaitons vous informer que le dossier <b>71326</b> concernant un &laquo; Bon de Retour &raquo; pour les articles suivants a été accepté.<br>
    <br>
    <table cellspacing="0" style="width: 100%; border: solid 1px black; background: #F7F7F7; font-size: 10pt;">
        <colgroup>
            <col style="width: 12%; text-align: left">
            <col style="width: 52%; text-align: left">
            <col style="width: 13%; text-align: right">
            <col style="width: 10%; text-align: center">
            <col style="width: 13%; text-align: right">
        </colgroup>
        <thead>
            <tr style="background: #E7E7E7;">
                <th style="border-bottom: solid 1px black;">Produit</th>
                <th style="border-bottom: solid 1px black;">Désignation</th>
                <th style="border-bottom: solid 1px black;">Prix Unitaire</th>
                <th style="border-bottom: solid 1px black;">Quantité</th>
                <th style="border-bottom: solid 1px black;">Prix Net</th>
            </tr>
        </thead>
        <tbody>
<?php
    // product number, name, quantity, unit price, quantity taken back
    $produits = [
        [100001, "le produit n°1", 1, 1.00, 0],
        [104523, "le produit n°12", 3, 24.90, 1],
        [218764, "le produit n°27", 1, 99.00, 1],
        [305981, "le produit n°35", 12, 4.75, 5],
        [529870, "le produit n°53", 2, 89.99, 2],
        [631045, "le produit n°66", 20, 0.95, 8],
        [640210, "l'accessoire « spécial » n°7", 7, 13.33, 3],
        [742318, "le produit n°71", 15, 99.99, 15],
        [856902, "le produit n°89", 9, 7.05, 4],
        [999999, "le produit n°100", 20, 99.99, 20],
    ];
    $total = 0;
    foreach ($produits as $produit) {
        [$num, $nom, $qua, $prix] = $produit;
        $total+= $prix*$qua;
?>
            <tr>
                <td><?php echo $num; ?></td>
                <td><?php echo $nom; ?></td>
                <td><?php echo number_format($prix, 2, ',', ' '); ?> &euro;</td>
                <td><?php echo $qua; ?></td>
                <td><?php echo number_format($prix*$qua, 2, ',', ' '); ?> &euro;</td>
            </tr>
<?php
    }
?>
            <tr style="background: #E7E7E7;">
                <th colspan="4" style="border-top: solid 1px black; text-align: right;">Total : </th>
                <th style="border-top: solid 1px black;"><?php echo number_format($total, 2, ',', ' '); ?> &euro;</th>
            </tr>
        </tbody>
    </table>
    <br>
    Cette reprise concerne la quantité et les matériels dont la référence figure sur le <a href="#document_reprise">document de reprise joint</a>.<br>
    Nous vous demandons de nous retourner ces produits en parfait état et dans leur emballage d'origine.<br>
    <br>
    Nous vous demandons également de coller impérativement l'autorisation de reprise jointe, sur le colis à reprendre afin de faciliter le traitement à l'entrepôt.<br>
    <br>
    Notre Service Clients ne manquera pas de revenir vers vous dès que l'avoir de ces matériels sera établi.<br>
    <nobreak>
        <br>
        Dans cette attente, nous vous prions de recevoir, Madame, Monsieur, Cher Client, nos meilleures salutations.<br>
        <br>
        <table cellspacing="0" style="width: 100%; text-align: left;">
            <tr>
                <td style="width:50%;"></td>
                <td style="width:50%; ">
                    Mle Jesuis CELIBATAIRE<br>
                    Service Relation Client<br>
                    Tel : 33 (0) 1 00 00 00 00<br>
                    Email : on_va@chez.moi<br>
                </td>
            </tr>
        </table>
    </nobreak>
</page>