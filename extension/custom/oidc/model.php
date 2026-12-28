<?php
/**
 * OneID 单点登录模型。
 * Model of oidc module.
 */
class oidcModel extends model
{
    /**
     * 是否启用了 OneID 单点登录。
     * Whether the OneID single sign-on is enabled.
     *
     * @access public
     * @return bool
     */
    public function isEnabled(): bool
    {
        return !empty($this->config->oidc->enabled);
    }

    /**
     * 获取 OIDC 回调地址，未配置时按当前访问地址自动生成。
     * Get the redirect uri of OIDC.
     *
     * @access public
     * @return string
     */
    public function getRedirectURI(): string
    {
        if(!empty($this->config->oidc->redirectURI)) return $this->config->oidc->redirectURI;
        return common::getSysURL() . helper::createLink('oidc', 'callback');
    }

    /**
     * 生成 OneID 授权地址。
     * Build the OneID authorize url.
     *
     * @param  string $state
     * @access public
     * @return string
     */
    public function buildAuthorizeURL(string $state): string
    {
        $params = array
        (
            'client_id'     => $this->config->oidc->clientID,
            'redirect_uri'  => $this->getRedirectURI(),
            'response_type' => 'code',
            'scope'         => empty($this->config->oidc->scope) ? 'openid profile' : $this->config->oidc->scope,
            'state'         => $state,
        );

        return rtrim($this->config->oidc->baseURL, '/') . '/oidc/authorize?' . http_build_query($params);
    }

    /**
     * 生成 OneID 登出地址，登出后回到禅道本地登录页。
     * Build the OneID logout url.
     *
     * @access public
     * @return string
     */
    public function buildLogoutURL(): string
    {
        $baseURL = rtrim($this->config->oidc->baseURL, '/');
        if(empty($baseURL)) return helper::createLink('user', 'login', 'local=1');

        $params = array
        (
            'client_id'    => $this->config->oidc->clientID,
            'redirect_uri' => common::getSysURL() . helper::createLink('user', 'login', 'local=1'),
        );

        return $baseURL . '/logout?' . http_build_query($params);
    }

    /**
     * 创建一次性的登录 state，同时记录登录成功后的跳转地址。
     * Create a one-time state and remember the url to locate after login.
     *
     * @param  string $redirect
     * @access public
     * @return string
     */
    public function createState(string $redirect): string
    {
        $this->createStateTable();

        $expired = date('Y-m-d H:i:s', time() - (int)$this->config->oidc->stateTTL);
        $this->dao->delete()->from(TABLE_OIDC_STATE)->where('createdDate')->lt($expired)->exec();

        $state = bin2hex(random_bytes(16));
        $this->dao->insert(TABLE_OIDC_STATE)->data(array('state' => $state, 'redirect' => $redirect, 'createdDate' => date('Y-m-d H:i:s')))->exec();
        if(dao::isError()) return '';

        return $state;
    }

    /**
     * 校验并销毁登录 state，返回登录成功后的跳转地址，校验失败返回 false。
     * Verify and destroy the state, return the redirect url or false.
     *
     * @param  string $state
     * @access public
     * @return string|bool
     */
    public function consumeState(string $state): string|bool
    {
        if(!preg_match('/^[a-f0-9]{32}$/', $state)) return false;

        $record = $this->dao->select('*')->from(TABLE_OIDC_STATE)->where('state')->eq($state)->fetch();
        if(empty($record)) return false;

        $this->dao->delete()->from(TABLE_OIDC_STATE)->where('state')->eq($state)->exec();
        if(strtotime($record->createdDate) + (int)$this->config->oidc->stateTTL < time()) return false;

        return (string)$record->redirect;
    }

