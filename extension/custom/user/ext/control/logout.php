<?php
helper::importControl('user');
class myUser extends user
{
    /**
     * 退出登录，启用单点登录时同时退出 OneID。
     * User logout, also logout from OneID when the single sign-on is enabled.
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

                $logoutURL = $this->oidc->buildLogoutURL();
                if($this->app->getViewType() == 'json') return $this->send(array('status' => 'success', 'locate' => $logoutURL));

                return $this->send(array('result' => 'success', 'load' => $logoutURL));
            }
        }

        return parent::logout($referer);
    }
}
