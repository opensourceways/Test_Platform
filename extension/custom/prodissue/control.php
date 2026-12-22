<?php
/**
 * 现网问题模块控制器。
 * Control of prodissue module.
 */
class prodissue extends control
{
    /**
     * 强制使用旧版页面渲染，避免 Zin 外壳与旧版视图的 JS 冲突。
     * Force legacy rendering.
     *
     * @param  string $moduleName
     * @param  string $methodName
     * @access public
     * @return void
     */
    public function display($moduleName = '', $methodName = '')
    {
        /* 现网问题是独立应用，强制当前应用为 prodissue，避免沿用浏览器中上一个应用的 tab 而显示“测试”菜单。 */
        $this->app->tab = 'prodissue';
        helper::setcookie('tab', 'prodissue');

        $_GET['zin'] = '0';
        parent::display($moduleName, $methodName);
    }

    /**
     * 默认进入列表页。
     * Index page.
     *
     * @access public
     * @return void
     */
    public function index()
    {
        $this->locate($this->createLink('prodissue', 'browse'));
    }

    /**
     * 现网问题列表。
     * Browse production issues.
     *
     * @param  int    $projectID
     * @param  string $status
     * @param  string $keyword
     * @param  string $orderBy
     * @param  int    $recTotal
     * @param  int    $recPerPage
     * @param  int    $pageID
     * @access public
     * @return void
     */
    public function browse($projectID = 0, $status = 'all', $keyword = '', $severity = 'all', $owner = 'all', $recTotal = 0, $recPerPage = 20, $pageID = 1)
    {
        $projectID = (int)$projectID;
        $keyword   = trim((string)$keyword);
        list($status, $statusSelected)     = $this->prodissue->normalizeListFilter($status, array_keys($this->lang->prodissue->statusList));
        list($severity, $severitySelected) = $this->prodissue->normalizeListFilter($severity, array_keys($this->lang->prodissue->severityList));
        list($owner, $ownerSelected)       = $this->prodissue->normalizeListFilter($owner);

        $this->app->loadClass('pager', true);
        $recTotal = $this->prodissue->getCount($projectID, $status, $keyword, $severity, $owner);
        $pager    = new pager($recTotal, $recPerPage, $pageID);

        $this->view->title            = $this->lang->prodissue->common;
        $this->view->issues           = $this->prodissue->getList($projectID, $status, $keyword, 'foundDate_desc,id_desc', $pager, $severity, $owner);
        $this->view->projects         = $this->loadModel('project')->getPairs(false, '');
        $this->view->projectID        = $projectID;
        $this->view->status           = $status;
        $this->view->keyword          = $keyword;
        $this->view->severity         = $severity;
        $this->view->owner            = $owner;
        $this->view->statusSelected   = $statusSelected;
        $this->view->severitySelected = $severitySelected;
        $this->view->ownerSelected    = $ownerSelected;
        $this->view->ownerOptions     = $this->prodissue->getOwnerPairs($projectID);
        $this->view->pager            = $pager;
        $this->view->users            = $this->loadModel('user')->getPairs('noempty|nodeleted|noletter');

        $this->display();
    }

    /**
     * 新建现网问题。
     * Create a production issue.
     *
     * @access public
     * @return void
     */
    public function create()
    {
        if($_POST)
        {
            $data = $this->buildData();
            $data->createdBy   = $this->app->user->account;
            $data->createdDate = helper::now();

            $issueID = $this->prodissue->create($data);
            if(!$issueID) return $this->send(array('result' => 'fail', 'message' => dao::getError()));

            $this->loadModel('action')->create('prodissue', $issueID, 'opened');

            return $this->send(array('result' => 'success', 'message' => $this->lang->saveSuccess, 'locate' => $this->createLink('prodissue', 'browse')));
        }

        $this->view->title    = $this->lang->prodissue->common . $this->lang->hyphen . $this->lang->prodissue->create;
        $this->view->projects = $this->loadModel('project')->getPairs(false, '');
        $this->view->users    = $this->loadModel('user')->getPairs('noempty|nodeleted|noletter');
        $this->display();
    }

