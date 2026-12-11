# 改造自官方构建仓库 https://github.com/quicklyon/zentao-docker (master, v20230824)
# 唯一改动：官方原版通过 z_download 从 dl.cnezsoft.com 下载官方成品包，
# 这里替换为 COPY 本仓库源码（二开代码），其余步骤与官方保持一致。
ARG BASE_IMAGE
# hadolint ignore=DL3006
FROM ${BASE_IMAGE}
LABEL maintainer "zhouyueqiu <zhouyueqiu@easycorp.ltd>"
ARG BUILD_ENV
ARG PKG_URL_FORMATTER
ARG PHP_VER
ARG BUILD_COMMIT_ID
ENV OS_NAME="debian-11" \
    HOME_PAGE="www.zentao.net" \
    BUILD_COMMIT_ID="$BUILD_COMMIT_ID"
COPY docker/debian/prebuildfs /
# Install zentao
ARG ZENTAO_VER
ENV ZENTAO_VER=${ZENTAO_VER:-"22.7"}
ENV EASYSOFT_APP_NAME="ZenTao $ZENTAO_VER"
SHELL ["/bin/bash", "-c"]
# 官方原步骤（已替换）：
#   RUN . /opt/easysoft/scripts/libcomponent.sh && z_download "zentao" "${ZENTAO_VER}"
# z_download 的收尾处理（chown nobody:nogroup）由 COPY --chown 等价完成；
# 保留源码自带 www/data（含 xuanxuan 静态资源），首启时由 entrypoint 的
# move_then_link 机制自动移入 /data 持久卷并软链回原位。
COPY --chown=nobody:nogroup . /apps/zentao
# 清理随构建上下文进入镜像的构建文件目录（构建所需，运行不需要）
RUN rm -rf /apps/zentao/docker
RUN . /opt/easysoft/scripts/libcomponent.sh && unpack "dbview" "4.8.1"
# Copy apache,php and zentao config files（构建上下文 = 仓库根目录，故带 docker/ 前缀）
COPY --chown=nobody:nogroup docker/debian/rootfs /
# Apply patch（安装向导 step6 写 /data/zentao/tmp/.installed.tmp，使安装状态持久化到 /data 卷）
RUN bash -x /apps/zentao/patch/patch.sh
# Copy zentao-pass source code
WORKDIR /apps/zentao
RUN chown nobody.nogroup /opt/zbox/tmp -R \
   && ln -s /opt/zbox/run/mysql/mysql /usr/bin/
EXPOSE 80
# Persistence directory
VOLUME [ "/data"]
ENTRYPOINT ["/usr/bin/entrypoint.sh"]
