# ShopOps for your Symfony app — step-by-step guide (AWS Learner Lab, budget ≈ $50)

## 0. What changes compared with the teacher's version

| Teacher's version | Your version |
|---|---|
| 5 microservices (ui, catalog, cart, orders, checkout) | **1 Deployment `symfony`** = 1 pod with 2 containers: `nginx` + `php-fpm` (same as your compose file) |
| Public AWS images | **2 images you build**: `symfony-php` (code + vendor baked in) and `symfony-nginx` (public/ + nginx conf) |
| DynamoDB `carts` | DynamoDB `shopops-sessions` (shared PHP sessions, needed because HPA runs 2–5 replicas) |
| Namespace `retail` | Namespace `symfony` |
| MySQL/Redis in pods | MySQL in a pod (StatefulSet + gp3 volume). No Redis needed |

Two changes you must make because of Kubernetes:
1. **No more bind mount.** The code is copied into the images (`Dockerfile.php`, `Dockerfile.nginx`).
2. **`fastcgi_pass php:9000` → `127.0.0.1:9000`** in nginx.conf (both containers share one pod). Already done in `docker/nginx.k8s.conf`. If your own `nginx.conf` has custom rules, merge them into that file.

Copy everything in this folder to the **root of your Symfony repo**, keeping the paths.

## Budget (us-east-1, approximate)

| Resource | $/hour | $ per 4 h session |
|---|---|---|
| EKS control plane | 0.10 | 0.40 |
| 2 × t3.medium | 0.083 | 0.33 |
| Jenkins t3.small | 0.021 | 0.08 |
| Load balancer (Classic ELB) | 0.025 | 0.10 |
| EBS volumes (≈ 12 GB), Lambda, SNS, DynamoDB, S3 | ≈ 0.01 | 0.04 |
| **Total** | **≈ 0.24** | **≈ 1.0** |

Left running 24 h/day it is ≈ $5.8/day, which burns $50 in about 8 days. **Destroy everything at the end of each work session** (`scripts/cleanup.sh`); rebuilding takes ~15–20 min. Total for the whole project: roughly $15–25.
EKS version: keep `k8s_version` in **standard support** (1.33–1.36 today). Older versions (1.30–1.32) are in extended support and cost 6× more for the control plane.

Tools needed on your laptop: AWS CLI, Terraform, kubectl, Helm, Docker.

---

## Step 1 — Initialization & FinOps (1 h)

1. Create a GitHub repo `shopops-symfony` from your project, add the files from this folder, commit. **Never commit** `.env.local`, `*.tfstate`, kubeconfigs.
2. Start the Learner Lab, copy the AWS CLI credentials into `~/.aws/credentials` (they change each session), then:
   ```bash
   aws sts get-caller-identity
   aws iam get-role --role-name LabRole
   ```
