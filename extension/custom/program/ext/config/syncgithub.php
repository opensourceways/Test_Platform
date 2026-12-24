<?php
/* 服务清单 GitHub 同步配置。Config of syncing programs from GitHub. */
$config->program->github         = new stdclass();
$config->program->github->api    = 'https://api.github.com';        // GitHub API 地址。
$config->program->github->repo   = 'opensourceways/backlog';        // 服务清单来源仓库（owner/repo）。
$config->program->github->path   = '.ai-flow/services';             // 仓库内服务清单目录，目录下所有 yaml 文件名即服务清单集合。
$config->program->github->branch = 'main';                          // 分支。
$config->program->github->token  = '';                              // 可选 Token，留空时自动复用 prodissue 模块的 github->token，再留空则匿名访问公开仓库。
