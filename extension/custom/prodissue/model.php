<?php
/**
 * 现网问题模块模型。
 * Model of prodissue module.
 */
class prodissueModel extends model
{
    /**
     * 禅道账号缓存（小写账号 => 账号），用于 GitHub 账号映射。
     * Cache of ZenTao accounts for mapping GitHub logins.
     */
    public $accounts = null;

    /**
     * 最近一次 GitHub 请求的诊断信息（不包含 token）。
     * Last GitHub request diagnostic info without token.
     */
    public $githubLastRequest = null;

    /**
     * 获取现网问题列表。
     * Get production issue list.
     *
     * @param  int    $projectID
     * @param  string $status
     * @param  string $keyword
     * @param  string $orderBy
     * @param  object $pager
     * @access public
     * @return array
     */
    public function getList($projectID = 0, $status = 'all', $keyword = '', $orderBy = 'foundDate_desc,id_desc', $pager = null, $severity = 'all', $owner = 'all')
    {
        $issues = $this->dao->select('*')->from(TABLE_PROD_ISSUE)
            ->where('deleted')->eq('0')
            ->beginIF($projectID)->andWhere('project')->eq($projectID)->fi()
            ->beginIF($status != 'all')->andWhere('status')->in(explode(',', $status))->fi()
            ->beginIF($severity != 'all')->andWhere('severity')->in(explode(',', $severity))->fi()
            ->beginIF($owner != 'all')->andWhere('owner')->in(explode(',', $owner))->fi()
            ->beginIF($keyword !== '')->andWhere('title')->like('%' . $keyword . '%')->fi()
            ->orderBy($orderBy)
            ->page($pager)
            ->fetchAll();

        return $this->processIssues($issues);
    }

    /**
     * 统计现网问题数量。
     * Count production issues.
     *
     * @param  int    $projectID
     * @param  string $status
     * @param  string $keyword
     * @access public
     * @return int
     */
    public function getCount($projectID = 0, $status = 'all', $keyword = '', $severity = 'all', $owner = 'all')
    {
        return (int)$this->dao->select('COUNT(1) AS count')->from(TABLE_PROD_ISSUE)
            ->where('deleted')->eq('0')
            ->beginIF($projectID)->andWhere('project')->eq($projectID)->fi()
            ->beginIF($status != 'all')->andWhere('status')->in(explode(',', $status))->fi()
            ->beginIF($severity != 'all')->andWhere('severity')->in(explode(',', $severity))->fi()
            ->beginIF($owner != 'all')->andWhere('owner')->in(explode(',', $owner))->fi()
            ->beginIF($keyword !== '')->andWhere('title')->like('%' . $keyword . '%')->fi()
            ->fetch('count');
    }

    /**
     * 归一化列表页表头筛选值，返回逗号字符串和选中数组。
     * Normalize column filter values, return comma string and selected array.
     *
     * @param  string $value
     * @param  array  $allowed  为空数组时不做白名单限制，仅做长度限制。
     * @access public
     * @return array  [string $normalized, array $selected]
     */
    public function normalizeListFilter($value, $allowed = array())
    {
        $selected = array();
        foreach(explode(',', (string)$value) as $item)
        {
            $item = trim($item);
            if($item === '' or $item === 'all') continue;
            if($allowed and !in_array($item, $allowed, true)) continue;
            $selected[] = $this->cutString($item, 30);
        }

        $selected = array_values(array_unique($selected));
        return array(empty($selected) ? 'all' : implode(',', $selected), $selected);
    }

    /**
     * 获取现网问题负责人筛选项，优先显示禅道真实姓名，未匹配时显示原账号。
     * Get owner filter options of production issues.
     *
     * @param  int $projectID
     * @access public
     * @return array
     */
    public function getOwnerPairs($projectID = 0)
    {
        $owners = $this->dao->select('owner')->from(TABLE_PROD_ISSUE)
            ->where('deleted')->eq('0')
            ->beginIF($projectID)->andWhere('project')->eq($projectID)->fi()
            ->andWhere('owner')->ne('')
            ->groupBy('owner')
            ->fetchPairs('owner', 'owner');

        $users = $this->loadModel('user')->getPairs('noempty|nodeleted|noletter');
        $pairs = array();
        foreach($owners as $account) $pairs[$account] = isset($users[$account]) ? $users[$account] : $account;
        asort($pairs);

        return $pairs;
    }

