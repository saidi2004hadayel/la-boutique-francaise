# ShopOps × La Boutique Française — click-by-click guide

Everything runs from **AWS CloudShell** (a terminal inside the AWS console, already logged in with your Learner Lab credentials). You do not need to install anything on your laptop.

## What you do vs. what the scripts do

| You do | The scripts do automatically |
|---|---|
| Copy the ShopOps files into your repo, push | Create remote state, VPC, EKS, ECR, DynamoDB, Lambda, SNS, CloudWatch alarm |
| Open CloudShell, run 5 commands | Install Jenkins, create the admin user + the pipeline job, generate all passwords |
| Add the webhook in GitHub (optional, 1 URL) | Build both images, scan them, push to ECR, deploy, run the DB migrations |
| Take screenshots, record the video | Install Prometheus + Grafana, test alarm/HPA/alerts, destroy everything |

Cost: about **$0.26/hour** while running (≈ $1 per 4-hour session). **Run `99-cleanup.sh` at the end of every session.** Total project: roughly $15–25.

---

## Before you start (once, on your laptop / GitHub)

1. **Make the repo public** while you work (GitHub → repo → Settings → Danger Zone → Change visibility). Jenkins clones it without credentials, so a private repo makes the job fail. (Keep `.env.local` and all secrets out of Git anyway.)
2. In your repo, **delete the old files** `Dockerfile.php`, `Dockerfile.nginx`, `scripts/cleanup.sh`, `scripts/jenkins-kubeconfig.sh` (from the first version) and **copy this folder's content over your repo root**, so you have:
   ```
   Dockerfile  Jenkinsfile  config/packages/prod/dynamodb_session.yaml  docker/nginx.k8s.conf
   k8s/  monitoring/  scripts/  terraform/
   ```
   If you already have your own `nginx.conf`, compare it with `docker/nginx.k8s.conf` and copy any custom rules (upload size, redirects) into it. Do not change `fastcgi_pass 127.0.0.1:9000`.
3. Optional: if your app needs extra env variables in production (Stripe, Mailjet, `DOMAIN`…), create a file **`.env.aws`** at the repo root with `KEY=value` lines. Add `.env.aws` to `.gitignore`. Script 02 turns it into a Kubernetes secret.
4. Commit and push to GitHub.

## Session start (every time)

1. AWS Academy → your Learner Lab → **Start Lab**, wait for the green dot → click **AWS** (opens the console).
2. Top-right of the console: make sure the region is **N. Virginia (us-east-1)**.
3. Click the **CloudShell icon** (`>_`, top bar). Wait for the prompt.

## Step 1 — Get your code into CloudShell (first time only)

```bash
git clone https://github.com/saidi2004hadayel/la-boutique-francaise.git
cd la-boutique-francaise
```
(If the folder already exists from a previous session: `cd la-boutique-francaise && git pull`.)
All following commands are run **from this folder**.

## Step 2 — AWS foundation: `bash scripts/01-infra.sh` (~15 min)

It installs Terraform/kubectl/helm, creates the S3 state bucket and lock table, then builds VPC, EKS (2 × t3.medium), ECR, DynamoDB, Lambda/SNS/CloudWatch and the Jenkins server.
Keep the CloudShell tab open and active. If the session drops, just run the script again: it is safe to repeat.
Success looks like: `kubectl get nodes` shows 2 nodes `Ready`.

## Step 3 — Kubernetes base: `bash scripts/02-cluster.sh` (~1 min)

Creates the `symfony` namespace, generates the DB and app secrets, deploys MySQL and your app, and gives Jenkins limited access. At the end it prints the **Jenkins URL, user and password**. Pods show `ImagePullBackOff` for now: normal, the images do not exist yet.

## Step 4 — CI/CD and first deployment: `bash scripts/03-first-build.sh` (~15–20 min)

Jenkins needs about 8 min to install itself after step 2. The script waits, starts the pipeline, and follows it: **build → Trivy scan → push to ECR → deploy to EKS → DB migrations**. At the end it prints **your site URL** (the load balancer DNS can take 2–3 more minutes to resolve).

Open the Jenkins link it prints to take your screenshots (pipeline stages in green).

GitHub webhook (for the demo of "push → automatic deploy"): GitHub repo → Settings → Webhooks → Add → Payload URL `http://<jenkins-ip>:8080/github-webhook/`, content type `application/json`, "Just the push event". Without it Jenkins still polls Git every 2 minutes. The Jenkins IP changes every session.

