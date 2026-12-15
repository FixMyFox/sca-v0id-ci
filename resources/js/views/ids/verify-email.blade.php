<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>V0ID - Идентификация</title>
    <style>
        body, table, td, a { -webkit-text-size-adjust: 100%; -ms-text-size-adjust: 100%; }
        table, td { mso-table-lspace: 0pt; mso-table-rspace: 0pt; }
        img { -ms-interpolation-mode: bicubic; border: 0; height: auto; line-height: 100%; outline: none; text-decoration: none; }
        body {
            margin: 0 !important;
            padding: 0 !important;
            width: 100% !important;
            background-color: #000000;
            font-family: 'Courier New', Courier, 'Lucida Sans Typewriter', 'Lucida Typewriter', monospace;
            color: #ffffff;
        }

        .container {
            width: 100%;
            max-width: 600px;
            margin: 0 auto;
            background-color: #050505;
            border: 1px solid #333333;
        }

        .header {
            padding: 20px;
            border-bottom: 1px solid #333333;
            font-size: 12px;
            letter-spacing: 2px;
            color: #666666;
            text-transform: uppercase;
        }

        .content {
            padding: 40px 30px;
        }

        .title {
            font-size: 18px;
            font-weight: bold;
            letter-spacing: 3px;
            margin-bottom: 30px;
            color: #ffffff;
            text-transform: uppercase;
        }

        .text-block {
            font-size: 14px;
            line-height: 1.6;
            color: #cccccc;
            margin-bottom: 20px;
        }

        .btn-container {
            margin: 40px 0;
        }

        .btn {
            display: inline-block;
            padding: 14px 24px;
            border: 1px solid #ffffff;
            color: #ffffff !important;
            text-decoration: none;
            font-size: 14px;
            font-weight: bold;
            letter-spacing: 4px;
            text-transform: uppercase;
            background-color: #000000;
        }

        .footer {
            padding: 20px;
            border-top: 1px dashed #333333;
            font-size: 10px;
            color: #444444;
            text-transform: uppercase;
            letter-spacing: 1px;
            line-height: 1.5;
        }
    </style>
</head>
<body style="background-color: #000000; margin: 0; padding: 0;">
    <table border="0" cellpadding="0" cellspacing="0" width="100%" style="background-color: #000000;">
        <tr>
            <td align="center" style="padding: 40px 10px;">
                <table class="container" border="0" cellpadding="0" cellspacing="0" width="100%">
                    <tr>
                        <td class="header" align="left">
                            [ V0ID_NETWORK_NODE ]
                        </td>
                    </tr>
                    <tr>
                        <td class="content" align="left">
                            <div class="title">
                                <span style="color: #ffffff;">&gt;</span> SYS_REQ: Подтверждение
                            </div>
                            <div class="text-block">
                                Зафиксирована попытка инициализации новой ноды в сети V0ID с использованием этого адреса.
                            </div>
                            <div class="text-block">
                                Если запрос был инициирован вами, необходимо выполнить протокол синхронизации для получения доступа.
                            </div>
                            <div class="btn-container">
                                <a href="{{ $url }}" class="btn" target="_blank">[ ПОДТВЕРДИТЬ ]</a>
                            </div>
                            <div class="text-block" style="font-size: 12px; color: #666666; margin-top: 40px;">
                                Если вы не запрашивали доступ, проигнорируйте этот пакет данных. Безопасность не нарушена.
                            </div>
                        </td>
                    </tr>
                    <tr>
                        <td class="footer" align="left">
                            END_OF_TRANSMISSION<br>
                            CONNECTION_ENCRYPTED // V0ID_CORE<br>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>