    /**
     * 通过 ID 获取现网问题。
     * Get a production issue by id.
     *
     * @param  int $issueID
     * @access public
     * @return object|false
     */
    public function getByID($issueID)
    {
        $issue = $this->dao->select('*')->from(TABLE_PROD_ISSUE)
            ->where('id')->eq((int)$issueID)
            ->andWhere('deleted')->eq('0')
            ->fetch();

        if(!$issue) return false;

        $issues = $this->processIssues(array($issue));
        return reset($issues);
    }

    /**
     * 补充项目名称、人员姓名。
     * Append project and user names.
     *
     * @param  array $issues
     * @access public
     * @return array
     */
    public function processIssues($issues)
    {
        if(empty($issues)) return array();

        $projects = $this->loadModel('project')->getPairs(false, '');
        $users    = $this->loadModel('user')->getPairs('noempty|nodeleted|noletter');

        foreach($issues as $issue)
        {
            $issue->projectName   = isset($projects[$issue->project]) ? $projects[$issue->project] : '';
            $issue->foundByName   = isset($users[$issue->foundBy]) ? $users[$issue->foundBy] : $issue->foundBy;
            $issue->ownerName     = isset($users[$issue->owner]) ? $users[$issue->owner] : $issue->owner;
            $issue->createdByName = isset($users[$issue->createdBy]) ? $users[$issue->createdBy] : $issue->createdBy;
            $issue->duration      = $this->getDuration($issue);
        }

        return $issues;
    }

    /**
     * 计算现网问题的持续时间。
     * Get the duration in days between the found date and today.
     * 只有状态不是“已解决”或“已关闭”的问题才计算持续时间，其余返回 null。
     *
     * @param  object $issue
     * @access public
     * @return int|null
     */
    public function getDuration($issue)
    {
        if(in_array($issue->status, array('resolved', 'closed'))) return null;
        if(empty($issue->foundDate) or helper::isZeroDate($issue->foundDate)) return null;

        return max(0, helper::diffDate(date('Y-m-d'), $issue->foundDate));
    }

    /**
     * 获取需要发送超期提醒的现网问题。
     * Get production issues whose duration reaches the given days and are not resolved or closed.
     *
     * @param  int $days
     * @access public
     * @return array
     */
    public function getOverdueList($days = 3)
    {
        $deadline = date('Y-m-d', strtotime('-' . (int)$days . ' days'));

        $issues = $this->dao->select('*')->from(TABLE_PROD_ISSUE)
            ->where('deleted')->eq('0')
            ->andWhere('status')->notin(array('resolved', 'closed'))
            ->andWhere('foundDate')->ne('0000-00-00')
            ->andWhere('foundDate')->le($deadline)
            ->orderBy('foundDate_asc')
            ->fetchAll();

        return $this->processIssues($issues);
    }

    /**
     * 向负责人发送超期提醒邮件。
     * Send overdue reminder mails to the owners. One mail per issue per day at most.
     *
     * @param  int $days
     * @access public
     * @return string
     */
    public function remind($days = 3)
    {
        $days   = (int)$days;
        $issues = $this->getOverdueList($days);
        if(empty($issues)) return sprintf($this->lang->prodissue->remindNoData, $days);

        $mail    = $this->loadModel('mail');
        $users   = $this->loadModel('user')->getRealNameAndEmails(array_unique(array_column($issues, 'owner')));
        $sent    = 0;
        $skipped = 0;
        foreach($issues as $issue)
        {
            if($this->remindedToday($issue->id)) continue;

            $email = isset($users[$issue->owner]) ? $users[$issue->owner]->email : '';
            if($email == '')
            {
                $skipped ++;
                continue;
            }

            $subject = sprintf($this->lang->prodissue->remindSubject, $issue->title, $issue->duration);
            $result  = $mail->send($issue->owner, $subject, $this->buildRemindBody($issue));
            if($result === false)
            {
                $skipped ++;
                continue;
            }

            /* 记录提醒操作，用于当天去重和操作历史追溯。 */
            $this->loadModel('action')->create('prodissue', $issue->id, 'reminded', '', (string)$issue->duration);
            $sent ++;
        }

        return sprintf($this->lang->prodissue->remindResult, $days, $sent, $skipped);
    }

