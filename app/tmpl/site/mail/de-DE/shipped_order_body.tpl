{extends file='_layout.tpl'}
{block name=lang}de{/block}
{block name=preheader}Ihre Bestellung {$data->order->documentnumber|escape} wurde versendet.{/block}
{block name=content}
    <h1 class="eg-text" style="margin:0 0 16px 0; font-size:22px; line-height:30px; color:#1f2933;">Ihre Bestellung wurde versendet</h1>

    <p style="margin:0 0 16px 0;">
        Hallo {if isset($data->order->billingaddress)}{$data->order->billingaddress->firstname|escape} {$data->order->billingaddress->lastname|escape}{else}{$data->order->firstname|escape} {$data->order->lastname|escape}{/if},
    </p>

    <p style="margin:0 0 16px 0;">
        Ihre Bestellung mit der Nummer <strong>{$data->order->documentnumber|escape}</strong> wurde versendet.
    </p>

    {include file='_methodcontent.tpl' content=$data->order->shipping->content|default:''}
{/block}
