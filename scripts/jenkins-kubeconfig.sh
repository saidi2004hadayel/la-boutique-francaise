#!/usr/bin/env bash
# Build a kubeconfig for the jenkins-deployer ServiceAccount -> upload it to Jenkins as a "Secret file" credential (id: kubeconfig)
set -euo pipefail
NS=symfony
CLUSTER=eks-shopops
REGION=us-east-1

SERVER=$(aws eks describe-cluster --name "$CLUSTER" --region "$REGION" --query cluster.endpoint --output text)
CA=$(aws eks describe-cluster --name "$CLUSTER" --region "$REGION" --query cluster.certificateAuthority.data --output text)
TOKEN=$(kubectl -n "$NS" get secret jenkins-deployer-token -o jsonpath='{.data.token}' | base64 -d)

cat > jenkins-kubeconfig.yaml <<EOF
apiVersion: v1
kind: Config
clusters:
- name: $CLUSTER
  cluster:
    server: $SERVER
    certificate-authority-data: $CA
users:
- name: jenkins-deployer
  user:
    token: $TOKEN
contexts:
- name: jenkins
  context: { cluster: $CLUSTER, user: jenkins-deployer, namespace: $NS }
current-context: jenkins
EOF
echo "Created jenkins-kubeconfig.yaml (contains a token: do NOT commit it)."
