const http = require("node:http");
const config = require("./src/config");
const { handleRequest, HttpError } = require("./src/routes");
const { json, html, escapeHtml, safePath } = require("./src/http");

const server = http.createServer(async (req, res) => {
  res.setHeader("X-Content-Type-Options", "nosniff");
  res.setHeader("X-Frame-Options", "DENY");
  res.setHeader("Referrer-Policy", "strict-origin-when-cross-origin");
  res.setHeader("Permissions-Policy", "camera=(), microphone=(), geolocation=()");
  res.setHeader("Content-Security-Policy", "default-src 'self'; img-src 'self' data: https:; style-src 'self' 'unsafe-inline'; script-src 'self' 'unsafe-inline'; connect-src 'self'; frame-src https: http:; font-src 'self' data:; object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'none'");
  if (req.socket.encrypted || req.headers["x-forwarded-proto"] === "https") {
    res.setHeader("Strict-Transport-Security", "max-age=31536000; includeSubDomains");
  }

  try {
    await handleRequest(req, res);
  } catch (error) {
    if (res.headersSent) {
      res.end();
      return;
    }
    const expected = error instanceof HttpError || Boolean(error.status);
    const status = expected ? (error.status || 500) : 500;
    const message = expected ? error.message : "An unexpected error occurred";
    if (!expected) console.error(error);
    const wantsJson = String(req.headers.accept || "").includes("application/json") || String(req.url || "").startsWith("/api/");
    if (wantsJson) {
      json(res, status, { ok: false, error: message });
      return;
    }
    if (String(req.url || "").startsWith("/api/auth/login")) {
      res.writeHead(303, { Location: `/admin/login?error=${encodeURIComponent(message)}` });
      res.end();
      return;
    }
    if (status === 401) {
      res.writeHead(303, { Location: "/admin/login" });
      res.end();
      return;
    }
    const referer = String(req.headers.referer || "");
    let back = "/";
    try {
      back = safePath(new URL(referer).pathname + new URL(referer).search, "/");
    } catch {
      back = "/";
    }
    const separator = back.includes("?") ? "&" : "?";
    res.writeHead(303, { Location: `${back}${separator}error=${encodeURIComponent(message)}` });
    res.end();
  }
});

server.listen(config.port, config.host, () => {
  console.log(`Wali Medical Center running at http://localhost:${config.port}`);
  console.log(`Admin login: ${config.adminEmail}`);
});
