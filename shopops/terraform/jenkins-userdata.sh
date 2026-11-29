#!/bin/bash
# Jenkins + Docker + Trivy + kubectl + aws-cli (aws-cli is preinstalled on Amazon Linux 2023)
set -eux
dnf install -y docker git java-17-amazon-corretto-headless wget
systemctl enable --now docker

wget -O /etc/yum.repos.d/jenkins.repo https://pkg.jenkins.io/redhat-stable/jenkins.repo
rpm --import https://pkg.jenkins.io/redhat-stable/jenkins.io-2023.key
dnf install -y jenkins
usermod -aG docker jenkins

curl -fsSL -o /usr/local/bin/kubectl "https://dl.k8s.io/release/$(curl -fsSL https://dl.k8s.io/release/stable.txt)/bin/linux/amd64/kubectl"
chmod +x /usr/local/bin/kubectl

curl -sfL https://raw.githubusercontent.com/aquasecurity/trivy/main/contrib/install.sh | sh -s -- -b /usr/local/bin

systemctl enable --now jenkins
# First admin password: sudo cat /var/lib/jenkins/secrets/initialAdminPassword
