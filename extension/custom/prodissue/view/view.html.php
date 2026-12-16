<?php
/**
 * The view of prodissue module.
 */
?>
<?php include $app->getModuleRoot() . 'common/view/header.html.php';?>
<div id='mainMenu' class='clearfix'>
  <div class='btn-toolbar pull-left'>
    <?php echo html::a($this->createLink('prodissue', 'browse'), "<i class='icon icon-back'></i> " . $lang->goback, '', "class='btn btn-link'");?>
  </div>
  <div class='btn-toolbar pull-right'>
    <?php
    if(common::hasPriv('prodissue', 'edit')) echo html::a($this->createLink('prodissue', 'edit', "issueID={$issue->id}"), "<i class='icon icon-edit'></i> " . $lang->prodissue->edit, '', "class='btn btn-primary'");
    if(common::hasPriv('prodissue', 'delete')) echo html::a($this->createLink('prodissue', 'delete', "issueID={$issue->id}&confirm=yes"), "<i class='icon icon-trash'></i> " . $lang->prodissue->delete, '', "class='btn btn-link' onclick=\"return confirm('{$lang->prodissue->confirmDelete}')\"");
    ?>
  </div>
</div>
<div id='mainContent' class='main-content'>
  <div class='main-header'>
    <h2><?php echo htmlspecialchars($issue->title);?></h2>
  </div>
  <div class='detail'>
    <div class='detail-title'><?php echo $lang->prodissue->basicInfo;?></div>
    <div class='detail-content'>
      <table class='table table-data table-condensed borderless'>
        <tr>
          <th class='w-120px'><?php echo $lang->prodissue->project;?></th>
          <td class='w-p30'><?php echo htmlspecialchars($issue->projectName);?></td>
          <th class='w-120px'><?php echo $lang->prodissue->severity;?></th>
          <td><?php echo zget($lang->prodissue->severityList, $issue->severity, $issue->severity);?></td>
        </tr>
        <tr>
          <th><?php echo $lang->prodissue->status;?></th>
          <td><?php echo zget($lang->prodissue->statusList, $issue->status, $issue->status);?></td>
          <th><?php echo $lang->prodissue->environment;?></th>
          <td><?php echo htmlspecialchars($issue->environment);?></td>
        </tr>
        <tr>
          <th><?php echo $lang->prodissue->foundDate;?></th>
          <td><?php echo $issue->foundDate;?></td>
          <th><?php echo $lang->prodissue->issue;?></th>
          <td><?php echo htmlspecialchars($issue->issue);?></td>
        </tr>
        <tr>
          <th><?php echo $lang->prodissue->foundBy;?></th>
          <td><?php echo htmlspecialchars($issue->foundByName);?></td>
          <th><?php echo $lang->prodissue->owner;?></th>
          <td><?php echo htmlspecialchars($issue->ownerName);?></td>
        </tr>
        <tr>
          <th><?php echo $lang->prodissue->closeDate;?></th>
          <td><?php echo $issue->closeDate;?></td>
          <th><?php echo $lang->prodissue->linkBug;?></th>
          <td><?php echo $issue->linkBug;?></td>
        </tr>
        <tr>
          <th><?php echo $lang->prodissue->createdBy;?></th>
          <td><?php echo htmlspecialchars($issue->createdByName) . ' ' . $issue->createdDate;?></td>
          <th><?php echo $lang->prodissue->editedBy;?></th>
          <td><?php echo htmlspecialchars($issue->editedBy) . ' ' . $issue->editedDate;?></td>
        </tr>
      </table>
    </div>
  </div>
  <div class='detail'>
    <div class='detail-title'><?php echo $lang->prodissue->analysis;?></div>
    <div class='detail-content'>
      <table class='table table-data table-condensed borderless'>
        <tr>
          <th class='w-120px'><?php echo $lang->prodissue->rootCause;?></th>
          <td><?php echo nl2br(htmlspecialchars((string)$issue->rootCause));?></td>
        </tr>
        <tr>
          <th><?php echo $lang->prodissue->solution;?></th>
          <td><?php echo nl2br(htmlspecialchars((string)$issue->solution));?></td>
        </tr>
        <tr>
          <th><?php echo $lang->prodissue->prevention;?></th>
          <td><?php echo nl2br(htmlspecialchars((string)$issue->prevention));?></td>
        </tr>
        <tr>
          <th><?php echo $lang->prodissue->files;?></th>
          <td>
            <?php if(empty($files)):?>
            <span class='text-muted'><?php echo $lang->prodissue->noData;?></span>
            <?php else:?>
            <ul class='list-unstyled'>
              <?php foreach($files as $file):?>
              <li><?php echo html::a($this->createLink('file', 'download', "fileID={$file->id}"), $file->title);?></li>
              <?php endforeach;?>
            </ul>
            <?php endif;?>
          </td>
        </tr>
      </table>
    </div>
  </div>
</div>
<?php include $app->getModuleRoot() . 'common/view/footer.html.php';?>
