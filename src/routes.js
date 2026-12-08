const fs = require("node:fs");
const path = require("node:path");
const crypto = require("node:crypto");
const config = require("./config");
const { db, now } = require("./db");
const {
  cookies, csrfToken, verifyCsrf, originAllowed, readBody, effectiveMethod,
  html, json, redirect, respond, fail, escapeHtml, safePath, queryParams, setCookie,
} = require("./http");
const { hashPassword, verifyPassword } = require("./security");
const auth = require("./auth");
const data = require("./data");
const publicPages = require("./templates/public");
const adminPages = require("./templates/admin");
const { t } = require("./i18n");

class HttpError extends Error {
  constructor(status, message) {
    super(message);
    this.status = status;
  }
}

const mimeTypes = {
  ".css": "text/css; charset=utf-8",
  ".js": "text/javascript; charset=utf-8",
  ".svg": "image/svg+xml",
  ".jpg": "image/jpeg",
  ".jpeg": "image/jpeg",
  ".png": "image/png",
  ".webp": "image/webp",
  ".gif": "image/gif",
  ".ico": "image/x-icon",
  ".woff2": "font/woff2",
};

function locale(req) {
  const requested = str(queryParams(req.url).get("lang"));
  if (requested === "en" || requested === "ur") return requested;
  return cookies(req).wmc_locale === "ur" ? "ur" : "en";
}

function tr(req, key) {
  return t(locale(req), key);
}

function bool(value) {
  if (Array.isArray(value)) value = value[value.length - 1];
  return value === true || value === "1" || value === "true" || value === "on";
}

function str(value, fallback = "") {
  if (value === undefined || value === null) return fallback;
  if (Array.isArray(value)) value = value[value.length - 1];
  return String(value).trim();
}

function nullable(value) {
  const result = str(value);
  return result || null;
}

function safeUrl(value) {
  const result = str(value);
  if (!result) return "";
  if (result.startsWith("/") && !result.startsWith("//")) return result;
  try {
    const parsed = new URL(result);
    return ["http:", "https:", "mailto:", "tel:"].includes(parsed.protocol) ? result : "";
  } catch {
    if (/^[a-z0-9.-]+\.[a-z]{2,}(\/|$)/i.test(result)) return `https://${result}`;
    return "";
  }
}

function slugFromName(value) {
  return data.uniqueSlug(str(value) || "doctor");
}

function redirectBack(req, res, body, defaultPath = "/") {
  const target = safePath(body._redirect || "", defaultPath);
  return redirect(res, target, 303);
}

function assertState(req, body) {
  if (!originAllowed(req)) throw new HttpError(403, "Invalid request origin");
  if (!verifyCsrf(req, body)) throw new HttpError(403, "Invalid security token");
}

function currentPath(req) {
  return String(req.url || "/");
}

function renderNotFound(req, res, csrf) {
  return html(res, 404, publicPages.notFoundPage({ locale: locale(req), csrf, path: currentPath(req) }));
}

function serveStatic(req, res, pathname) {
  const ext = path.extname(pathname).toLowerCase();
  if (!ext) return false;
  const filePath = path.resolve(config.publicDir, `.${pathname}`);
  if (!filePath.startsWith(config.publicDir + path.sep)) {
    html(res, 403, "Forbidden");
    return true;
  }
  if (!fs.existsSync(filePath) || !fs.statSync(filePath).isFile()) {
    html(res, 404, "Not found");
    return true;
  }
  const type = mimeTypes[ext] || "application/octet-stream";
  const cache = pathname.startsWith("/uploads/") ? "public, max-age=86400" : "public, max-age=3600";
  res.writeHead(200, { "Content-Type": type, "Cache-Control": cache });
  fs.createReadStream(filePath).pipe(res);
  return true;
}

function xmlEscape(value) {
  return escapeHtml(value);
}

