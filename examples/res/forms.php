<style type="text/css">
li
{ font-size: 10pt; }

input, textarea, select
{
    border: dashed 1mm red;
    background: #FCC;
    color: #400;
    text-align: left;
    font-size: 11pt;
}
</style>
<page footer="form,date,time">
    <h1>Test de formulaire</h1><br>
    <br>
    <form>
        <input type="hidden" name="test" value="1">
        Vous utilisez cette librairie dans le cadre :
        <ul style="list-style: none">
            <li><input type="checkbox" name="cadre_boulot" checked="checked"> du boulot</li>
            <li><input type="checkbox" name="cadre_perso" > perso</li>
        </ul>
        Vous êtes :
        <ul style="list-style: none">
            <li><input type="radio" name="sexe" value="homme" checked="checked"> un homme</li>
            <li><input type="radio" name="sexe" value="femme"> une femme</li>
        </ul>
        Vous avez :
        <select name="age" >
            <option value="15">moins de 15 ans</option>
            <option value="20">entre 15 et 20 ans</option>
            <option value="25">entre 20 et 25 ans</option>
            <option value="30">entre 25 et 30 ans</option>
            <option value="40">plus de 30 ans</option>
        </select><br>
        <br>
        Vous aimez :
        <select name="aime[]" size="5" multiple="multiple">
            <option value="ch1">l'informatique</option>
            <option value="ch2">le cinéma</option>
            <option value="ch3">le sport</option>
            <option value="ch4">la littérature</option>
            <option value="ch5">autre</option>
        </select><br>
        <br>
        Votre phrase fétiche : <input type="text" name="phrase" value="cette lib est géniale !!!" style="width: 100mm"><br>
        <br>
        Un commentaire ?<br>
        <textarea name="comment" rows="3" cols="30">rien de particulier</textarea><br>
        <h4>Alignement des champs sur le texte (vertical-align)</h4>
        Par défaut (baseline) :
        <input type="text" name="align_text" value="texte" style="width: 30mm">
        <select name="align_list" size="3"><option value="1">un</option><option value="2">deux</option><option value="3">trois</option></select>
        <textarea name="align_area" rows="2" cols="15">zone de texte</textarea> fin<br>
        <br>
        En haut (top) :
        <input type="text" name="align_text_top" value="texte" style="width: 30mm; vertical-align: top">
        <select name="align_list_top" size="3" style="vertical-align: top"><option value="1">un</option><option value="2">deux</option><option value="3">trois</option></select>
        <textarea name="align_area_top" rows="2" cols="15" style="vertical-align: top">zone de texte</textarea> fin<br>
        <br>
        Au milieu (middle) :
        <input type="text" name="align_text_middle" value="texte" style="width: 30mm; vertical-align: middle">
        <select name="align_list_middle" size="3" style="vertical-align: middle"><option value="1">un</option><option value="2">deux</option><option value="3">trois</option></select>
        <textarea name="align_area_middle" rows="2" cols="15" style="vertical-align: middle">zone de texte</textarea> fin<br>
        <br>
        En bas (bottom) :
        <input type="text" name="align_text_bottom" value="texte" style="width: 30mm; vertical-align: bottom">
        <select name="align_list_bottom" size="3" style="vertical-align: bottom"><option value="1">un</option><option value="2">deux</option><option value="3">trois</option></select>
        <textarea name="align_area_bottom" rows="2" cols="15" style="vertical-align: bottom">zone de texte</textarea> fin
    </form>
</page>