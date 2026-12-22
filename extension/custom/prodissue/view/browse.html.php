<?php
/**
 * The browse view of prodissue module.
 */
$browseUrl   = $this->createLink('prodissue', 'browse');
$browseSep   = strpos($browseUrl, '?') === false ? '?' : '&';
$searchBox   = ($projectID || $keyword !== '') ? ' show' : '';
$severityMap = array('fatal' => 1, 'serious' => 2, 'normal' => 3, 'slight' => 4);
$statusMap   = array('open' => 'status-wait', 'fixing' => 'status-active', 'resolved' => 'status-done', 'closed' => 'status-closed');

$renderColumnFilter = function($field, $label, $options, $selected) use ($lang)
{
    $active = empty($selected) ? '' : ' text-primary';
    echo "<div class='dropdown'>";
    echo "<a href='javascript:;' class='dropdown-toggle$active' data-toggle='dropdown'>" . htmlspecialchars($label) . " <i class='icon icon-filter'></i></a>";
    echo "<div class='dropdown-menu' data-field='$field' style='padding:8px; min-width:180px; max-height:280px; overflow:auto;'>";
    foreach($options as $key => $text)
    {
        $checked = in_array((string)$key, $selected, true) ? ' checked' : '';
        echo "<label style='display:block; font-weight:normal; margin:0 0 4px;'><input type='checkbox' value='" . htmlspecialchars((string)$key, ENT_QUOTES) . "'$checked> " . htmlspecialchars($text) . "</label>";
    }
    echo "<div style='margin-top:6px; text-align:right; white-space:nowrap;'><button type='button' class='btn btn-primary btn-sm col-filter-apply'>{$lang->prodissue->search}</button> <button type='button' class='btn btn-default btn-sm col-filter-clear'>{$lang->prodissue->all}</button></div>";
    echo '</div></div>';
};
?>
<?php include $app->getModuleRoot() . 'common/view/header.html.php';?>
<div id='mainMenu' class='clearfix'>
  <div class='btn-toolbar pull-left'>
    <a class='btn btn-link querybox-toggle' id='bysearchTab'><i class='icon icon-search muted'></i> <?php echo $lang->prodissue->search;?></a>
  </div>
  <div class='btn-toolbar pull-right'>
    <?php if(common::hasPriv('prodissue', 'edit')) echo html::a('javascript:;', "<i class='icon icon-refresh'></i> " . $lang->prodissue->manualRefresh, '', "id='syncGitHubBtn' class='btn btn-link'");?>
    <?php echo html::a($this->createLink('prodissue', 'export', "projectID=$projectID&status=$status&keyword=" . urlencode($keyword) . "&severity=$severity&owner=$owner" . '&format=csv'), "<i class='icon icon-export'></i> " . $lang->prodissue->exportCsv, '', "class='btn btn-link'");?>
    <?php echo html::a($this->createLink('prodissue', 'export', "projectID=$projectID&status=$status&keyword=" . urlencode($keyword) . "&severity=$severity&owner=$owner" . '&format=xls'), "<i class='icon icon-export'></i> " . $lang->prodissue->exportXls, '', "class='btn btn-link'");?>
    <?php if(common::hasPriv('prodissue', 'create')) echo html::a($this->createLink('prodissue', 'create'), "<i class='icon icon-plus'></i> " . $lang->prodissue->create, '', "class='btn btn-primary'");?>
  </div>