    /**
     * 用授权码换取 OneID 用户信息。
     * Exchange the authorization code for the OneID user.
     *
     * @param  string $code
     * @access public
     * @return array
     */
    public function exchangeCode(string $code): array
    {
        $options = array(CURLOPT_CONNECTTIMEOUT => 10, CURLOPT_TIMEOUT => 10);
        $data    = array
        (
            'grant_type'    => 'authorization_code',
            'code'          => $code,
            'redirect_uri'  => $this->getRedirectURI(),
            'client_id'     => $this->config->oidc->clientID,
            'client_secret' => $this->config->oidc->clientSecret,
        );

        $token = json_decode((string)common::http(rtrim($this->config->oidc->baseURL, '/') . '/oidc/token', $data, $options, array(), 'data', 'POST', 10));
        if(!is_object($token)) return array('result' => 'fail', 'message' => $this->lang->oidc->tokenError);
        if(!empty($token->error)) return array('result' => 'fail', 'message' => sprintf($this->lang->oidc->tokenMessage, $token->error));
        if(empty($token->access_token)) return array('result' => 'fail', 'message' => $this->lang->oidc->tokenError);

        $headers = array('Authorization: Bearer ' . $token->access_token);
        $info    = json_decode((string)common::http(rtrim($this->config->oidc->baseURL, '/') . '/oidc/user', null, $options, $headers, 'data', 'GET', 10));
        if(empty($info) || !is_object($info)) return array('result' => 'fail', 'message' => $this->lang->oidc->userError);

        /* 用户信息有平铺和嵌套 data 两种返回形态，两种都读取；data 为数组时先转成对象，避免回调页 fatal 空白。 */
        /* The user info may be flat or nested in data, read both; cast array data to object to avoid a blank callback page. */
        $source = $info;
        if(empty($source->username) && !empty($info->data))
        {
            $data = is_array($info->data) ? (object)$info->data : $info->data;
            if(is_object($data)) $source = $data;
        }
        $username = !empty($source->username) ? $source->username : (!empty($source->preferred_username) ? $source->preferred_username : '');
        if(empty($username)) return array('result' => 'fail', 'message' => $this->lang->oidc->userError);

        $githubUsername = $this->extractGithubUsername($source);
        if($githubUsername === '' && !empty($info->data) && $info->data !== $source) $githubUsername = $this->extractGithubUsername($info->data);

        return array('result' => 'success', 'username' => (string)$username, 'email' => !empty($source->email) ? (string)$source->email : '', 'githubUsername' => $githubUsername);
    }

    /**
     * 从用户信息中提取 OneID 关联的 GitHub 账号用户名，兼容 identities 的多种结构。
     * Extract the GitHub account username linked to the OneID account.
     *
     * @param  object $source
     * @access public
     * @return string
     */
    public function extractGithubUsername(object $source): string
    {
        /* 平铺字段直接提供的情况。Flat fields on the user info. */
        foreach(array('github_username', 'githubUsername', 'githubLogin', 'github') as $field)
        {
            if(!empty($source->$field) && is_string($source->$field)) return (string)$source->$field;
        }

        if(empty($source->identities)) return '';
        $identities = is_array($source->identities) ? $source->identities : (is_object($source->identities) ? array($source->identities) : array());

        foreach($identities as $identity)
        {
            if(!is_object($identity)) continue;
            if(empty($identity->provider) || stripos((string)$identity->provider, 'github') === false) continue;

            /* 身份提供方原始信息里的用户名，GitHub 的用户名字段是 login。 */
            foreach(array('userInfoInIdp', 'userInfo', 'profile') as $key)
            {
                if(empty($identity->$key) || !is_object($identity->$key)) continue;
                foreach(array('login', 'username', 'preferred_username', 'nickname') as $field)
                {
                    if(!empty($identity->$key->$field)) return (string)$identity->$key->$field;
                }
            }
            foreach(array('username', 'login', 'nickname') as $field)
            {
                if(!empty($identity->$field)) return (string)$identity->$field;
            }
        }

        return '';
    }

    /**
     * 查找 OneID 账号对应的禅道用户，先按用户名后按邮箱匹配，找不到返回 false。
     * Find the ZenTao user mapped to the OneID account.
     *
     * @param  string $username
     * @param  string $email
     * @access public
     * @return object|bool
     */
    public function getZenTaoUser(string $username, string $email = ''): object|bool
    {
        foreach(array(strtolower(trim($username)), $this->sanitizeAccount($username)) as $account)
        {
            if(!validater::checkAccount($account)) continue;
            $user = $this->dao->select('*')->from(TABLE_USER)->where('account')->eq($account)->andWhere('deleted')->eq('0')->fetch();
            if($user) return $user;
        }

        if(!empty($email)) return $this->dao->select('*')->from(TABLE_USER)->where('email')->eq($email)->andWhere('deleted')->eq('0')->fetch();

        return false;
    }

