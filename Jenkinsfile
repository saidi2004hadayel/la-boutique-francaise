// Jenkinsfile — Build -> Trivy scan -> Push to ECR -> Deploy to EKS -> verify rollout
pipeline {
  agent any

  triggers { githubPush() }

  environment {
    AWS_REGION = 'us-east-1'
    CLUSTER    = 'eks-shopops'
    NAMESPACE  = 'symfony'
  }

  stages {
    stage('Prepare') {
      steps {
        script {
          env.ACCOUNT   = sh(script: 'aws sts get-caller-identity --query Account --output text', returnStdout: true).trim()
          env.REGISTRY  = "${env.ACCOUNT}.dkr.ecr.${env.AWS_REGION}.amazonaws.com"
          env.PHP_IMG   = "${env.REGISTRY}/symfony-php:${env.BUILD_NUMBER}"
          env.NGINX_IMG = "${env.REGISTRY}/symfony-nginx:${env.BUILD_NUMBER}"
        }
      }
    }

    stage('Build Docker images') {
      steps {
        sh '''
          docker build -f Dockerfile.php   -t $PHP_IMG   .
          docker build -f Dockerfile.nginx -t $NGINX_IMG .
        '''
      }
    }

    stage('Trivy security scan') {
      steps {
        // exit-code 0 = report only. Switch to 1 to fail the build on CRITICAL findings.
        sh '''
          trivy image --severity HIGH,CRITICAL --exit-code 0 $PHP_IMG
          trivy image --severity HIGH,CRITICAL --exit-code 0 $NGINX_IMG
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
        // "kubeconfig" = Secret file credential created in Jenkins (see GUIDE.md step 4)
        withCredentials([file(credentialsId: 'kubeconfig', variable: 'KUBECONFIG')]) {
          sh '''
            kubectl -n $NAMESPACE set image deployment/symfony php=$PHP_IMG nginx=$NGINX_IMG
            kubectl -n $NAMESPACE rollout status deployment/symfony --timeout=180s
          '''
        }
      }
    }
  }

  post {
    failure {
      withCredentials([file(credentialsId: 'kubeconfig', variable: 'KUBECONFIG')]) {
        sh 'kubectl -n $NAMESPACE rollout undo deployment/symfony || true'
      }
    }
    always { sh 'docker image prune -f || true'; cleanWs() }
  }
}
