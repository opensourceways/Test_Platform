<?php
helper::importControl('user');
class myUser extends user
{
    /**
     * 退出登录，启用单点登录时也回到禅道本地登录页，避免 OneID 登出回调地址报错。
     * User logout, locate to the local login page even when the single sign-on is enabled.
     *
     * @param  string $referer
     * @access public
     * @return void
     */
    public function logout(string $referer = '')
    {
        if(!empty($this->config->oidc->enabled))
        {
            $this->loadModel('oidc');
            if($this->oidc->isEnabled())
            {
                if(!empty($this->app->user->id)) $this->loadModel('action')->create('user', (int)$this->app->user->id, 'logout');

                helper::setcookie('za',  '', time() - 3600);
                helper::setcookie('zp',  '', time() - 3600);
                helper::setcookie('tab', '', time() - 3600);
                helper::setcookie('logout', '1', 0);

                $_SESSION = array();    // Clear session in roadrunner.
                session_destroy();

                if($this->app->getViewType() == 'json') return $this->send(array('status' => 'success', 'locate' => inlink('login', 'local=1')));

                return $this->send(array('result' => 'success', 'load' => inlink('login', 'local=1')));
            }
        }

        return parent::logout($referer);
    }
}
