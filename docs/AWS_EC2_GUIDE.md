# AWS EC2 deployment (Module 4)

1. **Launch instance**: EC2 → Launch → Ubuntu 22.04/24.04, `t3.small` (2 GB RAM), create key pair `covertype.pem` (`chmod 400`).
2. **Security group (least privilege)** — inbound only:
   | Port | Source | Why |
   |---|---|---|
   | 22 | **My IP** only | SSH |
   | 80 / 443 | 0.0.0.0/0 | reserved for reverse proxy/HTTPS |
   | 3000 | 0.0.0.0/0 | Next.js UI |
   | 8080 | 0.0.0.0/0 | PHP API (browser calls it directly) |
   (Port 5000 stays closed — ML service is internal.)
3. **Install Docker**:
   ```bash
   ssh -i covertype.pem ubuntu@<PUBLIC_IP>
   curl -fsSL https://get.docker.com | sudo sh && sudo usermod -aG docker ubuntu && newgrp docker
   docker compose version
   ```
4. **Deploy**:
   ```bash
   git clone https://github.com/<you>/semester-research-devops.git && cd semester-research-devops
   cp .env.example .env
   # edit .env:
   #   PUBLIC_API_URL=http://<PUBLIC_IP>:8080
   #   CORS_ALLOWED_ORIGINS=http://<PUBLIC_IP>:3000
   docker compose up -d --build && docker compose ps
   ```
   NEXT_PUBLIC_API_URL is baked in at build time — if you change the IP, rebuild: `docker compose up -d --build frontend`.
5. **Verify publicly**: open `http://<PUBLIC_IP>:3000`, register, run a prediction; `curl http://<PUBLIC_IP>:8080/api/health`.
6. **Ansible** (on the EC2 host): see README §5. Take a terminal screenshot of both runs.
7. **Cost**: stop/terminate the instance after grading; release any Elastic IP.
