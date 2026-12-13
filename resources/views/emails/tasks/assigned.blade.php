<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="x-apple-disable-message-reformatting">
    <title>New task assignment</title>
</head>
<body style="margin:0; padding:0; background-color:#f6f1e9; color:#30231f; font-family:Arial, Helvetica, sans-serif;">
    <div style="display:none; max-height:0; overflow:hidden; opacity:0; color:transparent;">
        A new task has been assigned to you in {{ $task->team->name }}.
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
                            <p style="margin:0 0 10px; color:#ad7052; font-size:11px; font-weight:bold; letter-spacing:1.6px; text-transform:uppercase;">Team task assignment</p>
                            <h1 style="margin:0 0 14px; color:#30231f; font-size:26px; line-height:1.3; font-weight:700;">You have a new task</h1>
                            <p style="margin:0 0 24px; color:#6f6259; font-size:15px; line-height:1.7;">Hi {{ $assignee->name }}, you’ve been assigned a task in <strong style="color:#30231f;">{{ $task->team->name }}</strong>.</p>

                            <table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%" style="background-color:#fbf5ec; border:1px solid #eadfd5; border-radius:12px;">
                                <tr>
                                    <td style="padding:22px 24px;">
                                        <p style="margin:0 0 8px; color:#8b7a6c; font-size:11px; font-weight:bold; letter-spacing:1.2px; text-transform:uppercase;">Assigned task</p>
                                        <h2 style="margin:0; color:#30231f; font-size:19px; line-height:1.45; font-weight:700; word-break:break-word;">{{ $task->title }}</h2>
                                        @if ($task->due_date)
                                            <p style="margin:16px 0 0; color:#6f6259; font-size:13px; line-height:1.6;"><strong style="color:#30231f;">Due date:</strong> {{ $task->due_date->format('F j, Y') }}</p>
                                        @endif
                                        @if ($task->description)
                                            <p style="margin:16px 0 0; padding-top:16px; border-top:1px solid #eadfd5; color:#6f6259; font-size:14px; line-height:1.7; white-space:pre-line; word-break:break-word;">{{ $task->description }}</p>
                                        @endif
                                    </td>
                                </tr>
                            </table>

                            <table role="presentation" cellpadding="0" cellspacing="0" border="0" style="margin-top:28px;">
                                <tr>
                                    <td align="center" style="border-radius:8px; background-color:#30231f;">
                                        <a href="{{ url('/collaborate') }}" style="display:inline-block; padding:14px 22px; border:1px solid #30231f; border-radius:8px; color:#ffffff; font-size:14px; font-weight:bold; text-decoration:none;">Open TIMEWISE</a>
                                    </td>
                                </tr>
                            </table>

                            <p style="margin:24px 0 0; color:#8b7a6c; font-size:12px; line-height:1.6;">Sign in to TIMEWISE to view your team task and collaborate with your team.</p>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:18px 32px; border-top:1px solid #eadfd5; background-color:#fcfaf7; color:#8b7a6c; font-size:11px; line-height:1.6; text-align:center;">
                            Make time for what matters.<br>
                            This is an automated notification from TIMEWISE.
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
