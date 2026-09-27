FROM busybox:1.37.0-musl AS busybox

FROM pingcap/tiflash:v8.5.4

COPY --from=busybox /bin/busybox /bin/busybox