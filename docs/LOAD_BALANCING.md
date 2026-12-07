# HTTP load balancing

This project can run behind an Nginx reverse proxy that distributes requests across multiple CodeIgniter application nodes. `deploy/nginx/ict-load-balancer.conf.example` is an Nginx OSS configuration using least-connections balancing and passive failure handling. Replace its example hostname, TLS certificate paths, and private backend addresses before installing it in Nginx's `http` configuration.

## Requirements before enabling multiple nodes

- Every node must run the same application release and use the same production `.env`, including the canonical HTTPS `app.baseURL`, database credentials, encryption key, and other shared secrets.
- Apply migrations once before serving traffic: `php spark migrate --all`.
- Store sessions in the shared database on every node:

  ```ini
  session.driver = CodeIgniter\Session\Handlers\DatabaseHandler
  session.savePath = ci_sessions
  ```

- Set `app.proxyIPs` to a comma-separated list of the exact, stable IP addresses from which the load balancer connects to the app nodes. Do not list client addresses or trust a broad subnet. The app rejects invalid entries and only uses trusted proxy headers for client IP and HTTPS detection.

  ```ini
  app.proxyIPs = 10.0.0.10
  app.forceGlobalSecureRequests = true
  ```

- Mount the same durable, private upload directory at the same `writable/uploads` path on all nodes. This app stores ID photos under that directory; do not serve the private upload tree as static public content. Ensure the PHP worker on every node can read and write it.
- Allow backend HTTP only from the load balancer's private network. Do not expose app-node ports directly to the Internet.

## Install and verify

1. Configure each backend web server to serve this app's `public/` directory on its private address and port (the example uses `:8080`).
2. Install the example Nginx server configuration after replacing all `ict.example.edu`, certificate, and backend values. The front-end terminates TLS and overwrites forwarded headers so untrusted client-supplied forwarding headers are not passed through.
3. Validate and reload Nginx with `nginx -t` and the service manager used by the host.
4. Sign in, make an authenticated request repeatedly through the load balancer, and verify ID-photo access from requests handled by different nodes. Then take one backend out of service and verify traffic continues through the remaining node.

Nginx Open Source uses passive upstream health detection: a node is temporarily avoided after the configured connection/response failures. Active health checks require a separate health-check-capable product or external monitor. The configuration does not enable retries for non-idempotent requests, avoiding duplicate form submissions when a backend fails mid-request.
