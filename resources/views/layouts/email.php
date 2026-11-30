<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="x-apple-disable-message-reformatting">
    <title><?= e($subject ?? ($appName ?? 'Hihu Gym')) ?></title>
</head>
<body style="margin:0;padding:0;background-color:#f5f5f4;font-family:'Segoe UI',Helvetica,Arial,sans-serif;color:#44403c;">
    <?php if (!empty($preheader)): ?>
    <div style="display:none;max-height:0;overflow:hidden;opacity:0;"><?= e($preheader) ?></div>
    <?php endif ?>
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color:#f5f5f4;">
        <tr>
            <td align="center" style="padding:32px 16px;">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;">
                    <tr>
                        <td style="background-color:#0b0b0f;border-radius:16px 16px 0 0;padding:24px 32px;">
                            <span style="display:inline-block;width:32px;height:32px;line-height:32px;border-radius:9px;background-color:#d9343a;color:#ffffff;font-weight:800;text-align:center;font-size:16px;vertical-align:middle;">H</span>
                            <span style="margin-left:10px;color:#ffffff;font-weight:800;font-size:18px;letter-spacing:-0.3px;vertical-align:middle;">HIHU</span>
                            <span style="margin-left:6px;color:#ff7a7e;font-weight:600;font-size:11px;letter-spacing:3px;text-transform:uppercase;vertical-align:middle;">Gym Club</span>
                        </td>
                    </tr>
                    <tr>
                        <td style="background-color:#ffffff;padding:32px;border-radius:0 0 16px 16px;font-size:15px;line-height:1.65;">
                            <?= $this->section('content') ?>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:24px 32px;text-align:center;font-size:12px;color:#78716c;">
                            &copy; <?= e(now()->format('Y')) ?> <?= e($appName ?? 'Hihu Gym') ?>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