    /**
     * 判断现网问题当天是否已经发送过提醒邮件。
     * Check whether the reminder mail has been sent today.
     *
     * @param  int $issueID
     * @access public
     * @return bool
     */
    public function remindedToday($issueID)
    {
        $date = $this->dao->select('date')->from(TABLE_ACTION)
            ->where('objectType')->eq('prodissue')
            ->andWhere('objectID')->eq((int)$issueID)
            ->andWhere('action')->eq('reminded')
            ->orderBy('date_desc')
            ->limit(1)
            ->fetch('date');

        return !empty($date) && substr($date, 0, 10) == date('Y-m-d');
    }

    /**
     * 组装超期提醒邮件正文。
     * Build the body of the reminder mail.
     *
     * @param  object $issue
     * @access public
     * @return string
     */
    public function buildRemindBody($issue)
    {
        $url   = common::getSysURL() . helper::createLink('prodissue', 'view', "issueID={$issue->id}");
        $lang  = $this->lang->prodissue;
        $body  = '<p>' . sprintf($lang->remindBody, $issue->duration, zget($lang->statusList, $issue->status, $issue->status)) . '</p>';
        $body .= '<table border="1" cellspacing="0" cellpadding="6" style="border-collapse:collapse;">';
        $rows  = array(
            'id'         => $issue->id,
            'title'      => $issue->title,
            'project'    => $issue->projectName,
            'severity'   => zget($lang->severityList, $issue->severity, $issue->severity),
            'status'     => zget($lang->statusList, $issue->status, $issue->status),
            'foundDate'  => $issue->foundDate,
            'duration'   => $issue->duration . $lang->durationUnit,
            'owner'      => $issue->ownerName,
        );
        foreach($rows as $field => $value)
        {
            $body .= '<tr><th align="left">' . $lang->$field . '</th><td>' . htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8') . '</td></tr>';
        }
        $body .= '</table>';
        $body .= '<p>' . html::a($url, $lang->remindLink) . '</p>';

        return $body;
    }

    /**
     * 从 GitHub 同步带指定标签的 issue 到现网问题。
     * Sync GitHub issues with the configured label into production issues.
     *
     * @access public
     * @return string
     */
    public function syncGitHub()
    {
        $config = $this->config->prodissue->github;
        if(empty($config->repos))     return $this->lang->prodissue->githubNoRepo;
        if(empty($config->projectID)) return $this->lang->prodissue->githubNoProject;

        /* 读取 GitHub Projects 的状态必须使用 Token，配置了项目却缺少 Token 时直接报错，避免回填出错误的状态。 */
        $useProject = !empty($config->projectOwner) && !empty($config->projectNumber);
        if($useProject && empty($config->token)) return $this->lang->prodissue->githubNoToken;

        $this->log('sync.start', 'sync github issues', array('repos' => $config->repos, 'label' => $config->label));

        $statuses = $useProject ? $this->getGitHubProjectStatuses() : array();
        $created  = 0;
        $updated  = 0;
        $skipped  = 0;
        $failed   = 0;
        foreach($config->repos as $repo)
        {
            foreach($this->getGitHubIssues($this->normalizeGitHubRepo($repo)) as $issue)
            {
                $result = $this->saveGitHubIssue($issue, $statuses, !$useProject);
                if($result == 'created') $created ++;
                if($result == 'updated') $updated ++;
                if($result == 'skipped') $skipped ++;
                if($result == 'failed')  $failed  ++;
            }
        }

        $summary = sprintf($this->lang->prodissue->githubSyncResult, $created, $updated, $skipped, $failed);
        $this->log('sync.finish', $summary, array('created' => $created, 'updated' => $updated, 'skipped' => $skipped, 'failed' => $failed));

        return $summary;
    }

