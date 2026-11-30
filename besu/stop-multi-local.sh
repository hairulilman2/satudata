#!/usr/bin/env sh
cd "$(dirname "$0")"
[ -f nodes/pids ] && kill $(cat nodes/pids) 2>/dev/null && : > nodes/pids && echo "Node dihentikan."
