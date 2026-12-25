<?php
/**
 * 需求提测 GitHub 同步结果弹窗。
 * Sync GitHub issues result modal of reqtest module.
 */
$result = isset($result) ? $result : array('success' => false, 'message' => '', 'created' => 0, 'skipped' => 0, 'names' => array());
?>
<div class='modal-dialog'>
  <div class='modal-content'>
    <div class='modal-header'>
      <button type='button' class='close' data-dismiss='modal'><span aria-hidden='true'>×</span></button>
      <h4 class='modal-title'><?php echo $lang->reqtest->syncGitHub;?></h4>
    </div>
    <div class='modal-body'>
      <?php if($result['success']):?>
      <p class='text-success'><i class='icon icon-check-circle'></i> <?php echo sprintf($lang->reqtest->syncGitHubResult, $result['created'], $result['skipped']);?></p>
      <?php if(!empty($result['names'])):?>
      <p class='text-muted'><?php echo $lang->reqtest->syncGitHubCreatedList;?></p>
      <ul class='list-unstyled row'>
        <?php foreach($result['names'] as $name):?>
        <li class='col-sm-4 text-ellipsis' title='<?php echo htmlspecialchars($name, ENT_QUOTES);?>'><?php echo htmlspecialchars($name);?></li>
        <?php endforeach;?>
      </ul>
      <?php elseif($result['created'] == 0 && $result['skipped'] == 0):?>
      <p class='text-muted'><?php echo $lang->reqtest->syncGitHubEmpty;?></p>
      <?php endif;?>
      <?php else:?>
      <p class='text-danger'><i class='icon icon-times-circle'></i> <?php echo sprintf($lang->reqtest->syncGitHubFail, htmlspecialchars($result['message']));?></p>
      <?php endif;?>
    </div>
  </div>
</div>
