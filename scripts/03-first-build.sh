#!/usr/bin/env bash
# STEP 4 — wait for Jenkins to finish installing itself, trigger the first pipeline run, wait for the site URL.
# Run from the repo root in CloudShell:   bash scripts/03-first-build.sh
set -euo pipefail
source "$(dirname "$0")/env.sh"
kube_login

JIP=$(jenkins_ip); [ -n "$JIP" ] || { echo "Jenkins instance not found. Did 01-infra.sh succeed?"; exit 1; }
J="http://$JIP:8080"; AUTH="admin:$(cat "$HOME/.shopops/jenkins-pass")"

echo ">> waiting for Jenkins + the job 'shopops-symfony' (up to 20 min after terraform apply)"
for i in $(seq 1 120); do
  code=$(curl -s -o /dev/null -w '%{http_code}' -u "$AUTH" "$J/job/shopops-symfony/api/json" || true)
  [ "$code" = "200" ] && break
  printf '.'; sleep 10
done
echo
[ "$code" = "200" ] || { echo "Jenkins not ready. See the log: EC2 console > shopops-jenkins > Actions > Monitor and troubleshoot > Get system log"; exit 1; }

# POST needs a crumb bound to a cookie session
JAR=$(mktemp)
CRUMB=$(curl -s -c "$JAR" -u "$AUTH" "$J/crumbIssuer/api/json" | python3 -c 'import sys,json; d=json.load(sys.stdin); print(d["crumbRequestField"]+":"+d["crumb"])')
curl -s -b "$JAR" -u "$AUTH" -H "$CRUMB" -X POST "$J/job/shopops-symfony/build" -o /dev/null -w "build triggered (HTTP %{http_code})\n"
echo ">> follow it live: $J/job/shopops-symfony/lastBuild/console   (admin / $(cat "$HOME/.shopops/jenkins-pass"))"

echo ">> waiting for the build to finish (first build ~8-12 min: composer + npm + push)"
for i in $(seq 1 120); do
  sleep 10
  RES=$(curl -s -u "$AUTH" "$J/job/shopops-symfony/lastBuild/api/json" | python3 -c 'import sys,json; d=json.load(sys.stdin); print("RUNNING" if d["building"] else d["result"])' 2>/dev/null || echo "WAIT")
  [ "$RES" = "RUNNING" ] || [ "$RES" = "WAIT" ] || break
  printf '.'
done
echo; echo "Build result: $RES"
[ "$RES" = "SUCCESS" ] || [ "$RES" = "UNSTABLE" ] || { echo "Open the console link above to see which stage failed."; exit 1; }

echo ">> waiting for the load balancer"
for i in $(seq 1 60); do
  HOST=$(kubectl -n symfony get svc symfony -o jsonpath='{.status.loadBalancer.ingress[0].hostname}' 2>/dev/null || true)
  [ -n "$HOST" ] && break; sleep 10
done
echo
echo "YOUR SITE : http://$HOST   (DNS can take 2-3 more minutes)"
echo "GitHub webhook (optional, instant builds): http://$JIP:8080/github-webhook/   (Jenkins also polls Git every 2 min)"
echo "Next: bash scripts/04-monitoring.sh"
