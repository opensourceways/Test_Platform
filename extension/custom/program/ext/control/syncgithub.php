<?php
/**
 * 从 GitHub 同步服务清单到 program 模块。
 * Sync services from GitHub into the program module.
 */
class myprogram extends program
{
    /**
     * 从 GitHub 仓库同步服务清单：.ai-flow/services 目录下所有 yaml 文件名即服务清单集合，
     * 已存在的服务清单跳过，不存在的按“计划日期=长期”创建。
     * Sync programs from GitHub yaml files under .ai-flow/services. Existing ones are skipped.
     *
     * @access public
     * @return void
     */
    public function syncGitHub()
    {
        $result = $this->program->syncGitHubServices();

        if(empty($result['success'])) return $this->send(array('result' => 'fail', 'message' => $this->lang->program->syncGitHubFail . $result['message']));

        if($result['created'] == 0 && $result['skipped'] == 0) return $this->send(array('result' => 'fail', 'message' => $this->lang->program->syncGitHubEmpty));

        $message = sprintf($this->lang->program->syncGitHubResult, $result['created'], $result['skipped']);
        return $this->send(array('result' => 'success', 'message' => $message, 'locate' => $this->createLink('program', 'browse')));
    }
}
