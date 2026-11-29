#!/usr/bin/env bash
# Mandatory FinOps protocol before closing each Learner Lab session.
# Order matters: delete the load balancer and volumes BEFORE terraform destroy,
# otherwise leftover ENIs/volumes block the VPC deletion and keep billing.
set -uo pipefail
aws eks update-kubeconfig --name eks-shopops --region us-east-1 || true

kubectl delete hpa --all -n symfony || true
kubectl delete svc --all -n symfony || true          # removes the ELB
kubectl delete pvc --all -n symfony || true          # removes MySQL's EBS volume
helm uninstall monitoring -n monitoring || true
kubectl delete pvc --all -n monitoring || true       # removes Prometheus/Grafana EBS volumes
sleep 60                                              # let AWS finish deleting the ELB/ENIs

(cd "$(dirname "$0")/../terraform" && terraform destroy -auto-approve)

echo "=== Verification (every list should be empty) ==="
aws eks list-clusters --region us-east-1 --query clusters
aws ec2 describe-instances --region us-east-1 \
  --filters Name=instance-state-name,Values=running,pending \
  --query 'Reservations[].Instances[].[InstanceId,InstanceType]' --output text
aws elb describe-load-balancers --region us-east-1 --query 'LoadBalancerDescriptions[].LoadBalancerName'
aws elbv2 describe-load-balancers --region us-east-1 --query 'LoadBalancers[].LoadBalancerName'
aws ec2 describe-volumes --region us-east-1 --filters Name=status,Values=available,in-use \
  --query 'Volumes[].[VolumeId,Size,State]' --output text
aws ec2 describe-nat-gateways --region us-east-1 --filter Name=state,Values=available --query 'NatGateways[].NatGatewayId'
