<?php
/**
 * OneID 单点登录控制器。
 * Control of oidc module.
 */
class oidc extends control
{
    /**
     * 跳转到 OneID 授权页。
     * Locate to the OneID authorize page.
     *
     * @param  string $referer
     * @param  int    $force   强制重新授权（忽略已登录状态），用于个人档案页手动同步 GitHub 绑定信息。
     * @access public
     * @return void
     */
    public function authorize(string $referer = '', int $force = 0)
    {
        if(!$this->oidc->isEnabled()) return $this->locate($this->createLink('user', 'login'));

        $redirect = $this->oidc->checkRedirect($referer);

        /* 默认已登录直接跳转；force=1 时强制重走 OneID 授权流程，经 SSO 静默刷新 UserInfo 中的 GitHub 绑定信息。 */
        /* Logged-on users are redirected directly by default; force=1 reruns the OneID flow to refresh the GitHub binding silently via SSO. */
        if($this->loadModel('user')->isLogon() && empty($force)) return $this->locate($redirect);

        $state = $this->oidc->createState($redirect);
        if(empty($state)) return $this->showError($this->lang->oidc->stateError);

        return $this->locate($this->oidc->buildAuthorizeURL($state));
    }

    /**
     * OneID 授权回调，换取用户信息后登录禅道。
     * Handle the OneID callback and login the ZenTao user.
     *
     * @param  string $code
     * @param  string $state
     * @access public
     * @return void
     */
    public function callback(string $code = '', string $state = '')
    {
        if(!$this->oidc->isEnabled()) return $this->locate($this->createLink('user', 'login'));

        $redirect = $this->oidc->consumeState($state);
        if($redirect === false) return $this->showError($this->lang->oidc->stateExpired);
        if(empty($code)) return $this->showError($this->lang->oidc->codeMissing);

        $result = $this->oidc->exchangeCode($code);
        if($result['result'] == 'fail') return $this->showError($result['message']);

        /* 优先使用 OneID 关联的 GitHub 账号用户名，没有再退回 OneID 用户名。 */
        /* Prefer the GitHub username linked to the OneID account. */
        $loginName = !empty($result['githubUsername']) ? $result['githubUsername'] : $result['username'];

        $user = $this->oidc->getZenTaoUser($loginName, $result['email']);
        if(empty($user) && $loginName !== $result['username']) $user = $this->oidc->getZenTaoUser($result['username'], $result['email']);
        if(empty($user) && !empty($this->config->oidc->autoCreate))
        {
            $user = $this->oidc->createZenTaoUser($loginName, $result['email']);
            if(empty($user)) return $this->showError(sprintf($this->lang->oidc->createFailed, $loginName));
        }
        if(empty($user)) return $this->showError(sprintf($this->lang->oidc->noAccount, $loginName));

        /* 已有账号缺邮箱时回写 OneID 邮箱。Backfill the OneID email for existing accounts. */
        if(!empty($result['email']) && empty($user->email))
        {
            $this->dao->update(TABLE_USER)->set('email')->eq($result['email'])->where('id')->eq($user->id)->exec();
            $user->email = $result['email'];
        }

        /* 同步 OneID 绑定的 GitHub 用户名到 github_id 字段，供个人档案展示。 */
        /* Sync the GitHub username bound to OneID into github_id for the profile page. */
        if(!empty($result['githubUsername'])) $user = $this->oidc->syncGithubID($user, $result['githubUsername']);

        /* 记录登录时间与次数后写入登录状态，单点登录不校验禅道密码。 */
        /* Record the login time and count, then set the login state. */
        $user->last = date(DT_DATETIME1);

        $this->dao->update(TABLE_USER)
            ->set('visits = visits + 1')
            ->set('ip')->eq(helper::getRemoteIp())
            ->set('last')->eq($user->last)
            ->where('account')->eq($user->account)
            ->exec();
        $this->loadModel('user')->login($user);

        return $this->locate($redirect);
    }

    /**
     * 输出当前登录用户信息，供前端判断单点登录状态。
     * Output the current user info in JSON.
     *
     * @access public
     * @return void
     */
    public function me()
    {
        $user = $this->app->user ?? null;
        $data = array
        (
            'enabled'  => $this->oidc->isEnabled(),
            'account'  => '',
            'realname' => '',
            'admin'    => false,
        );

        if(!empty($user->account) && $user->account != 'guest')
        {
            $data['account']  = $user->account;
            $data['realname'] = $user->realname;
            $data['admin']    = !empty($user->admin);
        }

        echo json_encode($data);
    }

    /**
     * 物理删除 OneID 账号及其关联数据，仅管理员可执行。
     * Physically delete a OneID account and its related records, admin only.
     *
     * @param  string $account
     * @access public
     * @return void
     */
    public function purge(string $account = '')
    {
        if(empty($this->app->user->admin)) return $this->send(array('result' => 'fail', 'message' => $this->lang->oidc->purgeNoPriv));

        $account = trim($account);
        if($account === '')                        return $this->send(array('result' => 'fail', 'message' => $this->lang->oidc->purgeNoAccount));
        if($account === $this->app->user->account) return $this->send(array('result' => 'fail', 'message' => $this->lang->oidc->purgeSelf));

        return $this->send($this->oidc->purgeZenTaoUser($account));
    }

    /**
     * 显示登录错误页。
     * Show the login error page.
     *
     * @param  string $message
     * @access private
     * @return void
     */
    private function showError(string $message)
    {
        $loginLink = $this->createLink('user', 'login', 'local=1');

        ob_start();
        include $this->app->getModulePath('', 'oidc') . 'view' . DIRECTORY_SEPARATOR . 'error.html.php';
        helper::end(ob_get_clean());
    }
}
