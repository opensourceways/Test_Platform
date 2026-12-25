<?php
/**
 * The browse view of reqtest module.
 */
$browseUrl = $this->createLink('reqtest', 'browse');
$browseSep = strpos($browseUrl, '?') === false ? '?' : '&';
$searchBox = ($projectID || $keyword !== '') ? ' show' : '';
?>
<?php include $app->getModuleRoot() . 'common/view/header.html.php';?>
<div id='mainMenu' class='clearfix'>
  <div class='btn-toolbar pull-left'>
    <a class='btn btn-link querybox-toggle' id='bysearchTab'><i class='icon icon-search muted'></i> <?php echo $lang->reqtest->search;?></a>
  </div>
  <div class='btn-toolbar pull-right'>
    <?php if(common::hasPriv('reqtest', 'syncGitHub')) echo html::a($this->createLink('reqtest', 'syncGitHub'), "<i class='icon icon-refresh'></i> " . $lang->reqtest->syncGitHub, '', "class='btn btn-secondary' data-toggle='modal' data-title='" . $lang->reqtest->syncGitHub . "' onclick=\"if(!confirm('" . $lang->reqtest->syncGitHubConfirm . "')){event.stopPropagation();event.stopImmediatePropagation();return false;}\"");?>
    <?php if(common::hasPriv('reqtest', 'create')) echo html::a($this->createLink('reqtest', 'create'), "<i class='icon icon-plus'></i> " . $lang->reqtest->create, '', "class='btn btn-primary'");?>
  </div>
</div>
<div id='mainContent' class='main-table'>
  <div id='queryBox' class='cell<?php echo $searchBox;?>' data-init='1'>
    <form class='form-inline' onsubmit='reqtestSearch(); return false;'>
      <div class='detail'>
        <div class='detail-title'><?php echo $lang->reqtest->search;?></div>
        <div class='detail-content'>
          <div class='form-group'>
            <label class='control-label'><?php echo $lang->reqtest->project;?></label>
            <?php echo html::select('projectID', array(0 => $lang->reqtest->all) + $projects, $projectID, "class='form-control'");?>
          </div>
          <div class='form-group'>
            <label class='control-label'><?php echo $lang->reqtest->keyword;?></label>
            <?php echo html::input('keyword', htmlspecialchars($keyword, ENT_QUOTES), "class='form-control'");?>
          </div>
          <button type='submit' class='btn btn-primary'><?php echo $lang->reqtest->search;?></button>
        </div>
      </div>
    </form>
  </div>
  <?php if(empty($items)):?>
  <div class='table-empty-tip'>
    <p><span class='text-muted'><?php echo $lang->reqtest->noData;?></span></p>
  </div>
  <?php else:?>
  <table class='table' id='reqtestList'>
    <thead>
      <tr>
        <th class='c-id-sm'><?php echo $lang->idAB;?></th>
        <th class='c-name'><?php echo $lang->reqtest->project;?></th>
        <th class='c-name'><?php echo $lang->reqtest->issue;?></th>
        <th><?php echo $lang->reqtest->title;?></th>
        <th class='c-date'><?php echo $lang->reqtest->submitDate;?></th>
        <th class='c-status'><?php echo $lang->reqtest->finished;?></th>
        <th class='c-date'><?php echo $lang->reqtest->finishDate;?></th>
        <th class='c-actions'><?php echo $lang->actions;?></th>
      </tr>
    </thead>
    <tbody>
      <?php foreach($items as $item):?>
      <tr>
        <td class='c-id-sm'><?php echo sprintf('%03d', $item->id);?></td>
        <td class='c-name' title='<?php echo htmlspecialchars($item->projectName, ENT_QUOTES);?>'><?php echo htmlspecialchars($item->projectName);?></td>
        <td class='c-name' title='<?php echo htmlspecialchars($item->issue, ENT_QUOTES);?>'><?php echo htmlspecialchars($item->issue);?></td>
        <td title='<?php echo htmlspecialchars($item->title, ENT_QUOTES);?>'><?php echo htmlspecialchars($item->title);?></td>
        <td><?php echo $item->submitDate ? $item->submitDate : '-';?></td>
        <td><?php echo $item->finished == '1' ? "<span class='status-done'>{$lang->reqtest->finishedList['1']}</span>" : "<span class='status-closed'>{$lang->reqtest->finishedList['0']}</span>";?></td>
        <td><?php echo $item->finishDate ? $item->finishDate : '-';?></td>
        <td class='c-actions'>
          <?php
          if(common::hasPriv('reqtest', 'edit')) echo html::a($this->createLink('reqtest', 'edit', "itemID={$item->id}"), "<i class='icon icon-edit'></i>", '', "class='btn' title='{$lang->reqtest->edit}'");
          if(common::hasPriv('reqtest', 'delete'))
          {
              /* 删除地址不放在 href 上，只有用户确认后才发起删除请求，避免取消后仍然执行删除。 */
              $deleteUrl = $this->createLink('reqtest', 'delete', "itemID={$item->id}&confirm=yes");
              echo html::a('javascript:;', "<i class='icon icon-trash'></i>", '', "class='btn' title='{$lang->reqtest->delete}' onclick=\"if(confirm('{$lang->reqtest->confirmDelete}')) location.href='{$deleteUrl}';\"");
          }
          ?>
        </td>
      </tr>
      <?php endforeach;?>
    </tbody>
  </table>
  <div class='table-footer'><?php $pager->show('right', 'pagerjs');?></div>
  <?php endif;?>
</div>
<script>
function reqtestSearch()
{
    var projectID = $('#projectID').val();
    var keyword   = $('#keyword').val();
    location.href = '<?php echo $browseUrl . $browseSep;?>projectID=' + projectID + '&keyword=' + encodeURIComponent(keyword);
}
</script>
<?php include $app->getModuleRoot() . 'common/view/footer.html.php';?>
