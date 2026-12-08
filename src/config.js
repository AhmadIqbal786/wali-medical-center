const fs = require("node:fs");
const path = require("node:path");

const root = path.join(__dirname, "..");

function loadEnvFile() {
  const file = path.join(root, ".env");
  if (!fs.existsSync(file)) return;
  const text = fs.readFileSync(file, "utf8");
  for (const line of text.split(/\r?\n/)) {
    const trimmed = line.trim();
    if (!trimmed || trimmed.startsWith("#")) continue;
    const index = trimmed.indexOf("=");
    if (index === -1) continue;
    const key = trimmed.slice(0, index).trim();
    let value = trimmed.slice(index + 1).trim();
    if ((value.startsWith('"') && value.endsWith('"')) || (value.startsWith("'") && value.endsWith("'"))) {
      value = value.slice(1, -1);
    }
    if (!process.env[key]) process.env[key] = value;
  }
}

loadEnvFile();

module.exports = {
  root,
  port: Number(process.env.PORT || 3000),
  host: process.env.HOST || "0.0.0.0",
  siteUrl: (process.env.SITE_URL || "http://localhost:3000").replace(/\/$/, ""),
  dbPath: path.join(root, "data", "wali.db"),
  publicDir: path.join(root, "public"),
  uploadDir: path.join(root, "public", "uploads"),
  adminEmail: process.env.ADMIN_EMAIL || "admin@walimedicalcenter.com",
  adminPassword: process.env.ADMIN_PASSWORD || "",
  adminName: process.env.ADMIN_NAME || "Administrator",
  sessionDays: 7,
  maxUploadBytes: 8 * 1024 * 1024,
};