CI/CD demo: change a visible text in a Twig template, `git push`, watch Jenkins build and the site update with zero downtime.

## Step 5 — Monitoring: `bash scripts/04-monitoring.sh` (~5 min)

Installs Prometheus + Grafana on persistent gp3 volumes and the alert rules. It prints the **Grafana URL and password**. In Grafana: Dashboards → *Kubernetes / Compute Resources / Namespace (Pods)* → namespace `symfony`. Export a dashboard as JSON for the deliverable (Share → Export).

## Step 6+7 — Serverless proof, autoscaling, alerts: `bash scripts/05-verify.sh` (~5 min)

It forces the CloudWatch alarm and shows the incident in DynamoDB, the JSON in S3 and the Lambda log; runs a 90-second load test and prints the HPA scaling 2 → more pods; starts a crashing pod so the `PodInCrashLoopBackOff` alert fires (see it in Grafana → Alerting → Alert rules after ~3 min). Take a screenshot of each.
Rollback demo: `kubectl -n symfony rollout undo deployment/symfony`.

Then write the 1-page post-mortem about the crash-loop test or any real failed build (timeline, impact, root cause, fix, actions).

## Session end — ALWAYS: `bash scripts/99-cleanup.sh` (~10 min)

Deletes load balancers, volumes, then everything in Terraform, and prints verification lists. **All lists must be empty** (the state bucket and lock table stay on purpose). Screenshot this as FinOps proof. Next session: repeat from "Session start" with steps 2→4 (images are rebuilt by Jenkins, ~20 min total).

---

## What the automation adapts for your app

- **Code in the image**, not a bind mount; nginx talks to PHP on `127.0.0.1:9000` (same pod).
- **Assets:** Webpack Encore built automatically if `webpack.config.js` exists; AssetMapper compiled if `importmap.php` exists; `assets:install` copies bundle assets (EasyAdmin) so nginx can serve them.
- **Sessions/cart in DynamoDB** in production only: `config/packages/prod/dynamodb_session.yaml` + the Dockerfile adds `aws/aws-sdk-php` automatically if your `composer.json` lacks it. Local dev is unchanged. No AWS keys in code (LabRole via the node).
- **Database:** MySQL in the cluster. Migrations run after each deploy (`doctrine:migrations:migrate`, or `schema:update` if you have no migrations folder).
- **Not automated:** product data. If your shop needs fixtures: `kubectl -n symfony exec deploy/symfony -c php -- php bin/console doctrine:fixtures:load -n` (only works if fixtures are installed in prod, i.e. not `require-dev`) or import a SQL dump into the `mysql-0` pod.
- Images uploaded through your admin are stored inside the pod and lost on redeploy, and not shared between replicas. Fine for the demo; say so in the report (production answer: S3).

## If something fails

| Symptom | Do this |
|---|---|
| `01-infra.sh`: `LabInstanceProfile` not found | `aws iam list-instance-profiles --query 'InstanceProfiles[].InstanceProfileName'` and use that name in `terraform/jenkins.tf` |
| Out of disk in CloudShell | `rm -rf ~/.terraform* ; rm -rf /tmp/tfplugins` and re-run |
| CloudShell not available in your lab | Run the same scripts from any Linux/macOS/WSL terminal with the lab credentials from "AWS Details" (AWS CLI + git + unzip needed) |
| Jenkins never ready | EC2 console → `shopops-jenkins` → Actions → Monitor and troubleshoot → **Get system log**; look for `JENKINS BOOTSTRAP DONE` or the error just above |
| Build fails at *Build Docker images* | Click the failed stage in Jenkins: the Docker error names the missing PHP extension or build variable; fix `Dockerfile`, push, Jenkins rebuilds by itself |
| Site shows 502 | `kubectl -n symfony logs deploy/symfony -c php` (PHP error) and `-c nginx` |
| Site shows 500 | `kubectl -n symfony exec deploy/symfony -c php -- tail -50 var/log/prod.log`; usually a missing env variable → add it to `.env.aws`, run `bash scripts/02-cluster.sh`, then `kubectl -n symfony rollout restart deployment/symfony` |
| Re-running `02-cluster.sh` after a build | It resets images to the placeholder; run `bash scripts/03-first-build.sh` again |
| Learner Lab session expired | Start the lab again; CloudShell and the infra are still there if the 4 h didn't end the account's resources. If the lab reset, run steps 2→4 again |
