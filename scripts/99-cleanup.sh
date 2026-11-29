#!/usr/bin/env bash
# MANDATORY at the end of EVERY work session. Deletes everything that bills, then proves it.
# Run from the repo root in CloudShell:   bash scripts/99-cleanup.sh
# Order matters: load balancers + volumes first, otherwise leftover ENIs block the VPC deletion.
set -uo pipefail
source "$(dirname "$0")/env.sh"
install_tools
kube_login 2>/dev/null || true

helm uninstall monitoring -n monitoring 2>/dev/null || true
kubectl delete svc --all -n monitoring --ignore-not-found 2>/dev/null || true
kubectl delete pvc --all -n monitoring --ignore-not-found 2>/dev/null || true
kubectl delete hpa --all -n symfony --ignore-not-found 2>/dev/null || true
kubectl delete svc --all -n symfony --ignore-not-found 2>/dev/null || true     # removes the ELB
kubectl delete pvc --all -n symfony --ignore-not-found 2>/dev/null || true     # removes MySQL's EBS volume
echo ">> waiting 90 s for AWS to remove load balancers and ENIs"; sleep 90

aws s3 rm "s3://$STATE_BUCKET/jenkins/" --recursive >/dev/null 2>&1 || true

cd "$REPO_ROOT/terraform"
terraform init -input=false -reconfigure -backend-config="bucket=$STATE_BUCKET" >/dev/null
terraform destroy -auto-approve -input=false || { echo "destroy failed: re-run this script once more"; exit 1; }

echo
echo "=== VERIFICATION (every list below must be empty) ==="
echo "EKS clusters:";        aws eks list-clusters --query clusters --output text
echo "Running EC2:";         aws ec2 describe-instances --filters Name=instance-state-name,Values=running,pending --query 'Reservations[].Instances[].[InstanceId,InstanceType]' --output text
echo "Classic ELB:";         aws elb   describe-load-balancers --query 'LoadBalancerDescriptions[].LoadBalancerName' --output text
echo "ALB/NLB:";             aws elbv2 describe-load-balancers --query 'LoadBalancers[].LoadBalancerName' --output text
echo "EBS volumes:";         aws ec2 describe-volumes --query 'Volumes[].[VolumeId,Size,State]' --output text
echo "NAT gateways:";        aws ec2 describe-nat-gateways --filter Name=state,Values=available,pending --query 'NatGateways[].NatGatewayId' --output text
echo "Elastic IPs:";         aws ec2 describe-addresses --query 'Addresses[].PublicIp' --output text
echo
echo "(The state bucket $STATE_BUCKET and the lock table stay: they cost cents and let you rebuild tomorrow.)"
