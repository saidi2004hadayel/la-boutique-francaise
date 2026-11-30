// Jenkinsfile — Build -> Trivy scan -> Push to ECR -> Deploy to EKS -> DB migrations
// The job "shopops-symfony" that runs this file is created automatically by Terraform (see jenkins-userdata.sh.tftpl).
pipeline {
  agent any

  environment {
    AWS_REGION = 'us-east-1'
    NAMESPACE  = 'symfony'
  }

  stages {
    stage('Prepare') {
      steps {
        script {
          env.ACCOUNT      = sh(script: 'aws sts get-caller-identity --query Account --output text', returnStdout: true).trim()
          env.REGISTRY     = "${env.ACCOUNT}.dkr.ecr.${env.AWS_REGION}.amazonaws.com"
          env.PHP_IMG      = "${env.REGISTRY}/symfony-php:${env.BUILD_NUMBER}"
          env.NGINX_IMG    = "${env.REGISTRY}/symfony-nginx:${env.BUILD_NUMBER}"
          env.STATE_BUCKET = "shopops-tfstate-${env.ACCOUNT}"
          env.KUBECONFIG   = "${env.WORKSPACE}/.kubeconfig"
        }
      }
    }

    stage('Build Docker images') {
      steps {
        sh '''
          docker build -f Dockerfile --target php   -t $PHP_IMG   .
          docker build -f Dockerfile --target nginx -t $NGINX_IMG .
        '''
      }
    }

    stage('Trivy security scan') {
      steps {
        // Report only (exit-code 0). Set --exit-code 1 to block the pipeline on CRITICAL findings.
        sh '''
          trivy image --severity HIGH,CRITICAL --exit-code 0 $PHP_IMG   || echo "WARN: trivy could not scan php image"
          trivy image --severity HIGH,CRITICAL --exit-code 0 $NGINX_IMG || echo "WARN: trivy could not scan nginx image"
        '''
      }
    }

    stage('Push to Amazon ECR') {
      steps {
        sh '''
          aws ecr get-login-password --region $AWS_REGION | docker login --username AWS --password-stdin $REGISTRY
          docker push $PHP_IMG
          docker push $NGINX_IMG
        '''
      }
    }

    stage('Deploy to Amazon EKS') {
      steps {
        // kubeconfig of the least-privilege ServiceAccount "jenkins-deployer" is uploaded to S3 by scripts/02-cluster.sh
        sh '''
          aws s3 cp s3://$STATE_BUCKET/jenkins/kubeconfig.yaml $KUBECONFIG
          kubectl -n $NAMESPACE set image deployment/symfony php=$PHP_IMG nginx=$NGINX_IMG
          kubectl -n $NAMESPACE rollout status deployment/symfony --timeout=300s
        '''
      }
    }

    stage('Database migrations') {
      steps {
        // A migration problem marks the build UNSTABLE but does not roll back the new version.
        catchError(buildResult: 'UNSTABLE', stageResult: 'FAILURE') {
          sh '''
            kubectl -n $NAMESPACE rollout status statefulset/mysql --timeout=180s
            kubectl -n $NAMESPACE exec deploy/symfony -c php -- sh -c '
              if ls migrations/*.php >/dev/null 2>&1; then
                php bin/console doctrine:migrations:migrate -n --allow-no-migration
              else
                php bin/console doctrine:schema:update --force --complete
              fi
              php bin/console messenger:setup-transports -n || true'
          '''
        }
      }
    }
  }

  post {
    failure {
      // only if the deploy stage got far enough to download the kubeconfig
      sh '[ -f "$KUBECONFIG" ] && kubectl -n $NAMESPACE rollout undo deployment/symfony || true'
    }
    cleanup {
      sh 'docker image prune -f || true'
      deleteDir()
    }
  }
}
