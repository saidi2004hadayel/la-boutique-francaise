# terraform/main.tf — Foundation for AWS Academy Learner Lab (LabRole, public subnets, no NAT Gateway)
terraform {
  required_version = ">= 1.5"

  required_providers {
    aws     = { source = "hashicorp/aws", version = "~> 5.0" }
    archive = { source = "hashicorp/archive", version = "~> 2.4" }
  }

  # Bucket is passed by scripts/01-infra.sh (-backend-config="bucket=..."), nothing to edit here.
  backend "s3" {
    key            = "shopops/terraform.tfstate"
    region         = "us-east-1"
    dynamodb_table = "shopops-tf-lock"
    encrypt        = true
  }
}

provider "aws" {
  region = var.region
}

variable "region" {
  type    = string
  default = "us-east-1"
}

# IMPORTANT: use a version in STANDARD support. Older ones (1.30-1.32) bill extended support (~$0.60/h).
variable "k8s_version" {
  type    = string
  default = "1.34"
}

variable "repo_url" {
  type        = string
  description = "Public HTTPS URL of your GitHub repo (set automatically by scripts/env.sh)"
}

variable "git_branch" {
  type    = string
  default = "main"
}

variable "jenkins_admin_password" {
  type      = string
  sensitive = true
}

variable "jenkins_ui_cidr" {
  type        = string
  default     = "0.0.0.0/0"
  description = "Who can reach Jenkins :8080 (login protected). Keep open for GitHub webhooks."
}

data "aws_caller_identity" "current" {}
data "aws_availability_zones" "available" { state = "available" }
data "aws_iam_role" "lab_role" { name = "LabRole" }

locals {
  cluster_name = "eks-shopops"
  azs          = slice(data.aws_availability_zones.available.names, 0, 2)
  tags         = { Project = "shopops" }
}

# ---------------- Network: VPC 10.0.0.0/16, 2 public subnets, IGW ----------------
resource "aws_vpc" "main" {
  cidr_block           = "10.0.0.0/16"
  enable_dns_hostnames = true
  enable_dns_support   = true
  tags                 = merge(local.tags, { Name = "shopops-vpc" })
}

resource "aws_internet_gateway" "igw" {
  vpc_id = aws_vpc.main.id
  tags   = merge(local.tags, { Name = "shopops-igw" })
}

resource "aws_subnet" "public" {
  count                   = 2
  vpc_id                  = aws_vpc.main.id
  cidr_block              = cidrsubnet(aws_vpc.main.cidr_block, 8, count.index)
  availability_zone       = local.azs[count.index]
  map_public_ip_on_launch = true

  tags = merge(local.tags, {
    Name                                          = "shopops-public-${count.index}"
    "kubernetes.io/role/elb"                      = "1"
    "kubernetes.io/cluster/${local.cluster_name}" = "shared"
  })
}

resource "aws_route_table" "public" {
  vpc_id = aws_vpc.main.id
  route {
    cidr_block = "0.0.0.0/0"
    gateway_id = aws_internet_gateway.igw.id
  }
  tags = merge(local.tags, { Name = "shopops-public-rt" })
}

resource "aws_route_table_association" "public" {
  count          = 2
  subnet_id      = aws_subnet.public[count.index].id
  route_table_id = aws_route_table.public.id
}

# ---------------- ECR: one repo per image of your Symfony pod ----------------
resource "aws_ecr_repository" "php" {
  name         = "symfony-php"
  force_delete = true
}

resource "aws_ecr_repository" "nginx" {
  name         = "symfony-nginx"
  force_delete = true
}

# ---------------- DynamoDB (on-demand): sessions for the app + incidents for the Lambda ----------------
resource "aws_dynamodb_table" "sessions" {
  name         = "shopops-sessions"
  billing_mode = "PAY_PER_REQUEST"
  hash_key     = "id"
  attribute {
    name = "id"
    type = "S"
  }
}

resource "aws_dynamodb_table" "incidents" {
  name         = "shopops-incidents"
  billing_mode = "PAY_PER_REQUEST"
  hash_key     = "id"
  attribute {
    name = "id"
    type = "S"
  }
}

# ---------------- EKS: cluster + 2 x t3.medium, everything on LabRole ----------------
resource "aws_eks_cluster" "shopops" {
  name     = local.cluster_name
  role_arn = data.aws_iam_role.lab_role.arn
  version  = var.k8s_version

  vpc_config {
    subnet_ids              = aws_subnet.public[*].id
    endpoint_public_access  = true
    endpoint_private_access = false
  }

  access_config {
    authentication_mode                         = "API_AND_CONFIG_MAP"
    bootstrap_cluster_creator_admin_permissions = true
  }

  depends_on = [aws_route_table_association.public]
}

# Pods must reach the instance metadata service (hop limit 2) to get LabRole credentials
# (EBS CSI driver, DynamoDB session handler in the app).
resource "aws_launch_template" "workers" {
  name_prefix = "shopops-workers-"
  metadata_options {
    http_endpoint               = "enabled"
    http_tokens                 = "required"
    http_put_response_hop_limit = 2
  }
}

resource "aws_eks_node_group" "workers" {
  cluster_name    = aws_eks_cluster.shopops.name
  node_group_name = "shopops-workers"
  node_role_arn   = data.aws_iam_role.lab_role.arn
  subnet_ids      = aws_subnet.public[*].id
  instance_types  = ["t3.medium"]
  ami_type        = "AL2023_x86_64_STANDARD"
  disk_size       = null

  launch_template {
    id      = aws_launch_template.workers.id
    version = aws_launch_template.workers.latest_version
  }

  scaling_config {
    desired_size = 2
    max_size     = 3
    min_size     = 1
  }
}

# Add-ons: EBS CSI (gp3 volumes for MySQL/Prometheus/Grafana) + metrics-server (needed by the HPA)
resource "aws_eks_addon" "ebs_csi" {
  cluster_name = aws_eks_cluster.shopops.name
  addon_name   = "aws-ebs-csi-driver"
  depends_on   = [aws_eks_node_group.workers]
}

resource "aws_eks_addon" "metrics_server" {
  cluster_name = aws_eks_cluster.shopops.name
  addon_name   = "metrics-server"
  depends_on   = [aws_eks_node_group.workers]
}

# ---------------- Outputs ----------------
output "account_id" { value = data.aws_caller_identity.current.account_id }
output "ecr_php" { value = aws_ecr_repository.php.repository_url }
output "ecr_nginx" { value = aws_ecr_repository.nginx.repository_url }
output "cluster_name" { value = aws_eks_cluster.shopops.name }
output "asg_name" { value = aws_eks_node_group.workers.resources[0].autoscaling_groups[0].name }
output "sessions_table" { value = aws_dynamodb_table.sessions.name }
output "incidents_table" { value = aws_dynamodb_table.incidents.name }