    /**
     * 同步 OneID 绑定的 GitHub 用户名到禅道账号的 github_id 字段，返回更新后的用户对象。
     * Sync the GitHub username bound to OneID into the github_id field, return the updated user.
     *
     * @param  object $user
     * @param  string $githubUsername
     * @access public
     * @return object
     */
    public function syncGithubID(object $user, string $githubUsername): object
    {
        $githubUsername = trim($githubUsername);
        if($githubUsername === '') return $user;

        /* 字段未变更时不写库；列不存在（db 脚本未执行）时保持原值不阻塞登录。 */
        /* Skip when unchanged; keep the original value without blocking login if the column is missing. */
        if(isset($user->github_id) && $user->github_id === $githubUsername) return $user;

        $this->dao->update(TABLE_USER)->set('github_id')->eq($githubUsername)->where('id')->eq($user->id)->exec();
        if(!dao::isError()) $user->github_id = $githubUsername;

        return $user;
    }

    /**
     * 把外部用户名（如 GitHub 用户名）转换成合法的禅道账号名，连字符等非法字符转为下划线。
     * Sanitize an external username to a valid ZenTao account name.
     *
     * @param  string $username
     * @access public
     * @return string
     */
    public function sanitizeAccount(string $username): string
    {
        $account = strtolower(trim($username));
        $account = (string)preg_replace('/[^a-z0-9_.]/', '_', $account);
        return str_pad($account, 3, '_');
    }

    /**
     * 自动创建账号时使用的统一默认密码，未配置时使用 Huawei@123。
     * The unified default password of the auto created account.
     *
     * @access public
     * @return string
     */
    public function getDefaultPassword(): string
    {
        if(!empty($this->config->oidc->defaultPassword)) return (string)$this->config->oidc->defaultPassword;
        return 'Huawei@123';
    }

    /**
     * 为 OneID 用户自动创建禅道账号，密码使用统一默认密码，性别默认男，加入默认分组。
     * Create a ZenTao account for the OneID user automatically.
     *
     * @param  string $username
     * @param  string $email
     * @access public
     * @return object|bool
     */
    public function createZenTaoUser(string $username, string $email = ''): object|bool
    {
        if(empty($this->config->oidc->autoCreate)) return false;

        $account = $this->sanitizeAccount($username);
        if(!validater::checkAccount($account)) return false;

        /* 并发回调或管理员已手工建号时直接复用。Reuse the account if it already exists. */
        $exists = $this->dao->select('*')->from(TABLE_USER)->where('account')->eq($account)->andWhere('deleted')->eq('0')->fetch();
        if($exists) return $exists;

        /* 禅道删除用户是软删除，account 唯一索引仍被占用，直接插入会报重复键错误；此时恢复原账号，保留用户 id 与历史数据关联。 */
        /* ZenTao deletion only sets deleted=1 and the unique account key stays occupied, so restore the account instead of inserting. */
        $deleted = $this->dao->select('*')->from(TABLE_USER)->where('account')->eq($account)->andWhere('deleted')->eq('1')->fetch();
        if($deleted) return $this->restoreZenTaoUser($deleted, $email);

        $user = new stdclass();
        $user->account  = $account;
        $user->password = md5($this->getDefaultPassword());
        $user->realname = $username === '' ? $account : $username;
        $user->email    = $email;
        $user->gender   = 'm';
        $user->join     = date(DT_DATE1);

        $this->dao->insert(TABLE_USER)->data($user)->exec();
        if(dao::isError()) return false;

        $userID = $this->dao->lastInsertID();

        $group = (int)$this->config->oidc->defaultGroup;
        if($group > 0) $this->loadModel('user')->createUserGroup(array($group), $account);
        $this->loadModel('action')->create('user', $userID, 'Created');

        return $this->dao->select('*')->from(TABLE_USER)->where('id')->eq($userID)->fetch();
    }

