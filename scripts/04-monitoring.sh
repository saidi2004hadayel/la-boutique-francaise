#!/usr/bin/env bash
# STEP 5 — Prometheus + Grafana (gp3 volumes) + alert rules.
# Run from the repo root in CloudShell:   bash scripts/04-monitoring.sh
set -euo pipefail
source "$(dirname "$0")/env.sh"
install_tools
kube_login
cd "$REPO_ROOT"

helm repo add prometheus-community https://prometheus-community.github.io/helm-charts >/dev/null 2>&1 || true
helm repo update >/dev/null
helm upgrade --install monitoring prometheus-community/kube-prometheus-stack \
  -n monitoring --create-namespace -f monitoring/values.yaml \
  --set grafana.adminPassword="$GRAFANA_PASSWORD" --wait --timeout 10m

kubectl apply -f monitoring/alert-rules.yaml
kubectl -n monitoring get pvc

echo ">> waiting for the Grafana load balancer"
for i in $(seq 1 60); do
  HOST=$(kubectl -n monitoring get svc monitoring-grafana -o jsonpath='{.status.loadBalancer.ingress[0].hostname}' 2>/dev/null || true)
  [ -n "$HOST" ] && break; sleep 10
done
echo
echo "GRAFANA : http://$HOST   user: admin   password: $GRAFANA_PASSWORD"
echo "Dashboards > 'Kubernetes / Compute Resources / Namespace (Pods)' > namespace = symfony"
echo "Next: bash scripts/05-verify.sh"