function sitemap(req, res) {
  const staticPaths = ["/", "/about", "/doctors", "/doctor-timings", "/services", "/laboratory", "/pharmacy", "/appointment", "/contact"];
  const doctors = data.getDoctors(true);
  const urls = [...staticPaths, ...doctors.map((doctor) => `/doctors/${doctor.slug}`)];
  const xml = `<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">${urls.map((item) => `<url><loc>${xmlEscape(config.siteUrl + item)}</loc><xhtml:link rel="alternate" hreflang="en" href="${xmlEscape(`${config.siteUrl}${item}?lang=en`)}"/><xhtml:link rel="alternate" hreflang="ur" href="${xmlEscape(`${config.siteUrl}${item}?lang=ur`)}"/><changefreq>weekly</changefreq><priority>${item === "/" ? "1.0" : "0.7"}</priority></url>`).join("")}</urlset>`;
  res.writeHead(200, { "Content-Type": "application/xml; charset=utf-8" });
  res.end(xml);
}

function robots(req, res) {
  res.writeHead(200, { "Content-Type": "text/plain; charset=utf-8" });
  res.end(`User-agent: *\nAllow: /\nDisallow: /admin\nDisallow: /api\nSitemap: ${config.siteUrl}/sitemap.xml\n`);
}

function requireAdminPage(req, res) {
  const admin = auth.currentAdmin(req);
  if (!admin) {
    redirect(res, "/admin/login");
    return null;
  }
  return admin;
}

function requireAdminApi(req) {
  const admin = auth.currentAdmin(req);
  if (!admin) throw new HttpError(401, "Please sign in");
  return admin;
}

function doctorInput(body, existing = null) {
  return {
    name: str(body.name),
    nameUr: nullable(body.name_ur),
    specialty: str(body.specialty),
    specialtyUr: nullable(body.specialty_ur),
    qualifications: nullable(body.qualifications),
    qualificationsUr: nullable(body.qualifications_ur),
    experience: nullable(body.experience),
    experienceUr: nullable(body.experience_ur),
    shortIntro: nullable(body.short_intro),
    shortIntroUr: nullable(body.short_intro_ur),
    biography: nullable(body.biography),
    biographyUr: nullable(body.biography_ur),
    services: nullable(body.services),
    servicesUr: nullable(body.services_ur),
    phone: nullable(body.phone),
    email: nullable(body.email),
    photoUrl: safeUrl(body.photo_url),
    displayOrder: Number(str(body.display_order, "0")) || 0,
    isActive: body.is_active === undefined ? (existing ? existing.is_active : 1) : (bool(body.is_active) ? 1 : 0),
  };
}

function createDoctor(body) {
  const values = doctorInput(body);
  if (!values.name || !values.specialty) throw new HttpError(400, "Name and specialty are required");
  const id = crypto.randomUUID();
  db.prepare(`INSERT INTO doctors (id, slug, name, name_ur, specialty, specialty_ur, qualifications, qualifications_ur, experience, experience_ur, short_intro, short_intro_ur, biography, biography_ur, services, services_ur, phone, email, photo_url, display_order, is_active, created_at, updated_at)
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)`).run(
    id, slugFromName(values.name), values.name, values.nameUr, values.specialty, values.specialtyUr,
    values.qualifications, values.qualificationsUr, values.experience, values.experienceUr,
    values.shortIntro, values.shortIntroUr, values.biography, values.biographyUr, values.services,
    values.servicesUr, values.phone, values.email, values.photoUrl, values.displayOrder, values.isActive, now(), now()
  );
  return id;
}

function updateDoctor(id, body) {
  const existing = data.getDoctorById(id);
  if (!existing) throw new HttpError(404, "Doctor not found");
  const values = doctorInput(body, existing);
  if (!values.name || !values.specialty) throw new HttpError(400, "Name and specialty are required");
  db.prepare(`UPDATE doctors SET name=?, name_ur=?, specialty=?, specialty_ur=?, qualifications=?, qualifications_ur=?, experience=?, experience_ur=?, short_intro=?, short_intro_ur=?, biography=?, biography_ur=?, services=?, services_ur=?, phone=?, email=?, photo_url=?, display_order=?, is_active=?, updated_at=? WHERE id=?`).run(
    values.name, values.nameUr, values.specialty, values.specialtyUr, values.qualifications,
    values.qualificationsUr, values.experience, values.experienceUr, values.shortIntro, values.shortIntroUr,
    values.biography, values.biographyUr, values.services, values.servicesUr, values.phone, values.email,
    values.photoUrl, values.displayOrder, values.isActive, now(), id
  );
}

