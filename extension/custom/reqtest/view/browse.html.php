<?php
/**
 * The browse view of reqtest module.
 */
?>
<?php include $app->getModuleRoot() . 'common/view/header.html.php';?>
<div id='mainMenu' class='clearfix'>
  <div class='btn-toolbar pull-right'>
    <?php if(common::hasPriv('reqtest', 'create')) echo html::a($this->createLink('reqtest', 'create'), "<i class='icon icon-plus'></i> " . $lang->reqtest->create, '', "class='btn btn-primary'");?>
  </div>
</div>
<div id='mainContent' class='main-table'>
  <form class='form-inline' method='get' action='<?php echo $this->createLink('reqtest', 'browse');?>' style='padding:10px 10px 0;'>
    <?php echo html::select('projectID', array(0 => $lang->reqtest->all) + $projects, $projectID, "class='form-control' style='width:200px;'");?>
    <?php echo html::input('keyword', $keyword, "class='form-control' placeholder='{$lang->reqtest->keyword}' style='width:200px;'");?>
    <button type='submit' class='btn btn-primary'><?php echo $lang->reqtest->search;?></button>
  </form>
  <div class='table-responsive'>
    <?php if(empty($items)):?>
    <div class='table-empty-tip'>
      <p><span class='text-muted'><?php echo $lang->reqtest->noData;?></span></p>
    </div>
    <?php else:?>
    <table class='table table-hover table-fixed' id='reqtestList'>
      <thead>
        <tr>
          <th class='c-id'><?php echo $lang->idAB;?></th>
          <th class='c-project'><?php echo $lang->reqtest->project;?></th>
          <th class='c-issue'><?php echo $lang->reqtest->issue;?></th>
          <th><?php echo $lang->reqtest->title;?></th>
          <th class='c-date'><?php echo $lang->reqtest->submitDate;?></th>
          <th class='c-finished'><?php echo $lang->reqtest->finished;?></th>
          <th class='c-date'><?php echo $lang->reqtest->finishDate;?></th>
          <th class='c-actions'><?php echo $lang->actions;?></th>
        </tr>
      </thead>
      <tbody>
        <?php foreach($items as $item):?>
        <tr>
          <td class='c-id'><?php echo $item->id;?></td>
          <td><?php echo htmlspecialchars($item->projectName);?></td>
          <td><?php echo htmlspecialchars($item->issue);?></td>
          <td><?php echo htmlspecialchars($item->title);?></td>
          <td><?php echo $item->submitDate;?></td>
          <td><?php echo zget($lang->reqtest->finishedList, $item->finished, $lang->reqtest->finishedList['0']);?></td>
          <td><?php echo $item->finishDate;?></td>
          <td class='c-actions'>
            <?php
            if(common::hasPriv('reqtest', 'edit')) echo html::a($this->createLink('reqtest', 'edit', "itemID={$item->id}"), $lang->reqtest->edit, '', "class='btn btn-link'");
            if(common::hasPriv('reqtest', 'delete'))
            {
                /* 删除地址不放在 href 上，只有用户确认后才发起删除请求，避免取消后仍然执行删除。 */
                $deleteUrl = $this->createLink('reqtest', 'delete', "itemID={$item->id}&confirm=yes");
                echo html::a('javascript:;', $lang->reqtest->delete, '', "class='btn btn-link' onclick=\"if(confirm('{$lang->reqtest->confirmDelete}')) location.href='{$deleteUrl}';\"");
            }
            ?>
          </td>
        </tr>
        <?php endforeach;?>
      </tbody>
    </table>
  </div>
  <div class='table-footer'><?php $pager->show('right', 'pagerjs');?></div>
    <?php endif;?>
</div>
<?php include $app->getModuleRoot() . 'common/view/footer.html.php';?>