</div>
<div id='mainContent' class='main-table'>
  <div id='queryBox' class='cell<?php echo $searchBox;?>' data-init='1'>
    <form class='form-inline' onsubmit='prodissueSearch(); return false;'>
      <div class='detail'>
        <div class='detail-title'><?php echo $lang->prodissue->search;?></div>
        <div class='detail-content'>
          <div class='form-group'>
            <label class='control-label'><?php echo $lang->prodissue->project;?></label>
            <?php echo html::select('projectID', array(0 => $lang->prodissue->all) + $projects, $projectID, "class='form-control'");?>
          </div>
          <div class='form-group'>
            <label class='control-label'><?php echo $lang->prodissue->keyword;?></label>
            <?php echo html::input('keyword', htmlspecialchars($keyword, ENT_QUOTES), "class='form-control'");?>
          </div>
          <button type='submit' class='btn btn-primary'><?php echo $lang->prodissue->search;?></button>
        </div>
      </div>
    </form>
  </div>
  <?php if(empty($issues)):?>
  <div class='table-empty-tip'>
    <p><span class='text-muted'><?php echo $lang->prodissue->noData;?></span></p>
  </div>
  <?php else:?>
  <table class='table' id='issueList'>
    <thead>
      <tr>
        <th class='c-id-sm'><?php echo $lang->idAB;?></th>
        <th><?php echo $lang->prodissue->title;?></th>
        <th class='c-name'><?php echo $lang->prodissue->project;?></th>
        <th class='c-severity'><?php $renderColumnFilter('severity', $lang->prodissue->severityAB, $lang->prodissue->severityList, $severitySelected);?></th>
        <th class='c-status'><?php $renderColumnFilter('status', $lang->prodissue->status, $lang->prodissue->statusList, $statusSelected);?></th>
        <th class='c-date'><?php echo $lang->prodissue->foundDate;?></th>
        <th class='c-date'><?php echo $lang->prodissue->duration;?></th>
        <th class='c-name'><?php echo $lang->prodissue->issue;?></th>
        <th class='c-user'><?php echo $lang->prodissue->foundBy;?></th>
        <th class='c-user'><?php $renderColumnFilter('owner', $lang->prodissue->owner, $ownerOptions, $ownerSelected);?></th>
        <th class='c-date'><?php echo $lang->prodissue->closeDate;?></th>
        <th class='c-actions'><?php echo $lang->actions;?></th>
      </tr>
    </thead>
    <tbody>
      <?php foreach($issues as $issue):?>
      <tr>
        <td class='c-id-sm'><?php echo html::a($this->createLink('prodissue', 'view', "issueID={$issue->id}"), sprintf('%03d', $issue->id));?></td>
        <td title='<?php echo htmlspecialchars($issue->title, ENT_QUOTES);?>'><?php echo html::a($this->createLink('prodissue', 'view', "issueID={$issue->id}"), htmlspecialchars($issue->title));?></td>
        <td class='c-name' title='<?php echo htmlspecialchars($issue->projectName, ENT_QUOTES);?>'><?php echo htmlspecialchars($issue->projectName);?></td>
        <td class='c-severity'><span class='severity-<?php echo zget($severityMap, $issue->severity, 3);?>'><?php echo zget($lang->prodissue->severityList, $issue->severity, $issue->severity);?></span></td>
        <td class='c-status'><span class='<?php echo zget($statusMap, $issue->status, 'status-wait');?>'><?php echo zget($lang->prodissue->statusList, $issue->status, $issue->status);?></span></td>
        <td><?php echo $issue->foundDate ? $issue->foundDate : '-';?></td>
        <td><?php echo $issue->duration === null ? '-' : $issue->duration . $lang->prodissue->durationUnit;?></td>
        <td class='c-name' title='<?php echo htmlspecialchars($issue->issue, ENT_QUOTES);?>'><?php echo htmlspecialchars($issue->issue);?></td>
        <td class='c-user' title='<?php echo htmlspecialchars($issue->foundByName, ENT_QUOTES);?>'><?php echo htmlspecialchars($issue->foundByName);?></td>
        <td class='c-user' title='<?php echo htmlspecialchars($issue->ownerName, ENT_QUOTES);?>'><?php echo htmlspecialchars($issue->ownerName);?></td>
        <td><?php echo $issue->closeDate ? $issue->closeDate : '-';?></td>
        <td class='c-actions'>
          <?php
          echo html::a($this->createLink('prodissue', 'view', "issueID={$issue->id}"), "<i class='icon icon-eye'></i>", '', "class='btn' title='{$lang->prodissue->view}'");
          if(common::hasPriv('prodissue', 'edit')) echo html::a($this->createLink('prodissue', 'edit', "issueID={$issue->id}"), "<i class='icon icon-edit'></i>", '', "class='btn' title='{$lang->prodissue->edit}'");
          if(common::hasPriv('prodissue', 'delete'))
          {
              /* 删除地址不放在 href 上，只有用户确认后才发起删除请求，避免取消后仍然执行删除。 */
              $deleteUrl = $this->createLink('prodissue', 'delete', "issueID={$issue->id}&confirm=yes");
              echo html::a('javascript:;', "<i class='icon icon-trash'></i>", '', "class='btn' title='{$lang->prodissue->delete}' onclick=\"if(confirm('{$lang->prodissue->confirmDelete}')) location.href='{$deleteUrl}';\"");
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
var prodissueFilterBase = <?php echo json_encode($browseUrl . $browseSep, JSON_UNESCAPED_SLASHES);?>;
var prodissueFilterParams = <?php echo json_encode(array('projectID' => (string)$projectID, 'status' => $status, 'keyword' => $keyword, 'severity' => $severity, 'owner' => $owner), JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);?>;

function prodissueGo()
{
    location.href = prodissueFilterBase + $.param(prodissueFilterParams);
}

function prodissueSearch()
{
    prodissueFilterParams.projectID = $('#projectID').val();
    prodissueFilterParams.keyword   = $('#keyword').val();
    prodissueFilterParams.pageID    = 1;
    prodissueGo();
}

function prodissueApplyColumnFilter($menu)
{
    var field  = $menu.data('field');
    var values = [];
    $menu.find('input[type="checkbox"]:checked').each(function()
    {
        values.push($(this).val());
    });

    prodissueFilterParams[field]  = values.length ? values.join(',') : 'all';
    prodissueFilterParams.pageID  = 1;
    prodissueGo();
}

$(function()
{
    $('.col-filter-apply').on('click', function()
    {
        prodissueApplyColumnFilter($(this).closest('.dropdown-menu'));
    });

    $('.col-filter-clear').on('click', function()
    {
        var $menu = $(this).closest('.dropdown-menu');
        $menu.find('input[type="checkbox"]').prop('checked', false);
        prodissueApplyColumnFilter($menu);
    });

    $('#syncGitHubBtn').on('click', function()
    {
        var $btn = $(this);
        if($btn.hasClass('disabled')) return false;

        var oldHtml = $btn.html();
        $btn.addClass('disabled').html("<i class='icon icon-refresh muted'></i> <?php echo $lang->prodissue->githubRefreshing;?>");
        $.get('<?php echo $this->createLink('prodissue', 'syncGitHub');?>', function(response)
        {
            alert(response);
            location.reload();
        }).fail(function(xhr)
        {
            alert('<?php echo $lang->prodissue->githubRefreshFailed;?>' + (xhr.status ? ' (HTTP ' + xhr.status + ')' : ''));
            $btn.removeClass('disabled').html(oldHtml);
        });
        return false;
    });
});
</script>
<?php include $app->getModuleRoot() . 'common/view/footer.html.php';?>
