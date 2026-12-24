<?php
/**
 * The edit view of community module.
 */
?>
<?php include $app->getModuleRoot() . 'common/view/header.html.php';?>
<div id='mainContent' class='main-content'>
  <div class='center-block'>
    <div class='main-header'>
      <h2><?php echo $lang->community->edit;?></h2>
    </div>
    <form class='load-indicator main-form form-ajax' id='dataform' method='post'>
      <table class='table table-form'>
        <tbody>
          <tr>
            <th class='w-120px'><?php echo $lang->community->name;?></th>
            <td><?php echo html::input('name', $community->name, "class='form-control' required");?></td>
          </tr>
          <tr>
            <th><?php echo $lang->community->projects;?></th>
            <td>
              <?php if(empty($groups)):?>
              <span class='text-muted'><?php echo $lang->community->noProject;?></span>
              <?php else:?>
              <?php foreach($groups as $group):?>
              <div class='community-project-group'>
                <div class='text-muted'><?php echo htmlspecialchars($group->programName);?></div>
                <?php foreach($group->projects as $projectID => $projectName):?>
                <label class='checkbox-inline'><input type='checkbox' name='projects[]' value='<?php echo $projectID;?>'<?php echo in_array($projectID, $checkedProjects) ? ' checked' : '';?>> <?php echo htmlspecialchars($projectName);?></label>
                <?php endforeach;?>
              </div>
              <?php endforeach;?>
              <?php endif;?>
            </td>
          </tr>
          <tr>
            <th><?php echo $lang->community->desc;?></th>
            <td><?php echo html::textarea('desc', htmlspecialchars($community->desc), "class='form-control' rows='4'");?></td>
          </tr>
          <tr>
            <td colspan='2' class='text-center form-actions'>
              <?php echo html::submitButton();?>
              <?php echo html::backButton();?>
            </td>
          </tr>
        </tbody>
      </table>
    </form>
  </div>
</div>
<?php include $app->getModuleRoot() . 'common/view/footer.html.php';?>
