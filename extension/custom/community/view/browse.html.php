<?php
/**
 * The browse view of community module.
 */
$browseUrl = $this->createLink('community', 'browse');
$browseSep = strpos($browseUrl, '?') === false ? '?' : '&';
$searchBox = $keyword !== '' ? ' show' : '';
?>
<?php include $app->getModuleRoot() . 'common/view/header.html.php';?>
<div id='mainMenu' class='clearfix'>
  <div class='btn-toolbar pull-left'>
    <a class='btn btn-link querybox-toggle' id='bysearchTab'><i class='icon icon-search muted'></i> <?php echo $lang->community->search;?></a>
  </div>
  <div class='btn-toolbar pull-right'>
    <?php if(common::hasPriv('community', 'create')) echo html::a($this->createLink('community', 'create'), "<i class='icon icon-plus'></i> " . $lang->community->create, '', "class='btn btn-primary'");?>
  </div>
</div>
<div id='mainContent' class='main-table'>
  <div id='queryBox' class='cell<?php echo $searchBox;?>' data-init='1'>
    <form class='form-inline' onsubmit='communitySearch(); return false;'>
      <div class='detail'>
        <div class='detail-title'><?php echo $lang->community->search;?></div>
        <div class='detail-content'>
          <div class='form-group'>
            <label class='control-label'><?php echo $lang->community->keyword;?></label>
            <?php echo html::input('keyword', htmlspecialchars($keyword, ENT_QUOTES), "class='form-control'");?>
          </div>
          <button type='submit' class='btn btn-primary'><?php echo $lang->community->search;?></button>
        </div>
      </div>
    </form>
  </div>
  <?php if(empty($items)):?>
  <div class='table-empty-tip'>
    <p><span class='text-muted'><?php echo $lang->community->noData;?></span></p>
  </div>
  <?php else:?>
  <table class='table' id='communityList'>
    <thead>
      <tr>
        <th class='c-id-sm'><?php echo $lang->idAB;?></th>
        <th class='c-name'><?php echo $lang->community->name;?></th>
        <th><?php echo $lang->community->projects;?></th>
        <th class='c-user'><?php echo $lang->community->createdBy;?></th>
        <th class='c-date'><?php echo $lang->community->createdDate;?></th>
        <th class='c-actions'><?php echo $lang->actions;?></th>
      </tr>
    </thead>
    <tbody>
      <?php foreach($items as $item):?>
      <tr>
        <td class='c-id-sm'><?php echo sprintf('%03d', $item->id);?></td>
        <td class='c-name' title='<?php echo htmlspecialchars($item->name, ENT_QUOTES);?>'><?php echo html::a($this->createLink('community', 'view', "communityID={$item->id}"), htmlspecialchars($item->name), '', "title='{$lang->community->view}'");?></td>
        <td>
          <?php
          if(empty($item->projects))
          {
              echo '-';
          }
          else
          {
              $projectLabels = array();
              foreach($item->projects as $linkedProject)
              {
                  $projectLabel    = htmlspecialchars($linkedProject->name);
                  $projectLabel   .= '（' . htmlspecialchars($linkedProject->programName !== '' ? $linkedProject->programName : $lang->community->noProgram) . '）';
                  $projectLabels[] = $projectLabel;
              }
              echo implode('，', $projectLabels);
          }
          ?>
        </td>
        <td><?php echo htmlspecialchars($item->createdByName);?></td>
        <td><?php echo $item->createdDate ? substr($item->createdDate, 0, 16) : '-';?></td>
        <td class='c-actions'>
          <?php
          if(common::hasPriv('community', 'view')) echo html::a($this->createLink('community', 'view', "communityID={$item->id}"), "<i class='icon icon-eye'></i>", '', "class='btn' title='{$lang->community->view}'");
          if(common::hasPriv('community', 'edit')) echo html::a($this->createLink('community', 'edit', "communityID={$item->id}"), "<i class='icon icon-edit'></i>", '', "class='btn' title='{$lang->community->edit}'");
          if(common::hasPriv('community', 'delete'))
          {
              /* 删除地址不放在 href 上，只有用户确认后才发起删除请求，避免取消后仍然执行删除。 */
              $deleteUrl = $this->createLink('community', 'delete', "communityID={$item->id}&confirm=yes");
              echo html::a('javascript:;', "<i class='icon icon-trash'></i>", '', "class='btn' title='{$lang->community->delete}' onclick=\"if(confirm('{$lang->community->confirmDelete}')) location.href='{$deleteUrl}';\"");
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
function communitySearch()
{
    var keyword = $('#keyword').val();
    location.href = '<?php echo $browseUrl . $browseSep;?>keyword=' + encodeURIComponent(keyword);
}
</script>
<?php include $app->getModuleRoot() . 'common/view/footer.html.php';?>
