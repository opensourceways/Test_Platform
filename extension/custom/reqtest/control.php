<?php
/**
 * 需求提测模块控制器。
 * Control of reqtest module.
 */
class reqtest extends control
{
    /**
     * 使用旧版页面渲染，并固定当前应用为 reqtest。
     * Render legacy pages and keep reqtest as the current app.
     *
     * @param  string $moduleName
     * @param  string $methodName
     * @access public
     * @return void
     */
    public function display($moduleName = '', $methodName = '')
    {
        $this->app->tab = 'reqtest';
        helper::setcookie('tab', 'reqtest');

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
        $this->locate($this->createLink('reqtest', 'browse'));
    }

    /**
     * 需求提测列表。
     * Browse requirement test records.
     *
     * @param  int    $projectID
     * @param  string $keyword
     * @param  string $orderBy
     * @param  int    $recTotal
     * @param  int    $recPerPage
     * @param  int    $pageID
     * @access public
     * @return void
     */
    public function browse($projectID = 0, $keyword = '', $orderBy = 'id_desc', $recTotal = 0, $recPerPage = 20, $pageID = 1)
    {
        $projectID = (int)$projectID;
        $keyword   = trim((string)$keyword);

        $this->app->loadClass('pager', true);
        $recTotal = $this->reqtest->getCount($projectID, $keyword);
        $pager    = new pager($recTotal, $recPerPage, $pageID);

        $this->view->title     = $this->lang->reqtest->common;
        $this->view->items     = $this->reqtest->getList($projectID, $keyword, $orderBy, $pager);
        $this->view->projects  = $this->loadModel('project')->getPairs(false, '');
        $this->view->projectID = $projectID;
        $this->view->keyword   = $keyword;
        $this->view->orderBy   = $orderBy;
        $this->view->pager     = $pager;

        $this->display();
    }

    /**
     * 同步 GitHub 带 need_itest 标签的 open issue 到需求提测列表，结果弹窗展示。
     * Sync GitHub open issues with the need_itest label into the reqtest list.
     *
     * @access public
     * @return void
     */
    public function syncGitHub()
    {
        $this->view->title  = $this->lang->reqtest->syncGitHub;
        $this->view->result = $this->reqtest->syncGitHubIssues();

        $this->display();
    }

    /**
     * 新建需求提测。
     * Create a requirement test record.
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

            $itemID = $this->reqtest->create($data);
            if(!$itemID) return $this->send(array('result' => 'fail', 'message' => dao::getError()));

            $this->loadModel('action')->create('reqtest', $itemID, 'opened');

            return $this->send(array('result' => 'success', 'message' => $this->lang->saveSuccess, 'locate' => $this->createLink('reqtest', 'browse')));
        }

        $this->view->title    = $this->lang->reqtest->common . $this->lang->hyphen . $this->lang->reqtest->create;
        $this->view->projects = $this->loadModel('project')->getPairs(false, '');
        $this->display();
    }

    /**
     * 编辑需求提测。
     * Edit a requirement test record.
     *
     * @param  int $itemID
     * @access public
     * @return void
     */
    public function edit($itemID)
    {
        $item = $this->reqtest->getByID($itemID);
        if(!$item) return $this->send(array('result' => 'fail', 'message' => $this->lang->reqtest->notFound));

        if($_POST)
        {
            $data = $this->buildData();
            $data->editedBy   = $this->app->user->account;
            $data->editedDate = helper::now();

            if(!$this->reqtest->update($itemID, $data)) return $this->send(array('result' => 'fail', 'message' => dao::getError()));

            $this->loadModel('action')->create('reqtest', $itemID, 'edited');

            return $this->send(array('result' => 'success', 'message' => $this->lang->saveSuccess, 'locate' => $this->createLink('reqtest', 'browse')));
        }

        $this->view->title    = $this->lang->reqtest->common . $this->lang->hyphen . $this->lang->reqtest->edit;
        $this->view->item     = $item;
        $this->view->projects = $this->loadModel('project')->getPairs(false, '');
        $this->display();
    }

    /**
     * 删除需求提测。
     * Delete a requirement test record.
     *
     * @param  int    $itemID
     * @param  string $confirm
     * @access public
     * @return void
     */
    public function delete($itemID, $confirm = 'no')
    {
        if($confirm != 'yes') return print(js::confirm($this->lang->reqtest->confirmDelete, $this->createLink('reqtest', 'delete', "itemID=$itemID&confirm=yes")));

        $this->reqtest->deleteItem($itemID);
        $this->loadModel('action')->create('reqtest', $itemID, 'deleted');

        return $this->send(array('result' => 'success', 'message' => $this->lang->reqtest->deleted, 'locate' => $this->createLink('reqtest', 'browse')));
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
        $data->project    = (int)$this->post->project;
        $data->issue      = trim((string)$this->post->issue);
        $data->title      = trim((string)$this->post->title);
        $data->submitDate = $this->post->submitDate ? $this->post->submitDate : null;
        $data->finished   = $this->post->finished == '1' ? '1' : '0';
        $data->finishDate = $this->post->finishDate ? $this->post->finishDate : null;

        return $data;
    }
}
