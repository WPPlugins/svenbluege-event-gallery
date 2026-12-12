{*
    The frame of every mail we ship. The template of a mail extends it:

        {extends file='_layout.tpl'}
        {block name=lang}de{/block}
        {block name=preheader}the line a mail program shows next to the subject{/block}
        {block name=content} ... {/block}

    Mail programs are not browsers. Outlook renders with Word and Gmail drops style blocks in
    several situations, so the layout is tables and every style which matters is inline. The
    style block below only holds what cannot be inline - the small screen, the dark mode - and
    classes for markup which does not come from these files (what method plugins contribute).
    A mail has to look right without it.

    Who the mail is from comes from $data->shop, see EmailTemplateManager::createShopData().
*}
<!DOCTYPE html>
<html lang="{block name=lang}en{/block}" xmlns="http://www.w3.org/1999/xhtml">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="x-apple-disable-message-reformatting">
    <meta name="color-scheme" content="light dark">
    <meta name="supported-color-schemes" content="light dark">
    <title>{$data->shop->name|default:''|escape}</title>
    <!--[if mso]>
    <style>table, td, div, p, a, h1, h2 { font-family: Arial, sans-serif !important; }</style>
    <![endif]-->
    {literal}
    <style>
        body { margin: 0; padding: 0; width: 100% !important; -webkit-text-size-adjust: 100%; -ms-text-size-adjust: 100%; }
        table { border-collapse: collapse; mso-table-lspace: 0; mso-table-rspace: 0; }
        img { border: 0; line-height: 100%; outline: none; text-decoration: none; -ms-interpolation-mode: bicubic; }

        /* markup of the method plugins: download links, pay now buttons */
        .eg-method h2 { font-size: 16px; line-height: 24px; margin: 0 0 8px 0; }
        .eg-method p { margin: 0 0 12px 0; }
        .eg-method .download-file-container { padding: 4px 0; }
        .eg-method .download-zip-container { padding: 12px 0 0 0; }
        .eg-method a { color: {/literal}{$data->shop->accentcolor|default:'#2f6fed'}{literal}; }
        .eg-method a.eventgallery-button-pay, .eg-method a.download-zip { margin: 0 0 12px 0; display: inline-block; padding: 10px 20px; border-radius: 6px; color: #ffffff !important; text-decoration: none; font-weight: bold; background-color: {/literal}{$data->shop->accentcolor|default:'#2f6fed'}{literal}; }

        @media only screen and (max-width: 620px) {
            .eg-outer { padding: 0 !important; }
            .eg-card { border-radius: 0 !important; }
            .eg-pad { padding-left: 20px !important; padding-right: 20px !important; }
            .eg-col { display: block !important; width: 100% !important; padding-right: 0 !important; }
            .eg-thumb { width: 64px !important; }
            .eg-thumb img { width: 64px !important; }
        }

        @media (prefers-color-scheme: dark) {
            .eg-bg { background-color: #111418 !important; }
            .eg-card { background-color: #1c2128 !important; }
            .eg-text, .eg-text td, .eg-text p, .eg-text h1, .eg-text h2, .eg-method, .eg-method h2 { color: #e6e8eb !important; }
            .eg-muted, .eg-muted td, .eg-muted p, .eg-text .eg-muted, .eg-text td.eg-muted { color: #9aa4b1 !important; }
            .eg-method a, a.eg-link { color: #8ab4ff !important; }
            .eg-method a.eventgallery-button-pay, .eg-method a.download-zip { color: #ffffff !important; }
            .eg-line { border-color: #333b45 !important; }
            .eg-box { background-color: #252c35 !important; }
        }
    </style>
    {/literal}
</head>
<body class="eg-bg" style="margin:0; padding:0; background-color:#f3f4f6;">
    {* the line a mail program shows next to the subject *}
    <div style="display:none; max-height:0; overflow:hidden; mso-hide:all; font-size:1px; line-height:1px; color:#f3f4f6;">{block name=preheader}{/block}</div>

    <table role="presentation" class="eg-bg" width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color:#f3f4f6;">
        <tr>
            <td class="eg-outer" align="center" style="padding:24px 12px;">
                <!--[if mso]><table role="presentation" width="600" align="center" cellpadding="0" cellspacing="0" border="0"><tr><td><![endif]-->
                <table role="presentation" class="eg-card" width="100%" cellpadding="0" cellspacing="0" border="0" style="max-width:600px; background-color:#ffffff; border-radius:8px; border-top:4px solid {$data->shop->accentcolor|default:'#2f6fed'};">
                    <tr>
                        <td class="eg-pad eg-text eg-line" style="padding:24px 32px; border-bottom:1px solid #e5e7eb; font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif; font-size:20px; line-height:28px; font-weight:bold; color:#1f2933;">
                            {if !empty($data->shop->logo)}
                                <a href="{$data->shop->url|default:''|escape}" style="text-decoration:none;"><img src="{$data->shop->logo|escape}" alt="{$data->shop->name|default:''|escape}" {if !empty($data->shop->logowidth) && $data->shop->logowidth <= 240}width="{$data->shop->logowidth}"{else}width="240"{/if} style="display:block; max-width:240px; height:auto;"></a>
                            {else}
                                <a href="{$data->shop->url|default:''|escape}" class="eg-text" style="color:#1f2933; text-decoration:none;">{$data->shop->name|default:''|escape}</a>
                            {/if}
                        </td>
                    </tr>
                    <tr>
                        <td class="eg-pad eg-text" style="padding:32px; font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif; font-size:15px; line-height:24px; color:#1f2933;">
                            {block name=content}{/block}
                        </td>
                    </tr>
                </table>

                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="max-width:600px;">
                    <tr>
                        <td class="eg-pad eg-muted" align="center" style="padding:24px 32px; font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif; font-size:12px; line-height:18px; color:#6b7280;">
                            {block name=footer}
                                {if !empty($data->shop->address)}
                                    {* the merchant address is HTML of the site owner, like the disclaimer *}
                                    {$data->shop->address|nl2br}<br><br>
                                {/if}
                                {if !empty($data->shop->url)}
                                    <a href="{$data->shop->url|escape}" class="eg-muted" style="color:#6b7280; text-decoration:underline;">{$data->shop->name|default:$data->shop->url|escape}</a>
                                {/if}
                            {/block}
                        </td>
                    </tr>
                </table>
                <!--[if mso]></td></tr></table><![endif]-->
            </td>
        </tr>
    </table>
</body>
</html>
