<?php
/**
 * 将开源社区模块按旧版页面渲染，避免 Zin 外壳与旧版视图的 JS 冲突。
 * Render community pages in legacy mode.
 */
$config->index->oldPages[] = 'community-index';
$config->index->oldPages[] = 'community-browse';
$config->index->oldPages[] = 'community-create';
$config->index->oldPages[] = 'community-edit';
$config->index->oldPages[] = 'community-view';
$config->index->oldPages[] = 'community-delete';
