#!/usr/bin/env bash
# STEPS 6+7 — prove CloudWatch -> SNS -> Lambda -> DynamoDB/S3, the HPA, and the crash alert.
# Run from the repo root in CloudShell:   bash scripts/05-verify.sh
set -uo pipefail
source "$(dirname "$0")/env.sh"
kube_login

echo "=== 1. CloudWatch alarm -> SNS -> Lambda -> DynamoDB + S3 ==="
aws cloudwatch set-alarm-state --alarm-name shopops-node-cpu-high --state-value ALARM --state-reason "manual test from 05-verify.sh"
sleep 15
echo "--- DynamoDB shopops-incidents:"
aws dynamodb scan --table-name shopops-incidents --query 'Items[].[alarm.S,state.S,timestamp.S]' --output table
echo "--- S3 objects:"
aws s3 ls "s3://shopops-incidents-$ACCOUNT/incidents/" --recursive
echo "--- Lambda log (take a screenshot):"
aws logs tail /aws/lambda/shopops-incident-handler --since 5m | tail -15

echo
echo "=== 2. HPA load test (90 s) ==="
kubectl -n symfony get hpa
kubectl -n symfony delete pod load --ignore-not-found >/dev/null
kubectl -n symfony run load --image=busybox:1.36 --restart=Never -- \
  sh -c 'for i in 1 2 3 4 5 6; do (while true; do wget -q -O- http://symfony >/dev/null 2>&1; done) & done; sleep 600'
for i in 1 2 3 4 5 6 7 8 9; do sleep 10; kubectl -n symfony get hpa symfony --no-headers; done
kubectl -n symfony get pods -l app=symfony
kubectl -n symfony delete pod load --ignore-not-found >/dev/null

echo
echo "=== 3. Crash-loop alert (Prometheus) ==="
kubectl -n symfony run crashme --image=busybox:1.36 --restart=Always -- sh -c 'exit 1'
echo "Wait ~3 min, then Grafana > Alerting > Alert rules: PodInCrashLoopBackOff must be Firing. Screenshot it."
echo "Then clean the test pod:  kubectl -n symfony delete pod crashme"

echo
echo "=== 4. Rolling update / rollback history ==="
kubectl -n symfony rollout history deployment/symfony
echo "Rollback test:  kubectl -n symfony rollout undo deployment/symfony"
