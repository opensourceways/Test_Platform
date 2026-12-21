<?php
helper::importControl('user');
class myUser extends user
{
    /**
     * 用户登录，支持跳转到 OneID 单点登录。
     * User login, locate to OneID when the force single sign-on is enabled.
     *
     * @param  string $referer
     * @access public
     * @return void
     */
    public function login(string $referer = '')
    {
        if(!empty($this->config->oidc->enabled))
        {
            /* OneID 侧登记的回调地址是站点根地址，code 和 state 会随 referer 带到这里，转交给单点登录回调处理。 */
            /* The registered redirect uri is the site root, so the code and state come with the referer. */
            $query = (string)parse_url((string)helper::safe64Decode($referer), PHP_URL_QUERY);
            if(!empty($query))
            {
                parse_str($query, $params);
                if(!empty($params['code']) && !empty($params['state']))
                {
                    return $this->locate($this->createLink('oidc', 'callback', 'code=' . urlencode($params['code']) . '&state=' . urlencode($params['state'])));
                }
            }
        }

        /* 强制单点登录时直接跳转 OneID，带 local=1 访问时仍可使用本地登录。 */
        /* The login params in the url are filtered by the framework, so check the query string directly. */
        $isLocalLogin = strpos((string)($_SERVER['QUERY_STRING'] ?? ''), 'local=1') !== false;
        if(!empty($this->config->oidc->enabled) && !empty($this->config->oidc->force) && !$isLocalLogin && empty($_POST))
        {
            $this->loadModel('oidc');
            if($this->oidc->isEnabled() && !$this->user->isLogon()) return $this->locate($this->createLink('oidc', 'authorize', 'referer=' . helper::safe64Encode($referer)));
        }

        return parent::login($referer);
    }
}
