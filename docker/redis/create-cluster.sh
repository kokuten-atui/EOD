#!/bin/sh
set -eu

if redis-cli -h redis-1 -p 6379 cluster info 2>/dev/null | grep -q 'cluster_state:ok'; then
    exit 0
fi

redis-cli --cluster create \
    redis-1:6379 \
    redis-2:6379 \
    redis-3:6379 \
    --cluster-replicas 0 \
    --cluster-yes