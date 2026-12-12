{*
    What a payment, shipping or surcharge method has to say about the order: bank details, a pay
    now button, the download links. It is HTML the method plugin renders for the mail
    (getMethodConfirmContent), so it is not escaped.

        {include file='_methodcontent.tpl' content=$data->order->payment->content}
*}
{if !empty($content)}
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="width:100%; margin:24px 0 0 0;">
        <tr>
            <td class="eg-box eg-method eg-text" style="padding:16px 20px; background-color:#f3f4f6; border-radius:6px; font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif; font-size:14px; line-height:21px; color:#1f2933;">
                {$content}
            </td>
        </tr>
    </table>
{/if}
