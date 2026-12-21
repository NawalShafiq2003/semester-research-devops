# Evidence to capture (put images in docs/screenshots/ and embed in README)

- [ ] GitHub repo home with `dataset/`, branches `main/develop/feature/*`
- [ ] Green runs: backend-ci, frontend-ci, integration-e2e (Actions tab)
- [ ] Failure-isolation demo: break a PHP test on a feature branch → only backend-ci turns red (optional, strong)
- [ ] `docker compose ps` and `docker images 'covertype/*'` (v1.0.0 + latest)
- [ ] UI screenshot showing PHP catalog + a live model prediction
- [ ] integration-e2e log showing "ALL 19 E2E ASSERTIONS PASSED"
- [ ] EC2 instance details (type, AMI, region) + Security Group inbound rules
- [ ] Browser at `http://<EC2_PUBLIC_IP>:3000`
- [ ] Ansible: first run (changed) and second run (changed=0), terminal output
- [ ] Compiled paper PDF in `paper/`