    /**
     * 临时诊断 GitHub 同步配置，返回不敏感的信息用于定位 401/404/网络问题。
     * Temporary diagnostic for GitHub sync, returns non-sensitive info to locate 401/404/network errors.
     *
     * @access public
     * @return array
     */
    public function diagnoseGitHub()
    {
        $config = $this->config->prodissue->github;
        $result = array(
            'api'        => $config->api,
            'label'      => $config->label,
            'projectID'  => (int)$config->projectID,
            'useProject' => !empty($config->projectOwner) && !empty($config->projectNumber),
            'hasToken'   => trim((string)$config->token) !== '',
            'repos'      => array()
        );

        if(empty($config->repos))
        {
            $result['error'] = 'empty repos';
            return $result;
        }

        foreach($config->repos as $repoConfig)
        {
            $repo = $this->normalizeGitHubRepo($repoConfig);
            $item = array('repo' => $repo);

            $repoUrl  = rtrim($config->api, '/') . "/repos/{$repo}";
            $repoInfo = $this->requestGitHub($repoUrl);
            $item['repo_http'] = isset($this->githubLastRequest['code']) ? $this->githubLastRequest['code'] : 0;
            if($repoInfo === false)
            {
                $item['error'] = isset($this->githubLastRequest['message']) && $this->githubLastRequest['message'] !== '' ? $this->githubLastRequest['message'] : 'request failed';
                $result['repos'][] = $item;
                continue;
            }
            if(is_object($repoInfo) && !empty($repoInfo->message)) $item['repo_message'] = $repoInfo->message;

            $issuesUrl = rtrim($config->api, '/') . "/repos/{$repo}/issues?labels=" . urlencode($config->label) . "&state=all&per_page=5&page=1";
            $list      = $this->requestGitHub($issuesUrl);
            $item['issues_http'] = isset($this->githubLastRequest['code']) ? $this->githubLastRequest['code'] : 0;
            if($list === false)
            {
                $item['error'] = isset($this->githubLastRequest['message']) && $this->githubLastRequest['message'] !== '' ? $this->githubLastRequest['message'] : 'request failed';
            }
            elseif(is_object($list) && !empty($list->message))
            {
                $item['error'] = $list->message;
            }
            elseif(is_array($list))
            {
                $count = 0;
                $first = '';
                foreach($list as $issue)
                {
                    if(isset($issue->pull_request)) continue;
                    $count ++;
                    if($first === '') $first = $this->getGitHubIssueKey($issue);
                }
                $item['bug_issues_sample'] = $count;
                $item['first_issue']       = $first;
            }
            else
            {
                $item['error'] = 'unexpected response';
            }

            $result['repos'][] = $item;
        }

        if($result['useProject'])
        {
            $statuses = $this->getGitHubProjectStatuses();
            $result['project_statuses'] = count($statuses);
            if(!$statuses && isset($this->githubLastRequest['message']) && $this->githubLastRequest['message'] !== '') $result['project_error'] = $this->githubLastRequest['message'];
        }

        return $result;
    }

    /**
     * 将仓库配置归一化为 owner/repo，同时兼容直接填写仓库 issues 地址。
     * Normalize the repository config to owner/repo, also accept the issues url.
     *
     * @param  string $repo
     * @access public
     * @return string
     */
    public function normalizeGitHubRepo($repo)
    {
        $repo = trim((string)$repo);
        $repo = preg_replace('#^https?://[^/]+/#', '', $repo);
        $repo = preg_replace('#/issues.*$#', '', $repo);

        return trim($repo, '/');
    }

    /**
     * 获取指定仓库中带配置标签的 issue。
     * Get issues with the configured label of a repository.
     *
     * @param  string $repo 形如 owner/repo
     * @access public
     * @return array
     */
    public function getGitHubIssues($repo)
    {
        $config = $this->config->prodissue->github;
        $issues = array();
        for($page = 1; $page <= 10; $page ++)
        {
            $url  = rtrim($config->api, '/') . "/repos/{$repo}/issues?labels=" . urlencode($config->label) . "&state=all&per_page=100&page={$page}&sort=created&direction=desc";
            $list = $this->requestGitHub($url);
            if(!is_array($list)) break;

            foreach($list as $issue)
            {
                /* issue 列表接口会把 PR 也返回，这里只保留真正的 issue。 */
                if(isset($issue->pull_request)) continue;
                $issues[] = $issue;
            }

            if(count($list) < 100) break;
        }

        return $issues;
    }

