<?php
/**
 * The edit view of reqtest module.
 */
?>
<?php include $app->getModuleRoot() . 'common/view/header.html.php';?>
<div id='mainContent' class='main-content'>
  <div class='center-block'>
    <div class='main-header'>
      <h2><?php echo $lang->reqtest->edit;?></h2>
    </div>
    <form class='load-indicator main-form form-ajax' id='dataform' method='post'>
      <table class='table table-form'>
        <tbody>
          <tr>
            <th class='w-120px'><?php echo $lang->reqtest->project;?></th>
            <td><?php echo html::select('project', array(0 => '') + $projects, $item->project, "class='form-control'");?></td>
            <th class='w-120px'><?php echo $lang->reqtest->issue;?></th>
            <td><?php echo html::input('issue', $item->issue, "class='form-control'");?></td>
          </tr>
          <tr>
            <th><?php echo $lang->reqtest->title;?></th>
            <td colspan='3'><?php echo html::input('title', $item->title, "class='form-control' required");?></td>
          </tr>
          <tr>
            <th><?php echo $lang->reqtest->submitDate;?></th>
            <td><?php echo html::input('submitDate', $item->submitDate, "class='form-control form-date'");?></td>
            <th><?php echo $lang->reqtest->finished;?></th>
            <td><?php echo html::select('finished', $lang->reqtest->finishedList, $item->finished, "class='form-control'");?></td>
          </tr>
          <tr>
            <th><?php echo $lang->reqtest->finishDate;?></th>
            <td colspan='3'><?php echo html::input('finishDate', $item->finishDate, "class='form-control form-date'");?></td>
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
