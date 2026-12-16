<?php
/**
 * The create view of reqtest module.
 */
?>
<?php include $app->getModuleRoot() . 'common/view/header.html.php';?>
<div id='mainContent' class='main-content'>
  <div class='center-block'>
    <div class='main-header'>
      <h2><?php echo $lang->reqtest->create;?></h2>
    </div>
    <form class='load-indicator main-form form-ajax' id='dataform' method='post'>
      <table class='table table-form'>
        <tbody>
          <tr>
            <th class='w-120px'><?php echo $lang->reqtest->project;?></th>
            <td><?php echo html::select('project', array(0 => '') + $projects, '', "class='form-control'");?></td>
            <th class='w-120px'><?php echo $lang->reqtest->issue;?></th>
            <td><?php echo html::input('issue', '', "class='form-control'");?></td>
          </tr>
          <tr>
            <th><?php echo $lang->reqtest->title;?></th>
            <td colspan='3'><?php echo html::input('title', '', "class='form-control' required");?></td>
          </tr>
          <tr>
            <th><?php echo $lang->reqtest->submitDate;?></th>
            <td><?php echo html::input('submitDate', helper::today(), "class='form-control form-date'");?></td>
            <th><?php echo $lang->reqtest->finished;?></th>
            <td><?php echo html::select('finished', $lang->reqtest->finishedList, '0', "class='form-control'");?></td>
          </tr>
          <tr>
            <th><?php echo $lang->reqtest->finishDate;?></th>
            <td colspan='3'><?php echo html::input('finishDate', '', "class='form-control form-date'");?></td>
          </tr>
          <tr>
            <td colspan='4' class='text-center form-actions'>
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