    /**
     * 恢复被删除的禅道账号：重置删除标记与随机密码，回写邮箱，重新加入默认分组。
     * Restore a deleted ZenTao account: undelete it, reset the password, backfill the email and rejoin the default group.
     *
     * @param  object $deleted
     * @param  string $email
     * @access public
     * @return object|bool
     */
    public function restoreZenTaoUser(object $deleted, string $email = ''): object|bool
    {
        $user = new stdclass();
        $user->deleted  = '0';
        $user->password = md5(bin2hex(random_bytes(16)));
        $user->fails    = 0;
        if(!empty($email)) $user->email = $email;

        $this->dao->update(TABLE_USER)->data($user)->where('id')->eq($deleted->id)->exec();
        if(dao::isError()) return false;

        $group = (int)$this->config->oidc->defaultGroup;
        if($group > 0) $this->loadModel('user')->createUserGroup(array($group), $deleted->account);
        $this->loadModel('action')->create('user', $deleted->id, 'Edited');

        return $this->dao->select('*')->from(TABLE_USER)->where('id')->eq($deleted->id)->fetch();
    }

    /**
     * 物理删除 OneID 账号及其关联数据，用于账号离职等场景的彻底清理。
     * Physically delete a OneID account and its related records.
     *
     * @param  string $account
     * @access public
     * @return array
     */
    public function purgeZenTaoUser(string $account): array
    {
        $account = trim($account);
        if($account === '') return array('result' => 'fail', 'message' => sprintf($this->lang->oidc->purgeNotFound, $account));

        $user = $this->dao->select('id,account,deleted')->from(TABLE_USER)->where('account')->eq($account)->fetch();
        if(empty($user)) return array('result' => 'fail', 'message' => sprintf($this->lang->oidc->purgeNotFound, $account));

        $admins = $this->dao->select('admins')->from(TABLE_COMPANY)->fetch('admins');
        if(!empty($admins) && in_array($account, explode(',', $admins))) return array('result' => 'fail', 'message' => sprintf($this->lang->oidc->purgeAdmin, $account));

        /* 账号配置类关联数据一并清理，工时、待办等业务记录保留。 */
        /* Clean the account related records, keep the business records such as effort and todo. */
        $tables = array(TABLE_USERGROUP, TABLE_TEAM, TABLE_USERCONTACT, TABLE_USERQUERY, TABLE_USERTPL, TABLE_USERVIEW, TABLE_EXTUSER, TABLE_OAUTH, TABLE_ACL, TABLE_BLOCK, TABLE_MARK, TABLE_AI_USERAGENT, TABLE_PROJECTADMIN);
        foreach($tables as $table) $this->dao->delete()->from($table)->where('account')->eq($account)->exec();

        $this->dao->delete()->from(TABLE_USER)->where('account')->eq($account)->exec();
        if(dao::isError()) return array('result' => 'fail', 'message' => implode(' ', dao::getError()));

        return array('result' => 'success', 'message' => sprintf($this->lang->oidc->purgeSuccess, $account), 'account' => $account, 'wasDeleted' => $user->deleted == '1');
    }

    /**
     * 校验登录成功后的跳转地址，只允许跳转到站内地址，防止开放重定向。
     * Check the redirect url, only the site url is allowed.
     *
     * @param  string $referer
     * @access public
     * @return string
     */
    public function checkRedirect(string $referer): string
    {
        $decoded = helper::safe64Decode(trim($referer));
        if(empty($decoded) || strpos($decoded, '//') === 0 || strpos($decoded, $this->config->webRoot) !== 0) return $this->config->webRoot;

        return (string)$decoded;
    }

    /**
     * state 表不存在时自动创建，保证首次使用即可登录。
     * Create the state table when it does not exist.
     *
     * @access protected
     * @return void
     */
    protected function createStateTable(): void
    {
        $this->dao->exec("CREATE TABLE IF NOT EXISTS " . TABLE_OIDC_STATE . " (`state` char(64) NOT NULL, `redirect` varchar(255) NOT NULL DEFAULT '', `createdDate` datetime DEFAULT NULL, PRIMARY KEY (`state`), KEY `createdDate` (`createdDate`)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    }
}
