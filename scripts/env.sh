#!/usr/bin/env bash
# Sourced by every script. Sets region, tools, Terraform variables and generated passwords.
# Works in AWS CloudShell (recommended) or any Linux/macOS/WSL shell with the Learner Lab credentials configured.

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
export REPO_ROOT="$(cd "$SCRIPT_DIR/.." && pwd)"

export AWS_REGION=us-east-1 AWS_DEFAULT_REGION=us-east-1
export PATH="$HOME/bin:$PATH"
mkdir -p "$HOME/bin" "$HOME/.shopops"

# Terraform provider (~600 MB) goes to /tmp so the 1 GB CloudShell home stays free.
export TF_DATA_DIR=/tmp/tfdata
export TF_PLUGIN_CACHE_DIR=/tmp/tfplugins
export TF_IN_AUTOMATION=1
mkdir -p "$TF_DATA_DIR" "$TF_PLUGIN_CACHE_DIR"

if ! ACCOUNT=$(aws sts get-caller-identity --query Account --output text 2>/dev/null); then
  echo "ERROR: no AWS credentials. Is the Learner Lab started (green dot)? In CloudShell they are automatic." >&2
  return 1 2>/dev/null || exit 1
fi
export ACCOUNT
export STATE_BUCKET="shopops-tfstate-$ACCOUNT"
export REGISTRY="$ACCOUNT.dkr.ecr.$AWS_REGION.amazonaws.com"

# Repo URL + branch for the Jenkins job (credentials, if any, are stripped)
export TF_VAR_repo_url="$(git -C "$REPO_ROOT" config --get remote.origin.url | sed -E 's#https://[^@/]*@#https://#')"
export TF_VAR_git_branch="$(git -C "$REPO_ROOT" rev-parse --abbrev-ref HEAD)"

# Generated once, kept between sessions in ~/.shopops
[ -s "$HOME/.shopops/jenkins-pass" ] || openssl rand -base64 24 | tr -dc 'A-Za-z0-9' | cut -c1-20 > "$HOME/.shopops/jenkins-pass"
[ -s "$HOME/.shopops/grafana-pass" ] || openssl rand -base64 24 | tr -dc 'A-Za-z0-9' | cut -c1-20 > "$HOME/.shopops/grafana-pass"
export TF_VAR_jenkins_admin_password="$(cat "$HOME/.shopops/jenkins-pass")"
export GRAFANA_PASSWORD="$(cat "$HOME/.shopops/grafana-pass")"

jenkins_ip() {
  aws ec2 describe-instances --filters Name=tag:Name,Values=shopops-jenkins Name=instance-state-name,Values=running \
    --query 'Reservations[].Instances[].PublicIpAddress' --output text
}

install_tools() {
  local arch; case "$(uname -m)" in aarch64|arm64) arch=arm64;; *) arch=amd64;; esac
  if ! command -v terraform >/dev/null; then
    echo ">> installing terraform"; curl -fsSL -o /tmp/tf.zip "https://releases.hashicorp.com/terraform/1.9.8/terraform_1.9.8_linux_${arch}.zip"
    (cd /tmp && unzip -qo tf.zip terraform && mv terraform "$HOME/bin/" && rm tf.zip)
  fi
  if ! command -v kubectl >/dev/null; then
    echo ">> installing kubectl"; curl -fsSL -o "$HOME/bin/kubectl" "https://dl.k8s.io/release/v1.34.0/bin/linux/${arch}/kubectl"; chmod +x "$HOME/bin/kubectl"
  fi
  if ! command -v helm >/dev/null; then
    echo ">> installing helm"; curl -fsSL "https://get.helm.sh/helm-v3.16.3-linux-${arch}.tar.gz" | tar xz -C /tmp
    mv "/tmp/linux-${arch}/helm" "$HOME/bin/helm"
  fi
}

kube_login() {
  aws eks update-kubeconfig --name eks-shopops --region "$AWS_REGION" >/dev/null
}