function validateSchedule(body, existing = null) {
  const doctorId = str(body.doctor_id);
  if (!data.getDoctorById(doctorId)) throw new HttpError(400, "Select a valid doctor");
  const day = Number(str(body.day_of_week));
  if (!Number.isInteger(day) || day < 0 || day > 6) throw new HttpError(400, "Select a valid day");
  const start = str(body.start_time);
  const end = str(body.end_time);
  if (data.parseTime(start) === null || data.parseTime(end) === null || data.parseTime(end) <= data.parseTime(start)) {
    throw new HttpError(400, "End time must be after start time");
  }
  const conflict = db.prepare("SELECT id FROM schedules WHERE doctor_id=? AND day_of_week=? AND start_time=? AND id != ?").get(doctorId, day, start, existing ? existing.id : "");
  if (conflict) throw new HttpError(400, "A schedule already exists for this day and start time");
  return { doctorId, day, start, end, shift: nullable(body.shift), available: bool(body.is_available) ? 1 : 0 };
}

function serviceInput(body) {
  const title = str(body.title);
  const description = str(body.description);
  if (!title || !description) throw new HttpError(400, "Title and description are required");
  const doctorId = nullable(body.doctor_id);
  if (doctorId && !data.getDoctorById(doctorId)) throw new HttpError(400, "Linked doctor not found");
  return {
    title,
    titleUr: nullable(body.title_ur),
    description,
    descriptionUr: nullable(body.description_ur),
    icon: str(body.icon, "stethoscope") || "stethoscope",
    doctorId,
    displayOrder: Number(str(body.display_order, "0")) || 0,
    isActive: bool(body.is_active) ? 1 : 0,
  };
}

function testimonialInput(body) {
  const patientName = str(body.patient_name);
  const message = str(body.message);
  if (!patientName || !message) throw new HttpError(400, "Name and testimonial are required");
  const rating = Number(str(body.rating, "5"));
  return {
    patientName,
    patientNameUr: nullable(body.patient_name_ur),
    message,
    messageUr: nullable(body.message_ur),
    rating: Number.isInteger(rating) && rating >= 1 && rating <= 5 ? rating : 5,
    displayOrder: Number(str(body.display_order, "0")) || 0,
    isActive: bool(body.is_active) ? 1 : 0,
  };
}

function detectImage(buffer) {
  if (buffer.length > 3 && buffer[0] === 0xff && buffer[1] === 0xd8 && buffer[2] === 0xff) return { mime: "image/jpeg", ext: "jpg" };
  if (buffer.length > 8 && buffer[0] === 0x89 && buffer[1] === 0x50 && buffer[2] === 0x4e && buffer[3] === 0x47) return { mime: "image/png", ext: "png" };
  if (buffer.length > 6 && buffer.toString("ascii", 0, 3) === "GIF") return { mime: "image/gif", ext: "gif" };
  if (buffer.length > 12 && buffer.toString("ascii", 0, 4) === "RIFF" && buffer.toString("ascii", 8, 12) === "WEBP") return { mime: "image/webp", ext: "webp" };
  return null;
}

function uploadImage(body) {
  const match = String(body.dataUrl || "").match(/^data:(image\/(?:jpeg|jpg|png|webp|gif));base64,([A-Za-z0-9+/=]+)$/);
  if (!match) throw new HttpError(400, "Invalid image data");
  const buffer = Buffer.from(match[2], "base64");
  if (!buffer.length || buffer.length > config.maxUploadBytes) throw new HttpError(400, "Image must be smaller than 8 MB");
  const detected = detectImage(buffer);
  if (!detected) throw new HttpError(400, "Only JPG, PNG, WEBP or GIF images are allowed");
  const original = path.basename(str(body.fileName, "image")).replace(/[^a-zA-Z0-9._-]/g, "-").slice(0, 80);
  const name = `${Date.now()}-${crypto.randomBytes(6).toString("hex")}.${detected.ext}`;
  fs.writeFileSync(path.join(config.uploadDir, name), buffer);
  const url = `/uploads/${name}`;
  db.prepare("INSERT INTO media (id, name, url, mime, size, created_at) VALUES (?, ?, ?, ?, ?, ?)").run(crypto.randomUUID(), original || name, url, detected.mime, buffer.length, now());
  return url;
}

