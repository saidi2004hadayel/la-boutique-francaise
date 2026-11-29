# terraform/jenkins.tf — Jenkins on EC2 (Learner Lab instance profile = LabRole, no AWS keys anywhere)

data "aws_ami" "al2023" {
  most_recent = true
  owners      = ["amazon"]
  filter {
    name   = "name"
    values = ["al2023-ami-2023*-x86_64"]
  }
}

resource "aws_security_group" "jenkins" {
  name   = "shopops-jenkins"
  vpc_id = aws_vpc.main.id

  ingress {
    description = "Jenkins UI + GitHub webhook (login protected)"
    from_port   = 8080
    to_port     = 8080
    protocol    = "tcp"
    cidr_blocks = [var.jenkins_ui_cidr]
  }

  egress {
    from_port   = 0
    to_port     = 0
    protocol    = "-1"
    cidr_blocks = ["0.0.0.0/0"]
  }
}

resource "aws_instance" "jenkins" {
  ami                    = data.aws_ami.al2023.id
  instance_type          = "t3.medium" # docker builds (composer + npm) need >2 GB RAM
  subnet_id              = aws_subnet.public[0].id
  vpc_security_group_ids = [aws_security_group.jenkins.id]
  iam_instance_profile   = "LabInstanceProfile" # instance profile wrapping LabRole in Learner Lab

  user_data = templatefile("${path.module}/jenkins-userdata.sh.tftpl", {
    repo_url       = var.repo_url
    git_branch     = var.git_branch
    admin_password = var.jenkins_admin_password
  })
  user_data_replace_on_change = true

  metadata_options {
    http_tokens                 = "required"
    http_put_response_hop_limit = 2
  }

  root_block_device {
    volume_size = 30
    volume_type = "gp3"
  }

  tags = { Name = "shopops-jenkins", Project = "shopops" }
}

output "jenkins_url" { value = "http://${aws_instance.jenkins.public_ip}:8080" }
