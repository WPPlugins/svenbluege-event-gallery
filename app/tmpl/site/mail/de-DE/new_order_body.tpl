{extends file='_layout.tpl'}
{block name=lang}de{/block}
{block name=preheader}Wir haben Ihre Bestellung {$data->order->documentnumber|escape} erhalten. Hier ist, was Sie bestellt haben.{/block}
{block name=content}
    {* Alle Wörter dieser Mail stehen in dieser Datei. Die Bausteine bekommen ihre von hier. *}
    {$labels = [
        'items' => 'Ihre Artikel',
        'quantity' => 'Anzahl',
        'included' => 'im Paket enthalten',
        'each' => 'pro Stück',
        'note' => 'Ihre Anmerkung',
        'subtotal' => 'Zwischensumme',
        'total' => 'Gesamtsumme',
        'vat' => 'enthält %s MwSt.',
        'billingaddress' => 'Rechnungsadresse',
        'shippingaddress' => 'Lieferadresse',
        'vatid' => 'USt-IdNr.',
        'name' => 'Name',
        'email' => 'E-Mail',
        'phone' => 'Telefon',
        'message' => 'Nachricht',
        'newsletter' => 'Sie haben unseren Newsletter abonniert und erhalten Neuigkeiten, Aktionen und exklusive Angebote.'
    ]}

    <h1 class="eg-text" style="margin:0 0 16px 0; font-size:22px; line-height:30px; color:#1f2933;">Vielen Dank für Ihre Bestellung!</h1>

    <p style="margin:0 0 16px 0;">
        Hallo {if isset($data->order->billingaddress)}{$data->order->billingaddress->firstname|escape} {$data->order->billingaddress->lastname|escape}{else}{$data->order->firstname|escape} {$data->order->lastname|escape}{/if},
    </p>

    <p style="margin:0 0 16px 0;">
        wir haben Ihre Bestellung am {$data->order->date|date_format:"d.m.Y"} erhalten und bearbeiten sie unter der Bestellnummer
        <strong>{$data->order->documentnumber|escape}</strong>. Unten finden Sie alles, was Sie bestellt haben.
        Sobald Ihre Bestellung unterwegs ist, informieren wir Sie mit einer weiteren Mail.
    </p>

    {if !empty($data->order->trackorderurl)}
        {* die Seite der Bestellverfolgung mit der Bestellnummer; die E-Mail-Adresse gibt der Käufer ein *}
        <p style="margin:0 0 16px 0;">
            <a class="eg-link" href="{$data->order->trackorderurl|escape}" style="color:{$data->shop->accentcolor|default:'#2f6fed'}; font-weight:bold;">Ihre Bestellung ansehen</a>
            - jederzeit auf unserer Website: Die Bestellnummer ist eingetragen, Sie geben nur Ihre E-Mail-Adresse ein.
        </p>
    {/if}

    {include file='_methodcontent.tpl' content=$data->order->payment->content|default:''}
    {include file='_methodcontent.tpl' content=$data->order->shipping->content|default:''}
    {include file='_methodcontent.tpl' content=$data->order->surcharge->content|default:''}

    {include file='_lineitems.tpl' order=$data->order labels=$labels}
    {include file='_summary.tpl' order=$data->order labels=$labels}
    {include file='_addresses.tpl' order=$data->order labels=$labels}
    {include file='_orderinfo.tpl' order=$data->order labels=$labels}

    {if !empty($data->disclaimer)}
        {* der Disclaimer ist HTML aus den Optionen der Komponente *}
        <div class="eg-muted eg-line" style="margin-top:32px; padding-top:16px; border-top:1px solid #e5e7eb; font-size:12px; line-height:18px; color:#6b7280;">
            {$data->disclaimer}
        </div>
    {/if}
{/block}
