const crypto = require("node:crypto");
const config = require("./config");
const { db, now } = require("./db");
const { verifyPassword } = require("./security");
const { cookies, setCookie, clearCookie } = require("./http");

const attempts = new Map();

function createSession(res, adminId) {
  const token = crypto.randomBytes(32).toString("hex");
  const expiresAt = new Date(Date.now() + config.sessionDays * 24 * 60 * 60 * 1000).toISOString();
  db.prepare("INSERT INTO sessions (id, token, admin_id, expires_at, created_at) VALUES (?, ?, ?, ?, ?)").run(crypto.randomUUID(), token, adminId, expiresAt, now());
  setCookie(res, "wmc_admin", token, { maxAge: config.sessionDays * 24 * 60 * 60, secure: false });
  return token;
}

function currentAdmin(req) {
  const token = cookies(req).wmc_admin;
  if (!token) return null;
  const session = db.prepare("SELECT * FROM sessions WHERE token = ? AND expires_at > ?").get(token, now());
  if (!session) return null;
  return db.prepare("SELECT id, email, name FROM admin_users WHERE id = ?").get(session.admin_id) || null;
}

function destroySession(req, res) {
  const token = cookies(req).wmc_admin;
  if (token) db.prepare("DELETE FROM sessions WHERE token = ?").run(token);
  clearCookie(res, "wmc_admin");
}

function cleanSessions() {
  db.prepare("DELETE FROM sessions WHERE expires_at <= ?").run(now());
}

function login(email, password) {
  const admin = db.prepare("SELECT * FROM admin_users WHERE email = ?").get(String(email || "").toLowerCase().trim());
  if (!admin || !verifyPassword(password, admin.passwordHash || admin.password_hash)) return null;
  return admin;
}

function loginAllowed(key) {
  const entry = attempts.get(key);
  if (!entry || entry.until < Date.now()) return true;
  return entry.count < 6;
}

function loginFailed(key) {
  const entry = attempts.get(key);
  const count = entry && entry.until > Date.now() ? entry.count + 1 : 1;
  attempts.set(key, { count, until: Date.now() + 15 * 60 * 1000 });
}

function loginSucceeded(key) {
  attempts.delete(key);
}

module.exports = {
  createSession,
  currentAdmin,
  destroySession,
  cleanSessions,
  login,
  loginAllowed,
  loginFailed,
  loginSucceeded,
};
