<?php
/**
 * OneID 单点登录语言项。
 * Lang of oidc module.
 */
$lang->oidc = new stdclass();
$lang->oidc->loginWithOneID = 'OneID SSO';
$lang->oidc->loginFailed    = 'OneID single sign-on failed';
$lang->oidc->backToLogin    = 'Back to login';
$lang->oidc->stateExpired   = 'The login session has expired, please login again.';
$lang->oidc->stateError     = 'Failed to start the login, please try again.';
$lang->oidc->codeMissing    = 'The login parameters are missing, please login again.';
$lang->oidc->tokenError     = 'Login failed: unable to get the OneID access token.';
$lang->oidc->tokenMessage  = 'Login failed: OneID returned the error %s.';
$lang->oidc->userError      = 'Login failed: unable to get the OneID user info.';
$lang->oidc->noAccount      = 'The OneID account %s is not bound to a ZenTao user, please contact the administrator.';
$lang->oidc->createFailed   = 'Failed to create a ZenTao account for the OneID account %s, please contact the administrator.';
