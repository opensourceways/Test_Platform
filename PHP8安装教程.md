# PHP 8 安装教程（Windows / PowerShell 5）

> 适用环境：Windows + PowerShell 5，目标为运行 ZenTao 22.7（需 PHP 8.x，建议 8.2 / 8.3，暂不建议 8.4）。
> 推荐路线：**官方 ZIP 便携包**（解压即用、无需交互安装、无管理员依赖）。

---

## 一、方式选择

| 方式 | 适用场景 | 说明 |
|---|---|---|
| 官方 ZIP 便携包（推荐） | 仅需 PHP CLI / 内置服务器调试 | 解压即用，可控性强 |
| phpStudy / XAMPP 集成环境 | 需要 Apache + MySQL 一体化 | 图形化，PHP 可在面板内切换版本 |
| 编译安装 | 特殊定制需求 | 复杂，不推荐日常使用 |

---

## 二、方式一：官方 ZIP 便携包安装

### 1. 版本与包类型选择

- **版本**：PHP 8.3.x（或 8.2.x）
- **架构**：x64（64 位系统）
- **线程安全**：`Non-Thread-Safe (NTS)` —— CLI / `php -S` 内置服务器用 NTS 即可；若要用 Apache `mod_php` 才选 `Thread-Safe (TS)`
- **编译版本**：VS16 或 VS17

下载目录页：<https://windows.php.net/downloads/releases/>

直接看最新发布包：搜索文件名形如：

```text
php-8.3.x-nts-Win32-vs16-x64.zip
```

> 注意：不要把具体版本号写死，先去上面的 releases 目录确认最新小版本，避免直链 404。

### 2. 下载（PowerShell）

先在 `C:\` 下建一个无中文、无空格的短路径目录，例如 `C:\php83`：

```powershell
New-Item -ItemType Directory -Force C:\php83 | Out-Null
```

下载并保存为 `C:\php83\php.zip`（替换为 releases 目录里确认的真实文件名）：

```powershell
[Net.ServicePointManager]::SecurityProtocol = [Net.SecurityProtocolType]::Tls12
$url = 'https://windows.php.net/downloads/releases/php-8.3.16-nts-Win32-vs16-x64.zip'
Invoke-WebRequest -Uri $url -OutFile 'C:\php83\php.zip' -UseBasicParsing
```

如果官网下载慢或失败，切换国内镜像（任选其一，文件名同上）：

```powershell
# 镜像备选示例（以实际可用为准）
$url = 'https://mirrors.aliyun.com/composer/php/windows/php-8.3.16-nts-Win32-vs16-x64.zip'
```

> 遇到 404：不要在同路径反复重试，回到 releases 目录页核对最新文件名，或换镜像源。

### 3. 解压

```powershell
Expand-Archive -Path 'C:\php83\php.zip' -DestinationPath 'C:\php83' -Force
# 解压后可删除压缩包
Remove-Item 'C:\php83\php.zip' -Force
```

确认 `php.exe` 存在：

```powershell
Test-Path 'C:\php83\php.exe'
```

### 4. 配置 php.ini

复制开发版配置为正式配置：

```powershell
Copy-Item 'C:\php83\php.ini-development' 'C:\php83\php.ini'
```

用编辑器打开 `C:\php83\php.ini`，修改以下项：

```ini
; 扩展目录（Windows 为相对 ext 目录）
extension_dir = "ext"

; 启用扩展（去掉行首分号）
extension=mysqli
extension=pdo_mysql
extension=mbstring
extension=openssl
extension=curl
extension=gd
extension=zip
extension=fileinfo
extension=intl

; 时区
date.timezone = Asia/Shanghai

; 开发调试时打开错误显示
display_errors = On
error_reporting = E_ALL
```

> 如果启用扩展时报 `Unable to load dynamic library`，通常是 `extension_dir` 路径不对或缺少对应 Visual C++ 运行库（见第五节）。

### 5. 配置 PATH 环境变量

把 `C:\php83` 加入当前用户 PATH：

```powershell
$cur = [Environment]::GetEnvironmentVariable('Path', 'User')
if ($cur -notlike '*C:\php83*') {
    [Environment]::SetEnvironmentVariable('Path', 'C:\php83;' + $cur, 'User')
}
```

> 新的 PATH 只在**新开的 PowerShell 窗口**生效，当前窗口需手动刷新：

```powershell
$env:Path = 'C:\php83;' + $env:Path
```

### 6. 验证

```powershell
php -v
php -m | Select-String 'mysqli|pdo_mysql|mbstring|curl|gd|openssl|intl'
```

看到 `PHP 8.3.x (cli)` 且扩展均列出即安装成功。

---

## 三、方式二：国内一键安装备选

### phpStudy

1. 官网下载 phpStudy 并安装
2. 面板「软件管理」安装 PHP 8.3
3. 「网站」→ 新建站点，根目录指向 `d:\业务\Test_Platform\www`
4. PHP 版本选 8.3，MySQL 用 3307（避免和未来实例冲突）

优点：图形化管理，多 PHP 版本可切换，自带 Apache/Nginx + MySQL。

---

## 四、针对 ZenTao 22.7 的扩展清单

本地运行本项目至少需要以下扩展在 `php -m` 中可见：

| 扩展 | 用途 |
|---|---|
| `mysqli` / `pdo_mysql` | 数据库连接 |
| `mbstring` | 多字节字符串处理 |
| `openssl` | 加密 / HTTPS |
| `curl` | 外部请求 |
| `gd` | 图片处理 / 验证码 |
| `zip` | 压缩包 |
| `fileinfo` | 文件类型识别 |
| `intl` | 国际化 |
| `json` | 默认内置，一般无需手动启用 |

---

## 五、常见问题

**Q：启动报缺少 `VCRUNTIME140.dll` / MSVCP140.dll**
安装对应版本的 Visual C++ Redistributable（VS16 对应 VC++ 2015-2019 x64，VS17 对应 2022）。

**Q：`extension_dir` 报错或扩展加载失败**
确认 `php.ini` 中的 `extension_dir = "ext"` 为相对路径，且 `C:\php83\ext` 下存在对应的 `.dll`；NTS 的 php.exe 必须搭配 NTS 的扩展 DLL，TS/NTS 混用会加载失败。

**Q：`php -v` 提示不是内部命令**
PATH 未生效。重新打开 PowerShell，或当前窗口执行 `$env:Path = 'C:\php83;' + $env:Path`。

**Q：官网下载慢 / 超时**
换镜像源，或用浏览器手动下载 ZIP 后放到 `C:\php83`，再用 `Expand-Archive` 解压。

**Q：如何卸载**
删除 `C:\php83` 目录，并从用户/系统 PATH 中移除该路径即可，ZIP 安装不留注册表项。

---

## 六、安装后启动本项目（快速验证）

```powershell
cd d:\业务\Test_Platform
# 首次需创建运行目录（已在 .gitignore 中）
New-Item -ItemType Directory -Force tmp,tmp\cache,tmp\log,tmp\model,tmp\duckdb,tmp\extension,www\data | Out-Null
# 启用安装入口
Copy-Item www\install.php.tmp www\install.php -ErrorAction SilentlyContinue
# 启动内置服务器
php -S 127.0.0.1:8080 -t www
```

浏览器访问 `http://127.0.0.1:8080/install.php` 完成安装；之后在 `config/my.php` 追加：

```php
$config->debug       = true;
$config->requestType = 'GET';
```

再访问 `http://127.0.0.1:8080/index.php?m=my&f=index`。
