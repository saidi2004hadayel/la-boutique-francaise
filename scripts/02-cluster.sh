#!/usr/bin/env bash
# STEP 3 — Kubernetes base: namespace, secrets, MySQL, the Symfony deployment (waiting for its first image), Jenkins access.
# Run from the repo root in CloudShell:   bash scripts/02-cluster.sh
set -euo pipefail
source "$(dirname "$0")/env.sh"
install_tools
kube_login
cd "$REPO_ROOT"

kubectl create namespace symfony --dry-run=client -o yaml | kubectl apply -f -

# --- Secrets (generated here, never stored in Git). Created only once per cluster. ---
if ! kubectl -n symfony get secret app-secrets >/dev/null 2>&1; then
  DBPASS=$(openssl rand -hex 12)
  kubectl -n symfony create secret generic app-secrets \
    --from-literal=APP_SECRET="$(openssl rand -hex 16)" \
    --from-literal=DB_PASSWORD="$DBPASS" \
    --from-literal=DATABASE_URL="mysql://root:${DBPASS}@mysql:3306/app?serverVersion=8.0&charset=utf8mb4"
  echo ">> secret app-secrets created"
fi

# Optional: extra variables of your app (STRIPE_*, MAILJET_*, DOMAIN...). Create a file .env.aws (NOT committed) with KEY=value lines.
if [ -f .env.aws ]; then
  kubectl -n symfony create secret generic app-extra --from-env-file=.env.aws --dry-run=client -o yaml | kubectl apply -f -
  echo ">> secret app-extra created from .env.aws"
fi

# --- Jenkins access: least-privilege ServiceAccount + kubeconfig uploaded to S3 (Jenkins downloads it at each build) ---
kubectl apply -f k8s/jenkins-rbac.yaml
echo ">> waiting for the ServiceAccount token"
for i in $(seq 1 30); do
  TOKEN=$(kubectl -n symfony get secret jenkins-deployer-token -o jsonpath='{.data.token}' 2>/dev/null | base64 -d || true)
  [ -n "$TOKEN" ] && break; sleep 2
done
[ -n "${TOKEN:-}" ] || { echo "ERROR: no token"; exit 1; }

SERVER=$(aws eks describe-cluster --name eks-shopops --query cluster.endpoint --output text)
CA=$(aws eks describe-cluster --name eks-shopops --query cluster.certificateAuthority.data --output text)
cat > /tmp/jenkins-kubeconfig.yaml <<EOF
apiVersion: v1
kind: Config
clusters:
- name: eks-shopops
  cluster: { server: $SERVER, certificate-authority-data: $CA }
users:
- name: jenkins-deployer
  user: { token: $TOKEN }
contexts:
- name: jenkins
  context: { cluster: eks-shopops, user: jenkins-deployer, namespace: symfony }
current-context: jenkins
EOF
aws s3 cp /tmp/jenkins-kubeconfig.yaml "s3://$STATE_BUCKET/jenkins/kubeconfig.yaml" --sse AES256 >/dev/null
rm -f /tmp/jenkins-kubeconfig.yaml
echo ">> kubeconfig for Jenkins uploaded"

# --- Deploy MySQL + the Symfony app. The images do not exist yet: pods wait (ImagePullBackOff) until Jenkins' first build. ---
sed -e "s#\${ECR_PHP}#$REGISTRY/symfony-php#g" \
    -e "s#\${ECR_NGINX}#$REGISTRY/symfony-nginx#g" \
    -e "s#\${TAG}#bootstrap#g" k8s/app.yaml | kubectl apply -f -

echo
kubectl -n symfony get pods
echo
echo "Jenkins : http://$(jenkins_ip):8080   user: admin   password: $(cat "$HOME/.shopops/jenkins-pass")"
echo "Next: bash scripts/03-first-build.sh"
