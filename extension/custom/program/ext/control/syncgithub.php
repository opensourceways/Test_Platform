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
     * 完成后在弹窗中展示同步结果（新增/跳过数量及新增清单）。
     * Sync programs from GitHub yaml files under .ai-flow/services, then show the result in a modal.
     *
     * @access public
     * @return void
     */
    public function syncGitHub()
    {
        $result = $this->program->syncGitHubServices();

        $this->view->result = $result;
        $this->display();
    }
}
