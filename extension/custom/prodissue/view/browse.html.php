<?php
/**
 * The browse view of prodissue module.
 */
?>
<?php include $app->getModuleRoot() . 'common/view/header.html.php';?>
<div id='mainMenu' class='clearfix'>
  <div class='pull-left btn-toolbar'>
    <?php
    $statusList = array_merge(array('all' => $lang->prodissue->all), $lang->prodissue->statusList);
    foreach($statusList as $key => $label)
    {
        $active = $status == $key ? ' btn-active-text' : '';
        echo html::a($this->createLink('prodissue', 'browse', "projectID=$projectID&status=$key&keyword=" . urlencode($keyword)), "<span class='text'>$label</span>", '', "class='btn btn-link$active'");
    }
    ?>
  </div>
  <div class='btn-toolbar pull-right'>
    <?php echo html::a($this->createLink('prodissue', 'export', "projectID=$projectID&status=$status&keyword=" . urlencode($keyword) . '&format=csv'), "<i class='icon icon-export'></i> " . $lang->prodissue->exportCsv, '', "class='btn btn-link'");?>
    <?php echo html::a($this->createLink('prodissue', 'export', "projectID=$projectID&status=$status&keyword=" . urlencode($keyword) . '&format=xls'), "<i class='icon icon-export'></i> " . $lang->prodissue->exportXls, '', "class='btn btn-link'");?>
    <?php if(common::hasPriv('prodissue', 'create')) echo html::a($this->createLink('prodissue', 'create'), "<i class='icon icon-plus'></i> " . $lang->prodissue->create, '', "class='btn btn-primary'");?>
  </div>
</div>
<div id='mainContent' class='main-table'>
  <form class='form-inline' method='get' action='<?php echo $this->createLink('prodissue', 'browse');?>' style='padding:10px 10px 0;'>
    <?php echo html::select('projectID', array(0 => $lang->prodissue->all) + $projects, $projectID, "class='form-control' style='width:200px;'");?>
    <?php echo html::select('status', array_merge(array('all' => $lang->prodissue->all), $lang->prodissue->statusList), $status, "class='form-control' style='width:120px;'");?>
    <?php echo html::input('keyword', $keyword, "class='form-control' placeholder='{$lang->prodissue->keyword}' style='width:200px;'");?>
    <button type='submit' class='btn btn-primary'><?php echo $lang->prodissue->search;?></button>
  </form>
  <div class='table-responsive'>
    <?php if(empty($issues)):?>
    <div class='table-empty-tip'>
      <p><span class='text-muted'><?php echo $lang->prodissue->noData;?></span></p>
    </div>
    <?php else:?>
    <table class='table table-hover table-fixed' id='issueList'>
      <thead>
        <tr>
          <th class='c-id'><?php echo $lang->idAB;?></th>
          <th><?php echo $lang->prodissue->title;?></th>
          <th class='c-project'><?php echo $lang->prodissue->project;?></th>
          <th class='c-severity'><?php echo $lang->prodissue->severity;?></th>
          <th class='c-status'><?php echo $lang->prodissue->status;?></th>
          <th class='c-date'><?php echo $lang->prodissue->foundDate;?></th>
          <th class='c-issue'><?php echo $lang->prodissue->issue;?></th>
          <th class='c-user'><?php echo $lang->prodissue->foundBy;?></th>
          <th class='c-user'><?php echo $lang->prodissue->owner;?></th>
          <th class='c-date'><?php echo $lang->prodissue->closeDate;?></th>
          <th class='c-actions'><?php echo $lang->actions;?></th>
        </tr>
      </thead>
      <tbody>
        <?php foreach($issues as $issue):?>
        <tr>
          <td class='c-id'><?php echo $issue->id;?></td>
          <td><?php echo html::a($this->createLink('prodissue', 'view', "issueID={$issue->id}"), $issue->title);?></td>
          <td><?php echo htmlspecialchars($issue->projectName);?></td>
          <td><?php echo zget($lang->prodissue->severityList, $issue->severity, $issue->severity);?></td>
          <td><?php echo zget($lang->prodissue->statusList, $issue->status, $issue->status);?></td>
          <td><?php echo $issue->foundDate;?></td>
          <td><?php echo htmlspecialchars($issue->issue);?></td>
          <td><?php echo htmlspecialchars($issue->foundByName);?></td>
          <td><?php echo htmlspecialchars($issue->ownerName);?></td>
          <td><?php echo $issue->closeDate;?></td>
          <td class='c-actions'>
            <?php
            echo html::a($this->createLink('prodissue', 'view', "issueID={$issue->id}"), $lang->prodissue->view, '', "class='btn btn-link'");
            if(common::hasPriv('prodissue', 'edit')) echo html::a($this->createLink('prodissue', 'edit', "issueID={$issue->id}"), $lang->prodissue->edit, '', "class='btn btn-link'");
            if(common::hasPriv('prodissue', 'delete'))
            {
                /* 删除地址不放在 href 上，只有用户确认后才发起删除请求，避免取消后仍然执行删除。 */
                $deleteUrl = $this->createLink('prodissue', 'delete', "issueID={$issue->id}&confirm=yes");
                echo html::a('javascript:;', $lang->prodissue->delete, '', "class='btn btn-link' onclick=\"if(confirm('{$lang->prodissue->confirmDelete}')) location.href='{$deleteUrl}';\"");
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
