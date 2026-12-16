<?php
/**
 * 将需求提测模块按旧版页面渲染，避免 Zin 外壳与旧版视图的 JS 冲突。
 * Render reqtest pages in legacy mode.
 */
$config->index->oldPages[] = 'reqtest-index';
$config->index->oldPages[] = 'reqtest-browse';
$config->index->oldPages[] = 'reqtest-create';
$config->index->oldPages[] = 'reqtest-edit';
$config->index->oldPages[] = 'reqtest-delete';
