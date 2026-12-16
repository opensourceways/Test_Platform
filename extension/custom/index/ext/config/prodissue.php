<?php
/**
 * 将现网问题模块按旧版页面渲染，避免 Zin 外壳与旧版视图的 JS 冲突。
 * Render prodissue pages in legacy mode to avoid conflicts between Zin shell and legacy views.
 */
$config->index->oldPages[] = 'prodissue-index';
$config->index->oldPages[] = 'prodissue-browse';
$config->index->oldPages[] = 'prodissue-create';
$config->index->oldPages[] = 'prodissue-edit';
$config->index->oldPages[] = 'prodissue-view';
$config->index->oldPages[] = 'prodissue-delete';
