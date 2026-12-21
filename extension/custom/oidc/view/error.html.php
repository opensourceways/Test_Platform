<?php
/**
 * OneID 登录失败提示页。
 * The error page of OneID login.
 */
global $lang, $config, $app;
?>
<!DOCTYPE html>
<html lang='<?php echo $app->clientLang;?>'>
<head>
  <meta charset='utf-8'>
  <meta name='viewport' content='width=device-width, initial-scale=1'>
  <title><?php echo $lang->oidc->loginFailed;?></title>
  <style>
  body {margin: 0; padding: 0; background: #f4f5f7; font-family: -apple-system, "Segoe UI", "Microsoft YaHei", sans-serif;}
  .oidc-error-box {max-width: 520px; margin: 12vh auto 0; padding: 32px; background: #fff; border-radius: 8px; box-shadow: 0 2px 12px rgba(0, 0, 0, .08);}
  .oidc-error-box h1 {margin: 0 0 16px; font-size: 18px; font-weight: 600; color: #333;}
  .oidc-error-box p {margin: 0 0 24px; line-height: 1.7; color: #666; word-break: break-all;}
  .oidc-error-box a {display: inline-block; padding: 8px 20px; color: #fff; background: #2c64d9; border-radius: 4px; text-decoration: none;}
  </style>
</head>
<body>
  <div class='oidc-error-box'>
    <h1><?php echo $lang->oidc->loginFailed;?></h1>
    <p><?php echo htmlspecialchars($message);?></p>
    <a href='<?php echo $loginLink;?>'><?php echo $lang->oidc->backToLogin;?></a>
  </div>
</body>
</html>
