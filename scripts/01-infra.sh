#!/usr/bin/env bash
# STEP 1+2 — remote state, then the whole AWS foundation with Terraform (~15 min).
# Run from the repo root in CloudShell:   bash scripts/01-infra.sh
set -euo pipefail
source "$(dirname "$0")/env.sh"
install_tools

echo ">> account $ACCOUNT | repo $TF_VAR_repo_url | branch $TF_VAR_git_branch"

# --- Terraform remote state (S3 + DynamoDB lock): created once, kept between sessions ---
if ! aws s3api head-bucket --bucket "$STATE_BUCKET" 2>/dev/null; then
  echo ">> creating state bucket $STATE_BUCKET"
  aws s3api create-bucket --bucket "$STATE_BUCKET" --region us-east-1 >/dev/null
  aws s3api put-bucket-versioning --bucket "$STATE_BUCKET" --versioning-configuration Status=Enabled
  aws s3api put-bucket-encryption --bucket "$STATE_BUCKET" \
    --server-side-encryption-configuration '{"Rules":[{"ApplyServerSideEncryptionByDefault":{"SSEAlgorithm":"AES256"}}]}'
  aws s3api put-public-access-block --bucket "$STATE_BUCKET" \
    --public-access-block-configuration BlockPublicAcls=true,IgnorePublicAcls=true,BlockPublicPolicy=true,RestrictPublicBuckets=true
fi
if ! aws dynamodb describe-table --table-name shopops-tf-lock >/dev/null 2>&1; then
  echo ">> creating lock table"
  aws dynamodb create-table --table-name shopops-tf-lock \
    --attribute-definitions AttributeName=LockID,AttributeType=S \
    --key-schema AttributeName=LockID,KeyType=HASH --billing-mode PAY_PER_REQUEST >/dev/null
  aws dynamodb wait table-exists --table-name shopops-tf-lock
fi

# --- Terraform ---
cd "$REPO_ROOT/terraform"
terraform init -input=false -reconfigure -backend-config="bucket=$STATE_BUCKET"
terraform apply -auto-approve -input=false

kube_login
kubectl wait --for=condition=Ready nodes --all --timeout=300s
kubectl get nodes

echo
echo "OK. Jenkins is installing itself (takes ~8 min): $(terraform output -raw jenkins_url)"
echo "Next: bash scripts/02-cluster.sh"
