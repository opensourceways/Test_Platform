<?php
/**
 * 服务清单 GitHub 同步结果的弹窗内容页。
 * Modal content page for the GitHub sync result of programs.
 * 由 program-syncGitHub 通过 zui data-toggle=modal 加载展示。
 */
namespace zin;

$created = (int)$result['created'];
$skipped = (int)$result['skipped'];
$names   = $result['names'];
$success = $result['success'];
$message = $result['message'];

$nameItems = array();
foreach($names as $name) $nameItems[] = li(setClass('col-sm-4'), $name);

modalHeader(set::title($lang->program->syncGitHub));

div
(
    setClass('p-2'),
    div
    (
        setClass('mb-3'),
        $success
            ? div(setClass('text-success'), icon('check-circle'), ' ', sprintf($lang->program->syncGitHubResult, $created, $skipped))
            : div(setClass('text-danger'), icon('times-circle'), ' ', $lang->program->syncGitHubFail . $message)
    ),
    ($success && $created > 0) ? div
    (
        div(setClass('mb-1'), $lang->program->syncGitHubCreatedList),
        ul(setClass('row list-unstyled mb-0'), ...$nameItems)
    ) : null,
    ($success && $created == 0 && $skipped == 0) ? div($lang->program->syncGitHubEmpty) : null,
    render()
);