function deleteMedia(id) {
  const item = db.prepare("SELECT * FROM media WHERE id = ?").get(id);
  if (!item) throw new HttpError(404, "Image not found");
  const settingRef = db.prepare("SELECT key FROM settings WHERE value = ? OR value_ur = ? LIMIT 1").get(item.url, item.url);
  const doctorRef = db.prepare("SELECT id FROM doctors WHERE photo_url = ? LIMIT 1").get(item.url);
  if (settingRef || doctorRef) throw new HttpError(400, "This image is still in use and cannot be deleted");
  const filePath = path.resolve(config.publicDir, `.${item.url}`);
  if (filePath.startsWith(config.uploadDir + path.sep) && fs.existsSync(filePath)) fs.unlinkSync(filePath);
  db.prepare("DELETE FROM media WHERE id = ?").run(id);
}

function bookAppointment(req, values) {
  db.exec("BEGIN IMMEDIATE");
  try {
    if (!data.availableSlots(values.doctorId, values.date).includes(values.time)) throw new HttpError(409, tr(req, "error.slot"));
    db.prepare(`INSERT INTO appointments (id, patient_name, phone, age, gender, doctor_id, date, time, reason, status, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending', ?, ?)`).run(crypto.randomUUID(), values.patientName, values.phone, values.age, values.gender, values.doctorId, values.date, values.time, values.reason, now(), now());
    db.exec("COMMIT");
  } catch (error) {
    db.exec("ROLLBACK");
    throw error;
  }
}

