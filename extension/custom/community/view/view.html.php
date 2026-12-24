<?php
/**
 * The view of community module.
 */
?>
<?php include $app->getModuleRoot() . 'common/view/header.html.php';?>
<div id='mainContent' class='main-content'>
  <div class='center-block'>
    <div class='main-header'>
      <div class='pull-left'>
        <h2><?php echo $lang->community->view;?></h2>
      </div>
      <div class='pull-right'>
        <?php if(common::hasPriv('community', 'edit')) echo html::a($this->createLink('community', 'edit', "communityID={$community->id}"), "<i class='icon icon-edit'></i> " . $lang->community->edit, '', "class='btn btn-primary'");?>
      </div>
    </div>
    <table class='table table-form'>
      <tbody>
        <tr>
          <th class='w-120px'><?php echo $lang->community->name;?></th>
          <td><?php echo htmlspecialchars($community->name);?></td>
        </tr>
        <tr>
          <th><?php echo $lang->community->desc;?></th>
          <td><?php echo (string)$community->desc !== '' ? nl2br(htmlspecialchars((string)$community->desc)) : '-';?></td>
        </tr>
        <tr>
          <th><?php echo $lang->community->createdBy;?></th>
          <td><?php echo htmlspecialchars($community->createdByName);?></td>
        </tr>
        <tr>
          <th><?php echo $lang->community->createdDate;?></th>
          <td><?php echo $community->createdDate ? substr($community->createdDate, 0, 16) : '-';?></td>
        </tr>
        <tr>
          <th><?php echo $lang->community->editedBy;?></th>
          <td><?php echo $community->editedByName !== '' ? htmlspecialchars($community->editedByName) : '-';?></td>
        </tr>
        <tr>
          <th><?php echo $lang->community->editedDate;?></th>
          <td><?php echo $community->editedDate ? substr($community->editedDate, 0, 16) : '-';?></td>
        </tr>
      </tbody>
    </table>
    <div class='detail'>
      <div class='detail-title'><?php echo $lang->community->projects;?></div>
      <div class='detail-content'>
        <?php if(empty($community->projects)):?>
        <span class='text-muted'>-</span>
        <?php else:?>
        <table class='table table-bordered'>
          <thead>
            <tr>
              <th class='c-id-sm'><?php echo $lang->idAB;?></th>
              <th><?php echo $lang->community->projects;?></th>
              <th><?php echo $lang->community->program;?></th>
            </tr>
          </thead>
          <tbody>
            <?php foreach($community->projects as $linkedProject):?>
            <tr>
              <td class='c-id-sm'><?php echo sprintf('%03d', $linkedProject->id);?></td>
              <td><?php echo htmlspecialchars($linkedProject->name);?></td>
              <td><?php echo $linkedProject->programName !== '' ? htmlspecialchars($linkedProject->programName) : $lang->community->noProgram;?></td>
            </tr>
            <?php endforeach;?>
          </tbody>
        </table>
        <?php endif;?>
      </div>
    </div>
  </div>
</div>
<?php include $app->getModuleRoot() . 'common/view/footer.html.php';?>
