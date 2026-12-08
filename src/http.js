const config = require("./config");
const { randomToken, safeEqual, parseCookies } = require("./security");

const MAX_BODY_BYTES = 16 * 1024 * 1024;

function appendHeader(res, name, value) {
  const existing = res.getHeader(name);
  if (!existing) {
    res.setHeader(name, value);
    return;
  }
  const values = Array.isArray(existing) ? existing : [existing];
  res.setHeader(name, [...values, value]);
}

function setCookie(res, name, value, options = {}) {
  const parts = [`${name}=${encodeURIComponent(value)}`];
  if (options.maxAge !== undefined) parts.push(`Max-Age=${Math.floor(options.maxAge)}`);
  parts.push("Path=/");
  parts.push("HttpOnly");
  parts.push("SameSite=Lax");
  if (options.secure || config.siteUrl.startsWith("https://")) parts.push("Secure");
  appendHeader(res, "Set-Cookie", parts.join("; "));
}

function clearCookie(res, name) {
  setCookie(res, name, "", { maxAge: 0 });
}

function cookies(req) {
  return parseCookies(req.headers.cookie || "");
}

function csrfToken(req, res) {
  const existing = cookies(req).__Host_wmc_csrf || cookies(req).wmc_csrf;
  if (existing) return existing;
  const token = randomToken(24);
  setCookie(res, "wmc_csrf", token, { maxAge: 60 * 60 * 24 * 30, secure: false });
  return token;
}

function verifyCsrf(req, body = {}) {
  const cookieToken = cookies(req).wmc_csrf;
  let supplied = body._csrf || req.headers["x-csrf-token"] || "";
  if (Array.isArray(supplied)) supplied = supplied[supplied.length - 1];
  return Boolean(cookieToken) && safeEqual(cookieToken, supplied);
}

function originAllowed(req) {
  const origin = req.headers.origin;
  if (!origin) return true;
  try {
    const parsed = new URL(origin);
    const host = String(req.headers.host || "").toLowerCase();
    const localHost = ["localhost", "127.0.0.1"].includes(host.split(":")[0]);
    return parsed.host.toLowerCase() === host || (localHost && ["localhost", "127.0.0.1"].includes(parsed.hostname));
  } catch {
    return false;
  }
}

async function readBody(req) {
  const chunks = [];
  let total = 0;
  for await (const chunk of req) {
    total += chunk.length;
    if (total > MAX_BODY_BYTES) {
      const error = new Error("Request body too large");
      error.status = 413;
      throw error;
    }
    chunks.push(chunk);
  }
  const raw = Buffer.concat(chunks).toString("utf8");
  const type = String(req.headers["content-type"] || "");
  if (!raw) return {};
  if (type.includes("application/json")) {
    const parsed = JSON.parse(raw);
    return parsed && typeof parsed === "object" ? parsed : {};
  }
  if (type.includes("application/x-www-form-urlencoded")) {
    const result = {};
    for (const [key, value] of new URLSearchParams(raw)) {
      if (result[key] !== undefined) {
        result[key] = Array.isArray(result[key]) ? [...result[key], value] : [result[key], value];
      } else {
        result[key] = value;
      }
    }
    return result;
  }
  return {};
}

function effectiveMethod(req, body = {}) {
  const original = String(req.method || "GET").toUpperCase();
  if (original !== "POST") return original;
  let raw = body._method || req.headers["x-method-override"] || "";
  if (Array.isArray(raw)) raw = raw[raw.length - 1];
  const override = String(raw).toUpperCase();
  return ["PUT", "PATCH", "DELETE"].includes(override) ? override : original;
}

function send(res, status, body, contentType = "text/plain; charset=utf-8", extraHeaders = {}) {
  res.writeHead(status, { "Content-Type": contentType, ...extraHeaders });
  res.end(body);
}

function html(res, status, markup, extraHeaders = {}) {
  send(res, status, markup, "text/html; charset=utf-8", extraHeaders);
}

function json(res, status, data, extraHeaders = {}) {
  send(res, status, JSON.stringify(data), "application/json; charset=utf-8", extraHeaders);
}

function redirect(res, location, status = 303) {
  res.writeHead(status, { Location: location });
  res.end();
}

function wantsJson(req, body = {}) {
  const accept = String(req.headers.accept || "");
  return accept.includes("application/json") || body._format === "json";
}

function respond(req, res, body, path, data = {}, status = 200) {
  if (wantsJson(req, body)) return json(res, status, { ok: true, ...data });
  return redirect(res, path);
}

function fail(req, res, status, message, body = {}, path = "/admin") {
  if (wantsJson(req, body)) return json(res, status, { ok: false, error: message });
  return redirect(res, `${path}?error=${encodeURIComponent(message)}`);
}

function escapeHtml(value) {
  return String(value ?? "")
    .replaceAll("&", "&amp;")
    .replaceAll("<", "&lt;")
    .replaceAll(">", "&gt;")
    .replaceAll('"', "&quot;")
    .replaceAll("'", "&#39;");
}

function safePath(value, fallback = "/") {
  const path = String(value || "");
  if (!path.startsWith("/") || path.startsWith("//")) return fallback;
  return path;
}

function queryParams(url) {
  return new URL(url, "http://localhost").searchParams;
}

module.exports = {
  appendHeader,
  setCookie,
  clearCookie,
  cookies,
  csrfToken,
  verifyCsrf,
  originAllowed,
  readBody,
  effectiveMethod,
  send,
  html,
  json,
  redirect,
  respond,
  fail,
  escapeHtml,
  safePath,
  queryParams,
};