async function handleApi(req, res, pathname, body, method) {
  if (pathname === "/api/locale" && method === "POST") {
    assertState(req, body);
    const value = str(body.locale) === "ur" ? "ur" : "en";
    setCookie(res, "wmc_locale", value, { maxAge: 60 * 60 * 24 * 365, secure: false });
    return redirectBack(req, res, body, "/");
  }

  if (pathname === "/api/availability" && method === "GET") {
    const params = queryParams(req.url);
    const doctorId = str(params.get("doctorId"));
    const date = str(params.get("date"));
    const slots = data.availableSlots(doctorId, date).map((value) => ({ value, label: data.timeLabel(value, locale(req)) }));
    return json(res, 200, { ok: true, slots });
  }

  if (pathname === "/api/appointments" && method === "POST") {
    assertState(req, body);
    const patientName = str(body.patientName);
    const phone = str(body.phone);
    const age = Number(str(body.age));
    const gender = str(body.gender);
    const doctorId = str(body.doctorId);
    const date = str(body.date);
    const time = str(body.time);
    const reason = str(body.reason);
    if (!patientName || !phone || !reason || !["male", "female", "other"].includes(gender)) throw new HttpError(400, tr(req, "error.required"));
    if (!Number.isInteger(age) || age < 1 || age > 120) throw new HttpError(400, tr(req, "error.age"));
    if (!data.getDoctorById(doctorId)) throw new HttpError(400, tr(req, "error.doctor"));
    if (!data.isValidDate(date)) throw new HttpError(400, tr(req, "error.date"));
    if (date < data.localDateString()) throw new HttpError(400, tr(req, "error.pastDate"));
    bookAppointment(req, { patientName, phone, age, gender, doctorId, date, time, reason });
    return respond(req, res, body, "/appointment?success=1", { message: tr(req, "appointment.success") });
  }

  if (pathname === "/api/contact" && method === "POST") {
    assertState(req, body);
    const name = str(body.name);
    const phone = str(body.phone);
    const email = str(body.email);
    const message = str(body.message);
    if (!name || !phone || !message) throw new HttpError(400, tr(req, "error.contactRequired"));
    db.prepare("INSERT INTO contact_messages (id, name, phone, email, message, is_read, created_at) VALUES (?, ?, ?, ?, ?, 0, ?)").run(crypto.randomUUID(), name, phone, email, message, now());
    return respond(req, res, body, "/contact?success=1", { message: tr(req, "contact.success") });
  }

  if (pathname === "/api/auth/login" && method === "POST") {
    assertState(req, body);
    const key = `${req.socket.remoteAddress || "unknown"}`;
    if (!auth.loginAllowed(key)) throw new HttpError(429, "Too many login attempts. Please try again in 15 minutes");
    const admin = auth.login(str(body.email), str(body.password));
    if (!admin) {
      auth.loginFailed(key);
      throw new HttpError(401, "Invalid email or password");
    }
    auth.loginSucceeded(key);
    auth.createSession(res, admin.id);
    return respond(req, res, body, "/admin", { message: "Signed in" });
  }

  if (pathname === "/api/auth/logout" && method === "POST") {
    assertState(req, body);
    auth.destroySession(req, res);
    return respond(req, res, body, "/admin/login", { message: "Signed out" });
  }

  if (pathname === "/api/auth/password" && method === "POST") {
    assertState(req, body);
    const admin = requireAdminApi(req);
    const current = db.prepare("SELECT password_hash FROM admin_users WHERE id = ?").get(admin.id);
    if (!verifyPassword(str(body.currentPassword), current.password_hash)) throw new HttpError(400, "Current password is incorrect");
    const next = str(body.newPassword);
    if (next.length < 10) throw new HttpError(400, "New password must be at least 10 characters");
    if (next !== str(body.confirmPassword)) throw new HttpError(400, "New passwords do not match");
    db.prepare("UPDATE admin_users SET password_hash=?, updated_at=? WHERE id=?").run(hashPassword(next), now(), admin.id);
    return respond(req, res, body, "/admin/settings?saved=1", { message: "Password updated" });
  }

  if (pathname.startsWith("/api/admin/")) {
    assertState(req, body);
    requireAdminApi(req);

    if (pathname === "/api/admin/upload" && method === "POST") {
      const url = uploadImage(body);
      return json(res, 200, { ok: true, url });
    }

    if (pathname === "/api/admin/doctors" && method === "POST") {
      createDoctor(body);
      return respond(req, res, body, "/admin/doctors?saved=1", { message: "Doctor added" });
    }

    let match = pathname.match(/^\/api\/admin\/doctors\/([^/]+)$/);
    if (match && method === "PUT") {
      updateDoctor(decodeURIComponent(match[1]), body);
      return respond(req, res, body, "/admin/doctors?saved=1", { message: "Doctor updated" });
    }
    if (match && method === "DELETE") {
      const id = decodeURIComponent(match[1]);
      const appointments = db.prepare("SELECT COUNT(*) AS count FROM appointments WHERE doctor_id = ?").get(id).count;
      if (appointments) throw new HttpError(400, `Reassign or delete ${appointments} appointment(s) before deleting this doctor`);
      db.prepare("DELETE FROM doctors WHERE id = ?").run(id);
      return respond(req, res, body, "/admin/doctors?deleted=1", { message: "Doctor deleted" });
    }

    if (pathname === "/api/admin/schedules" && method === "POST") {
      const values = validateSchedule(body);
      db.prepare("INSERT INTO schedules (id, doctor_id, day_of_week, start_time, end_time, shift, is_available, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)").run(crypto.randomUUID(), values.doctorId, values.day, values.start, values.end, values.shift, values.available, now(), now());
      return respond(req, res, body, "/admin/schedules?saved=1", { message: "Schedule added" });
    }
    match = pathname.match(/^\/api\/admin\/schedules\/([^/]+)$/);
    if (match && method === "PUT") {
      const id = decodeURIComponent(match[1]);
      const existing = db.prepare("SELECT * FROM schedules WHERE id = ?").get(id);
      if (!existing) throw new HttpError(404, "Schedule not found");
      const values = validateSchedule(body, existing);
      db.prepare("UPDATE schedules SET doctor_id=?, day_of_week=?, start_time=?, end_time=?, shift=?, is_available=?, updated_at=? WHERE id=?").run(values.doctorId, values.day, values.start, values.end, values.shift, values.available, now(), id);
      return respond(req, res, body, "/admin/schedules?saved=1", { message: "Schedule updated" });
    }
    if (match && method === "DELETE") {
      db.prepare("DELETE FROM schedules WHERE id = ?").run(decodeURIComponent(match[1]));
      return respond(req, res, body, "/admin/schedules?deleted=1", { message: "Schedule deleted" });
    }

    if (pathname === "/api/admin/services" && method === "POST") {
      const values = serviceInput(body);
      db.prepare("INSERT INTO services (id, title, title_ur, description, description_ur, icon, doctor_id, display_order, is_active, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)").run(crypto.randomUUID(), values.title, values.titleUr, values.description, values.descriptionUr, values.icon, values.doctorId, values.displayOrder, values.isActive, now(), now());
      return respond(req, res, body, "/admin/services?saved=1", { message: "Service added" });
    }
    match = pathname.match(/^\/api\/admin\/services\/([^/]+)$/);
    if (match && method === "PUT") {
      const values = serviceInput(body);
      db.prepare("UPDATE services SET title=?, title_ur=?, description=?, description_ur=?, icon=?, doctor_id=?, display_order=?, is_active=?, updated_at=? WHERE id=?").run(values.title, values.titleUr, values.description, values.descriptionUr, values.icon, values.doctorId, values.displayOrder, values.isActive, now(), decodeURIComponent(match[1]));
      return respond(req, res, body, "/admin/services?saved=1", { message: "Service updated" });
    }
    if (match && method === "DELETE") {
      db.prepare("DELETE FROM services WHERE id = ?").run(decodeURIComponent(match[1]));
      return respond(req, res, body, "/admin/services?deleted=1", { message: "Service deleted" });
    }

    match = pathname.match(/^\/api\/admin\/appointments\/([^/]+)$/);
    if (match && method === "PUT") {
      const status = str(body.status);
      if (!["pending", "confirmed", "completed", "cancelled"].includes(status)) throw new HttpError(400, "Invalid status");
      db.prepare("UPDATE appointments SET status=?, updated_at=? WHERE id=?").run(status, now(), decodeURIComponent(match[1]));
      return respond(req, res, body, "/admin/appointments?status=1", { message: "Status updated" });
    }
    if (match && method === "DELETE") {
      db.prepare("DELETE FROM appointments WHERE id = ?").run(decodeURIComponent(match[1]));
      return respond(req, res, body, "/admin/appointments?deleted=1", { message: "Appointment deleted" });
    }

    match = pathname.match(/^\/api\/admin\/messages\/([^/]+)$/);
    if (match && method === "PUT") {
      const result = db.prepare("UPDATE contact_messages SET is_read=? WHERE id=?").run(bool(body.is_read) ? 1 : 0, decodeURIComponent(match[1]));
      if (!result.changes) throw new HttpError(404, "Message not found");
      return respond(req, res, body, "/admin/messages?saved=1", { message: "Message updated" });
    }
    if (match && method === "DELETE") {
      const result = db.prepare("DELETE FROM contact_messages WHERE id=?").run(decodeURIComponent(match[1]));
      if (!result.changes) throw new HttpError(404, "Message not found");
      return respond(req, res, body, "/admin/messages?deleted=1", { message: "Message deleted" });
    }

    if (pathname === "/api/admin/testimonials" && method === "POST") {
      const values = testimonialInput(body);
      db.prepare("INSERT INTO testimonials (id, patient_name, patient_name_ur, message, message_ur, rating, is_active, display_order, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)").run(crypto.randomUUID(), values.patientName, values.patientNameUr, values.message, values.messageUr, values.rating, values.isActive, values.displayOrder, now(), now());
      return respond(req, res, body, "/admin/testimonials?saved=1", { message: "Testimonial added" });
    }
    match = pathname.match(/^\/api\/admin\/testimonials\/([^/]+)$/);
    if (match && method === "PUT") {
      const values = testimonialInput(body);
      db.prepare("UPDATE testimonials SET patient_name=?, patient_name_ur=?, message=?, message_ur=?, rating=?, is_active=?, display_order=?, updated_at=? WHERE id=?").run(values.patientName, values.patientNameUr, values.message, values.messageUr, values.rating, values.isActive, values.displayOrder, now(), decodeURIComponent(match[1]));
      return respond(req, res, body, "/admin/testimonials?saved=1", { message: "Testimonial updated" });
    }
    if (match && method === "DELETE") {
      db.prepare("DELETE FROM testimonials WHERE id = ?").run(decodeURIComponent(match[1]));
      return respond(req, res, body, "/admin/testimonials?deleted=1", { message: "Testimonial deleted" });
    }

    if (pathname === "/api/admin/settings" && method === "PUT") {
      const keys = db.prepare("SELECT key FROM settings").all()
        .map((row) => row.key)
        .filter((key) => body[key] !== undefined || body[`${key}_ur`] !== undefined);
      const statement = db.prepare("UPDATE settings SET value=?, value_ur=?, updated_at=? WHERE key=?");
      const urlKeys = new Set(["logoUrl", "heroImage", "aboutImage", "labImage", "pharmacyImage", "mapsUrl", "mapEmbedUrl", "facebook", "tiktok"]);
      for (const key of keys) {
        const rawValue = str(body[key] ?? "");
        const value = urlKeys.has(key) ? safeUrl(rawValue) : rawValue;
        const valueUr = body[`${key}_ur`] === undefined ? null : nullable(body[`${key}_ur`]);
        statement.run(value, valueUr, now(), key);
      }
      return respond(req, res, body, "/admin/content?saved=1", { message: "Content saved" });
    }

    match = pathname.match(/^\/api\/admin\/media\/([^/]+)$/);
    if (match && method === "DELETE") {
      deleteMedia(decodeURIComponent(match[1]));
      return respond(req, res, body, "/admin/media?deleted=1", { message: "Image deleted" });
    }

    throw new HttpError(404, "API endpoint not found");
  }

  throw new HttpError(404, "API endpoint not found");
}

