<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="x-apple-disable-message-reformatting">
    <title>Account deletion verification</title>
</head>
<body style="margin:0; padding:0; background-color:#f6f1e9; color:#30231f; font-family:Arial, Helvetica, sans-serif;">
    <div style="display:none; max-height:0; overflow:hidden; opacity:0; color:transparent;">
        Your TIMEWISE account deletion verification code.
    </div>

    <table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%" style="background-color:#f6f1e9;">
        <tr>
            <td align="center" style="padding:36px 16px;">
                <table role="presentation" cellpadding="0" cellspacing="0" border="0" width="600" style="width:100%; max-width:600px; background-color:#fffdfa; border:1px solid #eadfd5; border-radius:16px; overflow:hidden;">
                    <tr>
                        <td style="padding:24px 32px; background-color:#30231f;">
                            <table role="presentation" cellpadding="0" cellspacing="0" border="0">
                                <tr>
                                    <td valign="middle" style="width:34px; height:34px; border-radius:10px; background-color:#ad7052; color:#ffffff; text-align:center; font-size:17px; font-weight:bold; line-height:34px;">T</td>
                                    <td valign="middle" style="padding-left:11px; color:#ffffff; font-size:17px; font-weight:bold; letter-spacing:2px;">TIMEWISE</td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:36px 32px 32px;">
                            <p style="margin:0 0 10px; color:#ad7052; font-size:11px; font-weight:bold; letter-spacing:1.6px; text-transform:uppercase;">Account security</p>
                            <h1 style="margin:0 0 14px; color:#30231f; font-size:26px; line-height:1.3; font-weight:700;">Confirm account deletion</h1>
                            <p style="margin:0 0 24px; color:#6f6259; font-size:15px; line-height:1.7;">
                                Hi {{ $user->name }}, enter this verification code in TIMEWISE to confirm your account deletion request.
                            </p>

                            <table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%" style="background-color:#fbf5ec; border:1px solid #eadfd5; border-radius:12px;">
                                <tr>
                                    <td align="center" style="padding:26px 20px;">
                                        <p style="margin:0 0 10px; color:#8b7a6c; font-size:11px; font-weight:bold; letter-spacing:1.2px; text-transform:uppercase;">Your verification code</p>
                                        <span class="deletion-code" style="color:#30231f; font-size:32px; font-weight:bold; letter-spacing:8px;">{{ $code }}</span>
                                    </td>
                                </tr>
                            </table>

                            <p style="margin:22px 0 0; color:#6f6259; font-size:14px; line-height:1.7;">
                                This code expires in 10 minutes and can only be used once. Your account will remain recoverable for 30 days after deletion.
                            </p>
                            <p style="margin:14px 0 0; color:#8b7a6c; font-size:13px; line-height:1.7;">
                                If you did not request this, do not share the code. Your account will remain unchanged.
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:18px 32px; border-top:1px solid #eadfd5; background-color:#fcfaf7; color:#8b7a6c; font-size:11px; line-height:1.6; text-align:center;">
                            Make time for what matters.<br>
                            This is an automated security email from TIMEWISE.
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>


<!-- if i run the test would you actully read the documentation? hahahahaha absolutely not -->