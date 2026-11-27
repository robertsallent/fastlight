<?php
// El contenido HTML se prepara en el controlador. Los datos de cabecera se escapan aquí.
$senderName = $this->realName ?? $this->name;
$senderAddress = $this->realFrom ?? $this->from;
?>
<!DOCTYPE html>
<html lang="<?= $escape(defined('LANGUAGE_CODE') ? LANGUAGE_CODE : 'es') ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $escape($this->subject) ?></title>
</head>
<body>
    <table class="mail-shell" role="presentation" width="100%" cellspacing="0" cellpadding="0">
        <tr>
            <td class="mail-shell-cell" align="center">
                <table class="mail-card" role="presentation" width="100%" cellspacing="0" cellpadding="0">
                    <tr>
                        <td class="mail-header">
                            <table role="presentation" cellspacing="0" cellpadding="0">
                                <tr>
                                    <?php if($this->logoId !== null){ ?>
                                        <td class="mail-logo-cell" valign="middle">
                                            <img class="mail-logo" src="cid:<?= $escape($this->logoId) ?>"
                                                width="76" alt="">
                                        </td>
                                    <?php } ?>
                                    <td class="mail-brand" valign="middle"><?= $escape(APP_NAME) ?></td>
                                </tr>
                            </table>
                            <h2><?= $escape($this->subject) ?></h2>
                            <?php if($senderName || $senderAddress){ ?>
                                <p>De <?= $escape($senderName ?? $senderAddress) ?><?php
                                    if($senderName && $senderAddress)
                                        echo ' ('.$escape($senderAddress).')';
                                ?>.</p>
                            <?php } ?>
                            <p>Recibido el <?= $escape($this->date) ?>.</p>
                        </td>
                    </tr>
                    <tr>
                        <td class="mail-body">
                            <?= $message ?>
                        </td>
                    </tr>
                    <tr>
                        <td class="mail-footer">
                            <p>Enviado desde <a href="<?= $escape(APP_URL) ?>"><?= $escape(APP_NAME) ?></a>.</p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