    /**
     * 获取 GitHub Projects 中每个 issue 的状态值。
     * Get the status value of each issue in the GitHub project.
     *
     * @access public
     * @return array issue 地址 => 状态名称
     */
    public function getGitHubProjectStatuses()
    {
        $config = $this->config->prodissue->github;
        $query  = 'query($owner: String!, $number: Int!, $cursor: String) {
  organization(login: $owner) { projectV2(number: $number) { ...ProjectItems } }
  user(login: $owner) { projectV2(number: $number) { ...ProjectItems } }
}
fragment ProjectItems on ProjectV2 {
  items(first: 100, after: $cursor) {
    pageInfo { hasNextPage endCursor }
    nodes {
      content { ... on Issue { url } }
      fieldValues(first: 50) {
        nodes {
          ... on ProjectV2ItemFieldSingleSelectValue {
            name
            field { ... on ProjectV2SingleSelectField { name } }
          }
        }
      }
    }
  }
}';

        $statuses = array();
        $cursor   = null;
        for($page = 1; $page <= 20; $page ++)
        {
            $variables = array('owner' => $config->projectOwner, 'number' => (int)$config->projectNumber, 'cursor' => $cursor);
            $response  = $this->requestGitHub($this->getGitHubGraphQLUrl(), array('query' => $query, 'variables' => $variables));
            if(!is_object($response)) break;

            if(!empty($response->errors))
            {
                $this->log('sync.graphql.error', 'query github project failed', $response->errors);
                break;
            }

            $project = null;
            if(isset($response->data->organization->projectV2)) $project = $response->data->organization->projectV2;
            if(isset($response->data->user->projectV2))         $project = $response->data->user->projectV2;
            if(empty($project->items->nodes)) break;

            foreach($project->items->nodes as $node)
            {
                $url = isset($node->content->url) ? $node->content->url : '';
                if(empty($url) or empty($node->fieldValues->nodes)) continue;

                foreach($node->fieldValues->nodes as $value)
                {
                    if(empty($value->name) or empty($value->field->name)) continue;
                    if(strtolower($value->field->name) != strtolower($config->statusField)) continue;

                    $statuses[$url] = $value->name;
                    break;
                }
            }

            if(empty($project->items->pageInfo->hasNextPage)) break;
            $cursor = $project->items->pageInfo->endCursor;
        }