function handleAdminPage(req, res, pathname, csrf, query) {
  const admin = requireAdminPage(req, res);
  if (!admin) return;

  if (pathname === "/admin") return html(res, 200, adminPages.overviewPage({ admin, csrf, query }));
  if (pathname === "/admin/doctors") return html(res, 200, adminPages.doctorsPage({ admin, csrf, query }));
  if (pathname === "/admin/doctors/new") return html(res, 200, adminPages.doctorFormPage({ admin, csrf, query }));
  let match = pathname.match(/^\/admin\/doctors\/([^/]+)\/edit$/);
  if (match) {
    const doctor = data.getDoctorById(decodeURIComponent(match[1]));
    if (!doctor) return redirect(res, "/admin/doctors?error=Doctor+not+found");
    return html(res, 200, adminPages.doctorFormPage({ admin, csrf, query, doctor }));
  }
  if (pathname === "/admin/schedules") return html(res, 200, adminPages.schedulesPage({ admin, csrf, query }));
  if (pathname === "/admin/services") return html(res, 200, adminPages.servicesPage({ admin, csrf, query }));
  if (pathname === "/admin/appointments") return html(res, 200, adminPages.appointmentsPage({ admin, csrf, query }));
  if (pathname === "/admin/testimonials") return html(res, 200, adminPages.testimonialsPage({ admin, csrf, query }));
  if (pathname === "/admin/content") return html(res, 200, adminPages.contentPage({ admin, csrf, query }));
  if (pathname === "/admin/media") return html(res, 200, adminPages.mediaPage({ admin, csrf, query }));
  if (pathname === "/admin/messages") return html(res, 200, adminPages.messagesPage({ admin, csrf, query }));
  if (pathname === "/admin/settings") return html(res, 200, adminPages.settingsPage({ admin, csrf, query }));

  return html(res, 404, adminPages.overviewPage({ admin, csrf, query: new URLSearchParams("error=Page+not+found") }));
}

