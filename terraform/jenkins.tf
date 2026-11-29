# terraform/jenkins.tf — Jenkins on EC2 t3.small with the Learner Lab instance profile (no AWS keys)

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
    description = "SSH from my IP only"
    from_port   = 22
    to_port     = 22
    protocol    = "tcp"
    cidr_blocks = [var.my_ip_cidr]
  }

  ingress {
    description = "Jenkins UI + GitHub webhook"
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
  instance_type          = "t3.small"
  subnet_id              = aws_subnet.public[0].id
  vpc_security_group_ids = [aws_security_group.jenkins.id]
  iam_instance_profile   = "LabInstanceProfile" # instance profile that wraps LabRole in Learner Lab
  user_data              = file("${path.module}/jenkins-userdata.sh")

  root_block_device {
    volume_size = 20
    volume_type = "gp3"
  }

  tags = { Name = "shopops-jenkins", Project = "shopops" }
}

output "jenkins_url" { value = "http://${aws_instance.jenkins.public_ip}:8080" }
output "jenkins_ssh" { value = "ssh -i <your-key> ec2-user@${aws_instance.jenkins.public_ip}" }