3. Budget alert (may be blocked in Learner Lab; if it fails, mention it in your report and track the lab's own balance display):
   ```bash
   ACCOUNT=$(aws sts get-caller-identity --query Account --output text)
   aws budgets create-budget --account-id $ACCOUNT \
     --budget '{"BudgetName":"shopops-10usd","BudgetLimit":{"Amount":"10","Unit":"USD"},"TimeUnit":"MONTHLY","BudgetType":"COST"}'
   ```
4. Terraform remote state (created once; it costs almost nothing, so you keep it between sessions):
   ```bash
   BUCKET=shopops-tfstate-$ACCOUNT
   aws s3api create-bucket --bucket $BUCKET --region us-east-1
   aws s3api put-bucket-versioning --bucket $BUCKET --versioning-configuration Status=Enabled
   aws dynamodb create-table --table-name shopops-tf-lock \
     --attribute-definitions AttributeName=LockID,AttributeType=S \
     --key-schema AttributeName=LockID,KeyType=HASH --billing-mode PAY_PER_REQUEST
   ```
   Put `$BUCKET` in `terraform/main.tf` (backend block).

## Step 2 — Terraform foundation (3 h)

Files: `terraform/main.tf` (VPC, 2 public subnets, IGW, ECR ×2, DynamoDB ×2, EKS, 2 × t3.medium, EBS CSI + metrics-server add-ons), `jenkins.tf`, `serverless.tf`, `jenkins-userdata.sh`, `lambda/handler.py`.

```bash
cd terraform
terraform init
terraform plan  -var="my_ip_cidr=$(curl -s https://checkip.amazonaws.com)/32"
terraform apply -var="my_ip_cidr=$(curl -s https://checkip.amazonaws.com)/32"   # ~12-15 min
aws eks update-kubeconfig --name eks-shopops --region us-east-1
kubectl get nodes        # 2 nodes Ready
```
Save the outputs: `terraform output`.

## Step 3 — Deploy your Symfony app (2.5 h)

1. **First image push by hand** (Jenkins will take over in step 4):
   ```bash
   cd ..   # repo root
   ACCOUNT=$(aws sts get-caller-identity --query Account --output text)
   REG=$ACCOUNT.dkr.ecr.us-east-1.amazonaws.com
   aws ecr get-login-password --region us-east-1 | docker login --username AWS --password-stdin $REG
   docker build -f Dockerfile.php   -t $REG/symfony-php:v1 .
   docker build -f Dockerfile.nginx -t $REG/symfony-nginx:v1 .
   docker push $REG/symfony-php:v1 && docker push $REG/symfony-nginx:v1
   ```
   Test locally first if you can (`docker run`), a broken image is the #1 cause of lost time.
2. **Secrets** (created by hand, never in Git):
   ```bash
   kubectl apply -f k8s/app.yaml --dry-run=client -o name >/dev/null   # sanity check of syntax
   kubectl create namespace symfony
   DBPASS=$(openssl rand -hex 12)
   kubectl -n symfony create secret generic app-secrets \
     --from-literal=APP_SECRET=$(openssl rand -hex 16) \
     --from-literal=DB_PASSWORD=$DBPASS \
     --from-literal=DATABASE_URL="mysql://root:$DBPASS@mysql:3306/app?serverVersion=8.0&charset=utf8mb4"
   ```
   (Using PostgreSQL? Tell me and I'll swap the StatefulSet and the Dockerfile extension.)
3. **Deploy:**
   ```bash
   export ECR_PHP=$REG/symfony-php ECR_NGINX=$REG/symfony-nginx TAG=v1
   envsubst < k8s/app.yaml | kubectl apply -f -
   kubectl -n symfony get pods -w
   kubectl -n symfony get svc symfony        # EXTERNAL-IP = your public URL (takes 2-3 min)
   ```
4. **Database schema:**
   ```bash
   kubectl -n symfony exec deploy/symfony -c php -- php bin/console doctrine:migrations:migrate -n
   ```
5. **DynamoDB connection (sessions)**, in your Symfony project:
   ```bash
   composer require aws/aws-sdk-php
   ```
   `config/services.yaml`:
   ```yaml
   services:
       Aws\DynamoDb\DynamoDbClient:
           arguments:
               - { region: '%env(AWS_REGION)%', version: 'latest' }
       Aws\DynamoDb\SessionHandler:
           factory: ['Aws\DynamoDb\SessionHandler', 'fromClient']
           arguments:
               - '@Aws\DynamoDb\DynamoDbClient'
               - { table_name: '%env(SESSIONS_TABLE)%', hash_key: 'id', session_lifetime: 1800 }
   ```
   `config/packages/framework.yaml`: `framework: { session: { handler_id: Aws\DynamoDb\SessionHandler } }`
   Credentials come from LabRole via the node's instance metadata, so there are no keys in the code. Check with `aws dynamodb scan --table-name shopops-sessions` after logging in on the site. (Add `AWS_REGION` and `SESSIONS_TABLE` to your `.env` defaults for local dev.)

## Step 4 — Jenkins CI/CD (3.5 h)

1. Open `terraform output jenkins_url`. Wait ~5 min after apply (user-data installs everything). Unlock with:
   `ssh ec2-user@<ip> sudo cat /var/lib/jenkins/secrets/initialAdminPassword` (needs an EC2 key pair; if you have none, use the EC2 console "Connect" button instead).
2. Install suggested plugins + **GitHub** plugin. Create an admin user.
3. Kubernetes access for Jenkins (least privilege, no IAM mapping needed):
   ```bash
   kubectl apply -f k8s/jenkins-rbac.yaml
   bash scripts/jenkins-kubeconfig.sh      # creates jenkins-kubeconfig.yaml
   ```
   Jenkins → Manage Credentials → Global → Add → **Secret file** → upload it, ID = `kubeconfig`. Then delete the local file.
4. New item → **Pipeline** → "Pipeline script from SCM" → your repo, path `Jenkinsfile`. Tick "GitHub hook trigger".
5. GitHub repo → Settings → Webhooks → `http://<jenkins-ip>:8080/github-webhook/`, content type `application/json`, event "push".
6. Push a visible change (e.g. page title) → Jenkins builds → `kubectl rollout status` OK → refresh the site.

Notes: the Jenkins public IP changes at every new session, so update the webhook each time. The pipeline pushes to ECR using the instance profile (no keys). On failure it runs `rollout undo` automatically.

## Step 5 — Prometheus & Grafana (3 h)

```bash
helm repo add prometheus-community https://prometheus-community.github.io/helm-charts
helm repo update
# edit monitoring/values.yaml: set a Grafana password
helm install monitoring prometheus-community/kube-prometheus-stack -n monitoring --create-namespace -f monitoring/values.yaml
kubectl -n monitoring get pvc            # Bound, storage class gp3
kubectl -n monitoring port-forward svc/monitoring-grafana 3000:80
```
Grafana on http://localhost:3000 (user `admin`). Built-in Kubernetes dashboards exist; filter on namespace `symfony`; export one as JSON for the deliverable.
Alert test:
```bash
kubectl apply -f monitoring/alert-rules.yaml
kubectl -n symfony run crashme --image=busybox -- sh -c "exit 1"      # crash loop
kubectl -n monitoring port-forward svc/monitoring-kube-prometheus-prometheus 9090:9090   # Alerts tab
kubectl -n symfony delete pod crashme
```

## Step 6 — CloudWatch & serverless remediation (3 h)

Already created by Terraform in step 2 (`serverless.tf`): alarm `shopops-node-cpu-high` (>75 %) → SNS `shopops-alerts` → Lambda `shopops-incident-handler` (LabRole) → DynamoDB `shopops-incidents` + JSON in S3.
Test without waiting for real load:
```bash
aws cloudwatch set-alarm-state --alarm-name shopops-node-cpu-high --state-value ALARM --state-reason "manual test"
aws dynamodb scan --table-name shopops-incidents
aws s3 ls s3://shopops-incidents-$ACCOUNT/incidents/ --recursive
aws logs tail /aws/lambda/shopops-incident-handler
```
For the "CloudWatch vs Prometheus comparison" deliverable: compare the same CPU spike seen in both (step 7 load test).

## Step 7 — HPA, rolling update/rollback, post-mortem, cleanup (2 h)

1. HPA is in `k8s/app.yaml` (2–5 replicas, 60 % CPU; needs metrics-server, installed by Terraform). `kubectl -n symfony get hpa`
2. Load test (from your laptop or a temporary pod):
   ```bash
   kubectl -n symfony run load --rm -it --image=busybox --restart=Never -- \
     sh -c 'while true; do wget -q -O- http://symfony >/dev/null; done'
   kubectl -n symfony get hpa -w
   ```
3. Rolling update / rollback:
   ```bash
   kubectl -n symfony rollout history deployment/symfony
   kubectl -n symfony rollout undo deployment/symfony
   ```
4. Write the 1-page blameless post-mortem (use the alert/incident from steps 5–6 or a failed deploy): timeline, impact, root cause, what worked, action items.
5. **Cleanup (every session):** `bash scripts/cleanup.sh`, then check that every list printed at the end is empty.

---

## Deliverables checklist

| Criterion | Where |
|---|---|
| IaC, no NAT, LabRole, remote state | `terraform/`, step 1 |
| Jenkins pipeline + webhook | `Jenkinsfile`, step 4 |
| K8s: probes, rolling update, HPA | `k8s/app.yaml`, step 7 |
| Prometheus/Grafana on gp3, alert, JSON dashboard | `monitoring/`, step 5 |
| DynamoDB + CloudWatch → SNS → Lambda → S3 | steps 3 and 6 |
| Security/FinOps: no keys in Git, restricted ports, CLI-verified cleanup | LabRole everywhere, SG limited to your IP (22), `cleanup.sh` |
| README, 5–8 min video, post-mortem, defense | README with these steps; record the video while the stack is up |

## Known risk points (check these first if something breaks)

- **Jenkins can't reach `LabInstanceProfile`**: name differs in your account → `aws iam list-instance-profiles`.
- **ELB stuck in `<pending>`**: subnet tags are in `main.tf`; wait 3 min; `kubectl describe svc symfony`.
- **Pods can't get AWS credentials** (DynamoDB sessions): the launch template sets hop limit 2; if you changed it, sessions fail.
- **`cache:warmup` fails in Docker build**: your app may need other env vars at build time; add dummy values in `Dockerfile.php`.
- **Assets missing (Webpack Encore/AssetMapper)**: run the asset build in `Dockerfile.nginx` stage before `COPY public`.
- Learner Lab credentials expire each session: re-copy them, then `aws eks update-kubeconfig` again.