function handlePublicPage(req, res, pathname, csrf, query) {
  const lang = locale(req);
  const pagePath = currentPath(req);
  const base = { locale: lang, csrf, path: pagePath };
  const doctors = data.getDoctors(true);
  const services = data.getServices(true);

  if (pathname === "/") return html(res, 200, publicPages.homePage({ ...base, doctors, services, testimonials: data.getTestimonials(true) }));
  if (pathname === "/about") return html(res, 200, publicPages.aboutPage(base));
  if (pathname === "/doctors") return html(res, 200, publicPages.doctorsPage({ ...base, doctors }));
  if (pathname === "/doctor-timings") return html(res, 200, publicPages.timingsPage({ ...base, doctors }));
  if (pathname === "/services") return html(res, 200, publicPages.servicesPage({ ...base, services }));
  if (pathname === "/laboratory") return html(res, 200, publicPages.labPage(base));
  if (pathname === "/pharmacy") return html(res, 200, publicPages.pharmacyPage(base));
  if (pathname === "/appointment") {
    return html(res, 200, publicPages.appointmentPage({
      ...base,
      doctors,
      selectedDoctor: str(query.get("doctor")),
      success: query.get("success") === "1",
      error: query.get("error") || "",
    }));
  }
  if (pathname === "/contact") {
    return html(res, 200, publicPages.contactPage({
      ...base,
      success: query.get("success") === "1",
      error: query.get("error") || "",
    }));
  }

  let match = pathname.match(/^\/doctors\/([^/]+)$/);
  if (match) {
    const slug = decodeURIComponent(match[1]);
    const doctor = data.getDoctorBySlug(slug);
    if (!doctor || !doctor.is_active) return renderNotFound(req, res, csrf);
    return html(res, 200, publicPages.doctorProfilePage({
      ...base,
      doctor,
      schedules: data.getSchedules(doctor.id),
      otherDoctors: doctors.filter((item) => item.id !== doctor.id),
    }));
  }

  return renderNotFound(req, res, csrf);
}