    /**
     * 编辑现网问题。
     * Edit a production issue.
     *
     * @param  int $issueID
     * @access public
     * @return void
     */
    public function edit($issueID)
    {
        $issue = $this->prodissue->getByID($issueID);
        if(!$issue) return $this->send(array('result' => 'fail', 'message' => $this->lang->prodissue->notFound));

        if($_POST)
        {
            $data = $this->buildData();
            $data->editedBy   = $this->app->user->account;
            $data->editedDate = helper::now();

            if(!$this->prodissue->update($issueID, $data)) return $this->send(array('result' => 'fail', 'message' => dao::getError()));

            $this->loadModel('action')->create('prodissue', $issueID, 'edited');

            return $this->send(array('result' => 'success', 'message' => $this->lang->saveSuccess, 'locate' => $this->createLink('prodissue', 'view', "issueID=$issueID")));
        }

        $this->view->title    = $this->lang->prodissue->common . $this->lang->hyphen . $this->lang->prodissue->edit;
        $this->view->issue    = $issue;
        $this->view->projects = $this->loadModel('project')->getPairs(false, '');
        $this->view->users    = $this->loadModel('user')->getPairs('noempty|nodeleted|noletter');
        $this->view->files    = $this->loadModel('file')->getByObject('prodissue', $issueID);
        $this->display();
    }

    /**
     * 查看现网问题。
     * View a production issue.
     *
     * @param  int $issueID
     * @access public
     * @return void
     */
    public function view($issueID)
    {
        $issue = $this->prodissue->getByID($issueID);
        if(!$issue) return $this->send(array('result' => 'fail', 'message' => $this->lang->prodissue->notFound));

        $this->view->title = $this->lang->prodissue->common . $this->lang->hyphen . $issue->title;
        $this->view->issue = $issue;
        $this->view->files = $this->loadModel('file')->getByObject('prodissue', $issueID);
        $this->display();
    }

    /**
     * 删除现网问题。
     * Delete a production issue.
     *
     * @param  int    $issueID
     * @param  string $confirm
     * @access public
     * @return void
     */
    public function delete($issueID, $confirm = 'no')
    {
        if($confirm != 'yes') return print(js::confirm($this->lang->prodissue->confirmDelete, $this->createLink('prodissue', 'delete', "issueID=$issueID&confirm=yes")));

        $this->prodissue->deleteIssue($issueID);
        $this->loadModel('action')->create('prodissue', $issueID, 'deleted');

        return $this->send(array('result' => 'success', 'message' => $this->lang->prodissue->deleted, 'locate' => $this->createLink('prodissue', 'browse')));
    }

    /**
     * 发送超期提醒邮件。
     * Send overdue reminder mails. Can be triggered by the cron job: moduleName=prodissue&methodName=remind.
     *
     * @param  int $days
     * @access public
     * @return void
     */
    public function remind($days = 0)
    {
        $days = (int)$days > 0 ? (int)$days : (int)$this->config->prodissue->remindDays;
        echo $this->prodissue->remind($days);
    }

    /**
     * 从 GitHub 同步现网问题。
     * Sync production issues from GitHub. Can be triggered by the cron job: moduleName=prodissue&methodName=syncGitHub.
     *
     * @access public
     * @return void
     */
    public function syncGitHub()
    {
        echo $this->prodissue->syncGitHub();
    }