        return $statuses;
    }

    /**
     * 将一条 GitHub issue 回填到现网问题（不存在则新增，存在则更新）。
     * Save a GitHub issue as a production issue.
     *
     * @param  object $issue
     * @param  array  $statuses      issue 地址 => 状态名称
     * @param  bool   $allowFallback 看板状态取不到时是否按 issue 开关状态回填
     * @access public
     * @return string created|updated|skipped|failed
     */
    public function saveGitHubIssue($issue, $statuses = array(), $allowFallback = true)
    {
        if(empty($issue->html_url) or empty($issue->title)) return 'skipped';

        $config   = $this->config->prodissue->github;
        $url      = (string)$issue->html_url;
        $issueKey = $this->cutString($this->getGitHubIssueKey($issue), 100);
        $status   = $this->getGitHubStatus($issue, $statuses, $allowFallback);
        $title    = $this->cutString((string)$issue->title, 255);
        $author   = isset($issue->user->login) ? (string)$issue->user->login : '';
        $foundBy  = $this->mapGitHubUser($author);
        $foundDate = !empty($issue->created_at) ? date('Y-m-d', strtotime($issue->created_at)) : date('Y-m-d');

        $owner = '';
        if(!empty($issue->assignees) and is_array($issue->assignees))
        {
            $assignee = reset($issue->assignees);
            if(isset($assignee->login))
            {
                $owner = $this->mapGitHubUser($assignee->login);
                /* 映射不到禅道账号时存 GitHub 用户名原文，与 foundBy 的兜底逻辑保持一致。 */
                if($owner === '') $owner = $this->cutString((string)$assignee->login, 30);
            }
        }

        $exist = $this->dao->select('*')->from(TABLE_PROD_ISSUE)
            ->where('issue')->eq($issueKey)
            ->andWhere('deleted')->eq('0')
            ->fetch();

        if(!$exist)
        {
            $data = new stdclass();
            $data->project     = (int)$config->projectID;
            $data->title       = $title;
            $data->severity    = 'normal';
            $data->status      = $status !== '' ? $status : $this->getStateStatus($issue);
            $data->foundDate   = $foundDate;
            $data->issue       = $issueKey;
            $data->foundBy     = $foundBy !== '' ? $foundBy : $this->cutString($author, 30);
            $data->environment = '';
            $data->rootCause   = '';
            $data->solution    = '';
            $data->prevention  = '';
            $data->owner       = $owner;
            $data->linkBug     = 0;
            $data->createdBy   = (string)$config->importer;
            $data->createdDate = helper::now();

            $issueID = $this->create($data);
            if(!$issueID)
            {
                $this->log('sync.create.fail', 'create prodissue failed', array('url' => $url, 'error' => dao::getError()));
                return 'failed';
            }

            $this->loadModel('action')->create('prodissue', $issueID, 'opened');
            return 'created';
        }

        $changes = array();
        if($status !== '' and $exist->status != $status) $changes['status'] = $status;
        if($exist->title != $title)   $changes['title']  = $title;
        if($owner !== '' and $exist->owner != $owner) $changes['owner'] = $owner;
        if(empty($changes)) return 'skipped';

        $changes['editedBy']   = (string)$config->importer;
        $changes['editedDate'] = helper::now();

        $this->dao->update(TABLE_PROD_ISSUE)->data($changes)->where('id')->eq($exist->id)->exec();
        if(dao::isError())
        {
            $this->log('sync.update.fail', 'update prodissue failed', array('url' => $url, 'error' => dao::getError()));
            return 'failed';
        }

        $this->loadModel('action')->create('prodissue', $exist->id, 'edited');
        return 'updated';
    }

    /**
     * 获取 issue 在现网问题中的唯一标识，形如 owner/repo#123。
     * Get the unique key of an issue, like owner/repo#123.
     *
     * @param  object $issue
     * @access public
     * @return string
     */
    public function getGitHubIssueKey($issue)
    {
        $number = isset($issue->number) ? (int)$issue->number : 0;
        $repo   = '';
        if(!empty($issue->repository_url))
        {
            $position = strpos($issue->repository_url, '/repos/');
            $repo     = $position === false ? '' : substr($issue->repository_url, $position + 7);
        }

        if($repo === '' and !empty($issue->html_url))
        {
            $parts = explode('/', trim((string)parse_url($issue->html_url, PHP_URL_PATH), '/'));
            if(count($parts) >= 2) $repo = $parts[0] . '/' . $parts[1];
        }

        if($repo !== '' and $number > 0) return $repo . '#' . $number;

        return isset($issue->html_url) ? (string)$issue->html_url : '';
    }

    /**
     * 计算 GitHub issue 对应的禅道状态。
     * Get the ZenTao status of a GitHub issue.
     *
     * @param  object $issue
     * @param  array  $statuses      issue 地址 => 状态名称
     * @param  bool   $allowFallback 看板状态取不到时是否按 issue 开关状态回填
     * @access public
     * @return string 取不到看板状态且不允许回填时返回空字符串
     */
    public function getGitHubStatus($issue, $statuses = array(), $allowFallback = true)
    {
        $url    = isset($issue->html_url) ? $issue->html_url : '';
        $status = isset($statuses[$url]) ? $statuses[$url] : '';

        if($status !== '')
        {
            $map = array();
            foreach($this->config->prodissue->github->statusMap as $name => $value) $map[$this->normalizeStatus($name)] = $value;

            $key = $this->normalizeStatus($status);
            if($key !== '' and isset($map[$key])) return $map[$key];

            $this->log('sync.status.unknown', 'unknown project status', array('url' => $url, 'status' => $status));
        }

        /* 未启用看板状态时按 issue 开关状态回填；启用了看板却取不到时返回空，由调用方保留已有状态。 */
        if(!$allowFallback) return '';

        return $this->getStateStatus($issue);
    }

    /**
     * 按 issue 的开关状态计算禅道状态。
     * Get the ZenTao status by the issue state.
     *
     * @param  object $issue
     * @access public
     * @return string
     */
    public function getStateStatus($issue)
    {
        return (isset($issue->state) and $issue->state == 'closed') ? 'resolved' : 'open';
    }

    /**
     * 归一化状态名称，忽略大小写、空格、下划线和连字符。
     * Normalize the status name.
     *
     * @param  string $name
     * @access public
     * @return string
     */
    public function normalizeStatus($name)
    {
        return strtolower(preg_replace('/[\s_\-]+/', '', (string)$name));
    }

    /**
     * 将 GitHub 账号映射为禅道账号：先查映射表，再按同名匹配。
     * Map a GitHub login to a ZenTao account.
     *
     * @param  string $login
     * @access public
     * @return string
     */
    public function mapGitHubUser($login)
    {
        $login = strtolower(trim((string)$login));
        if($login === '') return '';

        foreach($this->config->prodissue->github->userMap as $gitHubLogin => $account)
        {
            if(strtolower($gitHubLogin) == $login) return (string)$account;
        }

        if($this->accounts === null)
        {
            $this->accounts = array();
            foreach($this->loadModel('user')->getPairs('noempty|nodeleted|noletter') as $account => $realName)
            {
                $this->accounts[strtolower($account)] = (string)$account;
            }
        }

        return isset($this->accounts[$login]) ? $this->accounts[$login] : '';
    }

    /**
     * 获取 GitHub GraphQL 接口地址。
     * Get the GitHub GraphQL endpoint.
     *
     * @access public
     * @return string
     */
    public function getGitHubGraphQLUrl()
    {
        $api = rtrim($this->config->prodissue->github->api, '/');
        if(substr($api, -7) == '/api/v3') return substr($api, 0, -7) . '/api/graphql';

        return $api . '/graphql';
    }

    /**
     * 请求 GitHub 接口并解析返回的 JSON。
     * Request GitHub api and decode the response.
     *
     * @param  string $url
     * @param  array  $payload POST 数据，为空时使用 GET
     * @access public
     * @return mixed|false
     */
    public function requestGitHub($url, $payload = null)
    {
        $token   = trim((string)$this->config->prodissue->github->token);
        $headers = array('Accept: application/vnd.github+json', 'X-GitHub-Api-Version: 2022-11-28', 'User-Agent: ZenTao-PMS');
        if($token !== '') $headers[] = 'Authorization: Bearer ' . $token;

        $this->githubLastRequest = array('url' => $url, 'code' => 0, 'message' => '');
        $method = $payload === null ? 'GET' : 'POST';
        $result = commonModel::http($url, $payload, array(), $headers, $payload === null ? 'data' : 'json', $method, 60, true);
        $body   = isset($result['body']) ? $result['body'] : (isset($result[0]) ? $result[0] : '');
        $code   = isset($result[1]) ? (int)$result[1] : 0;
        $this->githubLastRequest['code'] = $code;

        $decoded = json_decode($body);
        if(is_object($decoded) && !empty($decoded->message)) $this->githubLastRequest['message'] = $decoded->message;

        if($code != 200)
        {
            if($this->githubLastRequest['message'] === '') $this->githubLastRequest['message'] = $this->cutString($body, 200);
            $this->log('github.request.fail', 'request github failed', array('url' => $url, 'code' => $code, 'body' => $this->cutString($body, 500)));
            return false;
        }

        if($decoded === null)
        {
            $this->githubLastRequest['message'] = 'decode response failed';
            $this->log('github.request.fail', 'decode github response failed', array('url' => $url, 'body' => $this->cutString($body, 500)));
            return false;
        }

        return $decoded;
    }

    /**
     * 按配置的定时规则创建或更新 GitHub 同步的定时任务。
     * Create or update the cron job of GitHub sync.
     *
     * @access public
     * @return string
     */
    public function initGitHubCron()
    {
        $expression = trim((string)$this->config->prodissue->github->cron);
        if($expression === '') $expression = '0 0 * * *';

        $params = preg_split('/\s+/', $expression);
        if(count($params) != 5) return sprintf($this->lang->prodissue->githubCronInvalid, $expression);

        $command = 'moduleName=prodissue&methodName=syncGitHub';
        $data    = new stdclass();
        $data->m       = $params[0];
        $data->h       = $params[1];
        $data->dom     = $params[2];
        $data->mon     = $params[3];
        $data->dow     = $params[4];
        $data->command = $command;
        $data->remark  = $this->lang->prodissue->githubCronRemark;
        $data->type    = 'zentao';
        $data->status  = 'normal';
        $data->buildin = 0;

        $cron = $this->dao->select('*')->from(TABLE_CRON)->where('command')->eq($command)->fetch();
        if($cron)
        {
            $this->dao->update(TABLE_CRON)->data($data)->where('id')->eq($cron->id)->exec();
            return sprintf($this->lang->prodissue->githubCronUpdated, $expression);
        }

        $this->dao->insert(TABLE_CRON)->data($data)->exec();
        return sprintf($this->lang->prodissue->githubCronCreated, $expression);
    }

    /**
     * 写入现网问题模块日志，便于排查问题。
     * Write a log line of the prodissue module.
     *
     * @param  string $action
     * @param  string $message
     * @param  mixed  $data
     * @access public
     * @return void
     */
    public function log($action, $message = '', $data = array())
    {
        $logRoot = $this->app->getLogRoot();
        if(empty($logRoot)) return;

        $runMode = PHP_SAPI == 'cli' ? '_cli' : '';
        $logFile = $logRoot . 'prodissue' . $runMode . '.' . date('Ymd') . '.log.php';
        if(!is_file($logFile)) @file_put_contents($logFile, "<?php\n die();\n?" . ">\n");
        if(!is_writable($logFile)) return;

        $line = date('Ymd H:i:s') . " [prodissue][{$action}]";
        if($message !== '') $line .= ' message=' . $message;
        if(!empty($data))   $line .= ' data=' . json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $line .= PHP_EOL;

        @file_put_contents($logFile, $line, FILE_APPEND);
    }

    /**
     * 按字符长度截断字符串，避免超出数据库字段长度。
     * Cut a string by character length.
     *
     * @param  string $string
     * @param  int    $length
     * @access public
     * @return string
     */
    public function cutString($string, $length)
    {
        $string = (string)$string;
        if(function_exists('mb_substr')) return mb_substr($string, 0, $length, 'UTF-8');

        return substr($string, 0, $length);
    }

    /**
     * 创建现网问题。
     * Create a production issue.
     *
     * @param  object $data
     * @access public
     * @return int|false
     */
    public function create($data)
    {
        $this->dao->insert(TABLE_PROD_ISSUE)->data($data)
            ->autoCheck()
            ->batchCheck('project,title', 'notempty')
            ->exec();

        if(dao::isError()) return false;

        $issueID = $this->dao->lastInsertID();
        $this->loadModel('file')->saveUpload('prodissue', $issueID);

        return $issueID;
    }

    /**
     * 更新现网问题。
     * Update a production issue.
     *
     * @param  int    $issueID
     * @param  object $data
     * @access public
     * @return bool
     */
    public function update($issueID, $data)
    {
        $this->dao->update(TABLE_PROD_ISSUE)->data($data)
            ->autoCheck()
            ->batchCheck('project,title', 'notempty')
            ->where('id')->eq((int)$issueID)
            ->exec();

        if(dao::isError()) return false;

        $this->loadModel('file')->saveUpload('prodissue', (int)$issueID);

        return true;
    }

    /**
     * 删除现网问题（逻辑删除）。
     * Delete a production issue.
     *
     * @param  int $issueID
     * @access public
     * @return bool
     */
    public function deleteIssue($issueID)
    {
        $this->dao->update(TABLE_PROD_ISSUE)->set('deleted')->eq('1')->where('id')->eq((int)$issueID)->exec();
        return !dao::isError();
    }
}
