<?php
/**
 * The edit view of prodissue module.
 */
?>
<?php include $app->getModuleRoot() . 'common/view/header.html.php';?>
<div id='mainContent' class='main-content'>
  <div class='center-block'>
    <div class='main-header'>
      <h2><?php echo $lang->prodissue->edit;?></h2>
    </div>
    <form class='load-indicator main-form form-ajax' id='dataform' method='post' enctype='multipart/form-data'>
      <table class='table table-form'>
        <tbody>
          <tr>
            <th class='w-120px'><?php echo $lang->prodissue->project;?></th>
            <td><?php echo html::select('project', $projects, $issue->project, "class='form-control' required");?></td>
            <td class='w-160px'><?php echo $lang->prodissue->severity;?></td>
            <td><?php echo html::select('severity', $lang->prodissue->severityList, $issue->severity, "class='form-control'");?></td>
          </tr>
          <tr>
            <th><?php echo $lang->prodissue->title;?></th>
            <td colspan='3'><?php echo html::input('title', $issue->title, "class='form-control' required");?></td>
          </tr>
          <tr>
            <th><?php echo $lang->prodissue->status;?></th>
            <td><?php echo html::select('status', $lang->prodissue->statusList, $issue->status, "class='form-control'");?></td>
            <th><?php echo $lang->prodissue->foundDate;?></th>
            <td><?php echo html::input('foundDate', $issue->foundDate, "class='form-control form-date'");?></td>
          </tr>
          <tr>
            <th><?php echo $lang->prodissue->issue;?></th>
            <td><?php echo html::input('issue', $issue->issue, "class='form-control'");?></td>
            <th><?php echo $lang->prodissue->foundBy;?></th>
            <td><?php echo html::select('foundBy', $users, $issue->foundBy, "class='form-control'");?></td>
          </tr>
          <tr>
            <th><?php echo $lang->prodissue->environment;?></th>
            <td><?php echo html::input('environment', $issue->environment, "class='form-control'");?></td>
            <th><?php echo $lang->prodissue->owner;?></th>
            <td><?php echo html::select('owner', $users, $issue->owner, "class='form-control'");?></td>
          </tr>
          <tr>
            <th><?php echo $lang->prodissue->closeDate;?></th>
            <td><?php echo html::input('closeDate', $issue->closeDate, "class='form-control form-date'");?></td>
            <th><?php echo $lang->prodissue->linkBug;?></th>
            <td><?php echo html::input('linkBug', $issue->linkBug, "class='form-control'");?></td>
          </tr>
          <tr>
            <th><?php echo $lang->prodissue->rootCause;?></th>
            <td colspan='3'><?php echo html::textarea('rootCause', $issue->rootCause, "rows='4' class='form-control'");?></td>
          </tr>
          <tr>
            <th><?php echo $lang->prodissue->solution;?></th>
            <td colspan='3'><?php echo html::textarea('solution', $issue->solution, "rows='4' class='form-control'");?></td>
          </tr>
          <tr>
            <th><?php echo $lang->prodissue->prevention;?></th>
            <td colspan='3'><?php echo html::textarea('prevention', $issue->prevention, "rows='4' class='form-control'");?></td>
          </tr>
          <tr>
            <th><?php echo $lang->prodissue->files;?></th>
            <td colspan='3'>
              <?php if(!empty($files)):?>
              <ul class='list-unstyled'>
                <?php foreach($files as $file):?>
                <li><?php echo html::a($this->createLink('file', 'download', "fileID={$file->id}"), $file->title);?></li>
                <?php endforeach;?>
              </ul>
              <?php endif;?>
              <input type='file' name='files[]' multiple class='form-control'>
            </td>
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