    /**
     * 临时诊断 GitHub 同步配置。输出不包含 token。
     * Temporary diagnostic for GitHub sync. The output does not include token.
     *
     * @access public
     * @return void
     */
    public function testGitHub()
    {
        $result = $this->prodissue->diagnoseGitHub();
        echo json_encode($result, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    /**
     * 按配置的定时规则创建或更新 GitHub 同步的定时任务。
     * Create or update the cron job of GitHub sync by the configured expression.
     *
     * @access public
     * @return void
     */
    public function initCron()
    {
        echo $this->prodissue->initGitHubCron();
    }

    /**
     * 导出现网问题。
     * Export production issues.
     *
     * @param  int    $projectID
     * @param  string $status
     * @param  string $keyword
     * @param  string $format     csv|xls
     * @access public
     * @return void
     */
    public function export($projectID = 0, $status = 'all', $keyword = '', $format = 'csv', $severity = 'all', $owner = 'all')
    {
        list($status)   = $this->prodissue->normalizeListFilter($status, array_keys($this->lang->prodissue->statusList));
        list($severity) = $this->prodissue->normalizeListFilter($severity, array_keys($this->lang->prodissue->severityList));
        list($owner)    = $this->prodissue->normalizeListFilter($owner);
        $issues = $this->prodissue->getList((int)$projectID, $status, trim((string)$keyword), 'id_desc', null, $severity, $owner);
        $headers = array(
            $this->lang->prodissue->id,
            $this->lang->prodissue->title,
            $this->lang->prodissue->project,
            $this->lang->prodissue->severity,
            $this->lang->prodissue->status,
            $this->lang->prodissue->foundDate,
            $this->lang->prodissue->issue,
            $this->lang->prodissue->foundBy,
            $this->lang->prodissue->environment,
            $this->lang->prodissue->rootCause,
            $this->lang->prodissue->solution,
            $this->lang->prodissue->prevention,
            $this->lang->prodissue->owner,
            $this->lang->prodissue->closeDate,
            $this->lang->prodissue->linkBug,
            $this->lang->prodissue->createdBy,
            $this->lang->prodissue->createdDate
        );

        $rows = array();
        foreach($issues as $issue)
        {
            $rows[] = array(
                $issue->id,
                $issue->title,
                $issue->projectName,
                zget($this->lang->prodissue->severityList, $issue->severity, $issue->severity),
                zget($this->lang->prodissue->statusList, $issue->status, $issue->status),
                $issue->foundDate,
                $issue->issue,
                $issue->foundByName,
                $issue->environment,
                strip_tags((string)$issue->rootCause),
                strip_tags((string)$issue->solution),
                strip_tags((string)$issue->prevention),
                $issue->ownerName,
                $issue->closeDate,
                $issue->linkBug,
                $issue->createdByName,
                $issue->createdDate
            );
        }

        $fileName = 'prodissue_' . date('YmdHis');
        if($format == 'xls')
        {
            $html = "<html xmlns:x='urn:schemas-microsoft-com:office:excel'><head><meta charset='utf-8'></head><body><table border='1'><tr>";
            foreach($headers as $header) $html .= '<th>' . htmlspecialchars($header, ENT_QUOTES, 'UTF-8') . '</th>';
            $html .= '</tr>';
            foreach($rows as $row)
            {
                $html .= '<tr>';
                foreach($row as $value) $html .= '<td style="mso-number-format:\'\\@\'">' . htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8') . '</td>';
                $html .= '</tr>';
            }
            $html .= '</table></body></html>';

            $this->config->file->mimes['xls'] = 'application/vnd.ms-excel';
            return $this->loadModel('file')->sendDownHeader($fileName, 'xls', $html);
        }

        $content = '"' . implode('","', $headers) . "\"\n";
        foreach($rows as $row)
        {
            $line = array();
            foreach($row as $value) $line[] = '"' . str_replace('"', '“', (string)$value) . '"';
            $content .= implode(',', $line) . "\n";
        }
        $content = "\xEF\xBB\xBF" . $content;

        return $this->loadModel('file')->sendDownHeader($fileName, 'csv', $content);
    }

    /**
     * 组装表单数据。
     * Build data from post.
     *
     * @access private
     * @return object
     */
    private function buildData()
    {
        $data = new stdclass();
        $data->project      = (int)$this->post->project;
        $data->title        = trim((string)$this->post->title);
        $data->severity     = (string)$this->post->severity;
        $data->status       = (string)$this->post->status;
        $data->foundDate    = $this->post->foundDate ? $this->post->foundDate : null;
        $data->issue        = trim((string)$this->post->issue);
        $data->foundBy      = (string)$this->post->foundBy;
        $data->environment  = trim((string)$this->post->environment);
        $data->rootCause    = strip_tags((string)$this->post->rootCause);
        $data->solution     = strip_tags((string)$this->post->solution);
        $data->prevention   = strip_tags((string)$this->post->prevention);
        $data->owner        = (string)$this->post->owner;
        $data->closeDate    = $this->post->closeDate ? $this->post->closeDate : null;
        $data->linkBug      = (int)$this->post->linkBug;

        return $data;
    }
}