async function handleRequest(req, res) {
  const url = new URL(req.url || "/", "http://localhost");
  const pathname = url.pathname.replace(/\/+$/, "") || "/";
  const query = url.searchParams;
  const requestedLocale = str(query.get("lang"));
  if (requestedLocale === "en" || requestedLocale === "ur") {
    setCookie(res, "wmc_locale", requestedLocale, { maxAge: 60 * 60 * 24 * 365, secure: false });
  }
  const csrf = csrfToken(req, res);
  auth.cleanSessions();

  if (pathname === "/sitemap.xml") return sitemap(req, res);
  if (pathname === "/robots.txt") return robots(req, res);
  if (pathname === "/api/health") return json(res, 200, { ok: true, service: "Wali Medical Center" });
  if (serveStatic(req, res, pathname)) return;

  const rawMethod = String(req.method || "GET").toUpperCase();
  const needsBody = ["POST", "PUT", "PATCH", "DELETE"].includes(rawMethod);
  let body = {};
  if (needsBody) body = await readBody(req);
  req.parsedBody = body;
  const method = effectiveMethod(req, body);

  if (method !== "GET" && !originAllowed(req)) throw new HttpError(403, "Invalid request origin");

  if (pathname.startsWith("/api/")) return handleApi(req, res, pathname, body, method);

  if (pathname === "/admin/login") {
    if (auth.currentAdmin(req)) return redirect(res, "/admin");
    return html(res, 200, adminPages.loginPage({ csrf, error: query.get("error") || "" }));
  }
  if (pathname === "/admin" || pathname.startsWith("/admin/")) return handleAdminPage(req, res, pathname, csrf, query);

  if (method !== "GET") throw new HttpError(405, "Method not allowed");
  return handlePublicPage(req, res, pathname, csrf, query);
}

module.exports = { handleRequest, HttpError, locale };
